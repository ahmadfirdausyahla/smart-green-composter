<?php

namespace Tests\Feature;

use App\Enums\DeviceHealthStatus;
use App\Enums\DeviceStatus;
use App\Enums\UserRole;
use App\Models\City;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\DeviceConfiguration;
use App\Models\Neighborhood;
use App\Models\OperationSession;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IoTTelemetrySyncTest extends TestCase
{
    use RefreshDatabase;

    private function createDeviceWithAdmin(): array
    {
        $province = Province::create(['code' => '32', 'name' => 'Jawa Barat']);
        $city = City::create(['province_id' => $province->id, 'code' => '3271', 'name' => 'Kota Bogor', 'type' => 'kota']);
        $district = \App\Models\District::create(['city_id' => $city->id, 'code' => '327101', 'name' => 'Bogor Tengah']);
        $village = \App\Models\Village::create(['district_id' => $district->id, 'code' => '3271011', 'name' => 'Babakan']);
        $neighborhood = Neighborhood::create(['village_id' => $village->id, 'rt_number' => '03', 'rw_number' => '05']);

        $admin = User::create([
            'name' => 'Master Admin',
            'email' => 'master@test.local',
            'password' => bcrypt('password'),
            'role' => UserRole::MASTER_ADMIN,
            'status' => 'active',
        ]);

        $device = Device::create([
            'serial_number' => 'SN-2026-BGR-001',
            'device_code' => 'SGC-BGR-001',
            'model_name' => 'Smart Green Composter v1 Pro',
            'api_key' => 'k5A9jdPJ3POHWKtkO6fNTxAgYoPQpUk7',
            'city_id' => $city->id,
            'neighborhood_id' => $neighborhood->id,
            'current_status' => DeviceStatus::IDLE,
            'health_status' => DeviceHealthStatus::HEALTHY,
            'current_temperature' => 28.0,
            'current_weight' => 0.0,
        ]);

        DeviceConfiguration::create([
            'device_id' => $device->id,
            'min_temp_limit' => 25.0,
            'max_temp_limit' => 65.0,
            'critical_temp_cutoff' => 70.0,
            'default_timer_minutes' => 60,
            'auto_shutdown_enabled' => true,
            'updated_by' => $admin->id,
        ]);

        return [$admin, $device];
    }

    public function test_esp32_telemetry_ingests_grams_as_kg_and_syncs_monitoring_and_session(): void
    {
        config(['services.iot.driver' => 'http', 'services.iot.base_url' => '']);
        [$admin, $device] = $this->createDeviceWithAdmin();

        $payload = [
            'temperature' => 48.5,
            'weight' => 2250, // testing.ino sends weightFilteredGrams in grams
            'motor_state' => true,
            'heater_state' => true,
            'timer_remaining_sec' => 3540,
            'sensor_status' => [
                'thermocouple' => 'OK',
                'load_cell' => 'OK',
                'relay' => 'OK',
                'rtc' => 'OK',
                'system_state' => 'Proses Berjalan',
            ],
        ];

        $response = $this->withHeaders(['X-Device-Key' => 'k5A9jdPJ3POHWKtkO6fNTxAgYoPQpUk7'])
            ->postJson('/api/v1/devices/telemetry', $payload);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('device_code', 'SGC-BGR-001');

        $device->refresh();
        $this->assertEquals(2.25, (float) $device->current_weight);
        $this->assertEquals(48.5, (float) $device->current_temperature);
        $this->assertEquals(DeviceStatus::RUNNING, $device->current_status);
        $this->assertEquals(DeviceHealthStatus::HEALTHY, $device->health_status);

        // OperationSession should be auto-created from ESP32 physical start
        $session = OperationSession::where('device_id', $device->id)->where('status', 'running')->first();
        $this->assertNotNull($session);
        $this->assertEquals(2.25, (float) $session->initial_weight);

        // Monitoring telemetry endpoint should expose live ESP32 data
        $monResponse = $this->actingAs($admin)
            ->getJson(route('admin.monitoring.telemetry', $device->id));

        $monResponse->assertOk()
            ->assertJsonPath('weight', '2.25')
            ->assertJsonPath('temperature', '48.5')
            ->assertJsonPath('motor_running', true)
            ->assertJsonPath('heater_running', true)
            ->assertJsonPath('timer_remaining_sec', 3540)
            ->assertJsonPath('connection_status', 'online')
            ->assertJsonPath('is_simulated', false)
            ->assertJsonPath('system_state', 'Proses Berjalan');
    }

    public function test_esp32_sensor_fault_marks_device_sensor_fault_and_completion_closes_session(): void
    {
        config(['services.iot.driver' => 'http', 'services.iot.base_url' => '']);
        [, $device] = $this->createDeviceWithAdmin();

        // Start session
        $this->withHeaders(['X-Device-Key' => 'k5A9jdPJ3POHWKtkO6fNTxAgYoPQpUk7'])
            ->postJson('/api/v1/devices/telemetry', [
                'temperature' => 45.0,
                'weight' => 3000,
                'motor_state' => true,
                'heater_state' => true,
                'timer_remaining_sec' => 1800,
                'sensor_status' => [
                    'thermocouple' => 'OK',
                    'load_cell' => 'OK',
                    'relay' => 'OK',
                    'rtc' => 'OK',
                    'system_state' => 'Mulai Proses',
                ],
            ])->assertOk();

        // Complete with thermocouple fault
        $this->withHeaders(['X-Device-Key' => 'k5A9jdPJ3POHWKtkO6fNTxAgYoPQpUk7'])
            ->postJson('/api/v1/devices/telemetry', [
                'temperature' => 0.0,
                'weight' => 1200,
                'motor_state' => false,
                'heater_state' => false,
                'timer_remaining_sec' => 0,
                'sensor_status' => [
                    'thermocouple' => 'FAULT',
                    'load_cell' => 'OK',
                    'relay' => 'OK',
                    'rtc' => 'OK',
                    'system_state' => 'Selesai',
                ],
            ])->assertOk();

        $device->refresh();
        $this->assertEquals(DeviceHealthStatus::SENSOR_FAULT, $device->health_status);
        $this->assertEquals(1.20, (float) $device->current_weight);

        $session = OperationSession::where('device_id', $device->id)->first();
        $this->assertEquals('completed_normally', $session->status);
        $this->assertEquals(3.00, (float) $session->initial_weight);
        $this->assertEquals(1.20, (float) $session->final_weight);
        $this->assertEquals(1.80, (float) $session->weight_reduction_kg);
        $this->assertEquals(60.0, (float) $session->reduction_percentage);
    }

    public function test_esp32_command_ack_updates_device_configuration(): void
    {
        config(['services.iot.driver' => 'http', 'services.iot.base_url' => '']);
        [$admin, $device] = $this->createDeviceWithAdmin();

        $tempCmd = DeviceCommand::create([
            'device_id' => $device->id,
            'command_type' => 'SET_TEMP_LIMIT',
            'parameters' => ['min_temp' => 30.0, 'max_temp' => 62.0],
            'issued_by' => $admin->id,
            'status' => 'sent',
        ]);

        $timerCmd = DeviceCommand::create([
            'device_id' => $device->id,
            'command_type' => 'SET_TIMER',
            'parameters' => ['timer_minutes' => 180],
            'issued_by' => $admin->id,
            'status' => 'sent',
        ]);

        $this->withHeaders(['X-Device-Key' => 'k5A9jdPJ3POHWKtkO6fNTxAgYoPQpUk7'])
            ->postJson('/api/v1/devices/commands/ack', [
                'command_id' => $tempCmd->id,
                'status' => 'executed',
                'details' => 'Batas suhu komposter berhasil diperbarui',
            ])->assertOk();

        $this->withHeaders(['X-Device-Key' => 'k5A9jdPJ3POHWKtkO6fNTxAgYoPQpUk7'])
            ->postJson('/api/v1/devices/commands/ack', [
                'command_id' => $timerCmd->id,
                'status' => 'executed',
                'details' => 'Timer durasi berhasil diperbarui',
            ])->assertOk();

        $device->configuration->refresh();
        $this->assertEquals(30.0, (float) $device->configuration->min_temp_limit);
        $this->assertEquals(62.0, (float) $device->configuration->max_temp_limit);
        $this->assertEquals(180, (int) $device->configuration->default_timer_minutes);
    }
}
