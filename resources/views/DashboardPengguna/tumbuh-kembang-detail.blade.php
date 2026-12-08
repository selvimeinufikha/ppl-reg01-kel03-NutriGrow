<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Detail Hasil Pengukuran Anak - {{ $anak['nama'] }} | NutriGrow</title>

    <link rel="icon" type="image/png" href="{{ asset('images/nutrigrow-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#fff1f2',
                            100: '#ffe4e6',
                            200: '#fecdd3',
                            300: '#fda4af',
                            400: '#fb7185',
                            500: '#f43f5e',
                            600: '#e11d48',
                            700: '#be123c',
                            800: '#9f1239',
                            900: '#881337',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-[#f8fafc] flex overflow-hidden selection:bg-brand-500 selection:text-white">

@include('components.user-sidebar', ['active' => 'tumbuh-kembang'])

    <div class="flex-1 flex flex-col h-full overflow-hidden">

        <!-- TOP HEADER BAR -->
        <header class="h-16 bg-white border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between flex-shrink-0 z-20">
            <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-50 border border-slate-200/80 text-slate-700 text-xs font-semibold">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>{{ $tanggalHariIni }}</span>
                </div>

                <div class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-rose-50/80 border border-rose-200/70 text-rose-800 text-xs font-semibold">
                    <span>Keluarga {{ $userName }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2.5 print:hidden">
                <a href="{{ route('tumbuh-kembang.index', ['anak_id' => $anak['id']]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 text-xs font-bold transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Kembali ke Riwayat</span>
                </a>
            </div>
        </header>

        <!-- MAIN CONTENT -->
        <main class="flex-1 overflow-y-auto px-4 sm:px-8 py-6 space-y-6">

            <!-- Breadcrumbs -->
            <nav class="flex items-center gap-2 text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard.pengguna') }}" class="hover:text-slate-600 transition">Dashboard</a>
                <span>&gt;</span>
                <a href="{{ route('tumbuh-kembang.index', ['anak_id' => $anak['id']]) }}" class="hover:text-slate-600 transition">Riwayat Tumbuh Kembang</a>
                <span>&gt;</span>
                <span class="text-slate-800 font-bold">Detail Hasil Pengukuran</span>
            </nav>

            @php
                $badgeClass = match($detail['status_type']) {
                    'normal'  => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'warning' => 'bg-amber-50 text-amber-800 border-amber-200',
                    'danger'  => 'bg-rose-50 text-rose-700 border-rose-200',
                    'info'    => 'bg-sky-50 text-sky-700 border-sky-200',
                    default   => 'bg-slate-50 text-slate-700 border-slate-200',
                };
                $dotClass = match($detail['status_type']) {
                    'normal'  => 'bg-emerald-500',
                    'warning' => 'bg-amber-500',
                    'danger'  => 'bg-rose-500',
                    'info'    => 'bg-sky-500',
                    default   => 'bg-slate-400',
                };
            @endphp

            <!-- 1. HERO HEADER DETAIL PENGUKURAN -->
            <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-2xs">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div class="flex items-start gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-pink-100 text-brand-600 flex items-center justify-center text-xl shrink-0">
                            👶
                        </div>
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-brand-600">Rekam Medis Antropometri Anak</span>
                            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-0.5">
                                Detail Pengukuran — {{ $anak['nama'] }}
                            </h1>
                            <p class="text-xs text-slate-500 mt-1">
                                {{ $anak['jenis_kelamin'] }} &bull; Tanggal Lahir: {{ $anak['tanggal_lahir'] }}
                                @if($anak['nik'] !== '-')
                                    &bull; NIK: {{ $anak['nik'] }}
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl border text-xs font-extrabold self-start lg:self-center {{ $badgeClass }}">
                        <span class="w-2 h-2 rounded-full {{ $dotClass }}"></span>
                        <span>Status Gizi: {{ $detail['status_badge'] }}</span>
                    </div>
                </div>

                <!-- Ringkasan Tanggal, Umur Saat Ukur, Pemeriksa, Faskes -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-5">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Tanggal Pengukuran</span>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">{{ $detail['tanggal'] }}</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-blue-50/70 border border-blue-200/70">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 block">Umur Saat Ukur</span>
                        <div class="text-sm font-extrabold text-blue-900 mt-1">{{ $detail['usia'] }}</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Tenaga Kesehatan</span>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">{{ $detail['tenaga_kesehatan'] }}</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Fasilitas Kesehatan</span>
                        <div class="text-sm font-extrabold text-slate-900 mt-1">{{ $detail['faskes'] }}</div>
                    </div>
                </div>
            </div>

            <!-- 2. HASIL PENGUKURAN ANTROPOMETRI & PEMBANDING WHO -->
            <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-2xs">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Hasil Pengukuran Antropometri</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Nilai hasil pengukuran beserta perbandingan Z-Score terhadap standar WHO 2006.</p>
                    </div>
                    <span class="hidden sm:inline-block px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200/60">
                        {{ $detail['referensi'] }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Berat Badan -->
                    <div class="p-5 rounded-2xl bg-pink-50/60 border border-pink-200/80">
                        <span class="text-xs font-bold text-pink-700 block">Berat Badan (BB)</span>
                        <div class="text-2xl font-black text-slate-900 mt-1">{{ $detail['bb'] }}</div>
                        <div class="mt-2 text-[11px] font-bold text-slate-700">Z-Score BB/U: {{ $detail['z_score_bb_u'] }}</div>
                        <div class="mt-1 text-[10px] text-slate-500">Median WHO: {{ number_format($whoRef['berat_badan']['median'], 1) }} kg</div>
                    </div>

                    <!-- Tinggi / Panjang Badan -->
                    <div class="p-5 rounded-2xl bg-sky-50/60 border border-sky-200/80">
                        <span class="text-xs font-bold text-sky-700 block">Tinggi/Panjang Badan (TB)</span>
                        <div class="text-2xl font-black text-slate-900 mt-1">{{ $detail['tb'] }}</div>
                        <div class="mt-2 text-[11px] font-bold text-slate-700">Z-Score TB/U: {{ $detail['z_score_tb_u'] }}</div>
                        <div class="mt-1 text-[10px] text-slate-500">Median WHO: {{ number_format($whoRef['tinggi_badan']['median'], 1) }} cm</div>
                    </div>

                    <!-- Lingkar Kepala -->
                    <div class="p-5 rounded-2xl bg-purple-50/60 border border-purple-200/80">
                        <span class="text-xs font-bold text-purple-700 block">Lingkar Kepala (LK)</span>
                        <div class="text-2xl font-black text-slate-900 mt-1">{{ $detail['lk'] }}</div>
                        <div class="mt-2 text-[11px] font-semibold text-purple-800">Pemantauan perkembangan lingkar kepala</div>
                    </div>

                    <!-- Lingkar Lengan Atas -->
                    <div class="p-5 rounded-2xl bg-slate-100/70 border border-slate-200">
                        <span class="text-xs font-bold text-slate-700 block">Lingkar Lengan Atas (LiLA)</span>
                        <div class="text-2xl font-black text-slate-900 mt-1">{{ $detail['lila'] }}</div>
                        <div class="mt-2 text-[11px] font-semibold text-slate-600">Indikator status gizi lingkar lengan</div>
                    </div>
                </div>
            </div>

            <!-- 3. STATUS GIZI, KPSP, IMUNISASI & CATATAN KLINIS -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Status Gizi & Rekomendasi -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-2xs space-y-4">
                    <h2 class="text-base font-extrabold text-slate-900">Evaluasi Status Gizi</h2>

                    <div class="p-4 rounded-2xl border {{ $badgeClass }}">
                        <span class="text-[10px] font-bold uppercase tracking-wider block opacity-80">Kesimpulan Status Gizi</span>
                        <div class="text-sm font-extrabold mt-1">{{ $detail['status_badge'] }}</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Indeks BB/U</span>
                            <div class="font-bold text-slate-800 mt-1">{{ $detail['status_bb_u'] }}</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Indeks TB/U</span>
                            <div class="font-bold text-slate-800 mt-1">{{ $detail['status_tb_u'] }}</div>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-200/70 text-xs">
                        <span class="text-[10px] font-bold uppercase text-emerald-800 block mb-1">Rekomendasi Tindak Lanjut</span>
                        <p class="text-slate-700 leading-relaxed">{{ $detail['rekomendasi'] }}</p>
                    </div>
                </div>

                <!-- Skrining, Imunisasi & Catatan Nakes -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-2xs space-y-4">
                    <h2 class="text-base font-extrabold text-slate-900">Catatan Klinis &amp; Layanan Tambahan</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Skrining KPSP</span>
                            <div class="font-bold text-slate-800 mt-1">{{ $detail['kpsp_status'] }}</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Imunisasi</span>
                            <div class="font-bold text-slate-800 mt-1">{{ $detail['imunisasi'] }}</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Vitamin A</span>
                            <div class="font-bold text-slate-800 mt-1">{{ $detail['vit_a'] }}</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Obat Cacing</span>
                            <div class="font-bold text-slate-800 mt-1">{{ $detail['obat_cacing'] }}</div>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-amber-50/60 border border-amber-200/70 text-xs">
                        <span class="text-[10px] font-bold uppercase text-amber-800 block mb-1">Catatan Tenaga Kesehatan</span>
                        <p class="text-slate-700 leading-relaxed">{{ $detail['catatan'] }}</p>
                    </div>
                </div>
            </div>

            <!-- Action Footer -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 print:hidden">
                <a href="{{ route('tumbuh-kembang.index', ['anak_id' => $anak['id']]) }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                    <span>&larr; Kembali ke Daftar Riwayat</span>
                </a>
                <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
                    <span>Cetak Ringkasan Pengukuran</span>
                </button>
            </div>

        </main>
    </div>

</body>
</html>
