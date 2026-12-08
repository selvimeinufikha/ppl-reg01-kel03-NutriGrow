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
    <title>Edukasi Gizi Seimbang - NutriGrow | Akses Artikel &amp; Informasi Gizi</title>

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
    @include('components.user-sidebar', ['active' => 'edukasi-gizi'])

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

            <!-- BREADCRUMB & PAGE HEADER -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <!-- Breadcrumb -->
                    <nav class="flex items-center gap-1.5 text-xs text-slate-400 font-medium mb-1.5">
                        <a href="{{ route('dashboard.pengguna') }}" class="hover:text-brand-600 transition">Dashboard</a>
                        <span>&gt;</span>
                        <span class="text-slate-500">Nutrisi &amp; Pantauan</span>
                        <span>&gt;</span>
                        <span class="text-brand-600 font-semibold">Edukasi Gizi</span>
                    </nav>

                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-brand-500 to-pink-500 text-white flex items-center justify-center shadow-md shadow-pink-500/20">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                        </div>
                        <div>
                            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                                Edukasi Gizi Seimbang
                            </h1>
                            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-0.5">
                                Pelajari informasi gizi ilmiah, panduan menu lokal bernutrisi, dan langkah terpadu mendukung tumbuh kembang anak untuk mencegah stunting sejak 1000 HPK.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Badge Kemenkes Standar -->
                <div class="flex items-center gap-3 self-start sm:self-auto">
                    <div class="px-3.5 py-2 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-xs">
                            ✓
                        </div>
                        <div class="text-left text-xs">
                            <div class="font-bold text-slate-800">Standar Kemenkes RI</div>
                            <div class="text-[10px] text-slate-400">Update {{ \Carbon\Carbon::now()->translatedFormat('M Y') }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- HERO FEATURED ARTICLE CARD (Tampil jika ada artikel terbit) -->
            @if ($featuredArticle)
                <div class="bg-white rounded-3xl border border-pink-100/80 p-5 sm:p-7 shadow-sm hover:shadow-md transition">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                        <!-- Cover Image -->
                        <div class="lg:col-span-5 relative rounded-2xl overflow-hidden aspect-[16/10] bg-slate-100 shadow-inner">
                            <img src="{{ $featuredArticle->image ? (str_starts_with($featuredArticle->image, 'http') ? $featuredArticle->image : asset($featuredArticle->image)) : asset('images/nutrition-food.jpg') }}" 
                                 alt="{{ $featuredArticle->title }}" 
                                 class="w-full h-full object-cover">
                            <div class="absolute bottom-3 left-3 px-3 py-1 rounded-full bg-black/60 backdrop-blur-xs text-white text-[11px] font-medium flex items-center gap-1.5">
                                <span>1000 Hari Pertama Kehidupan</span>
                                <span>✦</span>
                            </div>
                        </div>

                        <!-- Content Details -->
                        <div class="lg:col-span-7 flex flex-col justify-between h-full space-y-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2 mb-2.5">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[11px] font-bold border border-rose-200/60">
                                        ● Artikel Pilihan Utama
                                    </span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 text-[11px] font-bold border border-sky-200/60">
                                        {{ $featuredArticle->phase_config['label'] ?? 'Gizi & Pertumbuhan' }}
                                    </span>
                                    <span class="inline-flex items-center gap-1 text-[11px] text-slate-400 font-medium">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        {{ $featuredArticle->read_time }}
                                    </span>
                                </div>

                                <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight leading-snug">
                                    {{ $featuredArticle->full_title ?: $featuredArticle->title }}
                                </h2>

                                <p class="text-xs sm:text-sm text-slate-600 mt-2.5 leading-relaxed line-clamp-3">
                                    {{ $featuredArticle->summary }}
                                </p>
                            </div>

                            <div class="pt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-slate-100">
                                <a href="{{ Route::has('edukasi-gizi.show') ? route('edukasi-gizi.show', $featuredArticle->id) : '#' }}" 
                                   class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 hover:from-brand-700 hover:to-pink-600 text-white font-bold text-xs shadow-md shadow-pink-500/20 transition group">
                                    <span>Baca Artikel Pilihan</span>
                                    <svg class="w-4 h-4 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                    </svg>
                                </a>

                                <div class="flex items-center gap-2 text-[11px] text-slate-500 font-medium">
                                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5"/>
                                    </svg>
                                    <span>Direkomendasikan oleh Bidan Desa &amp; Ahli Gizi</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- JELAJAHI KATEGORI EDUKASI (4 KARTU) -->
            <div>
                <div class="flex items-center justify-between mb-3.5">
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                            Jelajahi Kategori Edukasi
                        </h3>
                        <p class="text-xs text-slate-400 font-medium">
                            Pilih topik gizi yang sesuai dengan tahapan kebutuhan kesehatan keluarga Anda
                        </p>
                    </div>
                    <span class="text-[11px] text-slate-400 font-medium hidden sm:inline">
                        Klik kategori untuk memfilter
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Kategori 1: Gizi Seimbang -->
                    <a href="{{ route('edukasi-gizi.index', ['fase' => 'pra-hamil']) }}" class="bg-white rounded-2xl border border-slate-200/90 p-4 hover:border-pink-300 hover:shadow-md transition group flex flex-col justify-between">
                        <div>
                            <div class="w-9 h-9 rounded-xl bg-pink-50 text-brand-600 flex items-center justify-center mb-3">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                </svg>
                            </div>
                            <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Gizi Seimbang</h4>
                            <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                                Mengenal kelompok makanan, pedoman Isi Piringku, dan variasi asupan bergizi sehari-hari.
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]">
                            <span class="font-bold text-brand-600 group-hover:underline">Lihat Materi →</span>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px]">{{ $giziSeimbangCount }}</span>
                        </div>
                    </a>

                    <!-- Kategori 2: Zat Gizi Penting -->
                    <a href="{{ route('edukasi-gizi.index', ['fase' => 'anak']) }}" class="bg-white rounded-2xl border border-slate-200/90 p-4 hover:border-sky-300 hover:shadow-md transition group flex flex-col justify-between">
                        <div>
                            <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center mb-3">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                </svg>
                            </div>
                            <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Zat Gizi Penting</h4>
                            <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                                Mempelajari peran protein hewani, zat besi, asam folat, vitamin, dan zinc penting.
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]">
                            <span class="font-bold text-sky-600 group-hover:underline">Lihat Materi →</span>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px]">{{ $zatGiziCount }}</span>
                        </div>
                    </a>

                    <!-- Kategori 3: Gizi Ibu & Kehamilan -->
                    <a href="{{ route('edukasi-gizi.index', ['fase' => 'hamil']) }}" class="bg-white rounded-2xl border border-slate-200/90 p-4 hover:border-rose-300 hover:shadow-md transition group flex flex-col justify-between">
                        <div>
                            <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center mb-3">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            </div>
                            <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Gizi Ibu &amp; Kehamilan</h4>
                            <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                                Informasi asupan gizi pra-nikah, kehamilan trimester 1-3, dan masa menyusui eksklusif.
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]">
                            <span class="font-bold text-rose-600 group-hover:underline">Lihat Materi →</span>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px]">{{ $ibuHamilCount }}</span>
                        </div>
                    </a>

                    <!-- Kategori 4: Gizi Anak & Stunting -->
                    <a href="{{ route('edukasi-gizi.index', ['fase' => 'anak']) }}" class="bg-white rounded-2xl border border-slate-200/90 p-4 hover:border-amber-300 hover:shadow-md transition group flex flex-col justify-between">
                        <div>
                            <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-3">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Gizi Anak &amp; Stunting</h4>
                            <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                                Kebutuhan MPASI kaya protein hewani dan pemantauan berat badan secara berkala.
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]">
                            <span class="font-bold text-amber-600 group-hover:underline">Lihat Materi →</span>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px]">{{ $anakCount }}</span>
                        </div>
                    </a>
                </div>
            </div>

            <!-- SEARCH BAR & FILTER -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs">
                <form action="{{ route('edukasi-gizi.index') }}" method="GET" class="flex flex-col sm:flex-row items-center gap-3">
                    <!-- Search Input -->
                    <div class="relative flex-1 w-full">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="text" 
                               name="q" 
                               value="{{ request('q') }}" 
                               placeholder="Cari artikel, menu, atau zat gizi penting (misal: protein, zat besi, MPASI)..." 
                               class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 text-xs sm:text-sm text-slate-700 placeholder-slate-400 bg-slate-50/50">
                    </div>

                    <!-- Dropdown Kategori / Fase -->
                    <div class="w-full sm:w-56">
                        <select name="fase" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 text-xs sm:text-sm text-slate-700 bg-white">
                            <option value="">Semua Kategori</option>
                            <option value="pra-hamil" {{ request('fase') === 'pra-hamil' ? 'selected' : '' }}>Pra-Hamil</option>
                            <option value="hamil" {{ request('fase') === 'hamil' ? 'selected' : '' }}>Hamil</option>
                            <option value="anak" {{ request('fase') === 'anak' ? 'selected' : '' }}>Anak</option>
                        </select>
                    </div>

                    <!-- Submit & Reset -->
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <button type="submit" class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-gradient-to-r from-brand-600 to-rose-600 hover:from-brand-700 hover:to-rose-700 text-white font-bold text-xs shadow-sm transition">
                            Cari
                        </button>
                        <a href="{{ route('edukasi-gizi.index') }}" class="px-3.5 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 font-semibold text-xs flex items-center gap-1.5 transition">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span>Reset</span>
                        </a>
                    </div>
                </form>
            </div>

            <!-- GRID DAFTAR ARTIKEL EDUKASI GIZI -->
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                        Daftar Artikel Edukasi Gizi
                    </h3>
                    <span class="text-xs text-slate-500 font-medium">
                        Menampilkan <strong class="text-brand-600 font-bold">{{ $artikels->count() }}</strong> artikel terbit
                    </span>
                </div>

                @if ($artikels->isEmpty())
                    @if (!empty($isFiltered))
                        <!-- EMPTY STATE: DATA TIDAK DITEMUKAN (Pencarian / Filter Kosong) -->
                        <div class="bg-white rounded-3xl border border-rose-100 p-8 sm:p-12 text-center max-w-2xl mx-auto shadow-2xs">
                            <div class="w-16 h-16 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </div>
                            <h4 class="text-base sm:text-lg font-extrabold text-slate-800">
                                Data Tidak Ditemukan
                            </h4>
                            <p class="text-xs sm:text-sm text-slate-500 mt-2 leading-relaxed max-w-md mx-auto">
                                Tidak ada artikel edukasi gizi yang sesuai dengan kata kunci 
                                @if(!empty($searchQuery)) <span class="font-bold text-slate-700">"{{ $searchQuery }}"</span> @endif
                                @if(!empty($filterPhase)) pada kategori <span class="font-bold text-slate-700">"{{ ucfirst($filterPhase) }}"</span> @endif. 
                                Silakan coba kata kunci lain atau reset filter.
                            </p>
                            <div class="mt-5">
                                <a href="{{ route('edukasi-gizi.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-brand-600 to-rose-600 hover:from-brand-700 hover:to-rose-700 text-white font-bold text-xs shadow-sm transition">
                                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                    <span>Reset Pencarian &amp; Filter</span>
                                </a>
                            </div>
                        </div>
                    @else
                        <!-- EMPTY STATE: KOSONGAN (Sesuai Permintaan User: No Dummy Data) -->
                        <div class="bg-white rounded-3xl border border-dashed border-slate-200 p-8 sm:p-12 text-center max-w-2xl mx-auto shadow-2xs">
                            <div class="w-16 h-16 rounded-full bg-pink-50 text-brand-600 flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                </svg>
                            </div>
                            <h4 class="text-base sm:text-lg font-extrabold text-slate-800">
                                Belum Ada Artikel Edukasi Gizi yang Diterbitkan
                            </h4>
                            <p class="text-xs sm:text-sm text-slate-500 mt-2 leading-relaxed max-w-md mx-auto">
                                Daftar artikel hanya memuat publikasi yang telah berstatus terbit dari tim nakes dan puskesmas. Silakan input artikel baru melalui portal tenaga kesehatan.
                            </p>
                        </div>
                    @endif
                @else
                    <!-- GRID KARTU ARTIKEL -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach ($artikels as $art)
                            <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-2xs hover:shadow-md hover:border-pink-200 transition flex flex-col justify-between group">
                                <div>
                                    <!-- Cover Image & Badge Fase -->
                                    <div class="relative aspect-[16/10] bg-slate-100 overflow-hidden">
                                        <img src="{{ $art->image ? (str_starts_with($art->image, 'http') ? $art->image : asset($art->image)) : asset('images/nutrition-food.jpg') }}" 
                                             alt="{{ $art->title }}" 
                                             class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                                        
                                        <!-- Badge Fase Kategori (Kiri Atas) -->
                                        <div class="absolute top-3 left-3">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold shadow-xs {{ $art->phase_config['badge'] ?? 'bg-white/90 text-slate-800' }}">
                                                <span>{{ $art->phase_config['icon'] ?? '🌿' }}</span>
                                                <span>{{ $art->phase_config['label'] ?? ucfirst($art->phase) }}</span>
                                            </span>
                                        </div>

                                        <!-- Badge Waktu Baca (Kanan Bawah) -->
                                        <div class="absolute bottom-3 right-3 px-2.5 py-1 rounded-full bg-black/60 backdrop-blur-xs text-white text-[10px] font-medium flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span>{{ $art->read_time }}</span>
                                        </div>
                                    </div>

                                    <!-- Content Body -->
                                    <div class="p-5">
                                        <h4 class="text-sm sm:text-base font-extrabold text-slate-900 group-hover:text-brand-600 transition line-clamp-2 leading-snug">
                                            {{ $art->title }}
                                        </h4>

                                        <p class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed">
                                            {{ $art->summary }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Card Footer: Author & Read More Button -->
                                <div class="px-5 pb-5 pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
                                    <div class="flex items-center gap-1.5 text-slate-400 text-[11px] font-medium truncate max-w-[150px]">
                                        <span>Oleh:</span>
                                        <span class="text-slate-600 font-semibold truncate">{{ $art->author ?: 'dr. Sarah Diana' }}</span>
                                    </div>

                                    <a href="{{ Route::has('edukasi-gizi.show') ? route('edukasi-gizi.show', $art->id) : '#' }}" 
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-pink-50 hover:bg-brand-600 hover:text-white text-brand-600 font-bold text-xs transition">
                                        <span>Baca Selengkapnya</span>
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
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

    <!-- SCRIPT MOBILE SIDEBAR TOGGLE -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.toggle('-translate-x-full');
            }
        }
    </script>
</body>
</html>
