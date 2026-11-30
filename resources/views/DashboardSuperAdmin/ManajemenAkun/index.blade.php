<!DOCTYPE html>
@php
    $adminName = $adminName ?? (Auth::check() ? Auth::user()->name : 'dr. Siti Nurhaliza, Sp.A');
    $adminRole = $adminRole ?? (Auth::check() ? Auth::user()->role_label : 'Super Administrator');
    $faskesName = $faskesName ?? (Auth::check() && Auth::user()->faskes_name ? Auth::user()->faskes_name : 'Puskesmas Gambir');
    \Carbon\Carbon::setLocale('id');
    $tanggalHariIni = $tanggalHariIni ?? \Carbon\Carbon::now()->translatedFormat('l, j F Y');
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Manajemen Akun - NutriGrow | Portal Admin Faskes</title>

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
<body class="min-h-screen bg-[#f8fafc] font-sans antialiased text-slate-800">

    <!-- Mobile Top Navigation Bar -->
    <div class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-40">
        <div class="flex items-center gap-2">
            <img src="{{ asset('images/nutrigrow-logo.png') }}" alt="NutriGrow" class="h-7 w-auto">
            <span class="text-[10px] font-black uppercase tracking-wider text-[#e11d48] bg-pink-50 px-2 py-0.5 rounded-md">
                PORTAL ADMIN
            </span>
        </div>
        <button type="button" onclick="toggleAdminSidebar()" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>

    <div id="adminSidebarBackdrop" onclick="toggleAdminSidebar()" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 hidden lg:hidden"></div>

    <div class="min-h-screen flex flex-col lg:flex-row">

        <!-- SIDEBAR NAVIGASI TERPUSAT -->
        @include('components.admin-sidebar', ['active' => 'manajemen-akun'])

        <!-- MAIN CONTENT AREA -->
        <main class="flex-1 flex flex-col min-w-0 overflow-y-auto">

            <!-- Top Header Bar -->
            <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between sticky top-0 z-30">
                <div class="flex items-center gap-3">
                    <button type="button" onclick="toggleAdminSidebar()" class="lg:hidden p-2 rounded-xl text-slate-500 hover:bg-slate-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <div class="flex items-center gap-2 text-xs text-slate-400">
                            <a href="{{ request()->routeIs('superadmin.*') || request()->is('superadmin/*') ? route('superadmin.dashboard') : route('admin.dashboard') }}" class="hover:text-sky-600 transition">Portal Admin</a>
                            <span>/</span>
                            <span class="text-slate-800 font-bold">Manajemen Akun</span>
                        </div>
                        <h1 class="text-base font-extrabold text-slate-900 tracking-tight">Kelola Akun Tenaga Kesehatan</h1>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden sm:flex items-center gap-2 text-xs text-slate-500 font-medium bg-slate-50 px-3 py-1.5 rounded-full border border-slate-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>{{ $tanggalHariIni }}</span>
                    </div>
                </div>
            </header>

            <div class="p-6 md:p-8 max-w-7xl w-full mx-auto space-y-6">

                <!-- Flash Success Notification (Otomatis Hilang 3 Detik) -->
                @if (session('success'))
                    <div id="flashSuccessAlert" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-3 shadow-xs transition-opacity duration-500">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div>
                            <p class="font-bold">Berhasil!</p>
                            <p class="text-emerald-700">{{ session('success') }}</p>
                        </div>
                    </div>
                    <script>
                        setTimeout(() => {
                            const el = document.getElementById('flashSuccessAlert');
                            if (el) {
                                el.style.opacity = '0';
                                setTimeout(() => el.remove(), 500);
                            }
                        }, 3000);
                    </script>
                @endif

                <!-- SUMMARY METRICS - SESUAI DATA POSYANDU & TENAGA KESEHATAN -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Posyandu</p>
                            <p class="text-2xl font-black text-slate-800 mt-1">{{ $totalPosyandu }}</p>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-sky-50 text-[#0284c7] flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        </div>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Tenaga Kesehatan</p>
                            <p class="text-2xl font-black text-emerald-600 mt-1">{{ $totalNakes }}</p>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Wilayah Kecamatan</p>
                            <p class="text-2xl font-black text-purple-600 mt-1">{{ $totalKecamatan ?? $totalSuper }}</p>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Akun Nakes Aktif</p>
                            <p class="text-2xl font-black text-sky-700 mt-1">{{ $totalNakesAktif ?? $totalAktif }}</p>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    </div>
                </div>

                <!-- ============================================================= -->
                <!-- DIREKTORI POSYANDU & TENAGA KESEHATAN (WILAYAH PURWOKERTO) -->
                <!-- ============================================================= -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-xs p-6 space-y-6">
                    <!-- Header Section Posyandu -->
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10.5px] font-bold bg-pink-50 text-pink-700 border border-pink-200">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                    Wilayah Kerja Purwokerto
                                </span>
                                <span class="text-xs text-slate-300">|</span>
                                <span class="text-xs font-bold text-slate-600">{{ $totalPosyandu ?? count($posyanduList) }} Unit Posyandu Terdaftar</span>
                            </div>
                            <h2 class="text-base font-extrabold text-slate-900 mt-1.5">Data Posyandu &amp; Tenaga Kesehatan</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Klik salah satu kartu Posyandu di bawah untuk mendaftarkan akun Admin Tenaga Kesehatan yang bertugas.</p>
                        </div>

                        <!-- Quick Search & Tambah Posyandu -->
                        <div class="flex items-center gap-2 w-full md:w-auto">
                            <div class="relative flex-1 md:w-64">
                                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                <input type="text" id="posyanduSearchInput" onkeyup="filterPosyanduCards()" placeholder="Cari nama posyandu / alamat..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 placeholder:text-slate-400 transition">
                            </div>
                            <button type="button" onclick="openModalTambahPosyandu()" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#0284c7] hover:bg-sky-700 text-white text-xs font-bold shadow-xs hover:shadow transition shrink-0 cursor-pointer">
                                <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="9.5"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v8m-4-4h8"/>
                                </svg>
                                <span>Tambah Posyandu</span>
                            </button>
                        </div>
                    </div>

                    <!-- Filter Tabs Kecamatan Purwokerto -->
                    <div class="flex items-center gap-2 overflow-x-auto pb-1 border-b border-slate-100 text-xs scrollbar-none">
                        <button type="button" onclick="setActiveKecamatan('all')" id="tabKec-all" class="tab-kecamatan px-3.5 py-1.5 rounded-full font-bold transition cursor-pointer bg-[#0284c7] text-white shadow-xs">
                            Semua Kecamatan <span class="ml-1 opacity-80 text-[10px]">({{ $totalPosyandu ?? count($posyanduList) }})</span>
                        </button>
                        @foreach ($kecamatanList as $kec)
                            @php
                                $shortKec = str_replace('Kecamatan ', '', $kec);
                                $countKec = $kecamatanCounts[$kec] ?? 0;
                            @endphp
                            <button type="button" onclick="setActiveKecamatan('{{ $kec }}')" id="tabKec-{{ Str::slug($kec) }}" class="tab-kecamatan px-3.5 py-1.5 rounded-full font-bold transition cursor-pointer bg-slate-100 text-slate-600 hover:bg-slate-200">
                                {{ $shortKec }} <span class="ml-1 text-[10px] text-slate-400">({{ $countKec }})</span>
                            </button>
                        @endforeach
                    </div>

                    <!-- Posyandu Grid Cards -->
                    <div id="posyanduCardsContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                        @forelse ($posyanduList as $pos)
                            @php
                                $badgeKecColor = match($pos->wilayah) {
                                    'Kecamatan Purwokerto Timur' => 'bg-pink-50 text-pink-700 border-pink-200',
                                    'Kecamatan Purwokerto Barat' => 'bg-sky-50 text-sky-700 border-sky-200',
                                    'Kecamatan Purwokerto Utara' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'Kecamatan Purwokerto Selatan' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    default => 'bg-slate-50 text-slate-700 border-slate-200',
                                };
                                $assignedCount = isset($pos->assigned_nakes) ? $pos->assigned_nakes->count() : 0;
                                $detailPosyanduUrl = request()->routeIs('superadmin.*') || request()->is('superadmin/*') 
                                    ? route('superadmin.akun.posyandu.detail', $pos->id) 
                                    : route('admin.akun.posyandu.detail', $pos->id);
                            @endphp
                            <a href="{{ $detailPosyanduUrl }}" 
                               class="posyandu-card group bg-white hover:bg-white rounded-2xl border border-slate-200 hover:border-[#0284c7] p-4 transition-all duration-200 hover:shadow-lg flex flex-col justify-between cursor-pointer"
                               data-kecamatan="{{ $pos->wilayah }}"
                               data-nama="{{ strtolower($pos->nama_fasilitas) }}"
                               data-alamat="{{ strtolower($pos->alamat) }}">

                                <div class="space-y-3">
                                    <!-- Top Header Card -->
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-pink-500 to-rose-600 text-white flex items-center justify-center shrink-0 shadow-xs group-hover:scale-105 transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                        </div>
                                        <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $badgeKecColor }}">
                                            {{ str_replace('Kecamatan ', '', $pos->wilayah) }}
                                        </span>
                                    </div>

                                    <!-- Nama & Alamat -->
                                    <div>
                                        <h3 class="font-extrabold text-slate-900 text-sm group-hover:text-[#0284c7] transition">{{ $pos->nama_fasilitas }}</h3>
                                        <p class="text-[11px] text-slate-500 line-clamp-2 mt-1 flex items-start gap-1">
                                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                            <span>{{ $pos->alamat }}</span>
                                        </p>
                                    </div>

                                    <!-- Jadwal Layanan -->
                                    <div class="text-[10.5px] text-slate-500 bg-slate-50/80 p-2 rounded-xl border border-slate-100 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-sky-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span class="truncate">{{ $pos->jam_layanan ?? 'Setiap Rabu (08.30 - 11.30 WIB)' }}</span>
                                    </div>

                                    <!-- Petugas / Nakes Bertugas -->
                                    <div class="pt-1">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tenaga Kesehatan</p>
                                            <span class="text-[10px] font-bold {{ $assignedCount > 0 ? 'text-[#0284c7]' : 'text-slate-400' }}">{{ $assignedCount }} Akun</span>
                                        </div>
                                        @if ($assignedCount > 0)
                                            <div class="space-y-1">
                                                @foreach ($pos->assigned_nakes->take(2) as $nakes)
                                                    <div class="flex items-center gap-2 text-[11px] text-slate-700 bg-slate-50 px-2 py-1 rounded-lg border border-slate-100">
                                                        <div class="w-5 h-5 rounded-full bg-sky-100 text-[#0284c7] font-bold text-[9px] flex items-center justify-center shrink-0">
                                                            {{ $nakes->inisial }}
                                                        </div>
                                                        <span class="font-bold truncate">{{ $nakes->name }}</span>
                                                        <span class="text-[9.5px] text-slate-400 font-medium ml-auto truncate max-w-[80px]">{{ $nakes->role_label }}</span>
                                                    </div>
                                                @endforeach
                                                @if ($assignedCount > 2)
                                                    <p class="text-[10px] text-slate-400 text-right">+{{ $assignedCount - 2 }} akun lainnya</p>
                                                @endif
                                            </div>
                                        @else
                                            <div class="py-1 px-2 rounded-lg bg-amber-50/70 border border-amber-100 text-[10px] text-amber-700 font-medium flex items-center gap-1.5">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                                <span>Belum ada akun nakes ditugaskan</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- Action Button on Card -->
                                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                                    <span class="text-[10.5px] font-semibold text-slate-400 group-hover:text-[#0284c7] transition">Klik untuk kelola akun</span>
                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-sky-50 group-hover:bg-[#0284c7] text-[#0284c7] group-hover:text-white font-bold text-[11px] border border-sky-200 group-hover:border-transparent transition shadow-2xs">
                                        <span>Buka Akun</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                    </span>
                                </div>
                            </a>
                        @empty
                            <div class="col-span-full p-10 text-center bg-white rounded-3xl border border-dashed border-slate-300 shadow-xs">
                                <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-sky-50 text-[#0284c7] flex items-center justify-center">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                </div>
                                <h3 class="font-extrabold text-slate-800 text-sm">Belum Ada Data Posyandu</h3>
                                <p class="text-xs text-slate-400 mt-1 max-w-md mx-auto">Posyandu baru akan muncul di sini setelah Anda menambahkannya. Silakan klik tombol 'Tambah Posyandu' untuk menambahkan data Posyandu baru.</p>
                                <button type="button" onclick="openModalTambahPosyandu()" class="mt-4 inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#0284c7] hover:bg-sky-700 text-white text-xs font-bold shadow-xs hover:shadow transition cursor-pointer">
                                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="9.5"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v8m-4-4h8"/>
                                    </svg>
                                    <span>Tambah Posyandu Sekarang</span>
                                </button>
                            </div>
                        @endforelse
                    </div>

                    <!-- Empty state search feedback -->
                    <div id="posyanduEmptyState" class="hidden p-8 text-center bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                        <p class="font-bold text-slate-700 text-sm">Posyandu tidak ditemukan</p>
                        <p class="text-xs text-slate-400 mt-1">Tidak ada data Posyandu yang sesuai dengan pencarian atau filter kecamatan yang dipilih.</p>
                    </div>
                </div>

            </div>

        </main>
    </div>

    <!-- ============================================================= -->
    <!-- MODAL TAMBAH POSYANDU -->
    <!-- ============================================================= -->
    <div id="modalTambahPosyandu" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full overflow-hidden my-8 transform transition-all">
            <!-- Modal Header -->
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-pink-100 text-[#e11d48] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Tambah Data Posyandu Baru</h3>
                        <p class="text-xs text-slate-400">Daftarkan Posyandu ke dalam wilayah kerja Purwokerto</p>
                    </div>
                </div>
                <button type="button" onclick="closeModalTambahPosyandu()" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Modal Form -->
            <form action="{{ request()->routeIs('superadmin.*') || request()->is('superadmin/*') ? route('superadmin.akun.store-posyandu') : route('admin.akun.store-posyandu') }}" method="POST" onsubmit="return validateFormTambahPosyandu(event)" class="p-6 space-y-4 text-xs">
                @csrf

                <!-- Dropdown Kecamatan Purwokerto -->
                <div class="relative" id="customWilayahDropdownContainer">
                    <label class="block font-bold text-slate-700 mb-1.5">Kecamatan di Purwokerto <span class="text-rose-500">*</span></label>
                    <input type="hidden" name="wilayah" id="selectedWilayah" required>
                    
                    <!-- Trigger Button (Biru Tambah Posyandu on Focus/Hover) -->
                    <button type="button" id="wilayahDropdownBtn" onclick="toggleWilayahDropdown(event)" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-[#0284c7] focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-500 font-medium transition flex items-center justify-between text-left cursor-pointer shadow-xs">
                        <span id="wilayahDropdownSelectedText">-- Pilih Kecamatan di Purwokerto --</span>
                        <svg id="wilayahDropdownChevron" class="w-4 h-4 text-slate-400 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <!-- Dropdown Menu List -->
                    <div id="wilayahDropdownMenu" class="hidden absolute left-0 right-0 top-full mt-1.5 bg-white border border-slate-200 rounded-2xl shadow-xl z-50 p-2 space-y-1">
                        <div onclick="selectWilayahOption('', '-- Pilih Kecamatan di Purwokerto --')" class="wilayah-option px-3.5 py-2.5 rounded-xl text-slate-500 hover:bg-sky-50 hover:text-[#0284c7] cursor-pointer transition font-medium flex items-center justify-between text-xs">
                            <span>-- Pilih Kecamatan di Purwokerto --</span>
                        </div>
                        <div onclick="selectWilayahOption('Kecamatan Purwokerto Timur', 'Kecamatan Purwokerto Timur')" class="wilayah-option px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-sky-50 hover:text-[#0284c7] cursor-pointer transition font-medium flex items-center justify-between text-xs">
                            <span>Kecamatan Purwokerto Timur</span>
                        </div>
                        <div onclick="selectWilayahOption('Kecamatan Purwokerto Barat', 'Kecamatan Purwokerto Barat')" class="wilayah-option px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-sky-50 hover:text-[#0284c7] cursor-pointer transition font-medium flex items-center justify-between text-xs">
                            <span>Kecamatan Purwokerto Barat</span>
                        </div>
                        <div onclick="selectWilayahOption('Kecamatan Purwokerto Utara', 'Kecamatan Purwokerto Utara')" class="wilayah-option px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-sky-50 hover:text-[#0284c7] cursor-pointer transition font-medium flex items-center justify-between text-xs">
                            <span>Kecamatan Purwokerto Utara</span>
                        </div>
                        <div onclick="selectWilayahOption('Kecamatan Purwokerto Selatan', 'Kecamatan Purwokerto Selatan')" class="wilayah-option px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-sky-50 hover:text-[#0284c7] cursor-pointer transition font-medium flex items-center justify-between text-xs">
                            <span>Kecamatan Purwokerto Selatan</span>
                        </div>
                    </div>
                    <p id="wilayahValidationMsg" class="hidden text-rose-500 text-[11px] mt-1 font-semibold">Kecamatan di Purwokerto wajib dipilih.</p>
                </div>

                <!-- Nama Posyandu -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Nama Posyandu <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_posyandu" required placeholder="Contoh: Posyandu Melati 01" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 placeholder:text-slate-400 transition">
                </div>

                <!-- Kelurahan / Desa -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Kelurahan / Desa</label>
                    <input type="text" name="kelurahan" placeholder="Contoh: Sokanegara, Kranji, Bancarkembar, dll." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 placeholder:text-slate-400 transition">
                </div>

                <!-- Alamat Lengkap -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Alamat Lengkap <span class="text-rose-500">*</span></label>
                    <textarea name="alamat" rows="2" required placeholder="Contoh: Jl. Gatot Subroto No. 14, RT 02/RW 04" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 placeholder:text-slate-400 transition"></textarea>
                </div>

                <!-- Jadwal Pelayanan Rutin -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Jadwal Pelayanan Rutin</label>
                    <input type="text" name="jam_layanan" placeholder="Contoh: Setiap Rabu minggu ke-1 (08.00 - 11.30 WIB)" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 placeholder:text-slate-400 transition">
                </div>

                <!-- Kontak & PIC -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">No. Telepon / WhatsApp</label>
                        <input type="text" name="kontak" placeholder="Contoh: 081234567890" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 placeholder:text-slate-400 transition">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Ketua / PIC Posyandu</label>
                        <input type="text" name="pic" placeholder="Contoh: Ibu Siti Hartini" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 placeholder:text-slate-400 transition">
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeModalTambahPosyandu()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0284c7] hover:bg-sky-700 text-white font-bold text-xs shadow-xs transition cursor-pointer">
                        Simpan Data Posyandu
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleAdminSidebar() {
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('adminSidebarBackdrop');
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        }

        // Modal Tambah Posyandu
        function openModalTambahPosyandu() {
            closeWilayahDropdown();
            document.getElementById('modalTambahPosyandu').classList.remove('hidden');
        }
        function closeModalTambahPosyandu() {
            closeWilayahDropdown();
            document.getElementById('modalTambahPosyandu').classList.add('hidden');
        }

        // Custom Dropdown Wilayah Kecamatan
        function toggleWilayahDropdown(e) {
            if (e) e.stopPropagation();
            const menu = document.getElementById('wilayahDropdownMenu');
            const chevron = document.getElementById('wilayahDropdownChevron');
            const isHidden = menu.classList.contains('hidden');
            if (isHidden) {
                menu.classList.remove('hidden');
                chevron.classList.add('rotate-180');
            } else {
                menu.classList.add('hidden');
                chevron.classList.remove('rotate-180');
            }
        }

        function closeWilayahDropdown() {
            const menu = document.getElementById('wilayahDropdownMenu');
            const chevron = document.getElementById('wilayahDropdownChevron');
            if (menu) menu.classList.add('hidden');
            if (chevron) chevron.classList.remove('rotate-180');
        }

        function selectWilayahOption(val, label) {
            document.getElementById('selectedWilayah').value = val;
            const btn = document.getElementById('wilayahDropdownBtn');
            const textEl = document.getElementById('wilayahDropdownSelectedText');
            textEl.textContent = label;
            
            if (val) {
                textEl.classList.remove('text-slate-500');
                textEl.classList.add('text-slate-800', 'font-bold');
                document.getElementById('wilayahValidationMsg').classList.add('hidden');
                btn.classList.remove('border-rose-500', 'ring-2', 'ring-rose-500/20');
                btn.classList.add('border-[#0284c7]');
            } else {
                textEl.classList.remove('text-slate-800', 'font-bold');
                textEl.classList.add('text-slate-500');
                btn.classList.remove('border-[#0284c7]');
            }

            // Highlight selected option with exact Tambah Posyandu blue (#0284c7)
            const options = document.querySelectorAll('.wilayah-option');
            options.forEach(opt => {
                const check = opt.querySelector('.checkmark-icon');
                if (check) check.remove();
                opt.classList.remove('bg-[#0284c7]', 'text-white', 'font-bold', 'shadow-xs');
                opt.classList.add('text-slate-700', 'hover:bg-sky-50', 'hover:text-[#0284c7]');
            });

            const active = Array.from(options).find(opt => opt.textContent.trim().startsWith(label));
            if (active && val) {
                active.classList.remove('text-slate-700', 'hover:bg-sky-50', 'hover:text-[#0284c7]');
                active.classList.add('bg-[#0284c7]', 'text-white', 'font-bold', 'shadow-xs');
                active.insertAdjacentHTML('beforeend', '<svg class="w-4 h-4 text-white shrink-0 checkmark-icon" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>');
            }

            closeWilayahDropdown();
        }

        function validateFormTambahPosyandu(e) {
            const val = document.getElementById('selectedWilayah').value;
            if (!val) {
                if (e) e.preventDefault();
                document.getElementById('wilayahValidationMsg').classList.remove('hidden');
                const btn = document.getElementById('wilayahDropdownBtn');
                btn.classList.add('border-rose-500', 'ring-2', 'ring-rose-500/20');
                btn.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return false;
            }
            return true;
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const container = document.getElementById('customWilayahDropdownContainer');
            if (container && !container.contains(e.target)) {
                closeWilayahDropdown();
            }
        });

        // Active Kecamatan Filter
        let currentKecamatanFilter = 'all';

        function setActiveKecamatan(kecamatan) {
            currentKecamatanFilter = kecamatan;

            // Update Tab styles
            document.querySelectorAll('.tab-kecamatan').forEach(tab => {
                tab.classList.remove('bg-[#0284c7]', 'text-white', 'shadow-xs');
                tab.classList.add('bg-slate-100', 'text-slate-600', 'hover:bg-slate-200');
            });

            const activeTabId = kecamatan === 'all' 
                ? 'tabKec-all' 
                : 'tabKec-' + kecamatan.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
            const activeTab = document.getElementById(activeTabId);
            if (activeTab) {
                activeTab.classList.remove('bg-slate-100', 'text-slate-600', 'hover:bg-slate-200');
                activeTab.classList.add('bg-[#0284c7]', 'text-white', 'shadow-xs');
            }

            filterPosyanduCards();
        }

        // Filter Posyandu Cards by Search & Kecamatan
        function filterPosyanduCards() {
            const searchInput = document.getElementById('posyanduSearchInput');
            const query = (searchInput ? searchInput.value : '').toLowerCase().trim();
            const cards = document.querySelectorAll('.posyandu-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const cardKec = card.getAttribute('data-kecamatan') || '';
                const cardNama = card.getAttribute('data-nama') || '';
                const cardAlamat = card.getAttribute('data-alamat') || '';

                const matchesKec = (currentKecamatanFilter === 'all') || (cardKec === currentKecamatanFilter);
                const matchesQuery = !query || cardNama.includes(query) || cardAlamat.includes(query);

                if (matchesKec && matchesQuery) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            const emptyState = document.getElementById('posyanduEmptyState');
            if (emptyState) {
                if (visibleCount === 0 && cards.length > 0) {
                    emptyState.classList.remove('hidden');
                } else {
                    emptyState.classList.add('hidden');
                }
            }
        }

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModalTambahPosyandu();
                closeWilayahDropdown();
            }
        });
    </script>
</body>
</html>
