<!DOCTYPE html>
@php
    $userName = $namaKeluarga ?? ($user->name ?? 'Keluarga NutriGrow');
    $userIdCode = 'NGW-' . str_pad($user->id ?? 1, 5, '0', STR_PAD_LEFT) . '-JKT';
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kategori Risiko Stunting Anak - NutriGrow</title>

    <link rel="icon" type="image/png" href="{{ asset('images/nutrigrow-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

@include('components.user-sidebar', ['active' => 'risiko-stunting'])

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col h-full overflow-hidden">

        <!-- TOP HEADER BAR -->
        <header class="h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between flex-shrink-0 z-20">
            <div class="flex items-center gap-2.5 sm:gap-3 flex-wrap">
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

                <div class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-sky-50/80 border border-sky-200/70 text-sky-800 text-xs font-semibold">
                    <svg class="w-3.5 h-3.5 text-sky-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>{{ $faskesInfo }}</span>
                </div>

                <div class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-rose-50/80 border border-rose-200/70 text-rose-800 text-xs font-semibold">
                    <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span>{{ $userName }}</span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                @include('components.user-notification-bell')
                <a href="{{ route('profil.index') }}" class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-full bg-rose-700 text-white flex items-center justify-center font-bold text-xs shadow-xs">
                        {{ $user ? $user->inisial : 'NG' }}
                    </div>
                </a>
            </div>
        </header>

        <!-- MAIN SCROLLABLE BODY -->
        <main class="flex-1 overflow-y-auto px-4 sm:px-8 py-6 space-y-6">

            <!-- BREADCRUMBS & HEADER -->
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-400 font-medium mb-2">
                    <a href="{{ route('dashboard.pengguna') }}" class="hover:text-slate-600 transition">Dashboard</a>
                    <span>&gt;</span>
                    <span>Nutrisi &amp; Pantauan</span>
                    <span>&gt;</span>
                    <span class="text-slate-800 font-bold">Risiko Stunting</span>
                </nav>

                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                            Risiko Stunting
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-2xl leading-relaxed">
                            Pantau informasi pertumbuhan anak dan kenali faktor yang perlu diperhatikan untuk mendukung tumbuh kembang yang optimal.
                        </p>
                    </div>

                    @if($selectedAnak)
                        <!-- Child Profile Selector -->
                        <div class="relative shrink-0">
                            <button type="button" onclick="toggleChildDropdown()" class="flex items-center gap-3 px-4 py-2.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:border-pink-300 transition cursor-pointer">
                                <div class="w-9 h-9 rounded-full bg-pink-100 text-brand-700 flex items-center justify-center text-sm font-bold shrink-0">
                                    👶
                                </div>
                                <div class="text-left">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">PILIH PROFIL ANAK</span>
                                    <span class="text-xs font-extrabold text-slate-900 block">
                                        {{ $selectedAnak->nama }}
                                    </span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-brand-700 text-[11px] font-bold border border-rose-100">
                                    {{ $selectedAnak->usia_bulan }} Bln
                                </span>
                                <svg class="w-4 h-4 text-slate-400 ml-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div id="childDropdownMenu" class="hidden absolute right-0 mt-2 w-72 bg-white rounded-2xl shadow-xl border border-slate-100 p-2 z-30">
                                <span class="px-3 py-1.5 text-[10px] uppercase font-bold text-slate-400 block tracking-wider">
                                    Daftar Anak Keluarga
                                </span>
                                @foreach($anaks as $anakItem)
                                    <a href="{{ route('risiko-stunting.index', ['anak_id' => $anakItem->id, 'rentang' => $rentang]) }}" class="flex items-center justify-between p-2.5 rounded-xl hover:bg-pink-50/70 transition {{ $anakItem->id === $selectedAnak->id ? 'bg-pink-50/90 font-bold text-brand-700' : 'text-slate-700' }}">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-full bg-pink-100 flex items-center justify-center text-xs">
                                                👶
                                            </div>
                                            <div>
                                                <div class="text-xs font-bold leading-tight">{{ $anakItem->nama }}</div>
                                                <div class="text-[10px] text-slate-400">{{ $anakItem->usia_formatted }} &bull; {{ $anakItem->jenis_kelamin }}</div>
                                            </div>
                                        </div>
                                        @if($anakItem->id === $selectedAnak->id)
                                            <span class="text-brand-600 text-xs font-bold">&check;</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            @if(!$selectedAnak)
                <!-- NO CHILD REGISTERED EMPTY STATE -->
                <div class="bg-white rounded-3xl border border-dashed border-slate-300 p-12 text-center space-y-4 shadow-2xs">
                    <div class="w-16 h-16 mx-auto rounded-full bg-rose-50 text-brand-600 flex items-center justify-center text-2xl">
                        👶
                    </div>
                    <div class="max-w-lg mx-auto space-y-2">
                        <h2 class="text-lg font-extrabold text-slate-900">Data Anak &amp; Pengukuran Belum Tersedia</h2>
                        <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                            Silakan lengkapi data anak dan data pengukuran pertumbuhan lebih dulu agar sistem dapat menghitung kategori risiko stunting secara otomatis.
                        </p>
                    </div>
                    <div class="pt-2">
                        <a href="{{ route('data-anak.index') }}" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-brand-800 hover:bg-brand-900 text-white font-bold text-xs sm:text-sm shadow-md transition">
                            <span>Lengkapi Data Anak</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
            @else
                <!-- 4 SUMMARY METRIC CARDS -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Card 1: Status Pemantauan -->
                    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-2xs flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-semibold text-slate-500">Status Pemantauan</span>
                            <div class="w-8 h-8 rounded-full bg-sky-50 text-sky-600 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-xl font-black text-slate-900 tracking-tight">
                                {{ $assessment['status_pemantauan'] }}
                            </div>
                            <span class="inline-block mt-2 px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 text-[10px] font-bold border border-sky-100">
                                {{ $assessment['has_measurements'] ? 'Berbasis Pengukuran di Posyandu' : 'Menunggu Data Pengukuran' }}
                            </span>
                        </div>
                    </div>

                    <!-- Card 2: Pengukuran Terakhir -->
                    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-2xs flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-semibold text-slate-500">Pengukuran Terakhir</span>
                            <div class="w-8 h-8 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-xl font-black text-slate-900 tracking-tight">
                                {{ $assessment['pengukuran_terbaru']['tanggal'] ?? 'Belum Ada' }}
                            </div>
                            <div class="text-xs font-semibold text-rose-600 mt-2">
                                {{ $assessment['pengukuran_terbaru']['faskes'] ?? 'Silakan lengkapi pengukuran' }}
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: Usia Anak -->
                    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-2xs flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-semibold text-slate-500">Usia Anak</span>
                            <div class="w-8 h-8 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-xl font-black text-slate-900 tracking-tight">
                                {{ $selectedAnak->usia_bulan }} Bulan
                            </div>
                            <span class="inline-block mt-2 px-2.5 py-0.5 rounded-full bg-purple-50 text-purple-700 text-[10px] font-bold border border-purple-100">
                                {{ $selectedAnak->kategori_usia }}
                            </span>
                        </div>
                    </div>

                    <!-- Card 4: Riwayat Pengukuran -->
                    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-2xs flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-semibold text-slate-500">Riwayat Pengukuran</span>
                            <div class="w-8 h-8 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-xl font-black text-slate-900 tracking-tight">
                                {{ $assessment['total_pengukuran'] }} Kali Tercatat
                            </div>
                            <span class="inline-block mt-2 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold border border-emerald-100">
                                KMS Digital Aktif
                            </span>
                        </div>
                    </div>
                </div>

                <!-- MAIN ASSESSMENT CARD: INFORMASI RISIKO PERTUMBUHAN -->
                @php
                    $kKey = $assessment['kategori_key'];
                    $themeStyles = match ($assessment['alert_theme']) {
                        'emerald' => [
                            'box'  => 'bg-emerald-50/70 border-emerald-200',
                            'icon' => 'bg-emerald-500 text-white',
                            'pill' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                        ],
                        'amber' => [
                            'box'  => 'bg-amber-50/70 border-amber-200',
                            'icon' => 'bg-amber-500 text-white',
                            'pill' => 'bg-amber-100 text-amber-800 border-amber-200',
                        ],
                        'rose' => [
                            'box'  => 'bg-rose-50/70 border-rose-200',
                            'icon' => 'bg-rose-600 text-white',
                            'pill' => 'bg-rose-100 text-rose-800 border-rose-200',
                        ],
                        default => [
                            'box'  => 'bg-slate-50 border-slate-200',
                            'icon' => 'bg-slate-500 text-white',
                            'pill' => 'bg-slate-200 text-slate-700 border-slate-300',
                        ],
                    };
                @endphp

                <div class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-7 shadow-2xs space-y-5">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div>
                            <div class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-rose-600 mb-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                <span>PENILAIAN ANTROPOMETRI POSYANDU</span>
                            </div>
                            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Informasi Risiko Pertumbuhan</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Hasil skrining pertumbuhan berkala untuk <strong class="text-slate-700">{{ $selectedAnak->nama }}</strong>
                            </p>
                        </div>

                        <!-- Category Indicator Pills -->
                        <div class="flex flex-wrap items-center gap-1.5 bg-slate-50 p-1.5 rounded-2xl border border-slate-200/70 text-[11px] font-bold">
                            <span class="px-3 py-1 rounded-xl {{ $kKey === 'risiko_rendah' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-500' }}">
                                Normal
                            </span>
                            <span class="px-3 py-1 rounded-xl {{ $kKey === 'waspada' ? 'bg-amber-500 text-white shadow-xs' : 'text-slate-500' }}">
                                Waspada
                            </span>
                            <span class="px-3 py-1 rounded-xl {{ $kKey === 'risiko_tinggi' ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-500' }}">
                                Risiko Tinggi
                            </span>
                            <span class="px-3 py-1 rounded-xl {{ $kKey === 'belum_lengkap' ? 'bg-slate-700 text-white shadow-xs' : 'text-slate-500' }}">
                                Data Belum Cukup
                            </span>
                        </div>
                    </div>

                    <!-- RESULT OR MISSING DATA ALERT -->
                    @if(!$assessment['has_measurements'])
                        <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-5 sm:p-6 flex flex-col sm:flex-row items-start gap-4">
                            <div class="w-11 h-11 rounded-2xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                            </div>
                            <div class="flex-1 space-y-2.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-3 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-300 text-xs font-extrabold">
                                        {{ $assessment['kategori_label'] }}
                                    </span>
                                    <span class="text-xs font-bold text-slate-700">
                                        {{ $assessment['judul_ringkasan'] }}
                                    </span>
                                </div>
                                <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                                    {{ $assessment['deskripsi_ringkasan'] }}
                                </p>
                                <p class="text-xs text-amber-800 font-semibold">
                                    {{ $assessment['pesan_kelengkapan'] }}
                                </p>
                                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                                    <a href="{{ route('data-anak.edit', $selectedAnak->id) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-800 hover:bg-brand-900 text-white font-bold text-xs shadow-xs transition">
                                        <span>Lengkapi Data Anak</span>
                                    </a>
                                    <a href="{{ route('tumbuh-kembang.index', ['anak_id' => $selectedAnak->id]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold text-xs transition">
                                        <span>Lihat Riwayat Tumbuh Kembang</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="rounded-2xl border p-5 sm:p-6 flex flex-col sm:flex-row items-start gap-4 {{ $themeStyles['box'] }}">
                            <div class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 shadow-xs {{ $themeStyles['icon'] }}">
                                @if($kKey === 'risiko_rendah')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                @else
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                    </svg>
                                @endif
                            </div>
                            <div class="flex-1 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-3 py-0.5 rounded-full border text-xs font-extrabold {{ $themeStyles['pill'] }}">
                                            {{ $assessment['kategori_label'] }}
                                        </span>
                                        <span class="text-xs sm:text-sm font-bold text-slate-900">
                                            {{ $assessment['judul_ringkasan'] }}
                                        </span>
                                    </div>
                                    <span class="text-[11px] font-semibold text-slate-600 bg-white/80 px-2.5 py-1 rounded-lg border border-slate-200/70">
                                        Pengukuran Terakhir: {{ $assessment['pengukuran_terbaru']['tanggal'] }}
                                        (PB/TB: {{ number_format($assessment['pengukuran_terbaru']['tb'], 1) }} cm,
                                        BB: {{ number_format($assessment['pengukuran_terbaru']['bb'], 1) }} kg)
                                    </span>
                                </div>
                                <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                                    {{ $assessment['deskripsi_ringkasan'] }}
                                </p>
                                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                                    <a href="{{ route('risiko-stunting.detail', ['anak' => $selectedAnak->id]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-800 hover:bg-brand-900 text-white font-bold text-xs shadow-xs transition">
                                        <span>Lihat Alasan &amp; Saran Tindak Lanjut</span>
                                    </a>
                                    @if(!empty($assessment['peringatan']['perlu_peringatan']))
                                        <a href="{{ $assessment['peringatan']['tautan_layanan_url'] }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs shadow-xs transition">
                                            <span>{{ $assessment['peringatan']['tautan_layanan_label'] }}</span>
                                            <span>&rarr;</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('tumbuh-kembang.index', ['anak_id' => $selectedAnak->id]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold text-xs transition">
                                        <span>Lihat Riwayat Pertumbuhan</span>
                                    </a>
                                    <a href="{{ route('informasi-nutrisi.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold text-xs transition">
                                        <span>Panduan Rekomendasi Nutrisi</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        @if(!empty($assessment['peringatan']['perlu_peringatan']))
                            <!-- PERINGATAN RISIKO & REKOMENDASI LAYANAN KESEHATAN (PBI-048) -->
                            @php
                                $isTinggiPeringatan = ($assessment['peringatan']['level'] ?? '') === 'tinggi';
                            @endphp
                            <div class="rounded-2xl border p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $isTinggiPeringatan ? 'bg-rose-50 border-rose-200' : 'bg-amber-50 border-amber-200' }}">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $isTinggiPeringatan ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white' }}">
                                            {{ $assessment['peringatan']['badge'] }}
                                        </span>
                                        <span class="text-[11px] font-semibold text-slate-600">Notifikasi peringatan dini aktif</span>
                                    </div>
                                    <p class="text-xs sm:text-sm font-bold text-slate-900">{{ $assessment['peringatan']['judul'] }}</p>
                                    <p class="text-xs text-slate-700 leading-relaxed">{{ $assessment['peringatan']['pesan'] }}</p>
                                </div>
                                <a href="{{ $assessment['peringatan']['tautan_layanan_url'] }}" class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-sky-700 font-extrabold text-xs shadow-2xs transition shrink-0">
                                    <span>{{ $assessment['peringatan']['tautan_layanan_label'] }}</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        @endif
                    @endif

                    <!-- 4 COMPONENT BREAKDOWN (TB/U, BB/U, Kelahiran, Kondisi Ibu Hamil) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5 pt-1">
                        @foreach($assessment['indikator'] as $ind)
                            @php
                                $indBadge = match ($ind['status_level']) {
                                    'danger'  => 'bg-rose-50 text-rose-700 border-rose-200',
                                    'warning' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'normal'  => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    default   => 'bg-slate-100 text-slate-600 border-slate-200',
                                };
                            @endphp
                            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[11px] font-bold text-slate-700 leading-snug">{{ $ind['nama'] }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0 {{ $indBadge }}">
                                        {{ $ind['nilai_utama'] }}
                                    </span>
                                </div>
                                <div class="text-xs font-extrabold text-slate-900">
                                    {{ $ind['status_label'] }}
                                </div>
                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                    {{ $ind['keterangan'] }}
                                </p>
                            </div>
                        @endforeach
                    </div>

                    <!-- DISCLAIMER BOX -->
                    <div class="rounded-2xl bg-sky-50/70 border border-sky-200/80 p-3.5 flex items-start gap-2.5 text-[11px] text-slate-600 leading-relaxed">
                        <svg class="w-4 h-4 text-sky-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>
                            <strong class="text-sky-900">{{ $assessment['keterangan_peringatan_dini']['judul'] ?? 'Hasil ini merupakan peringatan dini, bukan diagnosis medis.' }}</strong>
                            Indikasi pemantauan ini dihitung otomatis berdasarkan standar KMS, Permenkes RI No. 2 Tahun 2020, &amp; Standar WHO 2006 dengan mempertimbangkan TB/U, BB/U, berat/panjang lahir, dan kondisi ibu saat hamil.
                        </span>
                    </div>
                </div>

                <!-- GROWTH CURVES SECTION -->
                <div class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <span class="text-[10px] uppercase font-bold tracking-wider text-sky-600 block">KURVA STANDAR ANTROPOMETRI</span>
                            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Tren Pertumbuhan Anak</h2>
                            <p class="text-xs text-slate-500">Grafik perbandingan riwayat pengukuran terhadap kurva standar WHO.</p>
                        </div>

                        <div class="inline-flex items-center gap-1 bg-white p-1 rounded-2xl border border-slate-200/80 text-xs font-bold">
                            <a href="{{ route('risiko-stunting.index', ['anak_id' => $selectedAnak->id, 'rentang' => '6_bulan']) }}" class="px-3 py-1.5 rounded-xl transition {{ $rentang === '6_bulan' ? 'bg-brand-800 text-white' : 'text-slate-600 hover:bg-slate-50' }}">
                                6 Bulan Terakhir
                            </a>
                            <a href="{{ route('risiko-stunting.index', ['anak_id' => $selectedAnak->id, 'rentang' => '1_tahun']) }}" class="px-3 py-1.5 rounded-xl transition {{ $rentang === '1_tahun' ? 'bg-brand-800 text-white' : 'text-slate-600 hover:bg-slate-50' }}">
                                1 Tahun
                            </a>
                            <a href="{{ route('risiko-stunting.index', ['anak_id' => $selectedAnak->id, 'rentang' => 'semua']) }}" class="px-3 py-1.5 rounded-xl transition {{ $rentang === 'semua' ? 'bg-brand-800 text-white' : 'text-slate-600 hover:bg-slate-50' }}">
                                Semua Data
                            </a>
                        </div>
                    </div>

                    @if(!$grafikPertumbuhan['has_data'])
                        <div class="bg-white rounded-3xl border border-dashed border-slate-300 p-8 text-center space-y-2">
                            <div class="text-sm font-bold text-slate-700">Kurva Pertumbuhan Belum Dapat Ditampilkan</div>
                            <p class="text-xs text-slate-500 max-w-md mx-auto">
                                Grafik BB/U dan PB/TB terhadap standar WHO akan otomatis muncul setelah data pengukuran anak dicatat.
                            </p>
                        </div>
                    @else
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                            <!-- Chart 1: BB/U -->
                            <div class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Berat Badan (BB) menurut Usia</h3>
                                        <p class="text-[11px] text-slate-500">Plot berat badan terhadap kurva standar WHO (Median ± 2 SD)</p>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-[11px] font-bold border border-rose-100 shrink-0">
                                        BB Terakhir: {{ number_format($assessment['pengukuran_terbaru']['bb'], 1) }} kg
                                    </span>
                                </div>
                                <div class="h-60">
                                    <canvas id="bbChart"></canvas>
                                </div>
                                <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                                    <span>{{ $assessment['indikator']['bb_u']['keterangan'] }}</span>
                                    <a href="{{ route('tumbuh-kembang.index', ['anak_id' => $selectedAnak->id]) }}" class="font-bold text-brand-700 hover:underline shrink-0">Detail Data</a>
                                </div>
                            </div>

                            <!-- Chart 2: TB/U -->
                            <div class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Panjang / Tinggi Badan (PB/TB)</h3>
                                        <p class="text-[11px] text-slate-500">Plot tinggi badan terhadap standar WHO (Garis batas stunting -2 SD)</p>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 text-[11px] font-bold border border-sky-100 shrink-0">
                                        TB Terakhir: {{ number_format($assessment['pengukuran_terbaru']['tb'], 1) }} cm
                                    </span>
                                </div>
                                <div class="h-60">
                                    <canvas id="tbChart"></canvas>
                                </div>
                                <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                                    <span>{{ $assessment['indikator']['tb_u']['keterangan'] }}</span>
                                    <span class="font-bold text-sky-700 shrink-0">{{ $assessment['indikator']['tb_u']['nilai_utama'] }}</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- FOKUS INTERVENSI: 4 PILLARS -->
                <div class="space-y-4">
                    <div>
                        <span class="text-[10px] uppercase font-bold tracking-wider text-rose-600 block">FOKUS INTERVENSI</span>
                        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Faktor Risiko &amp; Pencegahan Pertumbuhan</h2>
                        <p class="text-xs text-slate-500">Empat pilar utama yang perlu dijaga untuk mencegah kejadian stunting pada 1000 Hari Pertama Kehidupan (HPK).</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-2xs flex flex-col justify-between space-y-4">
                            <div class="space-y-2.5">
                                <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-sm font-bold">
                                    🍽️
                                </div>
                                <span class="text-[10px] font-bold text-rose-500 uppercase tracking-wider block">Pilar 1: Nutrisi</span>
                                <h3 class="text-sm font-extrabold text-slate-900">Asupan Gizi</h3>
                                <p class="text-xs text-slate-500 leading-relaxed">
                                    Pastikan pemenuhan protein hewani harian seperti telur, ikan, atau daging untuk menunjang laju pertambahan tinggi badan optimal.
                                </p>
                            </div>
                            <a href="{{ route('informasi-nutrisi.index') }}" class="text-xs font-bold text-brand-700 hover:underline inline-flex items-center gap-1">
                                <span>Menu Rekomendasi</span>
                                <span>&rarr;</span>
                            </a>
                        </div>

                        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-2xs flex flex-col justify-between space-y-4">
                            <div class="space-y-2.5">
                                <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-sm font-bold">
                                    📅
                                </div>
                                <span class="text-[10px] font-bold text-sky-600 uppercase tracking-wider block">Pilar 2: Pantauan</span>
                                <h3 class="text-sm font-extrabold text-slate-900">Pemantauan Rutin</h3>
                                <p class="text-xs text-slate-500 leading-relaxed">
                                    Rutin timbang berat badan dan ukur panjang/tinggi badan setiap bulan di Posyandu untuk deteksi dini perlambatan pertumbuhan.
                                </p>
                            </div>
                            <a href="{{ route('tumbuh-kembang.index', ['anak_id' => $selectedAnak->id]) }}" class="text-xs font-bold text-sky-700 hover:underline inline-flex items-center gap-1">
                                <span>Riwayat Pengukuran</span>
                                <span>&rarr;</span>
                            </a>
                        </div>

                        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-2xs flex flex-col justify-between space-y-4">
                            <div class="space-y-2.5">
                                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm font-bold">
                                    🛡️
                                </div>
                                <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider block">Pilar 3: Kelahiran &amp; Ibu</span>
                                <h3 class="text-sm font-extrabold text-slate-900">Riwayat Kesehatan</h3>
                                <p class="text-xs text-slate-500 leading-relaxed">
                                    Perhatikan riwayat berat/panjang lahir, status kehamilan ibu (KEK/anemia), serta pencegahan infeksi berulang pada anak.
                                </p>
                            </div>
                            <a href="{{ route('data-anak.edit', $selectedAnak->id) }}" class="text-xs font-bold text-emerald-700 hover:underline inline-flex items-center gap-1">
                                <span>Periksa Data Anak</span>
                                <span>&rarr;</span>
                            </a>
                        </div>

                        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-2xs flex flex-col justify-between space-y-4">
                            <div class="space-y-2.5">
                                <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-sm font-bold">
                                    🏥
                                </div>
                                <span class="text-[10px] font-bold text-purple-600 uppercase tracking-wider block">Pilar 4: Tenaga Ahli</span>
                                <h3 class="text-sm font-extrabold text-slate-900">Layanan Kesehatan</h3>
                                <p class="text-xs text-slate-500 leading-relaxed">
                                    Manfaatkan konsultasi berkala dengan dokter atau bidan faskes terdekat untuk evaluasi tumbuh kembang secara menyeluruh.
                                </p>
                            </div>
                            <a href="{{ route('layanan-kesehatan.index', ['anak_id' => $selectedAnak->id, 'kategori' => $assessment['kategori_key']]) }}" class="text-xs font-bold text-purple-700 hover:underline inline-flex items-center gap-1">
                                <span>Temukan Bidan / Faskes</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- BOTTOM CTA BANNER -->
                <div class="rounded-3xl bg-gradient-to-r from-rose-50 via-pink-50/70 to-sky-50/70 border border-pink-100 p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-2 max-w-xl">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/80 border border-rose-100 text-[11px] font-bold text-brand-700">
                            Aksi Pendukung Pertumbuhan
                        </span>
                        <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">Langkah Rekomendasi Selanjutnya</h2>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Pilih navigasi terintegrasi di samping untuk melihat jadwal pemeriksaan, panduan gizi seimbang, atau menghubungi fasilitas kesehatan pendamping.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row lg:flex-col gap-2.5 shrink-0">
                        <a href="{{ route('dashboard.pengguna') }}#reminder-pemeriksaan" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold text-xs shadow-2xs transition">
                            <span>Lihat Reminder Pemeriksaan</span>
                        </a>
                        <a href="{{ route('informasi-nutrisi.index') }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-brand-800 hover:bg-brand-900 text-white font-bold text-xs shadow-md transition">
                            <span>Lihat Rekomendasi Nutrisi</span>
                        </a>
                        <a href="{{ route('layanan-kesehatan.index', ['anak_id' => $selectedAnak->id, 'kategori' => $assessment['kategori_key']]) }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-white hover:bg-slate-50 border border-sky-200 text-sky-700 font-bold text-xs shadow-2xs transition">
                            <span>Cari Layanan Kesehatan</span>
                        </a>
                    </div>
                </div>
            @endif

        </main>
    </div>

    <script>
        function toggleChildDropdown() {
            const menu = document.getElementById('childDropdownMenu');
            if (menu) {
                menu.classList.toggle('hidden');
            }
        }

        document.addEventListener('click', function (e) {
            const menu = document.getElementById('childDropdownMenu');
            if (menu && !menu.classList.contains('hidden')) {
                const trigger = menu.previousElementSibling;
                if (!menu.contains(e.target) && (!trigger || !trigger.contains(e.target))) {
                    menu.classList.add('hidden');
                }
            }
        });

        @if(!empty($grafikPertumbuhan) && $grafikPertumbuhan['has_data'])
        const chartData = @json($grafikPertumbuhan);

        new Chart(document.getElementById('bbChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: chartData.labels,
                datasets: [
                    {
                        label: 'Data Pengukuran Anak (kg)',
                        data: chartData.bb.anak,
                        borderColor: '#be123c',
                        backgroundColor: 'rgba(190, 18, 60, 0.12)',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointBackgroundColor: '#be123c',
                        tension: 0.3,
                    },
                    {
                        label: 'Median WHO',
                        data: chartData.bb.median,
                        borderColor: '#94a3b8',
                        borderDash: [5, 5],
                        borderWidth: 1.5,
                        pointRadius: 0,
                        tension: 0.3,
                    },
                    {
                        label: 'Batas Bawah Normal (-2 SD)',
                        data: chartData.bb.sd2_neg,
                        borderColor: '#f59e0b',
                        borderDash: [3, 3],
                        borderWidth: 1.5,
                        pointRadius: 0,
                        tension: 0.3,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
                },
                scales: {
                    y: { grid: { color: '#f1f5f9' }, ticks: { font: { size: 10 } } },
                    x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                }
            }
        });

        new Chart(document.getElementById('tbChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: chartData.labels,
                datasets: [
                    {
                        label: 'Data Pengukuran Anak (cm)',
                        data: chartData.tb.anak,
                        borderColor: '#0284c7',
                        backgroundColor: 'rgba(2, 132, 199, 0.12)',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointBackgroundColor: '#0284c7',
                        tension: 0.3,
                    },
                    {
                        label: 'Median WHO',
                        data: chartData.tb.median,
                        borderColor: '#94a3b8',
                        borderDash: [5, 5],
                        borderWidth: 1.5,
                        pointRadius: 0,
                        tension: 0.3,
                    },
                    {
                        label: 'Batas Garis Stunting (-2 SD)',
                        data: chartData.tb.stunting,
                        borderColor: '#e11d48',
                        borderDash: [4, 4],
                        borderWidth: 1.8,
                        pointRadius: 0,
                        tension: 0.3,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
                },
                scales: {
                    y: { grid: { color: '#f1f5f9' }, ticks: { font: { size: 10 } } },
                    x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                }
            }
        });
        @endif
    </script>
</body>
</html>
