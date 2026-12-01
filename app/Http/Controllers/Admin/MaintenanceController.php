<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeviceHealthStatus;
use App\Enums\DeviceStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\MaintenanceReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // 1. Devices under jurisdiction
        $devicesQuery = Device::query()->with(['city', 'neighborhood.village']);
        if ($user->isAdminKota()) {
            $devicesQuery->where('city_id', $user->city_id);
        } elseif ($user->isAdminRtRw() || $user->isAdminLapangan()) {
            $devicesQuery->where('neighborhood_id', $user->neighborhood_id);
        }
        $devices = $devicesQuery->get();

        // 2. Reports
        $deviceIds = $devices->pluck('id');
        $reports = MaintenanceReport::with(['device.neighborhood', 'reporter', 'resolver'])
            ->whereIn('device_id', $deviceIds)
            ->latest()
            ->paginate(12);

        return view('admin.maintenance.index', compact('user', 'devices', 'reports'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'device_id' => ['required', 'exists:devices,id'],
            'category' => ['required', 'in:sensor_fault,motor_dead,temperature_abnormal,scale_inaccurate,connectivity_lost,mechanical,other'],
            'priority' => ['required', 'in:low,medium,high,critical'],
            'description' => ['required', 'string', 'min:10', 'max:1500'],
        ]);

        $device = Device::findOrFail($validated['device_id']);

        // Check regional boundary
        if ($user->isAdminKota() && (int) $device->city_id !== (int) $user->city_id) {
            abort(403);
        }
        if ($user->isAdminLapangan() || $user->isAdminRtRw()) {
            if ((int) $device->neighborhood_id !== (int) $user->neighborhood_id) {
                abort(403);
            }
        }

        $ticket = MaintenanceReport::create([
            'ticket_number' => MaintenanceReport::generateTicketNumber(),
            'device_id' => $device->id,
            'reporter_id' => $user->id,
            'category' => $validated['category'],
            'priority' => $validated['priority'],
            'description' => $validated['description'],
            'status' => 'open',
        ]);

        // Otomatis ubah status alat menjadi Rusak / Tidak Dapat Digunakan
        $healthStatus = in_array($validated['category'], ['sensor_fault', 'scale_inaccurate', 'temperature_abnormal'])
            ? DeviceHealthStatus::SENSOR_FAULT
            : DeviceHealthStatus::MECHANICAL_FAULT;

        $device->update([
            'current_status' => DeviceStatus::CRITICAL,
            'health_status' => $healthStatus,
        ]);

        AuditLog::record(
            action: 'MAINTENANCE_TICKET_CREATED',
            description: "Tiket kerusakan {$ticket->ticket_number} untuk {$device->device_code} dibuat oleh {$user->name}. Status alat otomatis diubah menjadi Rusak.",
            entityType: 'MaintenanceReport',
            entityId: $ticket->id
        );

        return back()->with('success', "Laporan kerusakan {$ticket->ticket_number} berhasil didaftarkan. Status alat {$device->device_code} otomatis diubah menjadi Rusak.");
    }

    public function updateStatus(Request $request, MaintenanceReport $report): RedirectResponse
    {
        $user = $request->user();

        // Hanya Admin RT/RW, Admin Kota, atau Master Admin yang dapat memperbarui status laporan
        if ($user->isAdminLapangan()) {
            abort(403, 'Hanya Admin RT/RW atau Admin Kota yang dapat memperbarui status laporan.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:open,under_review,in_progress,resolved,closed'],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $report->status = $validated['status'];
        $report->resolution_notes = $validated['resolution_notes'] ?? $report->resolution_notes;

        if (in_array($validated['status'], ['resolved', 'closed'])) {
            $report->resolved_by = $user->id;
            $report->resolved_at = now();
        }

        $report->save();

        // Jika laporan sudah selesai/diperbaiki dan tidak ada tiket aktif lain, kembalikan status alat ke Siap Pakai (IDLE & HEALTHY)
        $device = $report->device;
        if ($device && in_array($validated['status'], ['resolved', 'closed'])) {
            $hasOtherActiveReports = MaintenanceReport::where('device_id', $device->id)
                ->where('id', '!=', $report->id)
                ->whereIn('status', ['open', 'under_review', 'in_progress'])
                ->exists();

            if (! $hasOtherActiveReports) {
                $device->update([
                    'current_status' => DeviceStatus::IDLE,
                    'health_status' => DeviceHealthStatus::HEALTHY,
                ]);
            }
        }

        AuditLog::record(
            action: 'MAINTENANCE_TICKET_UPDATED',
            description: "Status tiket {$report->ticket_number} diubah menjadi {$validated['status']} oleh {$user->name}.",
            entityType: 'MaintenanceReport',
            entityId: $report->id
        );

        return back()->with('success', "Status laporan {$report->ticket_number} berhasil diperbarui.");
    }
}
