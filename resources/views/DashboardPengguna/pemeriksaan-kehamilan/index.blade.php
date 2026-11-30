<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Riwayat Pemeriksaan Kehamilan - NutriGrow | Pemantauan Kesehatan Ibu &amp; Anak</title>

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
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-[#f8fafc] flex overflow-hidden selection:bg-brand-500 selection:text-white">

    @include('components.user-sidebar', ['active' => 'pemeriksaan-kehamilan'])

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col h-full overflow-hidden">

        <!-- TOP NAVBAR -->
        <header class="h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between flex-shrink-0 z-20">
            <div class="flex items-center gap-2 sm:gap-3 flex-wrap text-xs">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100" title="Buka Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-50 border border-slate-200/80 text-slate-600 font-medium">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>{{ $tanggalHariIni }}</span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ Route::has('profil.index') ? route('profil.index') : 'javascript:void(0)' }}" class="flex items-center gap-2 text-xs font-bold text-slate-700 hover:text-brand-700 transition" title="Profil Pengguna">
                    @if ($user && $user->foto_profil_url)
                        <img src="{{ $user->foto_profil_url }}" alt="{{ $userName }}" class="w-8 h-8 rounded-full object-cover ring-2 ring-pink-100 shadow-xs">
                    @else
                        <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-brand-700 to-pink-500 text-white font-bold text-xs flex items-center justify-center shadow-xs">
                            {{ $user ? $user->inisial : strtoupper(substr($userName, 0, 1)) }}
                        </div>
                    @endif
                    <span class="hidden sm:inline">{{ $userName }}</span>
                </a>
            </div>
        </header>

        <!-- SCROLLABLE PAGE CONTENT -->
        <main class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-8 py-6 space-y-5 max-w-7xl w-full mx-auto">

            <!-- 1. BREADCRUMB -->
            <div class="flex items-center">
                <nav class="flex items-center gap-2 text-xs text-slate-400 font-medium">
                    <a href="{{ route('dashboard.pengguna') }}" class="inline-flex items-center gap-1 hover:text-slate-600 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                        </svg>
                        <span>Dashboard</span>
                    </a>
                    <span>&rsaquo;</span>
                    <span>Rekam Medis</span>
                    <span>&rsaquo;</span>
                    <span class="text-brand-700 font-bold">Pemeriksaan Kehamilan</span>
                </nav>
            </div>

            <!-- 2. HERO HEADER BANNER -->
            <div class="rounded-3xl bg-gradient-to-r from-[#eff4ff] via-[#f4f3ff] to-[#faf5ff] border border-indigo-100/80 p-5 sm:p-7 flex items-center justify-between gap-5 shadow-2xs">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-pink-100/90 text-brand-700 flex items-center justify-center shrink-0 border border-pink-200/60">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                                Riwayat Pemeriksaan Kehamilan
                            </h1>
                            @if(!empty($summary['hero_trimester_badge']))
                                <span class="px-2.5 py-0.5 rounded-full bg-pink-100 text-brand-800 border border-pink-200 text-[11px] font-bold">
                                    {{ $summary['hero_trimester_badge'] }}
                                </span>
                            @endif
                        </div>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1.5 max-w-2xl leading-relaxed">
                            Lihat riwayat pemeriksaan kehamilan yang telah dicatat oleh tenaga kesehatan untuk membantu memantau kesehatan ibu dan perkembangan janin.
                        </p>
                    </div>
                </div>
            </div>

            <!-- 3. EMPAT KARTU RINGKASAN METRIK -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Card 1: Total Pemeriksaan -->
                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-2xs flex items-start justify-between gap-3">
                    <div>
                        <span class="text-xs font-semibold text-slate-500 block">Total Pemeriksaan</span>
                        <div class="text-2xl font-black text-slate-900 mt-1.5">{{ $summary['total_sesi'] }} Sesi</div>
                        <div class="flex items-center gap-1.5 mt-2 text-[11px] text-slate-500 font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-brand-600"></span>
                            <span>Tercatat di Faskes Resmi</span>
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-2xl bg-rose-50 text-brand-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                </div>

                <!-- Card 2: Pemeriksaan Terakhir -->
                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-2xs flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <span class="text-xs font-semibold text-slate-500 block">Pemeriksaan Terakhir</span>
                        <div class="text-lg sm:text-xl font-black text-slate-900 mt-1.5 truncate">{{ $summary['terakhir_tanggal'] }}</div>
                        <div class="flex items-center gap-1.5 mt-2 text-[11px] text-sky-700 font-semibold truncate">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/>
                            </svg>
                            <span class="truncate">{{ $summary['terakhir_faskes'] }}</span>
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                </div>

                <!-- Card 3: Usia Kehamilan Terakhir -->
                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-2xs flex items-start justify-between gap-3">
                    <div>
                        <span class="text-xs font-semibold text-slate-500 block">Usia Kehamilan Terakhir</span>
                        <div class="text-lg sm:text-xl font-black text-slate-900 mt-1.5">{{ $summary['usia_kehamilan_nilai'] }}</div>
                        <div class="flex items-center gap-1.5 mt-2 text-[11px] text-slate-500 font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-brand-600"></span>
                            <span>{{ $summary['usia_kehamilan_sub'] }}</span>
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-2xl bg-pink-50 text-brand-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12h4l3-7 4 14 3-7h4"/>
                        </svg>
                    </div>
                </div>

                <!-- Card 4: Jadwal Kontrol Berikutnya -->
                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-2xs flex items-start justify-between gap-3">
                    <div>
                        <span class="text-xs font-semibold text-slate-500 block">Jadwal Kontrol Berikutnya</span>
                        <div class="text-lg sm:text-xl font-black text-sky-700 mt-1.5">{{ $summary['kontrol_tanggal'] }}</div>
                        <span class="inline-block mt-2 px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-700 text-[10px] font-extrabold tracking-wide">
                            {{ $summary['kontrol_countdown'] }}
                        </span>
                    </div>
                    <div class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- 4. FILTER & SEARCH BAR -->
            <div class="bg-white rounded-3xl p-4 sm:p-5 border border-slate-200/80 shadow-2xs space-y-3">
                <form method="GET" action="{{ route('pemeriksaan-kehamilan.index') }}" class="flex flex-col lg:flex-row items-stretch lg:items-center gap-3">
                    <!-- Search Input -->
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 pointer-events-none">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari catatan pemeriksaan, pemeriksa, atau fasilitas kesehatan..."
                            class="w-full pl-10 pr-4 py-2.5 rounded-full bg-slate-50 border border-slate-200/90 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-hidden focus:border-brand-500 transition"
                        >
                    </div>

                    <!-- Filter Periode -->
                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5">
                        <select
                            name="periode"
                            onchange="this.form.submit()"
                            class="px-4 py-2.5 rounded-full bg-slate-50 border border-slate-200/90 text-xs font-semibold text-slate-700 focus:bg-white focus:outline-hidden focus:border-brand-500 cursor-pointer"
                        >
                            <option value="all" {{ $periodeFilter === 'all' ? 'selected' : '' }}>Semua Periode</option>
                            @foreach($bulanOptions as $bOpt)
                                <option value="{{ $bOpt['val'] }}" {{ $periodeFilter === $bOpt['val'] ? 'selected' : '' }}>
                                    {{ $bOpt['label'] }}
                                </option>
                            @endforeach
                        </select>

                        <!-- Filter Trimester -->
                        <select
                            name="trimester"
                            onchange="this.form.submit()"
                            class="px-4 py-2.5 rounded-full bg-slate-50 border border-slate-200/90 text-xs font-semibold text-slate-700 focus:bg-white focus:outline-hidden focus:border-brand-500 cursor-pointer"
                        >
                            <option value="all" {{ $trimesterFilter === 'all' ? 'selected' : '' }}>Semua Jenis Pemeriksaan</option>
                            <option value="1" {{ $trimesterFilter === '1' ? 'selected' : '' }}>ANC Trimester 1</option>
                            <option value="2" {{ $trimesterFilter === '2' ? 'selected' : '' }}>ANC Trimester 2</option>
                            <option value="3" {{ $trimesterFilter === '3' ? 'selected' : '' }}>ANC Trimester 3</option>
                        </select>

                        <!-- Sort Tanggal -->
                        <select
                            name="sort"
                            onchange="this.form.submit()"
                            class="px-4 py-2.5 rounded-full bg-slate-50 border border-slate-200/90 text-xs font-semibold text-slate-700 focus:bg-white focus:outline-hidden focus:border-brand-500 cursor-pointer"
                        >
                            <option value="desc" {{ $sortOrder === 'desc' ? 'selected' : '' }}>Terbaru Dulu</option>
                            <option value="asc" {{ $sortOrder === 'asc' ? 'selected' : '' }}>Terlama Dulu</option>
                        </select>

                        <!-- Reset Button -->
                        <a
                            href="{{ route('pemeriksaan-kehamilan.index') }}"
                            class="w-10 h-10 rounded-full bg-slate-50 hover:bg-slate-100 border border-slate-200/90 text-slate-600 flex items-center justify-center transition shrink-0"
                            title="Reset Filter"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </a>
                    </div>
                </form>

                <div class="pt-2 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px] text-slate-500">
                    <div class="flex items-center gap-2 font-medium">
                        <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                        <span>Menampilkan <strong class="text-slate-800">{{ $totalDitampilkan }}</strong> dari <strong class="text-slate-800">{{ $totalKeseluruhan }}</strong> catatan pemeriksaan</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-slate-400">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Data terenkripsi dan diverifikasi oleh Faskes Kemenkes RI</span>
                    </div>
                </div>
            </div>

            <!-- 5. DAFTAR RIWAYAT PEMERIKSAAN KEHAMILAN -->
            <div class="space-y-4 pb-6">
                @forelse($riwayats as $item)
                    @php
                        $lilaRisk = $item->lila_risk;
                        $hbRisk = $item->hb_risk;
                        $hasRisk = $lilaRisk['is_kek'] || $hbRisk['is_anemia'] || $item->status_tekanan_darah === 'hipertensi';
                    @endphp
                    <article class="relative bg-white rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden hover:shadow-md transition flex">
                        <!-- Garis Aksen Pink/Maroon Kiri -->
                        <div class="w-1.5 shrink-0 bg-gradient-to-b from-[#9f1239] to-[#e11d48]"></div>

                        <div class="flex-1 p-5 sm:p-6 space-y-4">
                            <!-- Header Baris Kartu -->
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <!-- Tanggal Pemeriksaan -->
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 text-indigo-900 border border-indigo-100 text-xs font-extrabold">
                                        <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span>{{ $item->tgl_periksa_formatted }}</span>
                                    </span>

                                    <!-- Jenis Pemeriksaan / Trimester -->
                                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-pink-50 text-brand-800 border border-pink-100 text-xs font-bold">
                                        Pemeriksaan ANC (Trimester {{ $item->trimester }})
                                    </span>

                                    <!-- Badge Terverifikasi Faskes -->
                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100 text-xs font-bold">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span>Terverifikasi Faskes</span>
                                    </span>

                                    @if($hasRisk)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-bold">
                                            ⚠️ {{ $item->kesimpulan_risiko }}
                                        </span>
                                    @endif
                                </div>

                                <div class="text-xs text-slate-500 font-medium">
                                    Usia Kehamilan: <strong class="text-slate-900 font-extrabold">{{ $item->usia_gestasi_minggu }} Minggu</strong>
                                </div>
                            </div>

                            <!-- Box Ringkasan Pemeriksa & Hasil Klinis -->
                            <div class="rounded-2xl bg-slate-50/75 border border-slate-100 p-4 sm:p-5 grid grid-cols-1 md:grid-cols-12 gap-4">
                                <div class="md:col-span-4 space-y-3 border-b md:border-b-0 md:border-r border-slate-200/70 pb-3 md:pb-0 md:pr-4">
                                    <div>
                                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block">PEMERIKSA</span>
                                        <div class="flex items-center gap-2 mt-1 text-xs font-bold text-slate-900">
                                            <svg class="w-4 h-4 text-sky-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                            </svg>
                                            <span>{{ $item->pemeriksa_label }}</span>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block">FASILITAS MEDIS</span>
                                        <div class="flex items-center gap-2 mt-1 text-xs font-semibold text-slate-700">
                                            <svg class="w-4 h-4 text-brand-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/>
                                            </svg>
                                            <span>{{ $item->faskes_label }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="md:col-span-8 space-y-3">
                                    <div>
                                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block">RINGKASAN TEMUAN KLINIS</span>
                                        <p class="text-xs font-semibold text-slate-800 mt-1 leading-relaxed">
                                            {{ $item->ringkasan_klinis }}
                                        </p>
                                    </div>
                                    <div>
                                        <span class="text-[10px] font-black uppercase tracking-wider text-rose-500 block">CATATAN &amp; EDUKASI DOKTER / BIDAN</span>
                                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                            {{ $item->catatan_klinis ?: 'Tidak ada catatan khusus dari pemeriksa.' }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer Baris Kartu -->
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                                <div class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span>Kontrol Berikutnya:</span>
                                    <strong class="text-sky-700 font-bold">{{ $item->tgl_kontrol_formatted ?? 'Belum dijadwalkan' }}</strong>
                                </div>

                                <button
                                    type="button"
                                    onclick='openDetailPemeriksaanModal(@json($item))'
                                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-gradient-to-r from-[#9f1239] to-[#be185d] hover:from-[#881337] hover:to-[#9f1239] text-white text-xs font-bold shadow-sm transition cursor-pointer self-start sm:self-auto"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>Lihat Detail</span>
                                </button>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-10 text-center space-y-3">
                        <div class="w-14 h-14 rounded-2xl bg-pink-50 text-brand-600 mx-auto flex items-center justify-center">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        @if($totalKeseluruhan === 0)
                            <h3 class="text-base font-extrabold text-slate-900">Data pemeriksaan belum tersedia</h3>
                            <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto leading-relaxed">
                                Belum ada catatan hasil pemeriksaan kehamilan untuk akun Anda. Riwayat akan otomatis tampil di sini setelah tenaga kesehatan mencatat pemeriksaan Anda di Posyandu atau Puskesmas.
                            </p>
                        @else
                            <h3 class="text-base font-extrabold text-slate-900">Catatan pemeriksaan tidak ditemukan</h3>
                            <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto">
                                Tidak ada riwayat pemeriksaan yang cocok dengan kata kunci atau filter yang dipilih.
                            </p>
                            <div class="pt-1">
                                <a href="{{ route('pemeriksaan-kehamilan.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition">
                                    Tampilkan Semua Riwayat
                                </a>
                            </div>
                        @endif
                    </div>
                @endforelse
            </div>

        </main>
    </div>

    <!-- MODAL DETAIL HASIL PEMERIKSAAN (MODE BACA / READ-ONLY) -->
    <div id="modalDetailPemeriksaan" class="fixed inset-0 z-50 hidden overflow-y-auto">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" onclick="closeDetailPemeriksaanModal()"></div>
        <div class="min-h-screen px-4 py-8 flex items-center justify-center">
            <div class="relative bg-white rounded-3xl max-w-xl w-full shadow-2xl border border-slate-100 p-6 sm:p-7 z-10 space-y-5">
                <div class="flex items-start justify-between pb-4 border-b border-slate-100">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full bg-pink-50 text-brand-700 border border-pink-200 text-[10.5px] font-bold">
                            Detail Hasil Pemeriksaan Kehamilan
                        </span>
                        <h3 class="text-lg font-black text-slate-900 mt-1.5" id="modalDetailTanggal">-</h3>
                        <p class="text-xs text-slate-500 mt-0.5" id="modalDetailMeta">-</p>
                    </div>
                    <button type="button" onclick="closeDetailPemeriksaanModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center font-bold cursor-pointer">&times;</button>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Berat Badan</span>
                        <span class="text-sm font-black text-slate-900 mt-0.5 block" id="modalDetailBb">-</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Tekanan Darah</span>
                        <span class="text-sm font-black text-slate-900 mt-0.5 block" id="modalDetailTd">-</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">LiLA</span>
                        <span class="text-sm font-black text-slate-900 mt-0.5 block" id="modalDetailLila">-</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Hemoglobin (Hb)</span>
                        <span class="text-sm font-black text-slate-900 mt-0.5 block" id="modalDetailHb">-</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Tinggi Fundus (TFU)</span>
                        <span class="text-sm font-black text-slate-900 mt-0.5 block" id="modalDetailTfu">-</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Denyut Janin (DJJ)</span>
                        <span class="text-sm font-black text-slate-900 mt-0.5 block" id="modalDetailDjj">-</span>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-700">Kesimpulan Klinis:</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold" id="modalDetailStatus">-</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Catatan &amp; Edukasi Pemeriksa</span>
                        <p class="text-slate-700 mt-1 leading-relaxed" id="modalDetailCatatan">-</p>
                    </div>
                </div>

                <div class="flex items-center justify-between p-3.5 rounded-2xl bg-sky-50 border border-sky-100 text-xs">
                    <span class="font-bold text-sky-900">Jadwal Kontrol Berikutnya</span>
                    <span class="font-extrabold text-sky-700" id="modalDetailKontrol">-</span>
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="button" onclick="closeDetailPemeriksaanModal()" class="px-5 py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openDetailPemeriksaanModal(data) {
            document.getElementById('modalDetailTanggal').innerText = data.tgl_periksa_formatted || '-';
            document.getElementById('modalDetailMeta').innerText =
                `Pemeriksa: ${data.pemeriksa_label || 'Tenaga Kesehatan'} • ${data.faskes_label || '-'} • Gestasi ${data.usia_gestasi_minggu || '-'} Minggu (Trimester ${data.trimester || '-'})`;

            document.getElementById('modalDetailBb').innerText = data.berat_badan ? `${parseFloat(data.berat_badan).toFixed(1)} kg` : '-';
            document.getElementById('modalDetailTd').innerText = data.tekanan_darah ? `${data.tekanan_darah} mmHg` : '-';
            document.getElementById('modalDetailLila').innerText = data.lila ? `${parseFloat(data.lila).toFixed(1)} cm` : '-';
            document.getElementById('modalDetailHb').innerText = data.hb ? `${parseFloat(data.hb).toFixed(1)} g/dL` : '-';
            document.getElementById('modalDetailTfu').innerText = data.tfu ? `${parseFloat(data.tfu).toFixed(1)} cm` : '-';
            document.getElementById('modalDetailDjj').innerText = data.djj ? `${data.djj} bpm` : '-';
            document.getElementById('modalDetailStatus').innerText = data.kesimpulan_risiko || 'Normal';
            document.getElementById('modalDetailCatatan').innerText = data.catatan_klinis || 'Tidak ada catatan khusus dari pemeriksa.';
            document.getElementById('modalDetailKontrol').innerText = data.tgl_kontrol_formatted || 'Belum dijadwalkan';

            document.getElementById('modalDetailPemeriksaan').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeDetailPemeriksaanModal() {
            document.getElementById('modalDetailPemeriksaan').classList.add('hidden');
            document.body.style.overflow = 'auto';
        }
    </script>
</body>
</html>
