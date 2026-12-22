<!DOCTYPE html>
@php
    $user = Auth::user();
    $isSuperAdmin = $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
    $adminName = $adminName ?? ($user ? $user->name : 'dr. Siti Nurhaliza, Sp.A');
    $adminEmail = $adminEmail ?? ($user ? $user->email : 'admin@nutrigrow.id');
    $adminRole = $adminRole ?? ($isSuperAdmin ? 'Super Administrator' : ($user && $user->role === 'nakes' ? 'Tenaga Kesehatan (Bidan/Dokter)' : 'Administrator Faskes'));
    $faskesName = $faskesName ?? ($user && $user->faskes_name ? $user->faskes_name : 'Puskesmas Gambir');
    $nipStr = $nipStr ?? ($user && $user->nip_str ? $user->nip_str : 'STR-19880412-2023-019');
    \Carbon\Carbon::setLocale('id');
    $tanggalHariIni = $tanggalHariIni ?? \Carbon\Carbon::now()->translatedFormat('l, j F Y');
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Data Informasi Nutrisi - NutriGrow | Portal Admin Nakes</title>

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
</head>
<body class="min-h-screen bg-[#f8fafc] font-sans antialiased text-slate-800">

    <!-- Mobile Top Navigation Bar -->
    <div class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-40">
        <div class="flex items-center gap-2">
            <img src="{{ asset('images/nutrigrow-logo.png') }}" alt="NutriGrow" class="h-7 w-auto">
            <span class="text-[10px] font-black uppercase tracking-wider text-[#0284c7] bg-sky-50 px-2 py-0.5 rounded-md">
                PORTAL NAKES
            </span>
        </div>
        <button
            type="button"
            onclick="toggleAdminSidebar()"
            class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer"
            aria-label="Buka Menu"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>

    <!-- Backdrop for Mobile Sidebar -->
    <div id="adminSidebarBackdrop" onclick="toggleAdminSidebar()" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 hidden lg:hidden"></div>

    <div class="min-h-screen flex flex-col lg:flex-row">

        <!-- =============================================================== -->
        <!-- 1. SIDEBAR NAVIGASI (TERPUSAT, KONSISTEN & UNIFIED)             -->
        <!-- =============================================================== -->
        @include('components.admin-sidebar', ['active' => 'informasi-nutrisi'])


        <!-- =============================================================== -->
        <!-- 2. MAIN CONTENT AREA (PERSIS MOCKUP SCREENSHOT BARU)            -->
        <!-- =============================================================== -->
        <main class="flex-1 min-w-0 flex flex-col justify-between">

            <!-- Top Header Bar -->
            <header class="bg-white border-b border-slate-200 px-4 sm:px-6 lg:px-8 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sticky top-0 z-30">
                <!-- Breadcrumbs & Database Tag -->
                <div class="flex items-center gap-2 text-xs text-slate-500 flex-wrap">
                    <span class="font-medium text-slate-400">Portal Faskes</span>
                    <span>/</span>
                    <span class="font-medium text-slate-400">Monitoring Klinis</span>
                    <span>/</span>
                    <span class="font-bold text-slate-800">Rekomendasi Gizi</span>
                    <span class="text-slate-300">•</span>
                    <span class="text-[10px] font-bold text-rose-600 uppercase tracking-wider">DATABASE GIZI &amp; PANGAN REKOMENDASI KLINIS</span>
                    <span class="text-[10px] text-slate-400">• Kemenkes RI TKPI 2024</span>
                </div>

                <!-- Right Elements: Search, Notifications, Profile Dropdown -->
                <div class="flex items-center gap-3 self-end sm:self-auto">
                    <!-- Search Input -->
                    <div class="relative w-48 sm:w-64">
                        <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <form method="GET" action="{{ route('admin.informasi-nutrisi.index') }}">
                            <input
                                type="text"
                                name="q"
                                value="{{ $searchTerm ?? '' }}"
                                placeholder="Cari nama menu atau bahan pangan..."
                                class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-700 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-sky-500 transition"
                            />
                        </form>
                    </div>

                    <!-- Notification -->
                    <a href="{{ route('informasi-nutrisi.index') }}" target="_blank" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-[#e11d48] border border-rose-200/80 text-[11px] font-bold transition" title="Lihat tampilan Rekomendasi Nutrisi di Portal Pengguna">
                        <span>Lihat di Portal Pengguna</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>

                    <!-- Profile Info -->
                    <div class="flex items-center gap-2 pl-2 border-l border-slate-200">
                        <div class="text-right hidden sm:block">
                            <span class="text-xs font-bold text-slate-800 block">{{ $adminName }}</span>
                            <span class="text-[10px] text-slate-400 block">{{ $adminRole }}</span>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-[#0284c7] text-white flex items-center justify-center font-bold text-xs shadow-xs">
                            {{ substr($adminName, 0, 1) }}
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Body Content -->
            <div class="p-4 sm:p-6 lg:p-8 space-y-6 flex-1">

                <!-- Alert Flash Messages -->
                @if(session('success'))
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-start justify-between gap-3">
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                        <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 font-bold">&times;</button>
                    </div>
                @endif

                <!-- Title & Top Action Buttons -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                            Data Informasi Nutrisi
                        </h1>
                        <p class="text-xs sm:text-[13px] text-slate-500 mt-1 leading-relaxed max-w-3xl">
                            Kelola basis data pangan, densitas gizi makro &amp; mikro, serta parameter AKG sebagai acuan algoritma rekomendasi gizi presisi bagi ibu hamil dan balita.
                        </p>
                    </div>

                    <div class="flex items-center gap-2.5 flex-wrap">
                        <button type="button" onclick="openAddNutrisiModal()" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-md shadow-sky-600/20 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                            </svg>
                            <span>Tambah Informasi Nutrisi</span>
                        </button>
                    </div>
                </div>

                <!-- 4 KPI CARDS (100% DATA RIIL DARI DATABASE) -->
                @php
                    $stats = $nutrisiStats ?? [
                        'total' => $nutrisis->count(),
                        'bulan_ini' => 0,
                        'anak' => $nutrisis->where('kategori_fase', 'Tumbuh Kembang Anak')->count(),
                        'ibu_pra_hamil' => $nutrisis->whereIn('kategori_fase', ['Persiapan Kehamilan', 'Masa Kehamilan', 'Ibu Menyusui'])->count(),
                        'persiapan_hamil' => $nutrisis->where('kategori_fase', 'Persiapan Kehamilan')->count(),
                        'masa_hamil' => $nutrisis->where('kategori_fase', 'Masa Kehamilan')->count(),
                        'ibu_menyusui' => $nutrisis->where('kategori_fase', 'Ibu Menyusui')->count(),
                        'aktif' => $nutrisis->count(),
                    ];
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- KPI 1 -->
                    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">TOTAL MENU / PANGAN</span>
                            <div class="w-8 h-8 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                                🍽️
                            </div>
                        </div>
                        <div class="mt-2">
                            <div class="text-2xl sm:text-3xl font-black text-slate-900">{{ $stats['total'] }}</div>
                            <div class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                                <span class="text-emerald-600 font-bold">{{ $stats['bulan_ini'] > 0 ? '+' . $stats['bulan_ini'] . ' bulan ini' : 'Katalog terpusat' }}</span>
                                <span>• Standar TKPI Kemenkes</span>
                            </div>
                        </div>
                    </div>

                    <!-- KPI 2 -->
                    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">FASE ANAK &amp; MPASI</span>
                            <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                                👶
                            </div>
                        </div>
                        <div class="mt-2">
                            <div class="text-2xl sm:text-3xl font-black text-slate-900">{{ $stats['anak'] }} <span class="text-xs font-normal text-slate-400">Pangan</span></div>
                            <div class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1.5">
                                <span>Protein Hewani &amp; Zn</span>
                                <span class="px-1.5 py-0.5 bg-blue-50 text-blue-700 rounded text-[9.5px] font-bold">Cegah Stunting</span>
                            </div>
                        </div>
                    </div>

                    <!-- KPI 3 -->
                    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">IBU HAMIL, MENYUSUI &amp; PRA-HAMIL</span>
                            <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                                🤰
                            </div>
                        </div>
                        <div class="mt-2">
                            <div class="text-2xl sm:text-3xl font-black text-rose-600">{{ $stats['ibu_pra_hamil'] }} <span class="text-xs font-normal text-slate-400">Menu</span></div>
                            <div class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1.5">
                                <span>Folat, Kalsium &amp; Fe</span>
                                <span class="px-1.5 py-0.5 bg-rose-50 text-rose-700 rounded text-[9.5px] font-bold">Cegah KEK</span>
                            </div>
                        </div>
                    </div>

                    <!-- KPI 4 -->
                    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">STATUS SINKRONISASI</span>
                            <div class="w-8 h-8 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                                📋
                            </div>
                        </div>
                        <div class="mt-2">
                            <div class="text-2xl sm:text-3xl font-black text-slate-900">{{ $stats['aktif'] }} <span class="text-xs text-slate-400">Tayang</span></div>
                            <div class="text-[11px] text-slate-400 mt-0.5 flex items-center justify-between">
                                <span class="text-emerald-600 font-bold">100% Sinkron ke Pengguna</span>
                                <span class="text-slate-400">Live DB</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FILTER BAR (Search, Kondisi, Status, Sort & Phase Pills) -->
                <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs space-y-4">
                    <form method="GET" action="{{ route('admin.informasi-nutrisi.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                        <!-- Search input -->
                        <div class="sm:col-span-5 relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input type="text" name="q" value="{{ $searchTerm ?? '' }}" placeholder="Cari nama menu, bahan p..." class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500">
                        </div>

                        <!-- Kondisi Sasaran Dropdown -->
                        <div class="sm:col-span-3">
                            <select name="kondisi" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-500">
                                <option value="">Semua Kondisi Sasaran</option>
                                @foreach($daftarKondisi as $kKey => $kLabel)
                                    <option value="{{ $kKey }}" {{ ($activeKondisi ?? '') === $kKey ? 'selected' : '' }}>{{ $kKey }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Status Dropdown -->
                        <div class="sm:col-span-2">
                            <select class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-500">
                                <option value="">Semua Status</option>
                                <option value="aktif" selected>Aktif</option>
                                <option value="review">Review Medis</option>
                            </select>
                        </div>

                        <!-- Sort & Reset -->
                        <div class="sm:col-span-2 flex items-center gap-2">
                            <button type="submit" class="w-full py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs flex items-center justify-center gap-1">
                                <span>Paling Baru Diperbarui</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <a href="{{ route('admin.informasi-nutrisi.index') }}" class="p-2 border border-slate-200 rounded-xl hover:bg-slate-50 text-slate-500" title="Reset">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </a>
                        </div>
                    </form>

                    <!-- FASE SASARAN PILLS RIIL -->
                    <div class="flex items-center gap-2 flex-wrap pt-2 border-t border-slate-100 text-xs">
                        <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider mr-1">FASE SASARAN:</span>
                        
                        <a href="{{ route('admin.informasi-nutrisi.index') }}" class="px-3 py-1 rounded-full text-xs font-bold transition {{ empty($activeFase) ? 'bg-[#0284c7] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Semua Fase ({{ $stats['total'] }})
                        </a>

                        <a href="{{ route('admin.informasi-nutrisi.index', ['fase' => 'Persiapan Kehamilan']) }}" class="px-3 py-1 rounded-full text-xs font-semibold transition {{ ($activeFase ?? '') === 'Persiapan Kehamilan' ? 'bg-[#0284c7] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Persiapan Kehamilan ({{ $stats['persiapan_hamil'] }})
                        </a>

                        <a href="{{ route('admin.informasi-nutrisi.index', ['fase' => 'Masa Kehamilan']) }}" class="px-3 py-1 rounded-full text-xs font-semibold transition {{ ($activeFase ?? '') === 'Masa Kehamilan' ? 'bg-[#0284c7] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Masa Kehamilan ({{ $stats['masa_hamil'] }})
                        </a>

                        <a href="{{ route('admin.informasi-nutrisi.index', ['fase' => 'Ibu Menyusui']) }}" class="px-3 py-1 rounded-full text-xs font-semibold transition {{ ($activeFase ?? '') === 'Ibu Menyusui' ? 'bg-[#0284c7] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Ibu Menyusui ({{ $stats['ibu_menyusui'] }})
                        </a>

                        <a href="{{ route('admin.informasi-nutrisi.index', ['fase' => 'Tumbuh Kembang Anak']) }}" class="px-3 py-1 rounded-full text-xs font-semibold transition {{ ($activeFase ?? '') === 'Tumbuh Kembang Anak' ? 'bg-[#0284c7] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Tumbuh Kembang Anak ({{ $stats['anak'] }})
                        </a>
                    </div>
                </div>

                <!-- TABLE: DATA INFORMASI NUTRISI (Persis Tabel di Mockup Screenshot Baru) -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-[10.5px] uppercase font-bold tracking-wider text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-5 py-3.5">NAMA MENU / BAHAN PANGAN</th>
                                    <th class="px-4 py-3.5">KANDUNGAN GIZI KUNCI (PER PORSI)</th>
                                    <th class="px-4 py-3.5">KATEGORI FASE</th>
                                    <th class="px-4 py-3.5">KONDISI SASARAN</th>
                                    <th class="px-4 py-3.5">STATUS</th>
                                    <th class="px-5 py-3.5 text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium">
                                @forelse($nutrisis as $item)
                                    <tr class="hover:bg-slate-50/70 transition">
                                        <!-- Nama Menu & Porsi -->
                                        <td class="px-5 py-4">
                                            <div class="flex items-start gap-3">
                                                <div class="w-8 h-8 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0 font-bold">
                                                    🥗
                                                </div>
                                                <div>
                                                    <span class="font-extrabold text-slate-900 block leading-snug">{{ $item->nama_bahan_menu }}</span>
                                                    <span class="text-[11px] text-slate-400 block mt-0.5">Porsi: Standar rekomendasi klinis</span>
                                                    <span class="text-[10px] text-slate-400 italic block">{{ Str::limit($item->saran_penggunaan, 45) }}</span>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Kandungan Gizi Kunci -->
                                        <td class="px-4 py-4">
                                            <div class="space-y-1">
                                                <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-sky-50 text-sky-800 text-[10px] font-bold">
                                                    <span>⚡ {{ $item->kandungan_gizi }}</span>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Kategori Fase -->
                                        <td class="px-4 py-4">
                                            @php
                                                $faseIcon = match($item->kategori_fase) {
                                                    'Persiapan Kehamilan' => '❤️',
                                                    'Masa Kehamilan' => '🤰',
                                                    'Ibu Menyusui' => '🍼',
                                                    'Tumbuh Kembang Anak' => '👶',
                                                    default => '🥗',
                                                };
                                            @endphp
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-sky-700">
                                                <span>{{ $faseIcon }}</span>
                                                <span>{{ $item->kategori_fase }}</span>
                                            </span>
                                        </td>

                                        <!-- Kondisi Sasaran -->
                                        <td class="px-4 py-4">
                                            <div class="flex flex-col gap-1 items-start">
                                                <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-bold text-[10px]">
                                                    {{ $item->kategori_kondisi }}
                                                </span>
                                            </div>
                                        </td>

                                        <!-- Status -->
                                        <td class="px-4 py-4">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[10px]">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Aktif
                                            </span>
                                        </td>

                                        <!-- Aksi (Detail, Ubah & Hapus) -->
                                        <td class="px-5 py-4 text-center">
                                            <div class="inline-flex items-center gap-2 text-slate-400">
                                                <button type="button" onclick="openDetailNutrisiModal({{ json_encode($item) }})" class="p-1 hover:text-sky-600 transition cursor-pointer" title="Lihat Detail">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </button>
                                                <a href="{{ route('admin.informasi-nutrisi.edit', $item->id) }}" class="p-1 hover:text-amber-600 transition" title="Ubah">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                                </a>
                                                <button type="button" onclick="confirmDeleteNutrisi({{ $item->id }}, '{{ addslashes($item->nama_bahan_menu) }}')" class="p-1 hover:text-rose-600 transition cursor-pointer" title="Hapus">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-5 py-12 text-center">
                                            <div class="flex flex-col items-center gap-3">
                                                <div class="w-14 h-14 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center text-2xl">
                                                    🔍
                                                </div>
                                                <div>
                                                    <p class="text-sm font-bold text-slate-700">Data tidak ditemukan</p>
                                                    @if(($searchTerm ?? '') || ($activeFase ?? '') || ($activeKondisi ?? ''))
                                                        <p class="text-xs text-slate-400 mt-1">
                                                            Tidak ada hasil untuk
                                                            @if($searchTerm ?? '')
                                                                pencarian <strong class="text-slate-600">"{{ $searchTerm }}"</strong>
                                                            @endif
                                                            @if($activeFase ?? '')
                                                                fase <strong class="text-slate-600">{{ $activeFase }}</strong>
                                                            @endif
                                                            @if($activeKondisi ?? '')
                                                                kondisi <strong class="text-slate-600">{{ $activeKondisi }}</strong>
                                                            @endif
                                                        </p>
                                                        <a href="{{ route('admin.informasi-nutrisi.index') }}" class="inline-flex items-center gap-1 mt-2 text-xs font-semibold text-sky-600 hover:underline">
                                                            ↺ Reset filter
                                                        </a>
                                                    @else
                                                        <p class="text-xs text-slate-400 mt-1">Belum ada data nutrisi. Silakan tambah data baru.</p>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Table Footer & Pagination Riil -->
                    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
                        <div class="flex items-center gap-2">
                            <span>Menampilkan <strong class="text-slate-800">{{ $nutrisis->count() }}</strong> dari <strong class="text-slate-800">{{ $stats['total'] }}</strong> data informasi nutrisi terdaftar</span>
                            <span>•</span>
                            <span class="text-slate-400">Permenkes No. 28/2019 (AKG Nasional)</span>
                        </div>

                        @if($nutrisis->count() > 0)
                        <div class="flex items-center gap-1 self-center sm:self-auto">
                            <span class="px-2.5 py-1 rounded-lg bg-[#0284c7] text-white font-bold text-xs">1</span>
                        </div>
                        @endif
                    </div>
                </div>

            </div>

            <!-- Footer Portal -->
            <footer class="bg-white border-t border-slate-200 px-4 sm:px-6 lg:px-8 py-3 text-center sm:text-left text-xs text-slate-400">
                NutriGrow Health System &copy; {{ date('Y') }} • Portal Tenaga Kesehatan Faskes
            </footer>
        </main>
    </div>

    <!-- DIALOG KONFIRMASI PENGHAPUSAN (PBI-026) -->
    <div id="delete-modal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-100 space-y-4">
            <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto text-xl">
                🗑️
            </div>

            <div class="text-center space-y-1">
                <h3 class="text-base font-extrabold text-slate-900">Konfirmasi Penghapusan</h3>
                <p class="text-xs text-slate-500">
                    Apakah Anda yakin ingin menghapus data nutrisi <strong id="delete-item-name" class="text-slate-800"></strong> dari katalog rekomendasi? Tindakan ini tidak dapat dibatalkan.
                </p>
            </div>

            <form id="delete-form" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="grid grid-cols-2 gap-3 pt-2">
                    <button type="button" onclick="closeDeleteModal()" class="w-full py-2.5 px-4 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md shadow-rose-600/20 transition cursor-pointer">
                        Ya, Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL DETAIL INFORMASI NUTRISI (Read-Only Detail View) -->
    <div id="detail-nutrisi-modal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 space-y-4">
            <div class="flex items-start justify-between border-b border-slate-100 pb-3 gap-3">
                <div>
                    <span id="detailNutrisiFase" class="inline-block px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold mb-1"></span>
                    <h3 id="detailNutrisiNama" class="text-base font-extrabold text-slate-900 leading-snug"></h3>
                </div>
                <button type="button" onclick="closeDetailNutrisiModal()" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
            </div>

            <div class="space-y-3 text-xs">
                <div class="p-3 rounded-2xl bg-sky-50/70 border border-sky-100">
                    <span class="text-[10px] font-bold text-sky-700 uppercase block mb-0.5">Kandungan Gizi Kunci</span>
                    <p id="detailNutrisiGizi" class="font-bold text-slate-800"></p>
                </div>

                <div>
                    <span class="text-[10px] font-bold text-slate-400 uppercase block mb-1">Saran Penggunaan &amp; Anjuran Konsumsi</span>
                    <p id="detailNutrisiSaran" class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-slate-700 leading-relaxed"></p>
                </div>

                <div>
                    <span class="text-[10px] font-bold text-slate-400 uppercase block mb-1">Deskripsi Manfaat Klinis</span>
                    <p id="detailNutrisiManfaat" class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-slate-600 leading-relaxed"></p>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="button" onclick="closeDetailNutrisiModal()" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL TAMBAH INFORMASI NUTRISI -->
    <div id="add-nutrisi-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-7 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-sky-50 text-[#0284c7] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Tambah Informasi Nutrisi</h3>
                        <p class="text-xs text-slate-500">Data akan otomatis muncul di halaman Rekomendasi Nutrisi pengguna</p>
                    </div>
                </div>
                <button type="button" onclick="closeAddNutrisiModal()" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form action="{{ route('admin.informasi-nutrisi.store') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="add_nama_bahan_menu" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Nama Bahan / Menu Makanan <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="add_nama_bahan_menu" name="nama_bahan_menu" required value="{{ old('nama_bahan_menu') }}"
                           placeholder="Contoh: Ikan Kembung &amp; Telur Ayam: Sumber Protein Hewani"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="add_kategori_fase" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Kategori Fase Kehidupan <span class="text-rose-500">*</span>
                        </label>
                        <select id="add_kategori_fase" name="kategori_fase" required
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
                            <option value="">-- Pilih Fase --</option>
                            @foreach($daftarFase as $fKey => $fLabel)
                                <option value="{{ $fKey }}" {{ old('kategori_fase') === $fKey ? 'selected' : '' }}>{{ $fLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="add_kategori_kondisi" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Kategori Kondisi / Nutrisi <span class="text-rose-500">*</span>
                        </label>
                        <select id="add_kategori_kondisi" name="kategori_kondisi" required
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
                            <option value="">-- Pilih Kondisi --</option>
                            @foreach($daftarKondisi as $kKey => $kLabel)
                                <option value="{{ $kKey }}" {{ old('kategori_kondisi') === $kKey ? 'selected' : '' }}>{{ $kLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="add_kandungan_gizi" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Kandungan Gizi Utama <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="add_kandungan_gizi" name="kandungan_gizi" required value="{{ old('kandungan_gizi') }}"
                           placeholder="Contoh: DHA, Protein 18g, Omega-3, Zat Besi, Kalsium"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
                </div>

                <div>
                    <label for="add_saran_penggunaan" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Saran Penggunaan &amp; Anjuran Konsumsi <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="add_saran_penggunaan" name="saran_penggunaan" rows="3" required
                              placeholder="Contoh: Konsumsi 2-3 kali seminggu dikukus atau dibuat sup hangat..."
                              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">{{ old('saran_penggunaan') }}</textarea>
                </div>

                <div>
                    <label for="add_deskripsi_manfaat" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Manfaat Klinis &amp; Pencegahan Stunting (Opsional)
                    </label>
                    <textarea id="add_deskripsi_manfaat" name="deskripsi_manfaat" rows="2"
                              placeholder="Jelaskan manfaat bagi ibu hamil, menyusui, atau tumbuh kembang anak..."
                              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">{{ old('deskripsi_manfaat') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Foto Menu / Bahan Makanan (Opsional)</label>
                    <label class="block border-2 border-dashed border-slate-200 hover:border-sky-400 rounded-2xl p-3 text-center cursor-pointer transition">
                        <span class="text-xs text-slate-500 block">Klik untuk mengunggah foto makanan</span>
                        <span class="text-[10px] text-slate-400 block mt-0.5">JPG, PNG, atau WebP (Maks. 5MB)</span>
                        <input type="file" name="foto_file" id="addNutrisiFotoInput" class="hidden" accept="image/*" onchange="previewAddNutrisiFoto(this)">
                    </label>
                    <div id="addNutrisiFotoPreview" class="hidden mt-2 flex items-center gap-3 p-2.5 bg-slate-50 rounded-2xl border border-slate-200">
                        <img id="addNutrisiFotoPreviewImg" src="" alt="Pratinjau Foto" class="w-16 h-12 object-cover rounded-xl border border-slate-200">
                        <span id="addNutrisiFotoFileName" class="text-xs font-bold text-slate-700 truncate flex-1"></span>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeAddNutrisiModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                        Simpan Informasi Nutrisi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- JS Helper -->
    <script>
        function openAddNutrisiModal() {
            document.getElementById('add-nutrisi-modal').classList.remove('hidden');
        }

        function closeAddNutrisiModal() {
            document.getElementById('add-nutrisi-modal').classList.add('hidden');
        }

        function previewAddNutrisiFoto(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const container = document.getElementById('addNutrisiFotoPreview');
                const img = document.getElementById('addNutrisiFotoPreviewImg');
                const label = document.getElementById('addNutrisiFotoFileName');
                label.textContent = file.name;
                const reader = new FileReader();
                reader.onload = function (e) {
                    img.src = e.target.result;
                    container.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            }
        }
        function toggleAdminSidebar() {
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('adminSidebarBackdrop');
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        function openDetailNutrisiModal(item) {
            document.getElementById('detailNutrisiNama').textContent = item.nama_bahan_menu || '-';
            document.getElementById('detailNutrisiFase').textContent = (item.kategori_fase || '-') + ' • ' + (item.kategori_kondisi || '-');
            document.getElementById('detailNutrisiGizi').textContent = item.kandungan_gizi || '-';
            document.getElementById('detailNutrisiSaran').textContent = item.saran_penggunaan || '-';
            document.getElementById('detailNutrisiManfaat').textContent = item.deskripsi_manfaat || 'Tidak ada catatan manfaat tambahan.';
            document.getElementById('detail-nutrisi-modal').classList.remove('hidden');
        }

        function closeDetailNutrisiModal() {
            document.getElementById('detail-nutrisi-modal').classList.add('hidden');
        }

        function confirmDeleteNutrisi(id, name) {
            document.getElementById('delete-item-name').textContent = '"' + name + '"';
            document.getElementById('delete-form').action = '/admin/informasi-nutrisi/' + id;
            document.getElementById('delete-modal').classList.remove('hidden');
        }

        function closeDeleteModal() {
            document.getElementById('delete-modal').classList.add('hidden');
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeAddNutrisiModal();
                closeDetailNutrisiModal();
                closeDeleteModal();
            }
        });
    </script>
</body>
</html>
