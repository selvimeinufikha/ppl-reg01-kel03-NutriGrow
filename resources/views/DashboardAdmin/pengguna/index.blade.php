<!DOCTYPE html>
@php
    $adminName = $adminName ?? (Auth::check() ? Auth::user()->name : 'dr. Siti Nurhaliza, Sp.A');
    $adminRole = $adminRole ?? (Auth::check() ? Auth::user()->role_label : 'Administrator Faskes');
    $faskesName = $faskesName ?? (Auth::check() && Auth::user()->faskes_name ? Auth::user()->faskes_name : 'Puskesmas Gambir');
    \Carbon\Carbon::setLocale('id');
    $tanggalHariIni = $tanggalHariIni ?? \Carbon\Carbon::now()->translatedFormat('l, j F Y');

    $avatarPalette = [
        'bg-rose-50 text-rose-600 border-rose-200/80',
        'bg-sky-50 text-sky-600 border-sky-200/80',
        'bg-pink-50 text-pink-600 border-pink-200/80',
        'bg-amber-50 text-amber-600 border-amber-200/80',
        'bg-indigo-50 text-indigo-600 border-indigo-200/80',
        'bg-emerald-50 text-emerald-600 border-emerald-200/80',
    ];
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Data Pengguna - NutriGrow | Portal Admin Faskes</title>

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
                        medical: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            300: '#7dd3fc',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        @keyframes modalPop {
            from { opacity: 0; transform: scale(0.96) translateY(8px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .animate-modal-pop {
            animation: modalPop 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
    </style>
</head>
<body class="min-h-screen bg-[#f8fafc] font-sans antialiased text-slate-800">

    <!-- Mobile Top Navigation Bar -->
    <div class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-40">
        <div class="flex items-center gap-2">
            <img src="{{ asset('images/nutrigrow-logo.png') }}" alt="NutriGrow" class="h-7 w-auto">
            <span class="text-[10px] font-black uppercase tracking-wider text-[#0284c7] bg-sky-50 px-2 py-0.5 rounded-md">
                PORTAL ADMIN
            </span>
        </div>
        <button type="button" onclick="toggleAdminSidebar()" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer" aria-label="Buka Menu">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>

    <!-- Backdrop Mobile Sidebar -->
    <div id="adminSidebarBackdrop" onclick="toggleAdminSidebar()" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 hidden lg:hidden"></div>

    <div class="min-h-screen flex flex-col lg:flex-row">

        <!-- 1. SIDEBAR NAVIGASI -->
        @include('components.admin-sidebar', ['active' => 'data-pengguna'])

        <!-- 2. MAIN CONTENT AREA -->
        <main class="flex-1 min-w-0 flex flex-col">

            <!-- Top Header Bar -->
            <header class="bg-white border-b border-slate-200/90 px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-4 sticky top-0 z-30">
                <div class="flex items-center gap-4 min-w-0 flex-1">
                    <span class="text-xs font-bold text-slate-700 whitespace-nowrap">
                        Manajemen Pasien &amp; Pengguna
                    </span>
                </div>

                <!-- Right Controls: Notification + Admin Profile -->
                <div class="flex items-center gap-3 shrink-0">
                    <button type="button" onclick="alert('Semua sistem pelacakan pasien aktif & sinkron.')" class="relative p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer" title="Notifikasi">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        <span class="absolute top-1 right-1 px-1 min-w-[14px] h-[14px] rounded-full bg-rose-500 text-white text-[9px] font-bold flex items-center justify-center">{{ $stats['menunggu_verifikasi'] }}</span>
                    </button>

                    <div class="flex items-center gap-2.5 pl-3 border-l border-slate-200">
                        <div class="w-8 h-8 rounded-full bg-[#0369a1] text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-2xs">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <div class="hidden sm:block text-left">
                            <p class="text-xs font-bold text-slate-800 leading-tight">{{ $adminName }}</p>
                            <p class="text-[10px] text-slate-400 leading-tight">{{ $adminRole }}</p>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Body -->
            <div class="p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto space-y-6">

                <!-- Flash Notifications -->
                @if (session('success'))
                    <div id="alertSuccessBanner" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between shadow-xs">
                        <div class="flex items-center gap-3">
                            <div class="w-7 h-7 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <span class="font-bold">{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                @endif

                @if (session('info'))
                    <div id="alertInfoBanner" class="p-4 rounded-2xl bg-sky-50 border border-sky-200 text-sky-800 text-xs flex items-center justify-between shadow-xs">
                        <div class="flex items-center gap-3">
                            <div class="w-7 h-7 rounded-xl bg-sky-500 text-white flex items-center justify-center shrink-0 font-bold">i</div>
                            <span class="font-bold">{{ session('info') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-sky-600 hover:text-sky-800 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1 shadow-xs">
                        <p class="font-bold">Terjadi kesalahan pengisian:</p>
                        <ul class="list-disc list-inside text-rose-700">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Breadcrumb & Title Header -->
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-400 mb-1">
                            <a href="{{ route('admin.dashboard') }}" class="hover:text-sky-600 transition">Portal Faskes</a>
                            <span>&rsaquo;</span>
                            <span class="text-[#0284c7] font-bold">Manajemen Akun &amp; Pasien</span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Data Pengguna</h1>
                        <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
                            Kelola akun pengguna, status kepesertaan Faskes, dan integrasi data profil keluarga balita serta ibu hamil.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <button type="button"
                                onclick="openAddPenggunaModal()"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                            </svg>
                            <span>Tambah Pengguna</span>
                        </button>
                        <a href="{{ route('admin.pengguna.export', request()->query()) }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold shadow-2xs transition">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            <span>Ekspor Data Pasien (XLS)</span>
                        </a>
                    </div>
                </div>

                <!-- =========================================================== -->
                <!-- 4 SUMMARY STAT CARDS                                        -->
                <!-- =========================================================== -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Card 1: Total Akun Pengguna -->
                    <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex flex-col justify-between">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">TOTAL AKUN PENGGUNA</p>
                            <div class="w-8 h-8 rounded-xl bg-sky-50 text-[#0284c7] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-black text-slate-900 tracking-tight">{{ number_format($stats['total_pengguna'], 0, ',', '.') }}</span>
                            <span class="text-xs font-semibold text-slate-500">Pasien / Wali</span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-3 flex items-center gap-1.5">
                            <span class="text-sky-600 font-bold">+{{ $stats['baru_minggu_ini'] }} akun baru</span>
                            <span>minggu ini</span>
                        </p>
                    </div>

                    <!-- Card 2: Terverifikasi NIK / Faskes -->
                    <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex flex-col justify-between">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">TERVERIFIKASI NIK / FASKES</p>
                            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-black text-slate-900 tracking-tight">{{ number_format($stats['terverifikasi_count'], 0, ',', '.') }}</span>
                            <span class="text-xs font-semibold text-slate-500">Akun</span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-3 flex items-center gap-1.5">
                            <span class="text-emerald-600 font-bold">{{ $stats['terverifikasi_pct'] }}% terhubung</span>
                            <span>SatuSehat / KIA</span>
                        </p>
                    </div>

                    <!-- Card 3: Ibu Hamil Aktif -->
                    <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex flex-col justify-between">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">IBU HAMIL AKTIF</p>
                            <div class="w-8 h-8 rounded-xl bg-pink-50 text-[#e11d48] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-black text-slate-900 tracking-tight">{{ number_format($stats['ibu_hamil_aktif'], 0, ',', '.') }}</span>
                            <span class="text-xs font-semibold text-slate-500">Ibu Hamil</span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-3 flex items-center gap-1.5">
                            <span class="text-[#e11d48] font-bold">Terkoneksi</span>
                            <span>riwayat ANC rutin</span>
                        </p>
                    </div>

                    <!-- Card 4: Balita Terdaftar -->
                    <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex flex-col justify-between">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">BALITA TERDAFTAR</p>
                            <div class="w-8 h-8 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-black text-slate-900 tracking-tight">{{ number_format($stats['balita_terdaftar'], 0, ',', '.') }}</span>
                            <span class="text-xs font-semibold text-slate-500">Anak</span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-3 flex items-center gap-1.5">
                            <span class="text-sky-600 font-bold">Aktif jadwal</span>
                            <span>posyandu bulanan</span>
                        </p>
                    </div>
                </div>

                <!-- =========================================================== -->
                <!-- SEARCH & FILTER CARD (AC #1: Cari menurut nama atau email)  -->
                <!-- =========================================================== -->
                <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-2xs space-y-4">
                    <form action="{{ route('admin.pengguna.index') }}" method="GET" id="filterForm" class="flex flex-col lg:flex-row items-stretch lg:items-center gap-3">
                        <input type="hidden" name="tab" value="{{ $activeTab }}">

                        <!-- Search Input Nama / Email -->
                        <div class="relative flex-1">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text"
                                   id="searchInput"
                                   name="search"
                                   value="{{ $filterSearch }}"
                                   placeholder="Cari nama pengguna atau email (dapat juga NIK / nomor HP)..."
                                   class="w-full pl-10 pr-4 py-2.5 text-xs rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition font-medium text-slate-800">
                        </div>

                        <!-- Filter Verifikasi -->
                        <select name="verifikasi" onchange="this.form.submit()" class="px-3.5 py-2.5 text-xs font-semibold text-slate-700 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition">
                            <option value="all" {{ $filterVerifikasi === 'all' ? 'selected' : '' }}>Semua Verifikasi</option>
                            <option value="terverifikasi" {{ $filterVerifikasi === 'terverifikasi' ? 'selected' : '' }}>Terverifikasi Faskes</option>
                            <option value="menunggu" {{ $filterVerifikasi === 'menunggu' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                        </select>

                        <!-- Filter Status Akun -->
                        <select name="status" onchange="this.form.submit()" class="px-3.5 py-2.5 text-xs font-semibold text-slate-700 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition">
                            <option value="all" {{ $filterStatus === 'all' ? 'selected' : '' }}>Semua Status Akun</option>
                            <option value="active" {{ $filterStatus === 'active' ? 'selected' : '' }}>Aktif</option>
                            <option value="inactive" {{ $filterStatus === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                        </select>

                        <div class="flex items-center gap-2 shrink-0">
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0369a1] hover:bg-[#075985] text-white text-xs font-bold shadow-2xs transition cursor-pointer">
                                Cari
                            </button>
                            <a href="{{ route('admin.pengguna.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-600 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                <span>Reset</span>
                            </a>
                        </div>
                    </form>

                    <!-- Filter Pill Tabs -->
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        @php
                            $tabs = [
                                'semua' => ['label' => 'Semua Pengguna', 'count' => $stats['total_pengguna']],
                                'ibu_hamil' => ['label' => 'Ibu Hamil Aktif', 'count' => $stats['ibu_hamil_aktif']],
                                'balita' => ['label' => 'Memiliki Balita', 'count' => $stats['memiliki_balita']],
                                'menunggu_verifikasi' => ['label' => 'Menunggu Verifikasi', 'count' => $stats['menunggu_verifikasi']],
                            ];
                        @endphp

                        @foreach ($tabs as $tabKey => $tabInfo)
                            @php
                                $isTabActive = $activeTab === $tabKey;
                                $tabUrl = route('admin.pengguna.index', array_merge(request()->except('page'), ['tab' => $tabKey]));
                            @endphp
                            <a href="{{ $tabUrl }}"
                               class="px-3.5 py-1.5 rounded-full text-xs font-bold transition {{ $isTabActive ? 'bg-[#0369a1] text-white shadow-2xs' : 'bg-slate-100 hover:bg-slate-200/80 text-slate-600' }}">
                                {{ $tabInfo['label'] }} ({{ $tabInfo['count'] }})
                            </a>
                        @endforeach
                    </div>

                    <p class="text-[11px] font-medium text-slate-500">
                        Menampilkan <span class="font-bold text-slate-800">{{ $penggunaList->count() }}</span> dari <span class="font-bold text-slate-800">{{ $penggunaList->total() }}</span> akun pengguna terdaftar
                        @if ($filterSearch !== '')
                            untuk kata kunci <span class="font-bold text-[#0284c7]">"{{ $filterSearch }}"</span>
                        @endif
                    </p>
                </div>

                <!-- =========================================================== -->
                <!-- TABEL DAFTAR AKUN PENGGUNA (F-19)                           -->
                <!-- =========================================================== -->
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50/90 border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10.5px] font-bold">
                                <tr>
                                    <th class="px-5 py-4">NAMA PENGGUNA</th>
                                    <th class="px-5 py-4">EMAIL &amp; KONTAK</th>
                                    <th class="px-5 py-4 text-center">STATUS VERIFIKASI</th>
                                    <th class="px-5 py-4 text-center">STATUS AKUN</th>
                                    <th class="px-5 py-4">PROFIL KELUARGA</th>
                                    <th class="px-5 py-4 text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($penggunaList as $index => $pengguna)
                                    @php
                                        $detail = $penggunaDetails[$pengguna->id] ?? [];
                                        $paletteClass = $avatarPalette[$index % count($avatarPalette)];
                                        $isTerverifikasi = $detail['is_terverifikasi'] ?? false;
                                        $isActive = ($pengguna->status ?? 'active') === 'active';
                                        $telepon = $pengguna->no_telepon ?: $pengguna->phone;
                                        $kategori = $detail['kategori_label'] ?? 'Pengguna Terdaftar';
                                        $kategoriBadge = match(true) {
                                            str_contains($kategori, 'Ibu Hamil & Balita') => 'bg-pink-50 text-rose-600 border-pink-200',
                                            str_contains($kategori, 'Ibu Hamil') => 'bg-rose-50 text-rose-600 border-rose-200',
                                            str_contains($kategori, 'Ibu') => 'bg-sky-50 text-sky-700 border-sky-200',
                                            default => 'bg-slate-100 text-slate-600 border-slate-200',
                                        };
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 transition group">
                                        <!-- 1. NAMA PENGGUNA -->
                                        <td class="px-5 py-4">
                                            <div class="flex items-center gap-3.5">
                                                @if ($pengguna->foto_profil_url)
                                                    <img src="{{ $pengguna->foto_profil_url }}" alt="{{ $pengguna->name }}" class="w-10 h-10 rounded-full object-cover ring-2 ring-slate-100 shrink-0">
                                                @else
                                                    <div class="w-10 h-10 rounded-full border {{ $paletteClass }} flex items-center justify-center font-extrabold text-xs shrink-0">
                                                        {{ $pengguna->inisial }}
                                                    </div>
                                                @endif
                                                <div class="min-w-0 space-y-1">
                                                    <p class="font-extrabold text-slate-900 text-xs truncate">{{ $pengguna->name }}</p>
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $kategoriBadge }}">
                                                            {{ $kategori }}
                                                        </span>
                                                        @if (!($pengguna->is_registered ?? true))
                                                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border bg-amber-50 text-amber-700 border-amber-200">
                                                                Belum Daftar Aplikasi
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <p class="text-[10.5px] text-slate-400 font-mono flex items-center gap-1">
                                                        <span>NIK:</span>
                                                        <span>{{ $pengguna->nik ?: 'Belum diisi' }}</span>
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- 2. EMAIL & KONTAK -->
                                        <td class="px-5 py-4">
                                            <div class="space-y-1">
                                                <p class="font-semibold {{ $pengguna->email ? 'text-slate-800' : 'text-slate-400 italic' }} text-xs">{{ $pengguna->email ?: 'Belum ada email' }}</p>
                                                @if ($telepon)
                                                    <p class="text-[11px] font-medium text-slate-600 flex items-center gap-1.5">
                                                        <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                                        </svg>
                                                        <span>{{ $telepon }}</span>
                                                    </p>
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[9.5px] font-bold">
                                                        WA Aktif
                                                    </span>
                                                @else
                                                    <span class="text-[11px] text-slate-400 italic">No. HP belum diisi</span>
                                                @endif
                                            </div>
                                        </td>

                                        <!-- 3. STATUS VERIFIKASI -->
                                        <td class="px-5 py-4 text-center whitespace-nowrap">
                                            @if ($isTerverifikasi)
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10.5px] font-bold">
                                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                    </svg>
                                                    <span>Terverifikasi Faskes</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10.5px] font-bold">
                                                    <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                    </svg>
                                                    <span>Menunggu Verifikasi</span>
                                                </span>
                                            @endif
                                        </td>

                                        <!-- 4. STATUS AKUN -->
                                        <td class="px-5 py-4 text-center whitespace-nowrap">
                                            @if ($isActive)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[10.5px] font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                                    <span>Aktif</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[10.5px] font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                    <span>Nonaktif</span>
                                                </span>
                                            @endif
                                        </td>

                                        <!-- 5. PROFIL KELUARGA -->
                                        <td class="px-5 py-4">
                                            <div class="space-y-1 text-[11px]">
                                                @if ($pengguna->anaks->count() > 0)
                                                    <p class="font-bold text-[#0284c7] flex items-center gap-1">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                        </svg>
                                                        <span>{{ $pengguna->anaks->count() }} Balita ({{ $pengguna->anaks->pluck('nama')->take(2)->implode(', ') }})</span>
                                                    </p>
                                                @endif

                                                @if (!empty($detail['kehamilan_aktif']))
                                                    <p class="font-bold text-[#e11d48]">
                                                        Hamil (Gestasi {{ $detail['kehamilan_aktif']['gestasi'] }})
                                                    </p>
                                                @endif

                                                @if ($pengguna->anaks->count() === 0 && empty($detail['kehamilan_aktif']))
                                                    <span class="text-slate-400">Belum ada data keluarga</span>
                                                @endif
                                            </div>
                                        </td>

                                        <!-- 6. AKSI -->
                                        <td class="px-5 py-4 text-center whitespace-nowrap">
                                            <div class="inline-flex items-center justify-center gap-1.5">
                                                <!-- Halaman Detail Data Pengguna untuk Pemeriksaan (PBI-056) -->
                                                <a href="{{ route('admin.pengguna.show', $pengguna->id) }}"
                                                   title="Lihat Data Pengguna untuk Pemeriksaan"
                                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-[#0284c7] border border-sky-200/80 text-[11px] font-bold transition">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                    </svg>
                                                    <span>Pemeriksaan</span>
                                                </a>

                                                <!-- Pratinjau Cepat Detail Profil Modal -->
                                                <button type="button"
                                                        onclick="openDetailModal({{ $pengguna->id }})"
                                                        title="Pratinjau Cepat Profil & Keluarga"
                                                        class="p-2 rounded-xl text-slate-500 hover:text-[#0284c7] hover:bg-sky-50 transition cursor-pointer">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                    </svg>
                                                </button>

                                                <!-- Verifikasi Akun Pengguna (PBI-057) -->
                                                @if (!$isTerverifikasi)
                                                    <button type="button"
                                                            onclick="openConfirmActionModal('verify', '{{ route('admin.pengguna.verify', $pengguna->id) }}', {{ json_encode($pengguna->name) }}, {{ json_encode($pengguna->email) }})"
                                                            title="Verifikasi Akun Pengguna"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 text-[11px] font-bold transition cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                        </svg>
                                                        <span>Verifikasi</span>
                                                    </button>
                                                @endif

                                                <!-- Toggle Status Aktif / Nonaktif dengan Dialog Konfirmasi (PBI-057) -->
                                                <button type="button"
                                                        onclick="openConfirmActionModal('{{ $isActive ? 'deactivate' : 'activate' }}', '{{ route('admin.pengguna.toggle-status', $pengguna->id) }}', {{ json_encode($pengguna->name) }}, {{ json_encode($pengguna->email) }})"
                                                        title="{{ $isActive ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}"
                                                        class="p-2 rounded-xl text-slate-500 hover:text-amber-600 hover:bg-amber-50 transition cursor-pointer">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.636 5.636a9 9 0 1012.728 0M12 3v9"/>
                                                    </svg>
                                                </button>

                                                <!-- Hapus Akun dengan Dialog Konfirmasi (PBI-057) -->
                                                <button type="button"
                                                        onclick="openConfirmActionModal('delete', '{{ route('admin.pengguna.destroy', $pengguna->id) }}', {{ json_encode($pengguna->name) }}, {{ json_encode($pengguna->email) }})"
                                                        title="Hapus Akun Pengguna"
                                                        class="p-2 rounded-xl text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <!-- ACCEPTANCE CRITERIA 2: Tampil pesan hasil kosong jika pengguna tidak ditemukan -->
                                    <tr>
                                        <td colspan="6" class="px-6 py-16 text-center">
                                            <div class="max-w-md mx-auto space-y-3">
                                                <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                                    </svg>
                                                </div>

                                                @if ($filterSearch !== '' || $filterVerifikasi !== 'all' || $filterStatus !== 'all' || $activeTab !== 'semua')
                                                    <h3 class="text-sm font-extrabold text-slate-800">Pengguna tidak ditemukan</h3>
                                                    <p class="text-xs text-slate-500 leading-relaxed">
                                                        Tidak ada akun pengguna yang sesuai dengan pencarian
                                                        @if ($filterSearch !== '')
                                                            <strong class="text-slate-700">"{{ $filterSearch }}"</strong>
                                                        @endif
                                                        berdasarkan nama atau email. Silakan periksa kembali kata kunci atau atur ulang filter.
                                                    </p>
                                                    <div class="pt-2">
                                                        <a href="{{ route('admin.pengguna.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 text-[#0284c7] font-bold text-xs border border-sky-200 transition">
                                                            <span>Tampilkan Semua Pengguna</span>
                                                        </a>
                                                    </div>
                                                @else
                                                    <h3 class="text-sm font-extrabold text-slate-800">Belum ada akun pengguna terdaftar</h3>
                                                    <p class="text-xs text-slate-500 leading-relaxed">
                                                        Daftar akun pengguna saat ini masih kosong. Pengguna yang mendaftar ke sistem akan muncul di tabel ini.
                                                    </p>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Footer -->
                    <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/40 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                        <div>
                            Menampilkan <strong class="text-slate-800">{{ $penggunaList->firstItem() ?? 0 }}</strong> - <strong class="text-slate-800">{{ $penggunaList->lastItem() ?? 0 }}</strong> dari <strong class="text-slate-800">{{ $penggunaList->total() }}</strong> data pengguna
                        </div>
                        <div>
                            {{ $penggunaList->links() }}
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 1: DETAIL PROFIL PENGGUNA (SESUAI SCREENSHOT 2)               -->
    <!-- =================================================================== -->
    <div id="detailModalBackdrop" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs hidden items-center justify-center p-4 overflow-y-auto" onclick="if(event.target === this) closeDetailModal()">
        <div class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden my-8 animate-modal-pop max-h-[90vh] flex flex-col">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-white sticky top-0 z-10">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div id="modalAvatar" class="w-11 h-11 rounded-2xl bg-[#0369a1] text-white flex items-center justify-center font-black text-sm shrink-0 shadow-xs">
                        --
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="modalUserName" class="text-base font-extrabold text-slate-900 truncate">-</h2>
                            <span id="modalVerifikasiBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                -
                            </span>
                        </div>
                        <p id="modalUserSubtitle" class="text-xs text-slate-500 font-medium truncate mt-0.5">-</p>
                    </div>
                </div>
                <button type="button" onclick="closeDetailModal()" class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Modal Body (Scrollable) -->
            <div class="p-6 space-y-4 overflow-y-auto text-xs bg-slate-50/40">

                <!-- Card 1: Profil Identitas Pasien -->
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2 font-extrabold text-slate-800 text-xs">
                            <svg class="w-4 h-4 text-[#0284c7]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            <span>Profil Identitas Pasien</span>
                        </div>
                        <span id="modalNoKia" class="text-[11px] font-semibold text-slate-500 font-mono">ID KIA: -</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-1">
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-medium">Nomor Induk Kependudukan (NIK)</p>
                            <p id="modalNik" class="font-bold text-slate-900 mt-0.5 font-mono">-</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-medium">Tempat, Tanggal Lahir</p>
                            <p id="modalTtl" class="font-bold text-slate-900 mt-0.5">-</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-medium">Golongan Darah &amp; Rhesus</p>
                            <p id="modalGolDarah" class="font-bold text-slate-900 mt-0.5">-</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-medium">Kontak WhatsApp &amp; Telp</p>
                            <p id="modalTelepon" class="font-bold text-emerald-700 mt-0.5">-</p>
                        </div>
                        <div class="sm:col-span-2">
                            <p class="text-[10.5px] text-slate-400 font-medium">Alamat KTP &amp; Domisili</p>
                            <p id="modalAlamat" class="font-bold text-slate-800 mt-0.5">-</p>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Data Pasangan (Suami / Wali) -->
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-2xs space-y-3">
                    <div class="flex items-center gap-2 font-extrabold text-slate-800 text-xs">
                        <svg class="w-4 h-4 text-[#e11d48]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                        </svg>
                        <span>Data Pasangan (Suami / Wali)</span>
                    </div>

                    <div id="modalPasanganGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-1">
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-medium">Nama Suami / Kepala Keluarga</p>
                            <p id="modalPasanganNama" class="font-bold text-slate-900 mt-0.5">-</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-medium">NIK Suami</p>
                            <p id="modalPasanganNik" class="font-bold text-slate-900 mt-0.5 font-mono">-</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-medium">No. HP Suami</p>
                            <p id="modalPasanganHp" class="font-bold text-slate-900 mt-0.5">-</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-medium">Pekerjaan</p>
                            <p id="modalPasanganPekerjaan" class="font-bold text-slate-900 mt-0.5">-</p>
                        </div>
                    </div>
                    <p id="modalPasanganEmpty" class="hidden text-xs text-slate-400 italic">Belum ada data pasangan yang tercatat oleh pengguna.</p>
                </div>

                <!-- Card 3: Data Kehamilan Aktif (ANC) -->
                <div class="rounded-2xl p-4 sm:p-5 bg-rose-50/50 border border-rose-200/70 space-y-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 font-extrabold text-[#be123c] text-xs">
                            <svg class="w-4 h-4 text-[#e11d48]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            <span>Data Kehamilan Aktif (ANC)</span>
                        </div>
                        <span id="modalRisikoBadge" class="hidden px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold">
                            -
                        </span>
                    </div>

                    <div id="modalKehamilanGrid" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div class="bg-white rounded-xl p-3 border border-rose-100">
                            <p class="text-[10px] text-slate-400 font-medium">Gestasi</p>
                            <p id="modalGestasi" class="font-extrabold text-slate-900 mt-0.5">-</p>
                        </div>
                        <div class="bg-white rounded-xl p-3 border border-rose-100">
                            <p class="text-[10px] text-slate-400 font-medium">HPHT</p>
                            <p id="modalHpht" class="font-extrabold text-slate-900 mt-0.5">-</p>
                        </div>
                        <div class="bg-white rounded-xl p-3 border border-rose-100">
                            <p class="text-[10px] text-slate-400 font-medium">Tafsiran Persalinan</p>
                            <p id="modalHpl" class="font-extrabold text-[#e11d48] mt-0.5">-</p>
                        </div>
                        <div class="bg-white rounded-xl p-3 border border-rose-100">
                            <p class="text-[10px] text-slate-400 font-medium">Kunjungan Terakhir</p>
                            <p id="modalAncTerakhir" class="font-extrabold text-slate-900 mt-0.5">-</p>
                        </div>
                    </div>

                    <p id="modalKehamilanEmpty" class="hidden text-xs text-slate-500 italic">Tidak ada data kehamilan aktif untuk pengguna ini.</p>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                        <a id="modalAncHistoryBtn"
                           href="{{ Route::has('admin.pemeriksaan.index') ? route('admin.pemeriksaan.index') : '#' }}"
                           class="hidden inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white hover:bg-rose-50 text-[#be123c] border border-rose-200 text-xs font-bold transition">
                            <span>Lihat Riwayat ANC</span>
                        </a>
                        <a id="modalAncBtn"
                           href="{{ Route::has('admin.pemeriksaan.index') ? route('admin.pemeriksaan.index') : '#' }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#be123c] hover:bg-[#9f1239] text-white text-xs font-bold shadow-2xs transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>+ Catat Pemeriksaan Kehamilan (ANC)</span>
                        </a>
                    </div>
                </div>

                <!-- Card 4: Data Anak & Balita Terdaftar -->
                <div class="rounded-2xl p-4 sm:p-5 bg-sky-50/50 border border-sky-200/70 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 font-extrabold text-[#0369a1] text-xs">
                            <svg class="w-4 h-4 text-[#0284c7]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span id="modalAnakTitle">Data Anak &amp; Balita Terdaftar (0 Anak)</span>
                        </div>
                        <span class="text-[10.5px] font-bold text-[#0284c7]">KIA Online Faskes</span>
                    </div>

                    <div id="modalAnakList" class="space-y-2.5"></div>
                </div>

                <!-- Card 5: Riwayat & Audit Pengguna -->
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-2xs space-y-2 text-[11px]">
                    <p class="font-extrabold text-slate-800 text-xs mb-1">Riwayat &amp; Audit Pengguna</p>
                    <div class="flex items-center justify-between text-slate-500">
                        <span>Terdaftar di aplikasi:</span>
                        <span id="modalTerdaftarPada" class="font-semibold text-slate-800">-</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-500">
                        <span>Email Akun:</span>
                        <span id="modalEmailAudit" class="font-semibold text-slate-800 font-mono">-</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-500">
                        <span>Pembaruan Terakhir:</span>
                        <span id="modalDiperbaruiPada" class="font-semibold text-slate-800">-</span>
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <a id="modalFullDetailLink"
                       href="#"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-2xs transition">
                        <span>Buka Halaman Data Pemeriksaan Lengkap</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>

            </div>
        </div>
    </div>

    @include('DashboardAdmin.pengguna._confirm-action-modal')

    <!-- =================================================================== -->
    <!-- MODAL 2: TAMBAH PENGGUNA / PASIEN BARU OLEH NAKES / ADMIN           -->
    <!-- =================================================================== -->
    <div id="addPenggunaModalBackdrop" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs hidden items-center justify-center p-4 overflow-y-auto" onclick="if(event.target === this) closeAddPenggunaModal()">
        <div class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden my-8 animate-modal-pop max-h-[92vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-white sticky top-0 z-10">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Tambah Data Pengguna / Pasien</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Pasien yang belum mendaftar di aplikasi tetap dapat dicatat data kehamilan, anak, dan pemeriksaannya sekarang.
                    </p>
                </div>
                <button type="button" onclick="closeAddPenggunaModal()" class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form action="{{ route('admin.pengguna.store') }}" method="POST" class="p-6 space-y-4 overflow-y-auto text-xs bg-slate-50/40">
                @csrf
                <input type="hidden" name="_form_type" value="admin_add_pengguna">

                @if ($errors->any() && old('_form_type') === 'admin_add_pengguna')
                    <div class="rounded-2xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-700">
                        <p class="font-bold text-rose-800 mb-1">Gagal menyimpan data pengguna:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="bg-sky-50/70 border border-sky-200/80 rounded-2xl p-3.5 text-[11px] text-sky-800 leading-relaxed">
                    <strong>Sinkronisasi Otomatis:</strong> Isi <strong>Email</strong> atau <strong>NIK</strong> pasien jika tersedia. Saat pasien mendaftar akun nanti menggunakan Email atau NIK tersebut, seluruh riwayat pemeriksaannya akan langsung terhubung ke akunnya.
                </div>

                <div class="bg-white rounded-2xl p-4 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Nama Lengkap Pasien <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Ibu Rina Wati"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-sky-500">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">NIK (Disarankan untuk Klaim Akun)</label>
                        <input type="text" name="nik" value="{{ old('nik') }}" maxlength="20" placeholder="16 digit NIK"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-mono text-slate-800 focus:outline-none focus:border-sky-500">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Email (Opsional)</label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="Kosongkan jika belum punya email"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-sky-500">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">No. Telepon / WhatsApp</label>
                        <input type="text" name="no_telepon" value="{{ old('no_telepon') }}" maxlength="25" placeholder="08..."
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-sky-500">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" max="{{ date('Y-m-d', strtotime('-1 day')) }}"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-sky-500">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">No. Buku KIA</label>
                        <input type="text" name="no_kia" value="{{ old('no_kia') }}" maxlength="30" placeholder="Opsional"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-sky-500">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Golongan Darah</label>
                        <select name="golongan_darah" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-sky-500">
                            <option value="">-- Pilih (Opsional) --</option>
                            <option value="A" {{ old('golongan_darah') === 'A' ? 'selected' : '' }}>A</option>
                            <option value="B" {{ old('golongan_darah') === 'B' ? 'selected' : '' }}>B</option>
                            <option value="AB" {{ old('golongan_darah') === 'AB' ? 'selected' : '' }}>AB</option>
                            <option value="O" {{ old('golongan_darah') === 'O' ? 'selected' : '' }}>O</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Alamat Domisili</label>
                        <textarea name="alamat" rows="2" placeholder="Alamat lengkap pasien..."
                                  class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-sky-500">{{ old('alamat') }}</textarea>
                    </div>
                </div>

                <!-- Optional: Data Kehamilan Awal -->
                <div class="bg-rose-50/40 rounded-2xl p-4 border border-rose-200/70 space-y-3">
                    <label class="inline-flex items-center gap-2 font-extrabold text-rose-800 cursor-pointer">
                        <input type="checkbox" id="toggleTambahKehamilan" name="tambah_kehamilan" value="1"
                               {{ old('tambah_kehamilan') ? 'checked' : '' }}
                               onchange="document.getElementById('addKehamilanFields').classList.toggle('hidden', !this.checked)"
                               class="rounded border-rose-300 text-rose-600 focus:ring-rose-500">
                        <span>Tambahkan Data Kehamilan Awal (agar bisa langsung dicatat pemeriksaan ANC)</span>
                    </label>
                    <div id="addKehamilanFields" class="{{ old('tambah_kehamilan') ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Status Gravida</label>
                            <input type="text" name="gravida" value="{{ old('gravida', 'G1P0A0') }}" placeholder="Contoh: G1P0A0"
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">HPHT</label>
                            <input type="date" name="hpht" value="{{ old('hpht') }}" max="{{ date('Y-m-d') }}"
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                        </div>
                    </div>
                </div>

                <!-- Optional: Data Anak Awal -->
                <div class="bg-sky-50/40 rounded-2xl p-4 border border-sky-200/70 space-y-3">
                    <label class="inline-flex items-center gap-2 font-extrabold text-sky-900 cursor-pointer">
                        <input type="checkbox" id="toggleTambahAnak" name="tambah_anak" value="1"
                               {{ old('tambah_anak') ? 'checked' : '' }}
                               onchange="document.getElementById('addAnakFields').classList.toggle('hidden', !this.checked)"
                               class="rounded border-sky-300 text-sky-600 focus:ring-sky-500">
                        <span>Tambahkan Data Anak Awal (agar bisa langsung dicatat pengukuran balita)</span>
                    </label>
                    <div id="addAnakFields" class="{{ old('tambah_anak') ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nama Anak</label>
                            <input type="text" name="anak_nama" value="{{ old('anak_nama') }}" placeholder="Nama anak"
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Jenis Kelamin</label>
                            <select name="anak_jenis_kelamin" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                                <option value="">-- Pilih --</option>
                                <option value="Laki-laki" {{ old('anak_jenis_kelamin') === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                                <option value="Perempuan" {{ old('anak_jenis_kelamin') === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tanggal Lahir Anak</label>
                            <input type="date" name="anak_tanggal_lahir" value="{{ old('anak_tanggal_lahir') }}" max="{{ date('Y-m-d') }}"
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" onclick="closeAddPenggunaModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                        Simpan Data Pengguna
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddPenggunaModal() {
            const m = document.getElementById('addPenggunaModalBackdrop');
            if (!m) return;
            m.classList.remove('hidden');
            m.classList.add('flex');
        }
        function closeAddPenggunaModal() {
            const m = document.getElementById('addPenggunaModalBackdrop');
            if (!m) return;
            m.classList.add('hidden');
            m.classList.remove('flex');
        }
        @if ($errors->any() && old('_form_type') === 'admin_add_pengguna')
            document.addEventListener('DOMContentLoaded', openAddPenggunaModal);
        @endif
    </script>

    <script>
        const penggunaDetails = @json($penggunaDetails);
        const basePemeriksaanUrl = @json(Route::has('admin.pemeriksaan.index') ? route('admin.pemeriksaan.index') : '#');
        const basePengukuranUrl = @json(Route::has('admin.pengukuran.index') ? route('admin.pengukuran.index') : '#');
        const basePenggunaUrl = @json(route('admin.pengguna.index'));

        function openDetailModal(userId) {
            const data = penggunaDetails[userId];
            if (!data) return;

            document.getElementById('modalAvatar').textContent = data.inisial || '--';
            document.getElementById('modalUserName').textContent = data.name || '-';
            document.getElementById('modalUserSubtitle').textContent = (data.kategori_label || 'Pengguna') + ' • ' + (data.faskes_name || 'Puskesmas');

            const fullDetailLink = document.getElementById('modalFullDetailLink');
            if (fullDetailLink) {
                fullDetailLink.href = `${basePenggunaUrl}/${encodeURIComponent(data.id)}`;
            }

            const badge = document.getElementById('modalVerifikasiBadge');
            badge.textContent = data.status_verifikasi;
            if (data.is_terverifikasi) {
                badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
            } else {
                badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200';
            }

            document.getElementById('modalNoKia').textContent = 'ID KIA: ' + (data.no_kia || '-');
            document.getElementById('modalNik').textContent = data.nik || '-';
            document.getElementById('modalTtl').textContent = data.ttl || '-';
            document.getElementById('modalGolDarah').textContent = data.golongan_darah || '-';
            document.getElementById('modalTelepon').textContent = data.telepon || '-';
            document.getElementById('modalAlamat').textContent = data.alamat || '-';

            // Pasangan
            const pasanganGrid = document.getElementById('modalPasanganGrid');
            const pasanganEmpty = document.getElementById('modalPasanganEmpty');
            if (data.pasangan) {
                pasanganGrid.classList.remove('hidden');
                pasanganEmpty.classList.add('hidden');
                document.getElementById('modalPasanganNama').textContent = data.pasangan.nama;
                document.getElementById('modalPasanganNik').textContent = data.pasangan.nik;
                document.getElementById('modalPasanganHp').textContent = data.pasangan.no_hp;
                document.getElementById('modalPasanganPekerjaan').textContent = data.pasangan.pekerjaan;
            } else {
                pasanganGrid.classList.add('hidden');
                pasanganEmpty.classList.remove('hidden');
            }

            // Kehamilan Aktif
            const kehamilanGrid = document.getElementById('modalKehamilanGrid');
            const kehamilanEmpty = document.getElementById('modalKehamilanEmpty');
            const risikoBadge = document.getElementById('modalRisikoBadge');
            const ancBtn = document.getElementById('modalAncBtn');
            const ancHistoryBtn = document.getElementById('modalAncHistoryBtn');
            if (data.kehamilan_aktif) {
                kehamilanGrid.classList.remove('hidden');
                kehamilanEmpty.classList.add('hidden');
                document.getElementById('modalGestasi').textContent = data.kehamilan_aktif.gestasi;
                document.getElementById('modalHpht').textContent = data.kehamilan_aktif.hpht;
                document.getElementById('modalHpl').textContent = data.kehamilan_aktif.hpl;
                document.getElementById('modalAncTerakhir').textContent = data.kehamilan_aktif.kunjungan_terakhir;
                if (data.kehamilan_aktif.risiko_label) {
                    risikoBadge.textContent = 'Perhatian: ' + data.kehamilan_aktif.risiko_label;
                    risikoBadge.classList.remove('hidden');
                } else {
                    risikoBadge.classList.add('hidden');
                }
                if (ancBtn && basePemeriksaanUrl !== '#') {
                    ancBtn.classList.remove('hidden');
                    ancBtn.href = `${basePemeriksaanUrl}?kehamilan_id=${encodeURIComponent(data.kehamilan_aktif.id)}&open_modal=1`;
                }
                if (ancHistoryBtn && basePemeriksaanUrl !== '#') {
                    ancHistoryBtn.classList.remove('hidden');
                    ancHistoryBtn.href = `${basePemeriksaanUrl}?kehamilan_id=${encodeURIComponent(data.kehamilan_aktif.id)}`;
                }
            } else {
                kehamilanGrid.classList.add('hidden');
                kehamilanEmpty.classList.remove('hidden');
                risikoBadge.classList.add('hidden');
                if (ancBtn) ancBtn.classList.add('hidden');
                if (ancHistoryBtn) {
                    if ((data.total_anc_count || 0) > 0 && basePemeriksaanUrl !== '#') {
                        ancHistoryBtn.classList.remove('hidden');
                        ancHistoryBtn.href = `${basePemeriksaanUrl}?user_id=${encodeURIComponent(data.id)}`;
                    } else {
                        ancHistoryBtn.classList.add('hidden');
                    }
                }
            }

            // Anak & Balita
            const anakList = data.anaks || [];
            document.getElementById('modalAnakTitle').textContent = `Data Anak & Balita Terdaftar (${anakList.length} Anak)`;
            const anakContainer = document.getElementById('modalAnakList');
            anakContainer.innerHTML = '';

            if (anakList.length === 0) {
                anakContainer.innerHTML = '<p class="text-xs text-slate-500 italic">Belum ada data anak / balita terdaftar.</p>';
            } else {
                anakList.forEach(function (anak) {
                    const card = document.createElement('div');
                    card.className = 'bg-white rounded-2xl p-3.5 border border-sky-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3';
                    const riwayatHref = basePengukuranUrl !== '#' ? `${basePengukuranUrl}?filter_anak=${encodeURIComponent(anak.id)}` : '#';
                    const catatHref = basePengukuranUrl !== '#' ? `${basePengukuranUrl}?anak_id=${encodeURIComponent(anak.id)}&open_modal=1` : '#';
                    card.innerHTML = `
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-full bg-sky-100 text-[#0284c7] flex items-center justify-center font-extrabold text-xs shrink-0">${escapeHtml(anak.inisial)}</div>
                            <div class="min-w-0 space-y-1">
                                <p class="font-extrabold text-slate-900 truncate">${escapeHtml(anak.nama)}</p>
                                <p class="text-[11px] text-slate-500">${escapeHtml(anak.jenis_kelamin)} • ${escapeHtml(anak.usia)} • NIK: ${escapeHtml(anak.nik)}</p>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-bold">BB: ${escapeHtml(anak.bb)}</span>
                                    <span class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 text-[10px] font-bold">TB: ${escapeHtml(anak.tb)}</span>
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-bold">${escapeHtml(anak.status_gizi)}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                            <a href="${riwayatHref}"
                               class="inline-flex items-center justify-center px-3 py-2 rounded-full bg-white hover:bg-sky-50 text-[#0369a1] border border-sky-200 text-[11px] font-bold transition">
                                <span>Riwayat (${escapeHtml(anak.riwayat_count ?? 0)})</span>
                            </a>
                            <a href="${catatHref}"
                               class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-full bg-[#0369a1] hover:bg-[#075985] text-white text-[11px] font-bold transition">
                                <span>+ Catat Pengukuran Balita</span>
                            </a>
                        </div>
                    `;
                    anakContainer.appendChild(card);
                });
            }

            // Audit
            document.getElementById('modalTerdaftarPada').textContent = data.terdaftar_pada || '-';
            document.getElementById('modalEmailAudit').textContent = data.email || '-';
            document.getElementById('modalDiperbaruiPada').textContent = data.diperbarui_pada || '-';

            const backdrop = document.getElementById('detailModalBackdrop');
            backdrop.classList.remove('hidden');
            backdrop.classList.add('flex');
        }

        function closeDetailModal() {
            const backdrop = document.getElementById('detailModalBackdrop');
            backdrop.classList.add('hidden');
            backdrop.classList.remove('flex');
        }

        function escapeHtml(text) {
            if (text === null || text === undefined) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeDetailModal();
            }
        });
    </script>
</body>
</html>
