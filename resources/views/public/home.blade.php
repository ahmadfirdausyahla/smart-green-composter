<x-public-layout title="Smart Green Composter — Platform Pengolahan Sampah Organik Cerdas IoT">

    <!-- HERO SECTION (White-Green Minimalist) -->
    <section class="relative pt-14 pb-20 bg-white border-b border-[#E6EBE7]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto">
                <!-- Editorial Eyebrow -->
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#16834A] mb-4">
                    Inovasi Lingkungan Berbasis IoT &amp; ESP32
                </p>

                <h1 class="text-3xl sm:text-5xl font-extrabold text-[#17251D] tracking-tight leading-[1.15]">
                    Pengolahan Sampah Organik Cerdas di Tingkat <span class="text-[#16834A]">RT &amp; RW</span>
                </h1>

                <p class="mt-5 text-sm sm:text-base text-slate-600 leading-relaxed max-w-2xl mx-auto">
                    Platform kendali dan monitoring mesin komposter otomatis terintegrasi. Menimbang berat sampah secara akurat, menjaga suhu dekomposisi optimal, dan mencatat reduksi massa nyata untuk lingkungan yang lebih bersih.
                </p>

                <!-- Action CTA -->
                <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ route('public.gis') }}"
                        class="px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm shadow-xs transition flex items-center gap-2">
                        <span>Lihat Peta Persebaran Mesin</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </a>
                    <a href="{{ route('register.rtrw') }}"
                        class="px-5 py-3 rounded-xl bg-white hover:bg-slate-50 text-slate-800 font-bold text-xs sm:text-sm border border-slate-200 shadow-xs transition">
                        Daftarkan Lingkungan RT/RW Anda
                    </a>
                </div>
            </div>

            <!-- LIVE IMPACT COUNTER STRIP -->
            <div class="mt-14 grid grid-cols-2 lg:grid-cols-4 gap-4 max-w-5xl mx-auto">
                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs text-center">
                    <div class="text-3xl font-extrabold text-slate-900 font-mono-numeric">{{ $totalDevices }}</div>
                    <div class="text-xs font-semibold text-slate-500 mt-1 uppercase tracking-wider">Unit Mesin Aktif</div>
                </div>
                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs text-center">
                    <div class="text-3xl font-extrabold text-slate-900 font-mono-numeric">{{ $totalCities }}</div>
                    <div class="text-xs font-semibold text-slate-500 mt-1 uppercase tracking-wider">Kota / Kabupaten</div>
                </div>
                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs text-center">
                    <div class="text-3xl font-extrabold text-slate-900 font-mono-numeric">{{ number_format($totalInitialWeight, 1) }}<span class="text-sm font-normal text-slate-400 ml-1">Kg</span></div>
                    <div class="text-xs font-semibold text-slate-500 mt-1 uppercase tracking-wider">Sampah Diproses</div>
                </div>
                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs text-center">
                    <div class="text-3xl font-extrabold text-emerald-700 font-mono-numeric">{{ $avgReductionPct }}<span class="text-sm font-normal text-slate-400 ml-1">%</span></div>
                    <div class="text-xs font-semibold text-slate-500 mt-1 uppercase tracking-wider">Reduksi Massa Kompos</div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. CARA KERJA SISTEM -->
    <section id="cara-kerja" class="py-16 bg-white border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <h2 class="text-xs font-bold text-emerald-700 uppercase tracking-wider mb-2">Metodologi & Alur Proses</h2>
                <h3 class="text-2xl sm:text-3xl font-bold text-slate-900">Bagaimana Smart Green Composter Bekerja?</h3>
                <p class="text-xs sm:text-sm text-slate-500 mt-2">
                    Proses terstandarisasi untuk memastikan sampah organik terurai menjadi kompos bernutrisi dengan efisiensi massa terukur.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Step 1 -->
                <div class="p-6 rounded-lg bg-white border border-[#E6EBE7] flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#E6EBE7]">
                            <span class="font-mono-numeric text-xs font-semibold tracking-wider text-[#16834A]">TAHAP 01</span>
                            <span class="text-[11px] font-medium text-[#68756D]">Input &amp; Kalibrasi</span>
                        </div>
                        <h4 class="text-base font-bold text-[#17251D] mb-2">Penimbangan Awal Sampah</h4>
                        <p class="text-xs text-[#68756D] leading-relaxed">
                            Warga mengumpulkan sampah organik dan memasukkannya ke tabung komposter. Sensor LoadCell HX711 membaca berat awal secara presisi sebelum motor menyala.
                        </p>
                    </div>
                    <div class="mt-5 pt-3 border-t border-[#E6EBE7] text-[11px] font-semibold text-[#105C38]">
                        Otomasi Data Sensor IoT
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="p-6 rounded-lg bg-white border border-[#E6EBE7] flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#E6EBE7]">
                            <span class="font-mono-numeric text-xs font-semibold tracking-wider text-[#16834A]">TAHAP 02</span>
                            <span class="text-[11px] font-medium text-[#68756D]">Proses Termofilik</span>
                        </div>
                        <h4 class="text-base font-bold text-[#17251D] mb-2">Pencacahan &amp; Pemanasan Dekomposisi</h4>
                        <p class="text-xs text-[#68756D] leading-relaxed">
                            Setelah izin operasi disetujui, mesin menjalankan timer lokal 4 jam. Motor mencacah sampah sementara elemen pemanas menjaga suhu ideal (40°C - 60°C).
                        </p>
                    </div>
                    <div class="mt-5 pt-3 border-t border-[#E6EBE7] text-[11px] font-semibold text-[#105C38]">
                        Proteksi Overheat Mandiri (Failsafe)
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="p-6 rounded-lg bg-white border border-[#E6EBE7] flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#E6EBE7]">
                            <span class="font-mono-numeric text-xs font-semibold tracking-wider text-[#16834A]">TAHAP 03</span>
                            <span class="text-[11px] font-medium text-[#68756D]">Output &amp; Analitik</span>
                        </div>
                        <h4 class="text-base font-bold text-[#17251D] mb-2">Penimbangan Akhir &amp; Reduksi Massa</h4>
                        <p class="text-xs text-[#68756D] leading-relaxed">
                            Setelah siklus selesai, berat kompos akhir ditimbang. Sistem menghitung persentase reduksi massa (rata-rata 60-70%) dan mencatatnya ke statistik wilayah.
                        </p>
                    </div>
                    <div class="mt-5 pt-3 border-t border-[#E6EBE7] text-[11px] font-semibold text-[#105C38]">
                        Hasil: Kompos Organik Siap Pakai
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. INTERACTIVE GIS MAP SECTION -->
    <section class="py-16 bg-slate-50 border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-8">
                <div>
                    <h2 class="text-xs font-bold text-emerald-700 uppercase tracking-wider mb-1">Persebaran Terintegrasi</h2>
                    <h3 class="text-2xl font-bold text-slate-900">Peta Sebaran Komposter di Indonesia</h3>
                    <p class="text-xs text-slate-500 mt-1">Transparansi lokasi unit komposter aktif di tingkat lingkungan RT/RW</p>
                </div>
                <a href="{{ route('public.gis') }}" class="mt-4 md:mt-0 text-xs font-bold text-emerald-700 hover:text-emerald-800 flex items-center gap-1.5">
                    <span>Buka Layar Penuh GIS</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </a>
            </div>

            <div class="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-xs">
                <div id="homeMap" class="w-full h-96 rounded-xl border border-slate-200/60 overflow-hidden z-10"></div>
            </div>
        </div>
    </section>

    <!-- 4. EDUKASI SAMPAH ORGANIK -->
    <section class="py-16 bg-white border-b border-[#E6EBE7]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#16834A] mb-2">Panduan Pemilahan</p>
                <h3 class="text-2xl font-bold text-[#17251D]">Jenis Sampah yang Layak Olah</h3>
                <p class="text-xs text-[#68756D] mt-1">Pastikan hanya sampah organik yang sesuai dimasukkan agar mesin beroperasi aman dan optimal</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-4xl mx-auto">
                <!-- Allowed -->
                <div class="bg-white rounded-lg border border-[#E6EBE7] border-t-2 border-t-[#16834A] p-6">
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-[#E6EBE7]">
                        <div class="flex items-center gap-2 text-[#17251D] font-bold text-sm">
                            <svg class="w-4 h-4 text-[#16834A]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Boleh Dimasukkan</span>
                        </div>
                        <span class="text-[11px] font-semibold text-[#16834A]">Organik Terurai</span>
                    </div>
                    <ul class="divide-y divide-[#E6EBE7] text-xs text-[#17251D]">
                        <li class="py-2.5 flex items-center gap-2.5"><span class="text-[#16834A] font-semibold">&check;</span><span>Sisa sayuran mentah maupun matang</span></li>
                        <li class="py-2.5 flex items-center gap-2.5"><span class="text-[#16834A] font-semibold">&check;</span><span>Kulit buah-buahan (pisang, pepaya, apel, dll)</span></li>
                        <li class="py-2.5 flex items-center gap-2.5"><span class="text-[#16834A] font-semibold">&check;</span><span>Ampas kopi dan kantong teh (tanpa tali/staples)</span></li>
                        <li class="py-2.5 flex items-center gap-2.5"><span class="text-[#16834A] font-semibold">&check;</span><span>Sisa nasi, roti, dan olahan tepung</span></li>
                        <li class="py-2.5 flex items-center gap-2.5"><span class="text-[#16834A] font-semibold">&check;</span><span>Daun kering dan cacahan ranting kecil</span></li>
                        <li class="pt-2.5 flex items-center gap-2.5"><span class="text-[#16834A] font-semibold">&check;</span><span>Cangkang telur yang dihancurkan</span></li>
                    </ul>
                </div>

                <!-- Forbidden -->
                <div class="bg-white rounded-lg border border-[#E6EBE7] border-t-2 border-t-rose-600 p-6">
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-[#E6EBE7]">
                        <div class="flex items-center gap-2 text-[#17251D] font-bold text-sm">
                            <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            <span>Dilarang Dimasukkan</span>
                        </div>
                        <span class="text-[11px] font-semibold text-rose-600">Risiko Kerusakan</span>
                    </div>
                    <ul class="divide-y divide-[#E6EBE7] text-xs text-[#17251D]">
                        <li class="py-2.5 flex items-center gap-2.5"><span class="text-rose-600 font-semibold">&times;</span><span>Tulang sapi / kambing yang besar dan keras</span></li>
                        <li class="py-2.5 flex items-center gap-2.5"><span class="text-rose-600 font-semibold">&times;</span><span>Plastik, kantong kresek, dan styrofoam</span></li>
                        <li class="py-2.5 flex items-center gap-2.5"><span class="text-rose-600 font-semibold">&times;</span><span>Logam, sendok, kawat, pecahan kaca, atau baterai</span></li>
                        <li class="py-2.5 flex items-center gap-2.5"><span class="text-rose-600 font-semibold">&times;</span><span>Minyak goreng jelantah dalam volume banyak</span></li>
                        <li class="py-2.5 flex items-center gap-2.5"><span class="text-rose-600 font-semibold">&times;</span><span>Kotoran hewan peliharaan (kucing/anjing)</span></li>
                        <li class="pt-2.5 flex items-center gap-2.5"><span class="text-rose-600 font-semibold">&times;</span><span>Puntung rokok dan abu kimia</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. CERITA & BERITA TERBARU -->
    <section class="py-16 bg-[#F7F9F7]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#16834A] mb-1.5">Cerita &amp; Kabar Lapangan</p>
                    <h3 class="text-2xl font-bold text-[#17251D]">Berita &amp; Cerita Komunitas</h3>
                    <p class="text-xs text-[#68756D] mt-1">Dokumentasi dampak nyata pengelolaan sampah organik dari lingkungan RT/RW</p>
                </div>
                <a href="{{ route('public.news') }}" class="text-xs font-semibold text-[#16834A] hover:text-[#105C38] inline-flex items-center gap-1.5">
                    <span>Semua Berita &amp; Cerita</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @forelse ($latestArticles as $article)
                    <article class="bg-white rounded-lg border border-[#E6EBE7] overflow-hidden flex flex-col hover:border-[#16834A]/50 transition">
                        @if ($article->cover_url)
                            <img src="{{ $article->cover_url }}" alt="{{ $article->title }}" class="w-full h-44 object-cover border-b border-[#E6EBE7]">
                        @else
                            <div class="h-44 bg-[#EAF5EE]/60 border-b border-[#E6EBE7] flex items-center justify-center text-[#16834A]/50">
                                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                                </svg>
                            </div>
                        @endif
                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center gap-2 text-[11px] text-[#68756D] mb-2">
                                    <span class="font-semibold text-[#16834A]">{{ $article->category }}</span>
                                    <span>&bull;</span>
                                    <span class="font-mono-numeric">{{ ($article->published_at ?? $article->created_at)->translatedFormat('d M Y') }}</span>
                                </div>
                                <h4 class="text-sm font-bold text-[#17251D] leading-snug mb-2">
                                    <a href="{{ route('public.news.show', $article->slug) }}" class="hover:text-[#16834A] transition">
                                        {{ $article->title }}
                                    </a>
                                </h4>
                                <p class="text-xs text-[#68756D] leading-relaxed line-clamp-3">
                                    {{ $article->excerpt }}
                                </p>
                            </div>
                            <div class="mt-4 pt-3 border-t border-[#E6EBE7] flex items-center justify-between text-xs">
                                <span class="text-[11px] text-[#68756D]">{{ $article->location_label ?? 'ZeroWaste Green' }}</span>
                                <a href="{{ route('public.news.show', $article->slug) }}" class="font-semibold text-[#16834A] hover:text-[#105C38]">
                                    Baca Selengkapnya &rarr;
                                </a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="md:col-span-3 bg-white rounded-lg border border-[#E6EBE7] p-8 text-center text-xs text-[#68756D]">
                        Belum ada cerita atau berita yang dipublikasikan.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- Map Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const devices = @json($devicesForMap);
            const defaultLat = devices.length > 0 ? devices[0].lat : -6.597147;
            const defaultLng = devices.length > 0 ? devices[0].lng : 106.806039;

            const map = L.map('homeMap', {
                scrollWheelZoom: false
            }).setView([defaultLat, defaultLng], 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            devices.forEach(function (d) {
                const color = d.status === 'running' ? '#2563eb' : '#059669';
                const customIcon = L.divIcon({
                    className: 'custom-pin',
                    html: `<div style="background-color: ${color}; width: 14px; height: 14px; border-radius: 50%; border: 2.5px solid #ffffff; box-shadow: 0 1px 4px rgba(0,0,0,0.3);"></div>`,
                    iconSize: [14, 14],
                    iconAnchor: [7, 7]
                });

                const marker = L.marker([d.lat, d.lng], { icon: customIcon }).addTo(map);
                marker.bindPopup(`
                    <div style="font-family: inherit; font-size: 12px;">
                        <strong style="color: #0f172a;">${d.code}</strong><br>
                        <span>Status: <strong>${d.status_label}</strong></span><br>
                        <span style="color: #64748b; font-size: 11px;">${d.location}</span>
                    </div>
                `);
            });
        });
    </script>
</x-public-layout>
