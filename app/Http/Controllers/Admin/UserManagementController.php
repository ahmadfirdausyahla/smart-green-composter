<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\City;
use App\Models\District;
use App\Models\Neighborhood;
use App\Models\Province;
use App\Models\User;
use App\Models\Village;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Daftar Kota (khusus Master Admin)
        $cities = $user->isMasterAdmin()
            ? City::with('province')->withCount(['devices', 'districts'])->get()
            : collect();

        // Daftar RT/RW (Master Admin: semua, Admin Kota: kota sendiri)
        $neighborhoodsQuery = Neighborhood::with(['village.district.city'])->withCount('devices');
        if ($user->isAdminKota()) {
            $neighborhoodsQuery->whereHas('village.district', fn ($q) => $q->where('city_id', $user->city_id));
        } elseif ($user->isAdminRtRw()) {
            $neighborhoodsQuery->where('id', $user->neighborhood_id);
        }
        $neighborhoods = $neighborhoodsQuery->get();

        // Daftar Kelurahan (untuk form tambah RT/RW)
        $villagesQuery = Village::with('district.city');
        if ($user->isAdminKota()) {
            $villagesQuery->whereHas('district', fn ($q) => $q->where('city_id', $user->city_id));
        }
        $villages = ($user->isMasterAdmin() || $user->isAdminKota()) ? $villagesQuery->get() : collect();

        // Daftar Akun Pengguna sesuai cakupan peran
        $adminKotaUsers = $user->isMasterAdmin()
            ? User::with('city')->where('role', UserRole::ADMIN_KOTA)->latest()->get()
            : collect();

        $adminRtRwQuery = User::with(['city', 'neighborhood.village'])->where('role', UserRole::ADMIN_RTRW);
        if ($user->isAdminKota()) {
            $adminRtRwQuery->where('city_id', $user->city_id);
        } elseif ($user->isAdminRtRw()) {
            $adminRtRwQuery->where('id', $user->id);
        }
        $adminRtRwUsers = ($user->isMasterAdmin() || $user->isAdminKota()) ? $adminRtRwQuery->latest()->get() : collect();

        $operatorQuery = User::with(['city', 'neighborhood.village'])->where('role', UserRole::ADMIN_LAPANGAN);
        if ($user->isAdminKota()) {
            $operatorQuery->where('city_id', $user->city_id);
        } elseif ($user->isAdminRtRw()) {
            $operatorQuery->where('neighborhood_id', $user->neighborhood_id);
        }
        $operatorUsers = $operatorQuery->latest()->get();

        $provinces = $user->isMasterAdmin() ? Province::all() : collect();

        return view('admin.users.index', compact(
            'user',
            'provinces',
            'cities',
            'neighborhoods',
            'villages',
            'adminKotaUsers',
            'adminRtRwUsers',
            'operatorUsers'
        ));
    }

    /**
     * Master Admin: Tambah Admin Kota baru.
     */
    public function storeAdminKota(Request $request): RedirectResponse
    {
        if (! $request->user()->isMasterAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'max:20'],
            'city_id' => ['required', 'exists:cities,id'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $adminKota = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'],
            'city_id' => $validated['city_id'],
            'role' => UserRole::ADMIN_KOTA,
            'status' => 'active',
            'password' => Hash::make($validated['password']),
        ]);

        AuditLog::record(
            action: 'ADMIN_KOTA_CREATED',
            description: "Master Admin {$request->user()->name} menambahkan Admin Kota {$adminKota->name}.",
            entityType: 'User',
            entityId: $adminKota->id
        );

        return back()->with('success', "Akun Admin Kota {$adminKota->name} berhasil dibuat.");
    }

    /**
     * Master Admin / Admin Kota: Tambah RT/RW beserta akun Admin RT/RW.
     */
    public function storeRtRw(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isMasterAdmin() && ! $user->isAdminKota()) {
            abort(403);
        }

        $validated = $request->validate([
            'village_id' => ['required', 'exists:villages,id'],
            'rt_number' => ['required', 'string', 'max:10'],
            'rw_number' => ['required', 'string', 'max:10'],
            'neighborhood_name' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $village = Village::with('district.city')->findOrFail($validated['village_id']);
        $cityId = $village->district->city_id;

        if ($user->isAdminKota() && (int) $cityId !== (int) $user->city_id) {
            abort(403, 'Anda hanya dapat menambahkan RT/RW di wilayah kota Anda.');
        }

        DB::transaction(function () use ($validated, $village, $cityId, $user) {
            $neighborhood = Neighborhood::firstOrCreate(
                [
                    'village_id' => $village->id,
                    'rt_number' => str_pad($validated['rt_number'], 2, '0', STR_PAD_LEFT),
                    'rw_number' => str_pad($validated['rw_number'], 2, '0', STR_PAD_LEFT),
                ],
                [
                    'name' => $validated['neighborhood_name'] ?: "RT {$validated['rt_number']} / RW {$validated['rw_number']} {$village->name}",
                    'latitude' => $village->district->city->latitude ?? -6.597147,
                    'longitude' => $village->district->city->longitude ?? 106.806039,
                ]
            );

            $rtAdmin = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone_number' => $validated['phone_number'],
                'city_id' => $cityId,
                'neighborhood_id' => $neighborhood->id,
                'role' => UserRole::ADMIN_RTRW,
                'status' => 'active',
                'password' => Hash::make($validated['password']),
            ]);

            AuditLog::record(
                action: 'ADMIN_RTRW_CREATED',
                description: "{$user->name} menambahkan Admin RT/RW {$rtAdmin->name} untuk RT {$neighborhood->rt_number}/RW {$neighborhood->rw_number}.",
                entityType: 'User',
                entityId: $rtAdmin->id
            );
        });

        return back()->with('success', "Data RT/RW dan akun Admin RT/RW {$validated['name']} berhasil dibuat.");
    }

    /**
     * Master Admin / Admin Kota / Admin RT/RW: Tambah Operator Lapangan.
     */
    public function storeOperator(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->isAdminLapangan()) {
            abort(403);
        }

        $validated = $request->validate([
            'neighborhood_id' => $user->isAdminRtRw() ? ['nullable'] : ['required', 'exists:neighborhoods,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $neighborhoodId = $user->isAdminRtRw() ? $user->neighborhood_id : (int) $validated['neighborhood_id'];
        $neighborhood = Neighborhood::with('village.district')->findOrFail($neighborhoodId);
        $cityId = $neighborhood->village->district->city_id;

        if ($user->isAdminKota() && (int) $cityId !== (int) $user->city_id) {
            abort(403, 'Anda hanya dapat menambahkan Operator Lapangan di wilayah kota Anda.');
        }

        $operator = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'],
            'city_id' => $cityId,
            'neighborhood_id' => $neighborhood->id,
            'role' => UserRole::ADMIN_LAPANGAN,
            'status' => 'active',
            'password' => Hash::make($validated['password']),
        ]);

        AuditLog::record(
            action: 'OPERATOR_LAPANGAN_CREATED',
            description: "{$user->name} menambahkan Operator Lapangan {$operator->name} di RT {$neighborhood->rt_number}/RW {$neighborhood->rw_number}.",
            entityType: 'User',
            entityId: $operator->id
        );

        return back()->with('success', "Akun Operator Lapangan {$operator->name} berhasil dibuat.");
    }

    /**
     * Update data akun pengguna (Nama, Email, Telepon, Status).
     */
    public function updateUser(Request $request, User $targetUser): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeTargetUser($user, $targetUser);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,' . $targetUser->id],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:active,suspended'],
        ]);

        $targetUser->update($validated);

        AuditLog::record(
            action: 'USER_ACCOUNT_UPDATED',
            description: "{$user->name} memperbarui data akun {$targetUser->name}.",
            entityType: 'User',
            entityId: $targetUser->id
        );

        return back()->with('success', "Data akun {$targetUser->name} berhasil diperbarui.");
    }

    /**
     * Hapus akun pengguna.
     */
    public function destroyUser(Request $request, User $targetUser): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeTargetUser($user, $targetUser);

        if ($targetUser->id === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $name = $targetUser->name;
        $targetUser->delete();

        AuditLog::record(
            action: 'USER_ACCOUNT_DELETED',
            description: "{$user->name} menghapus akun pengguna {$name}."
        );

        return back()->with('success', "Akun {$name} berhasil dihapus.");
    }

    private function authorizeTargetUser(User $actor, User $target): void
    {
        if ($actor->isMasterAdmin()) {
            return;
        }

        if ($actor->isAdminKota()) {
            if ((int) $target->city_id !== (int) $actor->city_id || $target->isMasterAdmin() || $target->isAdminKota()) {
                abort(403);
            }
            return;
        }

        if ($actor->isAdminRtRw()) {
            if ((int) $target->neighborhood_id !== (int) $actor->neighborhood_id || ! $target->isAdminLapangan()) {
                abort(403);
            }
            return;
        }

        abort(403);
    }
}
