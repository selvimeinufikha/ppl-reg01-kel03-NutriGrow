<!DOCTYPE html>
@php
    $userName = $userName ?? (Auth::check() ? Auth::user()->name : 'Ibu Sarah Rahmawati');
    $userId = $userId ?? 'NGW-88291-JKT';
    \Carbon\Carbon::setLocale('id');
    $tanggalHariIni = $tanggalHariIni ?? \Carbon\Carbon::now()->translatedFormat('l, j F Y');
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Layanan Kesehatan Terdekat - NutriGrow | Akses Direktori Faskes</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/nutrigrow-icon.png') }}">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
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
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-[#f8fafc] flex overflow-hidden selection:bg-brand-500 selection:text-white">

    <!-- SIDEBAR PENGGUNA -->
    @include('components.user-sidebar', ['active' => 'layanan-kesehatan'])

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col h-full overflow-hidden">

        <!-- STICKY TOP HEADER BAR -->
        <header class="h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between flex-shrink-0 z-20">
            <div class="flex items-center gap-2.5 sm:gap-3">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <!-- Pill 1: Tanggal -->
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 border border-slate-200/90 text-slate-600 text-[11px] sm:text-xs font-semibold">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>{{ $tanggalHariIni }}</span>
                </div>

                <!-- Pill 2: Faskes Binaan -->
                <div class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-50 border border-sky-200/90 text-sky-700 text-[11px] sm:text-xs font-bold">
                    <svg class="w-3.5 h-3.5 text-sky-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>Posyandu Mawar 1 &amp; Puskesmas Sejahtera</span>
                </div>

                <!-- Pill 3: Keluarga Pengguna -->
                <div class="hidden md:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-pink-50/80 border border-pink-200/80 text-brand-700 text-[11px] sm:text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-brand-500"></span>
                    <span>Keluarga {{ $userName }}</span>
                </div>
            </div>

            <!-- Right Profile & Notification Controls -->
            <div class="flex items-center gap-3">
                <div class="relative">
                    <button type="button" class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200/80 text-slate-600 flex items-center justify-center transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                    </button>
                    <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-brand-600 text-white text-[10px] font-extrabold flex items-center justify-center ring-2 ring-white">
                        3
                    </span>
                </div>

                <a href="{{ Route::has('profil.index') ? route('profil.index') : 'javascript:void(0)' }}" class="flex items-center gap-2 hover:opacity-90 transition">
                    @if (isset($user) && $user && $user->foto_profil_url)
                        <img src="{{ $user->foto_profil_url }}" alt="{{ $userName }}" class="w-9 h-9 rounded-full object-cover ring-2 ring-pink-100 shadow-xs">
                    @else
                        <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-brand-600 to-pink-500 text-white font-bold text-xs flex items-center justify-center shadow-xs">
                            {{ strtoupper(substr($userName, 4, 1) ?: 'S') }}
                        </div>
                    @endif
                </a>
            </div>
        </header>

        <!-- SCROLLABLE MAIN CONTENT -->
        <main class="flex-1 overflow-y-auto no-scrollbar p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl w-full mx-auto">

            @if (session('error'))
                <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-2xl text-xs sm:text-sm font-semibold flex items-center justify-between">
                    <span>{{ session('error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 font-bold">✕</button>
                </div>
            @endif

            <!-- BANNER MODE PENGGUNA (SESUAI MOCKUP GAMBAR KANAN) -->
            <div class="bg-gradient-to-r from-pink-50 via-rose-50 to-white border border-pink-200/80 rounded-2xl p-4 sm:p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 shadow-2xs">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-xl bg-pink-100 text-brand-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <div>
                        <div class="font-extrabold text-xs sm:text-sm text-slate-800">
                            Mode Pengguna: Akses Direktori Layanan Kesehatan Terpadu — Data Terverifikasi Faskes
                        </div>
                        <div class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                            Direktori resmi faskes mitra NutriGrow, Puskesmas, Posyandu &amp; RS Rujukan.
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 self-end md:self-auto">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>Status Sistem: Aktif &amp; Terverifikasi</span>
                    </span>
                </div>
            </div>

            <!-- BREADCRUMB & HEADER -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <nav class="flex items-center gap-1.5 text-xs text-slate-400 font-medium mb-1.5">
                        <a href="{{ route('dashboard.pengguna') }}" class="hover:text-brand-600 transition">Dashboard</a>
                        <span>&gt;</span>
                        <span class="text-brand-600 font-semibold">Layanan Kesehatan</span>
                    </nav>

                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                        Layanan Kesehatan
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 font-medium mt-0.5">
                        Temukan fasilitas dan layanan kesehatan untuk mendukung kesehatan ibu dan tumbuh kembang anak.
                    </p>
                </div>

                <!-- Tombol Cari Fasilitas Terdekat (Geolocation Trigger) -->
                <div>
                    <button type="button" 
                            id="btn-geolocation" 
                            onclick="requestUserLocation()" 
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 hover:from-brand-700 hover:to-pink-600 text-white font-bold text-xs shadow-md shadow-pink-500/20 transition cursor-pointer">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span id="btn-geo-text">Cari Fasilitas Terdekat</span>
                    </button>
                </div>
            </div>

            <!-- 4 KARTU STATISTIK RINGKASAN FASILITAS (DINAMIS DARI DATABASE) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Total Fasilitas Mitra -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex items-center justify-between">
                    <div>
                        <div class="text-[11px] text-slate-400 font-medium">Total Fasilitas Mitra</div>
                        <div class="text-2xl font-black text-slate-900 mt-1">{{ $totalMitra }} Faskes</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Wilayah Binaan Terpadu</div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-pink-50 text-brand-600 flex items-center justify-center font-bold text-lg">
                        🏥
                    </div>
                </div>

                <!-- Puskesmas & Posyandu -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex items-center justify-between">
                    <div>
                        <div class="text-[11px] text-slate-400 font-medium">Puskesmas &amp; Posyandu</div>
                        <div class="text-2xl font-black text-slate-900 mt-1">{{ $puskesmasPosyandu }} Unit</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Layanan Primer Ibu &amp; Balita</div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold text-lg">
                        🏛️
                    </div>
                </div>

                <!-- RS Rujukan & Klinik -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex items-center justify-between">
                    <div>
                        <div class="text-[11px] text-slate-400 font-medium">RS Rujukan &amp; Klinik</div>
                        <div class="text-2xl font-black text-slate-900 mt-1">{{ $rsKlinik }} Unit</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Spesialis Obgyn &amp; Pediatri</div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg">
                        🏢
                    </div>
                </div>

                <!-- Layanan Gawat Darurat -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex items-center justify-between">
                    <div>
                        <div class="text-[11px] text-slate-400 font-medium">Layanan Gawat Darurat</div>
                        <div class="text-2xl font-black text-slate-900 mt-1">24 Jam</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Siaga Kebidanan &amp; Neonatus</div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-lg">
                        🚑
                    </div>
                </div>
            </div>

            <!-- SEARCH BAR & FILTER FASILITAS + WILAYAH ALTERNATIF -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs space-y-3">
                @if ($geoDenied && $locationMode === 'profile')
                    <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200/80 text-sky-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-start sm:items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-sky-500 text-white flex items-center justify-center flex-shrink-0 text-[11px] font-bold">i</span>
                            <span>
                                Izin lokasi GPS tidak aktif/ditolak. Pencarian otomatis dialihkan menggunakan <strong>alamat profil Anda</strong> ({{ $profileAddressLabel }}).
                            </span>
                        </div>
                        <button type="button" onclick="focusManualWilayah()" class="text-brand-600 font-bold hover:underline self-start sm:self-auto flex-shrink-0 cursor-pointer">
                            Ganti Wilayah Manual
                        </button>
                    </div>
                @elseif ($geoDenied && !$hasProfileAddress && empty($filterWilayah))
                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-start sm:items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-amber-500 text-white flex items-center justify-center flex-shrink-0 text-[11px] font-bold">!</span>
                            <span>
                                Izin lokasi ditolak dan alamat di profil Anda belum dilengkapi. Silakan pilih atau ketik <strong>Wilayah Alternatif</strong> di bawah ini untuk tetap mencari layanan kesehatan.
                            </span>
                        </div>
                        @if (Route::has('profil.edit'))
                            <a href="{{ route('profil.edit') }}" class="text-brand-600 font-bold hover:underline self-start sm:self-auto flex-shrink-0">
                                Lengkapi Alamat Profil →
                            </a>
                        @endif
                    </div>
                @endif

                <form id="filter-form" action="{{ route('layanan-kesehatan.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 items-center gap-3">
                    <input type="hidden" name="lat" id="form-lat" value="{{ request('lat') }}">
                    <input type="hidden" name="lng" id="form-lng" value="{{ request('lng') }}">
                    <input type="hidden" name="use_profile" id="form-use-profile" value="{{ $locationMode === 'profile' ? '1' : '' }}">
                    <input type="hidden" name="geo_denied" id="form-geo-denied" value="{{ $geoDenied ? '1' : '' }}">

                    <!-- Search Input -->
                    <div class="relative sm:col-span-4 w-full">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="text" 
                               name="q" 
                               value="{{ request('q') }}" 
                               placeholder="Cari nama faskes atau layanan..." 
                               class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 text-xs sm:text-sm text-slate-700 placeholder-slate-400 bg-slate-50/50">
                    </div>

                    <!-- Wilayah Alternatif Manual -->
                    <div class="relative sm:col-span-3 w-full">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            </svg>
                        </div>
                        <input type="text" 
                               id="input-wilayah"
                               name="wilayah" 
                               list="wilayah-options-list"
                               value="{{ request('wilayah') }}" 
                               oninput="clearCoordsOnManual()"
                               placeholder="Wilayah / Kecamatan..." 
                               class="w-full pl-10 pr-3 py-2.5 rounded-xl border {{ $geoDenied && !$hasProfileAddress && empty($filterWilayah) ? 'border-amber-400 ring-2 ring-amber-400/30' : 'border-slate-200' }} focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 text-xs sm:text-sm text-slate-700 placeholder-slate-400 bg-slate-50/50">
                        <datalist id="wilayah-options-list">
                            @foreach ($wilayahOptions as $opt)
                                <option value="{{ $opt }}">
                            @endforeach
                        </datalist>
                    </div>

                    <!-- Dropdown Jenis Faskes -->
                    <div class="sm:col-span-3 w-full">
                        <select name="jenis" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 text-xs sm:text-sm text-slate-700 bg-white">
                            <option value="">Semua Fasilitas</option>
                            <option value="puskesmas" {{ request('jenis') === 'puskesmas' ? 'selected' : '' }}>Puskesmas</option>
                            <option value="posyandu" {{ request('jenis') === 'posyandu' ? 'selected' : '' }}>Posyandu</option>
                            <option value="klinik" {{ request('jenis') === 'klinik' ? 'selected' : '' }}>Klinik</option>
                            <option value="rumah_sakit" {{ request('jenis') === 'rumah_sakit' ? 'selected' : '' }}>Rumah Sakit</option>
                        </select>
                    </div>

                    <!-- Actions: Cari & Reset -->
                    <div class="sm:col-span-2 flex items-center gap-2 w-full">
                        <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-gradient-to-r from-brand-600 to-rose-600 hover:from-brand-700 hover:to-rose-700 text-white font-bold text-xs shadow-sm transition cursor-pointer">
                            Cari
                        </button>
                        <a href="{{ route('layanan-kesehatan.index') }}" class="px-3 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 font-semibold text-xs flex items-center justify-center gap-1 transition" title="Reset Filter">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span class="sm:hidden lg:inline">Reset</span>
                        </a>
                    </div>
                </form>

                <!-- Status Geolocation & Lokasi Alternatif Bar -->
                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="w-2 h-2 rounded-full {{ $hasLocation ? 'bg-emerald-500' : ($locationMode !== 'none' ? 'bg-sky-500' : 'bg-slate-300') }}"></span>
                        @if ($locationMode === 'geolocation')
                            <span class="text-emerald-700 font-semibold">Lokasi GPS terdeteksi (Hasil diurutkan dari jarak terdekat)</span>
                        @elseif ($locationMode === 'manual')
                            <span class="text-sky-700 font-semibold">Pencarian wilayah alternatif: "{{ $filterWilayah }}"</span>
                        @elseif ($locationMode === 'profile')
                            <span class="text-sky-700 font-semibold">Menggunakan alamat profil Anda ({{ $profileAddressLabel }})</span>
                        @else
                            <span>Lokasi belum diaktifkan. Klik <strong>"Cari Fasilitas Terdekat"</strong> atau pilih wilayah manual.</span>
                        @endif

                        @if ($hasProfileAddress && $locationMode !== 'profile')
                            <button type="button" onclick="searchByProfileAddress()" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-pink-50 hover:bg-pink-100 text-brand-700 font-bold text-[11px] transition cursor-pointer">
                                <span>Pakai Alamat Profil</span>
                            </button>
                        @endif
                    </div>
                    <div class="text-[11px] text-slate-400 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 text-sky-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        <span>Terhubung resmi dengan Dinas Kesehatan</span>
                    </div>
                </div>
            </div>

            <!-- GRID DAFTAR FASILITAS KESEHATAN -->
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                        Daftar Fasilitas Kesehatan Terdekat
                    </h3>
                    <span class="text-xs text-slate-500 font-medium">
                        Menampilkan <strong class="text-brand-600 font-bold">{{ $fasilitas->count() }}</strong> fasilitas kesehatan aktif
                    </span>
                </div>

                @if ($fasilitas->isEmpty())
                    @if ($isFiltered)
                        <!-- EMPTY STATE: TIDAK ADA LAYANAN DALAM JANGKAUAN WILAYAH ALTERNATIF / PENCARIAN -->
                        <div class="bg-white rounded-3xl border border-rose-100 p-8 sm:p-12 text-center max-w-2xl mx-auto shadow-2xs">
                            <div class="w-16 h-16 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                            <h4 class="text-base sm:text-lg font-extrabold text-slate-800">
                                Tidak Ada Layanan Kesehatan dalam Jangkauan
                            </h4>
                            <p class="text-xs sm:text-sm text-slate-500 mt-2 leading-relaxed max-w-md mx-auto">
                                @if ($locationMode === 'profile')
                                    Belum ada fasilitas kesehatan aktif yang terdaftar di sekitar alamat profil Anda (<strong class="text-slate-700">{{ $profileAddressLabel }}</strong>).
                                @elseif ($locationMode === 'manual')
                                    Belum ada fasilitas kesehatan aktif yang sesuai dengan wilayah alternatif <strong class="text-slate-700">"{{ $filterWilayah }}"</strong>.
                                @else
                                    Data fasilitas kesehatan yang sesuai dengan kata kunci atau filter Anda tidak ditemukan.
                                @endif
                                Silakan coba wilayah lain atau tampilkan semua fasilitas.
                            </p>
                            <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5">
                                <button type="button" onclick="focusManualWilayah()" class="px-4 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs transition cursor-pointer">
                                    Ubah Wilayah Pencarian
                                </button>
                                <a href="{{ route('layanan-kesehatan.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-brand-600 to-rose-600 hover:from-brand-700 hover:to-rose-700 text-white font-bold text-xs shadow-sm transition">
                                    <span>Tampilkan Semua Fasilitas</span>
                                </a>
                            </div>
                        </div>
                    @else
                        <!-- EMPTY STATE: KOSONGAN (Sesuai Permintaan User: No Dummy Data) -->
                        <div class="bg-white rounded-3xl border border-dashed border-slate-200 p-8 sm:p-12 text-center max-w-2xl mx-auto shadow-2xs">
                            <div class="w-16 h-16 rounded-full bg-pink-50 text-brand-600 flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                            </div>
                            <h4 class="text-base sm:text-lg font-extrabold text-slate-800">
                                Belum Ada Fasilitas Kesehatan Terdaftar
                            </h4>
                            <p class="text-xs sm:text-sm text-slate-500 mt-2 leading-relaxed max-w-md mx-auto">
                                Saat ini belum ada data fasilitas kesehatan yang tersimpan di dalam sistem. Anda dapat menambahkan fasilitas kesehatan baru secara manual melalui Portal Admin.
                            </p>
                        </div>
                    @endif
                @else
                    <!-- GRID KARTU FASILITAS KESEHATAN -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @foreach ($fasilitas as $item)
                            <div class="bg-white rounded-3xl border border-slate-200/90 overflow-hidden shadow-2xs hover:shadow-md hover:border-pink-200 transition flex flex-col justify-between group">
                                <div>
                                    <!-- Cover / Foto Faskes jika ada, atau Banner Gradient -->
                                    <div class="relative aspect-[16/8] bg-gradient-to-r from-sky-50 to-pink-50 overflow-hidden flex items-center justify-center">
                                        <img src="{{ asset('images/faskes-sample.jpg') }}" 
                                             onerror="this.src='{{ asset('images/nutrigrow-logo.png') }}'; this.className='h-12 w-auto object-contain opacity-40';"
                                             alt="{{ $item->nama_fasilitas }}" 
                                             class="w-full h-full object-cover">

                                        <!-- Badge Jenis Faskes & UGD -->
                                        <div class="absolute top-3 left-3 flex items-center gap-1.5">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold shadow-xs bg-white/95 text-slate-800">
                                                {{ ucfirst($item->jenis) }}
                                            </span>
                                            @if (str_contains(strtolower($item->jam_layanan ?? ''), '24 jam') || str_contains(strtolower($item->layanan_tambahan ?? ''), 'ugd'))
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold shadow-xs bg-emerald-500 text-white">
                                                    ● UGD 24 Jam
                                                </span>
                                            @endif
                                        </div>

                                        <!-- Jarak dari lokasi user (jika geolocation aktif) -->
                                        @if (isset($item->distance_formatted) && $item->distance_formatted !== '-')
                                            <div class="absolute bottom-3 right-3 px-3 py-1 rounded-full bg-black/70 backdrop-blur-xs text-white text-[11px] font-bold flex items-center gap-1.5">
                                                <svg class="w-3.5 h-3.5 text-rose-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                </svg>
                                                <span>{{ $item->distance_formatted }}</span>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Content Body -->
                                    <div class="p-5 space-y-3">
                                        <h4 class="text-base sm:text-lg font-extrabold text-slate-900 group-hover:text-brand-600 transition">
                                            {{ $item->nama_fasilitas }}
                                        </h4>

                                        <!-- Alamat -->
                                        <div class="flex items-start gap-2 text-xs text-slate-600 leading-relaxed">
                                            <svg class="w-4 h-4 text-slate-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                            </svg>
                                            <span>{{ $item->alamat }}{{ $item->wilayah ? ', ' . $item->wilayah : '' }}</span>
                                        </div>

                                        <!-- Jam Layanan -->
                                        <div class="flex items-center gap-2 text-xs text-slate-600">
                                            <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span>{{ $item->jam_layanan ?: 'Setiap Hari • 24 Jam Operasional' }}</span>
                                        </div>

                                        <!-- Kontak -->
                                        <div class="flex items-center gap-2 text-xs text-slate-600">
                                            <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                            </svg>
                                            <span>{{ $item->kontak }}</span>
                                        </div>

                                        <!-- Layanan Tersedia / Unggulan -->
                                        @if ($item->layanan_tambahan)
                                            <div class="pt-2">
                                                <div class="text-[10px] uppercase font-bold tracking-wider text-slate-400 mb-1.5">
                                                    Layanan Tersedia:
                                                </div>
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach (explode(',', $item->layanan_tambahan) as $lay)
                                                        @if (trim($lay))
                                                            <span class="px-2.5 py-0.5 rounded-lg bg-sky-50 text-sky-700 text-[11px] font-semibold border border-sky-100">
                                                                {{ trim($lay) }}
                                                            </span>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- Card Footer: Petunjuk Arah & Detail -->
                                <div class="px-5 pb-5 pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $item->latitude }},{{ $item->longitude }}" 
                                       target="_blank" 
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
                                        <svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                                        </svg>
                                        <span>Petunjuk Arah</span>
                                    </a>

                                    <a href="{{ route('layanan-kesehatan.show', array_filter(['id' => $item->id, 'lat' => $userLat, 'lng' => $userLng])) }}" 
                                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-brand-600 to-rose-600 hover:from-brand-700 hover:to-rose-700 text-white font-bold text-xs shadow-md shadow-pink-500/20 transition cursor-pointer">
                                        <span>Lihat Detail</span>
                                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </main>
    </div>

    <!-- MODAL POPUP DETAIL FASILITAS -->
    <div id="modal-faskes" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 id="modal-title" class="text-base sm:text-lg font-extrabold text-slate-900">Detail Fasilitas Kesehatan</h3>
                <button type="button" onclick="closeFaskesDetail()" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">✕</button>
            </div>
            <div class="space-y-3 text-xs sm:text-sm text-slate-600">
                <div>
                    <span class="text-slate-400 font-semibold block text-[11px]">Jenis Fasilitas:</span>
                    <span id="modal-jenis" class="font-bold text-slate-800"></span>
                </div>
                <div>
                    <span class="text-slate-400 font-semibold block text-[11px]">Alamat Lengkap:</span>
                    <span id="modal-alamat" class="text-slate-800"></span>
                </div>
                <div>
                    <span class="text-slate-400 font-semibold block text-[11px]">Jam Layanan:</span>
                    <span id="modal-jam" class="font-bold text-slate-800"></span>
                </div>
                <div>
                    <span class="text-slate-400 font-semibold block text-[11px]">Nomor Telepon:</span>
                    <span id="modal-kontak" class="font-bold text-brand-600"></span>
                </div>
                <div>
                    <span class="text-slate-400 font-semibold block text-[11px]">Layanan:</span>
                    <span id="modal-layanan" class="text-slate-800"></span>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeFaskesDetail()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- SCRIPT GEOLOCATION, FALLBACK WILAYAH ALTERNATIF & MODAL -->
    <script>
        const hasProfileAddress = @json($hasProfileAddress);

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.toggle('-translate-x-full');
            }
        }

        function clearCoordsOnManual() {
            document.getElementById('form-lat').value = '';
            document.getElementById('form-lng').value = '';
            document.getElementById('form-use-profile').value = '';
        }

        function focusManualWilayah() {
            clearCoordsOnManual();
            const input = document.getElementById('input-wilayah');
            if (input) {
                input.focus();
                input.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }

        function searchByProfileAddress() {
            document.getElementById('form-lat').value = '';
            document.getElementById('form-lng').value = '';
            document.getElementById('input-wilayah').value = '';
            document.getElementById('form-use-profile').value = '1';
            document.getElementById('form-geo-denied').value = '1';
            document.getElementById('filter-form').submit();
        }

        function handleGeolocationFallback() {
            document.getElementById('form-lat').value = '';
            document.getElementById('form-lng').value = '';
            document.getElementById('form-geo-denied').value = '1';

            if (hasProfileAddress) {
                document.getElementById('input-wilayah').value = '';
                document.getElementById('form-use-profile').value = '1';
            } else {
                document.getElementById('form-use-profile').value = '';
            }

            document.getElementById('filter-form').submit();
        }

        // Permintaan izin lokasi (Geolocation)
        function requestUserLocation() {
            const btnText = document.getElementById('btn-geo-text');
            if (!navigator.geolocation) {
                handleGeolocationFallback();
                return;
            }

            if (btnText) btnText.textContent = 'Mendeteksi Lokasi...';

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    document.getElementById('form-lat').value = lat;
                    document.getElementById('form-lng').value = lng;
                    document.getElementById('form-use-profile').value = '';
                    document.getElementById('form-geo-denied').value = '';

                    // Submit form dengan koordinat pengguna untuk menghitung jarak terdekat
                    document.getElementById('filter-form').submit();
                },
                function (error) {
                    if (btnText) btnText.textContent = 'Cari Fasilitas Terdekat';
                    handleGeolocationFallback();
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        }

        function showFaskesDetail(data) {
            document.getElementById('modal-title').textContent = data.nama_fasilitas || 'Detail Fasilitas';
            document.getElementById('modal-jenis').textContent = (data.jenis || '').toUpperCase();
            document.getElementById('modal-alamat').textContent = data.alamat || '-';
            document.getElementById('modal-jam').textContent = data.jam_layanan || 'Setiap Hari • 24 Jam';
            document.getElementById('modal-kontak').textContent = data.kontak || '-';
            document.getElementById('modal-layanan').textContent = data.layanan_tambahan || 'Pemeriksaan Kehamilan, Posyandu, Skrining Tumbuh Kembang';

            document.getElementById('modal-faskes').classList.remove('hidden');
        }

        function closeFaskesDetail() {
            document.getElementById('modal-faskes').classList.add('hidden');
        }
    </script>
</body>
</html>
