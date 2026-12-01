<x-admin-layout title="Pengguna & Wilayah" headerTitle="Manajemen Pengguna & Wilayah" headerSubtitle="Kelola daftar kota, RT/RW, dan operator lapangan">

    <!-- 1. SUMMARY CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        @if ($user->isMasterAdmin())
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Kota Terdaftar</span>
                <div class="text-3xl font-extrabold text-slate-900 font-mono-numeric mt-2">{{ $cities->count() }}</div>
            </div>
        @endif

        @if ($user->isMasterAdmin() || $user->isAdminKota())
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Wilayah RT/RW</span>
                <div class="text-3xl font-extrabold text-slate-900 font-mono-numeric mt-2">{{ $neighborhoods->count() }}</div>
            </div>
        @endif

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Operator Lapangan</span>
            <div class="text-3xl font-extrabold text-emerald-700 font-mono-numeric mt-2">{{ $operatorUsers->count() }}</div>
        </div>
    </div>

    <!-- 2. CREATE FORMS (Role-Scoped) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        @if ($user->isMasterAdmin())
            <!-- Tambah Admin Kota -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900 mb-3">Tambah Admin Kota</h3>
                <form method="POST" action="{{ route('admin.users.store-admin-kota') }}" class="space-y-3 text-xs">
                    @csrf
                    <select name="city_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <option value="">-- Pilih Kota --</option>
                        @foreach ($cities as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="name" placeholder="Nama Lengkap" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <input type="email" name="email" placeholder="Email" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <input type="text" name="phone_number" placeholder="No. HP/WA" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <input type="password" name="password" placeholder="Kata Sandi (min 6)" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition">
                        Simpan Admin Kota
                    </button>
                </form>
            </div>
        @endif

        @if ($user->isMasterAdmin() || $user->isAdminKota())
            <!-- Tambah RT/RW & Admin RT/RW -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900 mb-3">Tambah RT/RW & Admin RT/RW</h3>
                <form method="POST" action="{{ route('admin.users.store-rtrw') }}" class="space-y-3 text-xs">
                    @csrf
                    <select name="village_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <option value="">-- Pilih Kelurahan --</option>
                        @foreach ($villages as $v)
                            <option value="{{ $v->id }}">{{ $v->name }} ({{ $v->district->city->name ?? '' }})</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="rt_number" placeholder="No. RT (01)" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <input type="text" name="rw_number" placeholder="No. RW (02)" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <input type="text" name="neighborhood_name" placeholder="Nama Lingkungan (opsional)" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <input type="text" name="name" placeholder="Nama Admin RT/RW" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <input type="email" name="email" placeholder="Email Admin RT/RW" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <input type="text" name="phone_number" placeholder="No. HP/WA" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <input type="password" name="password" placeholder="Kata Sandi (min 6)" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition">
                        Simpan RT/RW & Admin
                    </button>
                </form>
            </div>
        @endif

        <!-- Tambah Operator Lapangan (Semua Admin: Master, Kota, RT/RW) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Tambah Operator Lapangan</h3>
            <form method="POST" action="{{ route('admin.users.store-operator') }}" class="space-y-3 text-xs">
                @csrf
                @if (! $user->isAdminRtRw())
                    <select name="neighborhood_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <option value="">-- Pilih RT/RW Penugasan --</option>
                        @foreach ($neighborhoods as $n)
                            <option value="{{ $n->id }}">{{ $n->full_label }}</option>
                        @endforeach
                    </select>
                @else
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700">
                        Wilayah: {{ $user->neighborhood->full_label ?? 'RT/RW Anda' }}
                    </div>
                @endif
                <input type="text" name="name" placeholder="Nama Operator Lapangan" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <input type="email" name="email" placeholder="Email Operator" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <input type="text" name="phone_number" placeholder="No. HP/WA" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <input type="password" name="password" placeholder="Kata Sandi (min 6)" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold transition">
                    Simpan Operator Lapangan
                </button>
            </form>
        </div>
    </div>

    <!-- 3. TABLES LIST -->
    <div class="space-y-6">
        @if ($user->isMasterAdmin())
            <!-- Daftar Kota & Admin Kota -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs" x-data="{ editUserId: null }">
                <h3 class="text-sm font-bold text-slate-900 mb-4">Daftar Kota & Admin Kota</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200/80 text-slate-500 uppercase tracking-wider text-[10px]">
                                <th class="pb-3 font-semibold">Nama & Email</th>
                                <th class="pb-3 font-semibold">Kota Wilayah</th>
                                <th class="pb-3 font-semibold">Status</th>
                                <th class="pb-3 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($adminKotaUsers as $ak)
                                <tr>
                                    <td class="py-3">
                                        <div x-show="editUserId !== {{ $ak->id }}">
                                            <div class="font-bold text-slate-900">{{ $ak->name }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $ak->email }} &bull; {{ $ak->phone_number ?? '-' }}</div>
                                        </div>
                                        <form x-show="editUserId === {{ $ak->id }}" method="POST" action="{{ route('admin.users.update', $ak->id) }}" class="flex flex-wrap items-center gap-1.5">
                                            @csrf @method('PUT')
                                            <input type="text" name="name" value="{{ $ak->name }}" required class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                            <input type="email" name="email" value="{{ $ak->email }}" required class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                            <select name="status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                <option value="active" {{ $ak->status === 'active' ? 'selected' : '' }}>Active</option>
                                                <option value="suspended" {{ $ak->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                                            </select>
                                            <button type="submit" class="px-2 py-1 rounded bg-emerald-600 text-white text-[10px] font-semibold">Simpan</button>
                                            <button type="button" @click="editUserId = null" class="px-2 py-1 rounded bg-slate-200 text-slate-700 text-[10px]">Batal</button>
                                        </form>
                                    </td>
                                    <td class="py-3 text-slate-700 font-medium">{{ $ak->city->name ?? '-' }}</td>
                                    <td class="py-3">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $ak->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                            {{ strtoupper($ak->status) }}
                                        </span>
                                    </td>
                                    <td class="py-3 text-right">
                                        <div class="inline-flex gap-1.5">
                                            <button type="button" @click="editUserId = {{ $ak->id }}" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-semibold">Edit</button>
                                            <form method="POST" action="{{ route('admin.users.destroy', $ak->id) }}" onsubmit="return confirm('Hapus Admin Kota {{ $ak->name }}?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] font-semibold">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-slate-400">Belum ada Admin Kota terdaftar.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if ($user->isMasterAdmin() || $user->isAdminKota())
            <!-- Daftar RT/RW & Admin RT/RW -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs" x-data="{ editUserId: null }">
                <h3 class="text-sm font-bold text-slate-900 mb-4">Daftar RT/RW & Admin RT/RW</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200/80 text-slate-500 uppercase tracking-wider text-[10px]">
                                <th class="pb-3 font-semibold">Nama & Email</th>
                                <th class="pb-3 font-semibold">Wilayah RT/RW</th>
                                <th class="pb-3 font-semibold">Status</th>
                                <th class="pb-3 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($adminRtRwUsers as $ar)
                                <tr>
                                    <td class="py-3">
                                        <div x-show="editUserId !== {{ $ar->id }}">
                                            <div class="font-bold text-slate-900">{{ $ar->name }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $ar->email }} &bull; {{ $ar->phone_number ?? '-' }}</div>
                                        </div>
                                        <form x-show="editUserId === {{ $ar->id }}" method="POST" action="{{ route('admin.users.update', $ar->id) }}" class="flex flex-wrap items-center gap-1.5">
                                            @csrf @method('PUT')
                                            <input type="text" name="name" value="{{ $ar->name }}" required class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                            <input type="email" name="email" value="{{ $ar->email }}" required class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                            <select name="status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                <option value="active" {{ $ar->status === 'active' ? 'selected' : '' }}>Active</option>
                                                <option value="suspended" {{ $ar->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                                            </select>
                                            <button type="submit" class="px-2 py-1 rounded bg-emerald-600 text-white text-[10px] font-semibold">Simpan</button>
                                            <button type="button" @click="editUserId = null" class="px-2 py-1 rounded bg-slate-200 text-slate-700 text-[10px]">Batal</button>
                                        </form>
                                    </td>
                                    <td class="py-3 text-slate-700">
                                        RT {{ $ar->neighborhood->rt_number ?? '-' }} / RW {{ $ar->neighborhood->rw_number ?? '-' }}
                                        <div class="text-[10px] text-slate-500">{{ $ar->neighborhood->village->name ?? '' }}, {{ $ar->city->name ?? '' }}</div>
                                    </td>
                                    <td class="py-3">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $ar->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                            {{ strtoupper($ar->status) }}
                                        </span>
                                    </td>
                                    <td class="py-3 text-right">
                                        <div class="inline-flex gap-1.5">
                                            <button type="button" @click="editUserId = {{ $ar->id }}" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-semibold">Edit</button>
                                            <form method="POST" action="{{ route('admin.users.destroy', $ar->id) }}" onsubmit="return confirm('Hapus Admin RT/RW {{ $ar->name }}?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] font-semibold">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-slate-400">Belum ada Admin RT/RW terdaftar.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- Daftar Operator Lapangan -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs" x-data="{ editUserId: null }">
            <h3 class="text-sm font-bold text-slate-900 mb-4">Daftar Operator Lapangan</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 text-slate-500 uppercase tracking-wider text-[10px]">
                            <th class="pb-3 font-semibold">Nama & Email</th>
                            <th class="pb-3 font-semibold">Penugasan RT/RW</th>
                            <th class="pb-3 font-semibold">Status</th>
                            <th class="pb-3 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($operatorUsers as $op)
                            <tr>
                                <td class="py-3">
                                    <div x-show="editUserId !== {{ $op->id }}">
                                        <div class="font-bold text-slate-900">{{ $op->name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $op->email }} &bull; {{ $op->phone_number ?? '-' }}</div>
                                    </div>
                                    <form x-show="editUserId === {{ $op->id }}" method="POST" action="{{ route('admin.users.update', $op->id) }}" class="flex flex-wrap items-center gap-1.5">
                                        @csrf @method('PUT')
                                        <input type="text" name="name" value="{{ $op->name }}" required class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                        <input type="email" name="email" value="{{ $op->email }}" required class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                        <select name="status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                            <option value="active" {{ $op->status === 'active' ? 'selected' : '' }}>Active</option>
                                            <option value="suspended" {{ $op->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                                        </select>
                                        <button type="submit" class="px-2 py-1 rounded bg-emerald-600 text-white text-[10px] font-semibold">Simpan</button>
                                        <button type="button" @click="editUserId = null" class="px-2 py-1 rounded bg-slate-200 text-slate-700 text-[10px]">Batal</button>
                                    </form>
                                </td>
                                <td class="py-3 text-slate-700">
                                    RT {{ $op->neighborhood->rt_number ?? '-' }} / RW {{ $op->neighborhood->rw_number ?? '-' }}
                                    <div class="text-[10px] text-slate-500">{{ $op->neighborhood->village->name ?? '' }}, {{ $op->city->name ?? '' }}</div>
                                </td>
                                <td class="py-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $op->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                        {{ strtoupper($op->status) }}
                                    </span>
                                </td>
                                <td class="py-3 text-right">
                                    <div class="inline-flex gap-1.5">
                                        <button type="button" @click="editUserId = {{ $op->id }}" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-semibold">Edit</button>
                                        <form method="POST" action="{{ route('admin.users.destroy', $op->id) }}" onsubmit="return confirm('Hapus Operator {{ $op->name }}?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] font-semibold">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-400">Belum ada Operator Lapangan terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</x-admin-layout>
