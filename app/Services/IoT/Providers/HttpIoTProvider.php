<?php

namespace App\Services\IoT\Providers;

use App\Enums\DeviceHealthStatus;
use App\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\OperationSession;
use App\Models\SensorReading;
use App\Models\User;
use App\Services\IoT\Contracts\IoTProviderInterface;
use App\Services\IoT\DTOs\CommandAckDTO;
use App\Services\IoT\DTOs\DeviceCommandDTO;
use App\Services\IoT\DTOs\TelemetryReadingDTO;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class HttpIoTProvider implements IoTProviderInterface
{
    protected string $baseUrl;
    protected string $token;
    protected int $timeout;

    public function __construct(array $config = [])
    {
        $this->baseUrl = rtrim($config['base_url'] ?? config('services.iot.base_url', ''), '/');
        $this->token = $config['token'] ?? config('services.iot.token', '');
        $this->timeout = (int) ($config['timeout'] ?? config('services.iot.timeout', 10));
    }

    public function isSimulated(): bool
    {
        return false;
    }

    public function getDeviceStatus(Device $device): TelemetryReadingDTO
    {
        $config = $device->configuration;
        $minTemp = $config ? (float) $config->min_temp_limit : 20.0;
        $maxTemp = $config ? (float) $config->max_temp_limit : 65.0;

        if (empty($this->baseUrl)) {
            // Mode ESP32 push langsung ke API Laravel: baca dari DB + sensor_readings terbaru
            $latestReading = SensorReading::where('device_id', $device->id)
                ->latest('recorded_at')
                ->first();

            $isOnline = $device->last_heartbeat_at && $device->last_heartbeat_at->diffInMinutes(now()) < 10;

            return new TelemetryReadingDTO(
                deviceId: $device->id,
                deviceCode: $device->device_code,
                status: $device->current_status->value,
                temperature: (float) ($device->current_temperature ?? 0.0),
                weight: (float) ($device->current_weight ?? 0.0),
                connectionStatus: $isOnline ? 'online' : 'offline',
                timerRemainingSec: (int) ($latestReading?->timer_remaining_sec ?? 0),
                minTemperature: $minTemp,
                maxTemperature: $maxTemp,
                lastUpdated: $device->last_heartbeat_at ? $device->last_heartbeat_at->toIso8601String() : now()->toIso8601String(),
                isSimulated: false,
                rawPayload: $latestReading?->sensor_status ?? []
            );
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withToken($this->token)
                ->get("{$this->baseUrl}/api/v1/devices/{$device->device_code}/status");

            if ($response->successful()) {
                $data = $response->json();
                return new TelemetryReadingDTO(
                    deviceId: $device->id,
                    deviceCode: $device->device_code,
                    status: $data['status'] ?? $device->current_status->value,
                    temperature: (float) ($data['temperature'] ?? $device->current_temperature ?? 0.0),
                    weight: (float) ($data['weight'] ?? $device->current_weight ?? 0.0),
                    connectionStatus: $data['connection_status'] ?? 'online',
                    timerRemainingSec: (int) ($data['timer_remaining'] ?? 0),
                    minTemperature: (float) ($data['min_temperature'] ?? $minTemp),
                    maxTemperature: (float) ($data['max_temperature'] ?? $maxTemp),
                    lastUpdated: $data['last_updated'] ?? now()->toIso8601String(),
                    isSimulated: false,
                    rawPayload: $data
                );
            }
        } catch (\Throwable $e) {
            Log::error("HttpIoTProvider getDeviceStatus error: " . $e->getMessage());
        }

        return new TelemetryReadingDTO(
            deviceId: $device->id,
            deviceCode: $device->device_code,
            status: $device->current_status->value,
            temperature: (float) ($device->current_temperature ?? 0.0),
            weight: (float) ($device->current_weight ?? 0.0),
            connectionStatus: 'offline',
            timerRemainingSec: 0,
            minTemperature: $minTemp,
            maxTemperature: $maxTemp,
            lastUpdated: now()->toIso8601String(),
            isSimulated: false
        );
    }

    public function sendCommand(Device $device, DeviceCommandDTO $command): CommandAckDTO
    {
        if (empty($this->baseUrl)) {
            // Keep command queued so ESP32 can dequeue it on next telemetry poll
            return new CommandAckDTO(
                commandId: $command->commandId,
                deviceId: $device->id,
                status: 'queued',
                message: 'Perintah masuk antrean untuk diambil perangkat ESP32 pada polling berikutnya.',
                executedAt: now()->toIso8601String()
            );
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withToken($this->token)
                ->post("{$this->baseUrl}/api/v1/devices/{$device->device_code}/commands", $command->toArray());

            if ($response->successful()) {
                $data = $response->json();
                return new CommandAckDTO(
                    commandId: $data['command_id'] ?? $command->commandId,
                    deviceId: $device->id,
                    status: $data['status'] ?? 'executed',
                    message: $data['message'] ?? 'Perintah berhasil dikirim ke perangkat IoT.',
                    executedAt: $data['executed_at'] ?? now()->toIso8601String(),
                    payload: $data
                );
            }

            return new CommandAckDTO(
                commandId: $command->commandId,
                deviceId: $device->id,
                status: 'failed',
                message: 'Gateway IoT merespons dengan kesalahan status ' . $response->status(),
                executedAt: now()->toIso8601String()
            );
        } catch (\Throwable $e) {
            Log::error("HttpIoTProvider sendCommand error: " . $e->getMessage());
            return new CommandAckDTO(
                commandId: $command->commandId,
                deviceId: $device->id,
                status: 'failed',
                message: 'Koneksi ke gateway IoT gagal: ' . $e->getMessage(),
                executedAt: now()->toIso8601String()
            );
        }
    }

    public function processTelemetry(Device $device, array $telemetryData): TelemetryReadingDTO
    {
        $temperature = (float) ($telemetryData['temperature'] ?? 0.0);
        $weight = (float) ($telemetryData['weight'] ?? 0.0);
        $motorState = (bool) ($telemetryData['motor_state'] ?? false);
        $heaterState = (bool) ($telemetryData['heater_state'] ?? false);
        $timerRemaining = (int) ($telemetryData['timer_remaining_sec'] ?? 0);
        $sensorStatus = $telemetryData['sensor_status'] ?? [];

        $status = DeviceStatus::IDLE;
        $systemState = is_array($sensorStatus) ? ($sensorStatus['system_state'] ?? null) : null;

        if ($motorState || $heaterState || in_array($systemState, ['Mulai Proses', 'Proses Berjalan', 'Dijeda'], true)) {
            $status = DeviceStatus::RUNNING;
        }

        $config = $device->configuration;
        $maxLimit = $config ? (float) $config->max_temp_limit : 65.0;
        $cutoffLimit = $config ? (float) $config->critical_temp_cutoff : 70.0;

        if ($temperature >= $cutoffLimit) {
            $status = DeviceStatus::CRITICAL;
        } elseif ($temperature >= $maxLimit) {
            $status = DeviceStatus::WARNING;
        }

        $health = DeviceHealthStatus::HEALTHY;
        $thermocoupleFault = is_array($sensorStatus) && ($sensorStatus['thermocouple'] ?? 'OK') === 'FAULT';
        $rtcFault = is_array($sensorStatus) && ($sensorStatus['rtc'] ?? 'OK') === 'FAULT';

        if ($temperature < -50 || $temperature > 150 || $weight < 0 || $thermocoupleFault || $rtcFault) {
            $health = DeviceHealthStatus::SENSOR_FAULT;
        }

        $device->update([
            'current_status' => $status,
            'health_status' => $health,
            'current_temperature' => $temperature,
            'current_weight' => $weight,
            'last_heartbeat_at' => now(),
        ]);

        // Sinkronkan OperationSession jika proses dimulai/diakhiri langsung dari layar sentuh ESP32
        $activeSession = OperationSession::where('device_id', $device->id)
            ->where('status', 'running')
            ->latest('started_at')
            ->first();

        if (in_array($systemState, ['Mulai Proses', 'Proses Berjalan'], true) && ! $activeSession) {
            $operatorId = User::where('neighborhood_id', $device->neighborhood_id)->value('id')
                ?? $config?->updated_by
                ?? User::value('id');

            if ($operatorId) {
                $targetMinutes = $timerRemaining > 0
                    ? (int) ceil($timerRemaining / 60)
                    : ($config ? (int) $config->default_timer_minutes : 60);

                $activeSession = OperationSession::create([
                    'session_uuid' => Str::uuid(),
                    'device_id' => $device->id,
                    'operator_id' => $operatorId,
                    'initial_weight' => $weight,
                    'target_duration_minutes' => $targetMinutes,
                    'started_at' => now(),
                    'status' => 'running',
                ]);
            }
        } elseif (in_array($systemState, ['Selesai', 'Dibatalkan'], true) && $activeSession) {
            $finalWeight = $weight;
            $reductionKg = max(0, $activeSession->initial_weight - $finalWeight);
            $reductionPct = $activeSession->initial_weight > 0
                ? round(($reductionKg / $activeSession->initial_weight) * 100, 2)
                : 0;
            $durationMin = (int) now()->diffInMinutes($activeSession->started_at);

            $activeSession->update([
                'ended_at' => now(),
                'final_weight' => $finalWeight,
                'weight_reduction_kg' => $reductionKg,
                'reduction_percentage' => $reductionPct,
                'actual_duration_minutes' => $durationMin,
                'status' => $systemState === 'Dibatalkan' ? 'stopped_by_user' : 'completed_normally',
                'failure_reason' => $systemState === 'Dibatalkan'
                    ? 'Proses dibatalkan dari panel perangkat ESP32.'
                    : null,
            ]);
        }

        SensorReading::create([
            'device_id' => $device->id,
            'operation_session_id' => $activeSession?->id,
            'temperature' => $temperature,
            'weight' => $weight,
            'motor_running' => $motorState,
            'heater_running' => $heaterState,
            'timer_remaining_sec' => $timerRemaining,
            'sensor_status' => $sensorStatus,
            'recorded_at' => now(),
        ]);

        return new TelemetryReadingDTO(
            deviceId: $device->id,
            deviceCode: $device->device_code,
            status: $status->value,
            temperature: $temperature,
            weight: $weight,
            connectionStatus: 'online',
            timerRemainingSec: $timerRemaining,
            minTemperature: $config ? (float) $config->min_temp_limit : 20.0,
            maxTemperature: $maxLimit,
            lastUpdated: now()->toIso8601String(),
            isSimulated: false,
            rawPayload: $telemetryData
        );
    }
}
