<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Data Pemeriksaan Kehamilan - Portal Tenaga Kesehatan | NutriGrow</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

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
                        primary: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                        },
                        brand: {
                            pink: '#e11d48',
                            rose: '#f43f5e',
                            sidebar: '#f0f6ff',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 9999px;
        }
        @keyframes scaleUp {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        .animate-scale-up {
            animation: scaleUp 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        /* Custom Dropdown Styling: Hover & Active Warna Pink Cantik */
        .custom-dropdown-option {
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .custom-dropdown-option:hover {
            background-color: #fce7f3 !important; /* pink-100 */
            color: #be185d !important; /* pink-700 */
        }
        .custom-dropdown-option.is-selected {
            background-color: #fdf2f8 !important; /* pink-50 */
            border-color: #f472b6 !important; /* pink-400 */
            color: #be185d !important; /* pink-700 */
            font-weight: 700 !important;
        }
        /* Fallback bila browser mendukung styling option */
        select option:hover,
        select option:focus,
        select option:checked {
            background-color: #fce7f3 !important;
            color: #be185d !important;
        }

        /* Lucu & Playful Animation untuk Ikon Tempat Sampah (PBI-014) */
        @keyframes cuteTrashBounce {
            0% {
                opacity: 0;
                transform: scale(0.3) rotate(-18deg);
            }
            35% {
                opacity: 1;
                transform: scale(1.22) rotate(14deg);
            }
            55% {
                transform: scale(0.92) rotate(-10deg);
            }
            75% {
                transform: scale(1.08) rotate(5deg);
            }
            90% {
                transform: scale(0.98) rotate(-2deg);
            }
            100% {
                opacity: 1;
                transform: scale(1) rotate(0deg);
            }
        }

        @keyframes cuteLidWiggle {
            0%, 100% {
                transform: translateY(0) rotate(0deg);
            }
            20% {
                transform: translateY(-5px) rotate(-16deg);
            }
            45% {
                transform: translateY(-1.5px) rotate(10deg);
            }
            70% {
                transform: translateY(-4px) rotate(-8deg);
            }
            85% {
                transform: translateY(-0.5px) rotate(3deg);
            }
        }

        .animate-cute-trash {
            animation: cuteTrashBounce 0.75s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }

        .animate-cute-lid {
            animation: cuteLidWiggle 1.4s ease-in-out infinite 0.35s;
            transform-origin: 25% 85%;
        }
    </style>
</head>
<body class="text-slate-800 antialiased min-h-screen bg-[#f8fafc]">

    <!-- Mobile Header Bar -->
    <div class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-40 shadow-xs">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
            <img src="{{ asset('images/nutrigrow-logo.png') }}" alt="NutriGrow" class="h-7 w-auto object-contain">
            <span class="text-[10px] font-black uppercase tracking-wider text-[#e11d48]">PORTAL NAKES</span>
        </a>
        <button onclick="toggleSidebar()" type="button" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100 focus:outline-hidden" aria-label="Toggle menu">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>

    <!-- Backdrop Mobile Sidebar -->
    <div id="sidebarBackdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 hidden lg:hidden"></div>

    <div class="min-h-screen flex flex-col lg:flex-row">

        <!-- =============================================================== -->
        <!-- 1. SIDEBAR NAVIGASI (TERPUSAT, KONSISTEN & UNIFIED)             -->
        <!-- =============================================================== -->
        @include('components.admin-sidebar', ['active' => 'pemeriksaan-kehamilan'])


        <!-- =============================================================== -->
        <!-- 2. MAIN CONTENT AREA                                            -->
        <!-- =============================================================== -->
        <main class="flex-1 flex flex-col min-w-0 overflow-y-auto">

            <!-- Top Header Bar Sesuai Referensi Gambar -->
            <header class="bg-white border-b border-slate-200/90 h-16 px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30 shadow-xs">
                <!-- Breadcrumb -->
                <div class="flex items-center gap-2 text-xs text-slate-500 font-medium truncate">
                    <span class="hover:text-slate-800 transition">Portal Tenaga Kesehatan</span>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-900 font-bold truncate">Data Pemeriksaan Kehamilan</span>
                </div>

                <!-- Right Header Elements -->
                <div class="flex items-center gap-3 sm:gap-4">
                    <!-- Pill Search Bar -->
                    <div class="relative hidden md:block w-64 lg:w-72">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input
                            type="text"
                            placeholder="Cari faskes, NIK, atau nama..."
                            class="w-full pl-9 pr-4 py-1.5 rounded-full bg-slate-50 border border-slate-200/90 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-hidden focus:border-sky-500 transition"
                        >
                    </div>

                    <!-- Notification Bell -->
                    <div class="relative">
                        <button class="p-2 rounded-full text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition relative" title="Notifikasi Faskes">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-rose-500 ring-2 ring-white"></span>
                        </button>
                    </div>

                    <!-- Divider -->
                    <div class="h-6 w-px bg-slate-200 hidden sm:block"></div>

                    <!-- Admin Profile Badge -->
                    <div class="flex items-center gap-2.5 pl-1">
                        <div class="w-8 h-8 rounded-full bg-[#0284c7] text-white flex items-center justify-center font-bold text-xs shadow-xs">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <div class="hidden sm:block text-left">
                            <div class="text-xs font-bold text-slate-800 leading-tight">{{ $adminName ?? 'dr. Siti Nurhaliza, Sp.A' }}</div>
                            <div class="text-[10px] text-slate-500">{{ $adminRole ?? 'Administrator Faskes' }}</div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Body Content -->
            <div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl w-full mx-auto">

                @php
                    $successMsg = session('success') ?? session('deleted') ?? '';
                    $isHapus = session('action') === 'delete' || session('deleted') || ($successMsg && str_contains(strtolower($successMsg), 'hapus'));
                    $isEdit = session('action') === 'update' || ($successMsg && (str_contains(strtolower($successMsg), 'perubahan') || str_contains(strtolower($successMsg), 'diperbarui')));
                @endphp

                <!-- Notifikasi Banner Kotak Hijau di Atas Saat Data Berhasil Disimpan / Diperbarui / Dihapus -->
                @if($successMsg)
                <div id="alertSuccessBanner" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-xs transition-all duration-500 animate-scale-up">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <div>
                            @if($isHapus)
                                <p class="font-bold text-emerald-950 text-xs">Berhasil Dihapus!</p>
                            @elseif($isEdit)
                                <p class="font-bold text-emerald-950 text-xs">Perubahan Berhasil Disimpan!</p>
                            @else
                                <p class="font-bold text-emerald-950 text-xs">Pemeriksaan Berhasil Disimpan!</p>
                            @endif
                            <p class="text-[11.5px] text-emerald-700 mt-0.5">{{ $successMsg }}</p>
                        </div>
                    </div>
                    <button type="button" onclick="dismissAlertBanner()" class="text-emerald-500 hover:text-emerald-700 p-1.5 rounded-lg hover:bg-emerald-100/50 transition cursor-pointer" aria-label="Tutup notifikasi">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                @endif

                @if(!empty($errors) && $errors->any())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold shadow-xs">
                    <p class="font-bold mb-1">Terdapat kesalahan pengisian formulir:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <!-- Title Header & Top Action Buttons -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Data Pemeriksaan Kehamilan</h1>
                        <p class="text-xs text-slate-500 mt-1">Catat, pantau antropometri dan kelola hasil pemeriksaan komprehensif ibu hamil.</p>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        <!-- Unduh Rekap (XLS) Button -->
                        <a
                            href="{{ route('admin.pemeriksaan.export', request()->query()) }}"
                            class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-emerald-300 bg-emerald-50/70 hover:bg-emerald-100/80 text-emerald-800 text-xs font-bold transition shadow-2xs cursor-pointer"
                        >
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            <span>Unduh Rekap (XLS)</span>
                        </a>

                        <!-- Tambah Pemeriksaan Button (Ikon plus tunggal) -->
                        <button
                            type="button"
                            onclick="openTambahModal()"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold transition shadow-sm hover:shadow"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                            </svg>
                            <span>Tambah Pemeriksaan</span>
                        </button>
                    </div>
                </div>

                <!-- =========================================================== -->
                <!-- 3. EMPAT KARTU STATISTIK INDIKATOR KLINIS                   -->
                <!-- =========================================================== -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- 1. Total Pemeriksaan Bulan Ini -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-[10px] font-black uppercase tracking-wider text-slate-500">TOTAL PEMERIKSAAN BULAN INI</p>
                                <div class="flex items-baseline gap-2 mt-2">
                                    <span class="text-3xl font-black text-slate-900 tracking-tight">{{ $statistics['total_pemeriksaan']['val'] ?? '142' }}</span>
                                    <span class="text-xs font-bold text-slate-500">Pemeriksaan</span>
                                </div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0 border border-sky-100">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                            </div>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-emerald-600 font-semibold flex items-center gap-1">
                            <span>↗ {{ $statistics['total_pemeriksaan']['growth'] ?? '+14.2%' }}</span>
                            <span class="text-slate-400 font-normal">{{ $statistics['total_pemeriksaan']['growth_note'] ?? 'dari bulan September 2025' }}</span>
                        </div>
                    </div>

                    <!-- 2. Terjadwal Kontrol -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-[10px] font-black uppercase tracking-wider text-slate-500">TERJADWAL KONTROL</p>
                                <div class="flex items-baseline gap-2 mt-2">
                                    <span class="text-3xl font-black text-slate-900 tracking-tight">{{ $statistics['terjadwal_kontrol']['val'] ?? '38' }}</span>
                                    <span class="text-xs font-bold text-slate-500">Ibu Hamil</span>
                                </div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0 border border-teal-100">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-600 font-medium flex items-center gap-1.5 truncate">
                            <span class="font-bold text-teal-700">{{ $statistics['terjadwal_kontrol']['sub'] ?? '7 Kunjungan' }}</span>
                            <span class="text-slate-400 truncate">{{ $statistics['terjadwal_kontrol']['note'] ?? 'dijadwalkan dalam 3 hari ke depan' }}</span>
                        </div>
                    </div>

                    <!-- 3. Perlu Intervensi KEK -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-[10px] font-black uppercase tracking-wider text-rose-600">PERLU INTERVENSI KEK</p>
                                <div class="flex items-baseline gap-2 mt-2">
                                    <span class="text-3xl font-black text-rose-600 tracking-tight">{{ $statistics['perlu_intervensi_kek']['val'] ?? '12' }}</span>
                                    <span class="text-xs font-bold text-slate-500">Pasien</span>
                                </div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0 border border-rose-100">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] flex items-center gap-2">
                            <span class="px-1.5 py-0.5 rounded-md bg-rose-50 text-rose-700 font-bold border border-rose-200 text-[10px]">{{ $statistics['perlu_intervensi_kek']['badge'] ?? 'LiLA < 23.5 cm' }}</span>
                            <span class="text-slate-500 truncate">• {{ $statistics['perlu_intervensi_kek']['note'] ?? 'Rekomendasi PMT Rutin' }}</span>
                        </div>
                    </div>

                    <!-- 4. Perhatian Anemia -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-[10px] font-black uppercase tracking-wider text-red-600">PERHATIAN ANEMIA</p>
                                <div class="flex items-baseline gap-2 mt-2">
                                    <span class="text-3xl font-black text-red-600 tracking-tight">{{ $statistics['perhatian_anemia']['val'] ?? '9' }}</span>
                                    <span class="text-xs font-bold text-slate-500">Pasien</span>
                                </div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0 border border-red-100">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] flex items-center gap-2">
                            <span class="px-1.5 py-0.5 rounded-md bg-red-50 text-red-700 font-bold border border-red-200 text-[10px]">{{ $statistics['perhatian_anemia']['badge'] ?? 'Hb < 11.0 g/dL' }}</span>
                            <span class="text-slate-500 truncate">• {{ $statistics['perhatian_anemia']['note'] ?? 'Evaluasi Tablet Fe 90 butir' }}</span>
                        </div>
                    </div>
                </div>

                <!-- =========================================================== -->
                <!-- 4. TOOLBAR FILTER & SEARCH                                  -->
                <!-- =========================================================== -->
                <div class="relative z-20 bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs space-y-3.5">
                    <form id="formFilterPemeriksaan" method="GET" action="{{ route('admin.pemeriksaan.index') }}" class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <!-- Search Box -->
                        <div class="relative flex-1">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </span>
                            <input
                                type="text"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Cari nama pasien, NIK, atau nomor rekam medis..."
                                class="w-full pl-10 pr-4 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-hidden focus:border-sky-500 transition"
                            >
                        </div>

                        <!-- Dropdown Filters (Custom Dropdown: Hover Warna Biru Muda) -->
                        <div class="flex items-center gap-2 overflow-visible pb-1 lg:pb-0">
                            <!-- 1. Dropdown Bulan -->
                            <div class="relative shrink-0 custom-dropdown" id="dropdownBulanWrapper">
                                <input type="hidden" name="bulan" id="inputFilterBulan" value="{{ request('bulan', '10') }}">
                                <button
                                    type="button"
                                    onclick="toggleCustomDropdown('dropdownBulanMenu', event)"
                                    class="flex items-center justify-between gap-2.5 pl-3 pr-2.5 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 focus:bg-white focus:outline-hidden focus:border-sky-500 transition cursor-pointer"
                                    id="dropdownBulanBtn"
                                >
                                    <span id="dropdownBulanLabel">
                                        @if(request('bulan') == '11') November 2025
                                        @elseif(request('bulan') == '09') September 2025
                                        @elseif(request('bulan') == 'all') Semua Bulan
                                        @else Bulan Ini: Oktober 2025
                                        @endif
                                    </span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 transition-transform shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                
                                <div id="dropdownBulanMenu" class="hidden absolute left-0 top-full mt-1.5 w-48 bg-white rounded-2xl shadow-xl border border-slate-100 p-1.5 z-50 animate-scale-up space-y-0.5">
                                    <div onclick="pilihCustomDropdown('inputFilterBulan', '10', 'Bulan Ini: Oktober 2025', 'dropdownBulanLabel', true)" class="custom-dropdown-option px-3 py-2 text-xs font-semibold rounded-xl cursor-pointer transition flex items-center justify-between {{ request('bulan', '10') == '10' ? 'is-selected' : 'text-slate-700' }}">
                                        <span>Bulan Ini: Oktober 2025</span>
                                        @if(request('bulan', '10') == '10')<span class="text-sky-600 font-bold">✓</span>@endif
                                    </div>
                                    <div onclick="pilihCustomDropdown('inputFilterBulan', '11', 'November 2025', 'dropdownBulanLabel', true)" class="custom-dropdown-option px-3 py-2 text-xs font-semibold rounded-xl cursor-pointer transition flex items-center justify-between {{ request('bulan') == '11' ? 'is-selected' : 'text-slate-700' }}">
                                        <span>November 2025</span>
                                        @if(request('bulan') == '11')<span class="text-sky-600 font-bold">✓</span>@endif
                                    </div>
                                    <div onclick="pilihCustomDropdown('inputFilterBulan', '09', 'September 2025', 'dropdownBulanLabel', true)" class="custom-dropdown-option px-3 py-2 text-xs font-semibold rounded-xl cursor-pointer transition flex items-center justify-between {{ request('bulan') == '09' ? 'is-selected' : 'text-slate-700' }}">
                                        <span>September 2025</span>
                                        @if(request('bulan') == '09')<span class="text-sky-600 font-bold">✓</span>@endif
                                    </div>
                                    <div onclick="pilihCustomDropdown('inputFilterBulan', 'all', 'Semua Bulan', 'dropdownBulanLabel', true)" class="custom-dropdown-option px-3 py-2 text-xs font-semibold rounded-xl cursor-pointer transition flex items-center justify-between {{ request('bulan') == 'all' ? 'is-selected' : 'text-slate-700' }}">
                                        <span>Semua Bulan</span>
                                        @if(request('bulan') == 'all')<span class="text-sky-600 font-bold">✓</span>@endif
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Dropdown Filter Pasien / Kehamilan (Persis Mockup Gambar Pengguna) -->
                            <div class="relative shrink-0 custom-dropdown" id="dropdownPasienWrapper">
                                <input type="hidden" name="kehamilan_id" id="inputFilterKehamilan" value="{{ request('kehamilan_id') }}">
                                <button
                                    type="button"
                                    onclick="toggleCustomDropdown('dropdownPasienMenu', event)"
                                    class="flex items-center justify-between gap-2.5 pl-3 pr-2.5 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 focus:bg-white focus:outline-hidden focus:border-sky-500 transition max-w-[210px] sm:max-w-none cursor-pointer"
                                    id="dropdownPasienBtn"
                                >
                                    <span id="dropdownPasienLabel" class="truncate">
                                        @php
                                            $currentPasienLabel = 'Semua Pasien Ibu Hamil';
                                            if (request('kehamilan_id')) {
                                                foreach($daftarIbuHamil as $opt) {
                                                    if ((string)$opt['kehamilan_id'] === (string)request('kehamilan_id')) {
                                                        $currentPasienLabel = $opt['nama'] . ' (' . $opt['gravida'] . ')';
                                                        break;
                                                    }
                                                }
                                            }
                                        @endphp
                                        {{ $currentPasienLabel }}
                                    </span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 transition-transform shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                
                                <div id="dropdownPasienMenu" class="hidden absolute left-0 top-full mt-1.5 w-64 max-h-64 overflow-y-auto custom-scrollbar bg-white rounded-2xl shadow-xl border border-slate-100 p-1.5 z-50 animate-scale-up space-y-0.5">
                                    <div onclick="pilihCustomDropdown('inputFilterKehamilan', '', 'Semua Pasien Ibu Hamil', 'dropdownPasienLabel', true)" class="custom-dropdown-option px-3 py-2 text-xs font-semibold rounded-xl cursor-pointer transition flex items-center justify-between {{ !request('kehamilan_id') ? 'is-selected' : 'text-slate-700' }}">
                                        <span>Semua Pasien Ibu Hamil</span>
                                        @if(!request('kehamilan_id'))<span class="text-sky-600 font-bold">✓</span>@endif
                                    </div>
                                    @foreach($daftarIbuHamil as $ibuOpt)
                                        @php
                                            $isSel = (string)request('kehamilan_id') === (string)$ibuOpt['kehamilan_id'];
                                            $optLabel = $ibuOpt['nama'] . ' (' . $ibuOpt['gravida'] . ')';
                                        @endphp
                                        <div onclick="pilihCustomDropdown('inputFilterKehamilan', '{{ $ibuOpt['kehamilan_id'] }}', '{{ addslashes($optLabel) }}', 'dropdownPasienLabel', true)" class="custom-dropdown-option px-3 py-2 text-xs font-semibold rounded-xl cursor-pointer transition flex items-center justify-between {{ $isSel ? 'is-selected' : 'text-slate-700' }}">
                                            <span class="truncate">{{ $optLabel }}</span>
                                            @if($isSel)<span class="text-sky-600 font-bold shrink-0 ml-1">✓</span>@endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- 3. Dropdown Filter Risiko -->
                            <div class="relative shrink-0 custom-dropdown" id="dropdownRisikoWrapper">
                                <input type="hidden" name="filter_risiko" id="inputFilterRisiko" value="{{ request('filter_risiko') }}">
                                <button
                                    type="button"
                                    onclick="toggleCustomDropdown('dropdownRisikoMenu', event)"
                                    class="flex items-center justify-between gap-2.5 pl-3 pr-2.5 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 focus:bg-white focus:outline-hidden focus:border-sky-500 transition cursor-pointer"
                                    id="dropdownRisikoBtn"
                                >
                                    <span id="dropdownRisikoLabel">
                                        @if(request('filter_risiko') == 'kek') Risiko KEK (LiLA &lt; 23.5)
                                        @elseif(request('filter_risiko') == 'anemia') Risiko Anemia (Hb &lt; 11.0)
                                        @elseif(request('filter_risiko') == 'hipertensi') Pra-Hipertensi / Hipertensi
                                        @elseif(request('filter_risiko') == 'normal') Kondisi Normal
                                        @else Filter Risiko
                                        @endif
                                    </span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 transition-transform shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                
                                <div id="dropdownRisikoMenu" class="hidden absolute left-0 top-full mt-1.5 w-56 bg-white rounded-2xl shadow-xl border border-slate-100 p-1.5 z-50 animate-scale-up space-y-0.5">
                                    <div onclick="pilihCustomDropdown('inputFilterRisiko', '', 'Filter Risiko', 'dropdownRisikoLabel', true)" class="custom-dropdown-option px-3 py-2 text-xs font-semibold rounded-xl cursor-pointer transition flex items-center justify-between {{ !request('filter_risiko') ? 'is-selected' : 'text-slate-700' }}">
                                        <span>Semua Risiko</span>
                                        @if(!request('filter_risiko'))<span class="text-sky-600 font-bold">✓</span>@endif
                                    </div>
                                    <div onclick="pilihCustomDropdown('inputFilterRisiko', 'kek', 'Risiko KEK (LiLA < 23.5)', 'dropdownRisikoLabel', true)" class="custom-dropdown-option px-3 py-2 text-xs font-semibold rounded-xl cursor-pointer transition flex items-center justify-between {{ request('filter_risiko') == 'kek' ? 'is-selected' : 'text-slate-700' }}">
                                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span> Risiko KEK (LiLA &lt; 23.5)</span>
                                        @if(request('filter_risiko') == 'kek')<span class="text-sky-600 font-bold">✓</span>@endif
                                    </div>
                                    <div onclick="pilihCustomDropdown('inputFilterRisiko', 'anemia', 'Risiko Anemia (Hb < 11.0)', 'dropdownRisikoLabel', true)" class="custom-dropdown-option px-3 py-2 text-xs font-semibold rounded-xl cursor-pointer transition flex items-center justify-between {{ request('filter_risiko') == 'anemia' ? 'is-selected' : 'text-slate-700' }}">
                                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-red-500"></span> Risiko Anemia (Hb &lt; 11.0)</span>
                                        @if(request('filter_risiko') == 'anemia')<span class="text-sky-600 font-bold">✓</span>@endif
                                    </div>
                                    <div onclick="pilihCustomDropdown('inputFilterRisiko', 'hipertensi', 'Pra-Hipertensi / Hipertensi', 'dropdownRisikoLabel', true)" class="custom-dropdown-option px-3 py-2 text-xs font-semibold rounded-xl cursor-pointer transition flex items-center justify-between {{ request('filter_risiko') == 'hipertensi' ? 'is-selected' : 'text-slate-700' }}">
                                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-500"></span> Pra-Hipertensi / Hipertensi</span>
                                        @if(request('filter_risiko') == 'hipertensi')<span class="text-sky-600 font-bold">✓</span>@endif
                                    </div>
                                    <div onclick="pilihCustomDropdown('inputFilterRisiko', 'normal', 'Kondisi Normal', 'dropdownRisikoLabel', true)" class="custom-dropdown-option px-3 py-2 text-xs font-semibold rounded-xl cursor-pointer transition flex items-center justify-between {{ request('filter_risiko') == 'normal' ? 'is-selected' : 'text-slate-700' }}">
                                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Kondisi Normal</span>
                                        @if(request('filter_risiko') == 'normal')<span class="text-sky-600 font-bold">✓</span>@endif
                                    </div>
                                </div>
                            </div>

                            <!-- Reset Button -->
                            <a href="{{ route('admin.pemeriksaan.index') }}" class="p-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-600 transition shrink-0" title="Reset filter">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                            </a>
                        </div>
                    </form>

                    <!-- Banner Info Penelusuran Pasien Aktif (PBI-015) -->
                    @if(isset($selectedPasienInfo) && $selectedPasienInfo)
                    <div class="p-3.5 rounded-2xl bg-sky-50 border border-sky-200/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs animate-scale-up">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-xl bg-sky-600 text-white flex items-center justify-center font-bold text-xs shadow-2xs">🔎</span>
                            <div>
                                <span class="text-slate-600">Menelusuri Riwayat Pemeriksaan:</span>
                                <strong class="text-sky-950 font-black ml-1">{{ $selectedPasienInfo['nama'] }}</strong>
                                <span class="text-sky-700 font-semibold ml-1">({{ $selectedPasienInfo['gravida'] }} • NIK: {{ $selectedPasienInfo['nik'] }})</span>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0 self-start sm:self-auto">
                            @if(!empty($selectedPasienInfo['user_id']) && Route::has('admin.pengguna.show'))
                                <a href="{{ route('admin.pengguna.show', $selectedPasienInfo['user_id']) }}" class="px-3 py-1.5 rounded-xl bg-sky-600 text-white font-bold hover:bg-sky-700 transition flex items-center gap-1">
                                    <span>Lihat Data Pengguna</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.pemeriksaan.index') }}" class="px-3 py-1.5 rounded-xl bg-white border border-sky-300 text-sky-700 font-bold hover:bg-sky-100 transition flex items-center gap-1">
                                <span>✕</span>
                                <span>Tampilkan Semua Pasien</span>
                            </a>
                        </div>
                    </div>
                    @endif

                    <!-- Filter Pill Tabs Sesuai Mockup -->
                    <div class="flex items-center gap-2 overflow-x-auto pt-1 pb-1 border-t border-slate-100">
                        @php
                            $activeTab = request('tab', 'semua');
                        @endphp
                        <a href="{{ route('admin.pemeriksaan.index', array_merge(request()->query(), ['tab' => 'semua'])) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition shrink-0 {{ $activeTab === 'semua' ? 'bg-[#0284c7] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Semua Kunjungan
                        </a>
                        <a href="{{ route('admin.pemeriksaan.index', array_merge(request()->query(), ['tab' => 'kek'])) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition shrink-0 {{ $activeTab === 'kek' ? 'bg-rose-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            <span class="inline-block w-2 h-2 rounded-full bg-rose-500 mr-1.5"></span>
                            Risiko KEK
                        </a>
                        <a href="{{ route('admin.pemeriksaan.index', array_merge(request()->query(), ['tab' => 'anemia'])) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition shrink-0 {{ $activeTab === 'anemia' ? 'bg-red-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            <span class="inline-block w-2 h-2 rounded-full bg-red-500 mr-1.5"></span>
                            Risiko Anemia
                        </a>
                        <a href="{{ route('admin.pemeriksaan.index', array_merge(request()->query(), ['tab' => 'normal'])) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition shrink-0 {{ $activeTab === 'normal' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Normal
                        </a>
                        <a href="{{ route('admin.pemeriksaan.index', array_merge(request()->query(), ['tab' => 'trimester_1'])) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition shrink-0 {{ $activeTab === 'trimester_1' ? 'bg-sky-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Trimester 1
                        </a>
                        <a href="{{ route('admin.pemeriksaan.index', array_merge(request()->query(), ['tab' => 'trimester_2'])) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition shrink-0 {{ $activeTab === 'trimester_2' ? 'bg-sky-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Trimester 2
                        </a>
                        <a href="{{ route('admin.pemeriksaan.index', array_merge(request()->query(), ['tab' => 'trimester_3'])) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition shrink-0 {{ $activeTab === 'trimester_3' ? 'bg-sky-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Trimester 3
                        </a>
                    </div>
                </div>

                <!-- =========================================================== -->
                <!-- 5. TABEL HASIL PEMERIKSAAN KEHAMILAN (SESUAI MOCKUP GAMBAR) -->
                <!-- =========================================================== -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[10.5px] font-black uppercase tracking-wider text-slate-500">
                                    <th class="py-3.5 px-4 sm:px-6">NAMA IBU HAMIL &amp; GRAVIDA</th>
                                    <th class="py-3.5 px-4">TGL PERIKSA</th>
                                    <th class="py-3.5 px-4">GESTASI</th>
                                    <th class="py-3.5 px-4">BB / PERUBAHAN</th>
                                    <th class="py-3.5 px-4">TEKANAN DARAH</th>
                                    <th class="py-3.5 px-4">LILA</th>
                                    <th class="py-3.5 px-4">HB</th>
                                    <th class="py-3.5 px-4 text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($pemeriksaans as $item)
                                @php
                                    $ibu = $item->ibu;
                                    $kehamilan = $item->kehamilan;
                                    $gestasiBadge = $item->gestasi_badge;
                                    $lilaRisk = $item->lila_risk;
                                    $hbRisk = $item->hb_risk;
                                    $inisial = $ibu ? $ibu->inisial : 'IH';
                                    
                                    // Deteksi tingkat risiko klinis per baris
                                    $hasHighRisk = $lilaRisk['status'] === 'kek_berat' || $hbRisk['status'] === 'anemia_berat' || $item->status_tekanan_darah === 'hipertensi';
                                    $hasMediumRisk = $lilaRisk['is_kek'] || $hbRisk['is_anemia'] || $item->status_tekanan_darah === 'pra_hipertensi';
                                    
                                    $rowRiskClass = $hasHighRisk 
                                        ? 'border-l-4 border-l-red-500 bg-red-50/20' 
                                        : ($hasMediumRisk ? 'border-l-4 border-l-rose-400 bg-rose-50/10' : 'border-l-4 border-l-transparent');

                                    // Variasi warna inisial avatar
                                    $colorMap = [
                                        'RS' => 'bg-sky-100 text-sky-700',
                                        'DS' => 'bg-rose-100 text-rose-700',
                                        'FH' => 'bg-amber-100 text-amber-700',
                                        'SA' => 'bg-emerald-100 text-emerald-700',
                                        'LP' => 'bg-indigo-100 text-indigo-700',
                                        'NH' => 'bg-pink-100 text-pink-700',
                                    ];
                                    $avatarClass = $colorMap[$inisial] ?? 'bg-sky-100 text-sky-700';
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition {{ $rowRiskClass }}">
                                    <!-- Nama Ibu Hamil & Gravida -->
                                    <td class="py-4 px-4 sm:px-6">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-full {{ $avatarClass }} font-bold text-xs flex items-center justify-center shrink-0 uppercase shadow-2xs">
                                                {{ $inisial }}
                                            </div>
                                            <div>
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="font-bold text-slate-900 text-xs">{{ $ibu ? $ibu->name : 'Ny. Pasien' }}</span>
                                                    <span class="px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[9.5px] border border-slate-200">
                                                        {{ $kehamilan ? ($kehamilan->gravida ?: 'G1P0A0') : 'G1P0A0' }}
                                                    </span>
                                                    @if($lilaRisk['is_kek'] && $hbRisk['is_anemia'])
                                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[9px] font-black bg-red-100 text-red-800 border border-red-300">
                                                            🚨 KEK &amp; Anemia
                                                        </span>
                                                    @elseif($lilaRisk['is_kek'])
                                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[9px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                                            ⚠️ Risiko KEK
                                                        </span>
                                                    @elseif($hbRisk['is_anemia'])
                                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[9px] font-bold bg-red-100 text-red-800 border border-red-200">
                                                            ⚠️ Anemia
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="flex items-center justify-between gap-2 mt-0.5">
                                                    <p class="text-[11px] text-slate-400">
                                                        NIK: {{ $ibu && $ibu->nik ? $ibu->nik : '3171025508920001' }} • {{ $ibu && $ibu->usia_tahun ? $ibu->usia_tahun . ' thn' : '30 thn' }}
                                                    </p>
                                                    <a href="{{ route('admin.pemeriksaan.index', ['kehamilan_id' => $item->kehamilan_id]) }}" class="text-[10px] font-bold text-sky-600 hover:text-sky-800 transition inline-flex items-center gap-0.5 hover:underline" title="Telusuri seluruh riwayat pemeriksaan kehamilan ibu ini">
                                                        <span>Riwayat</span> &rarr;
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Tanggal Periksa -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <div class="font-bold text-slate-800 text-xs">
                                            {{ \Carbon\Carbon::parse($item->tgl_periksa)->translatedFormat('d M Y') }}
                                        </div>
                                        <div class="text-[10.5px] text-slate-400 mt-0.5">
                                            {{ $item->jam_periksa ?: '09:30' }} WIB
                                        </div>
                                    </td>

                                    <!-- Gestasi -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <div class="font-bold text-sky-700 text-xs">
                                            {{ $gestasiBadge['minggu'] }}
                                        </div>
                                        <div class="mt-0.5">
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $gestasiBadge['badge'] }}">
                                                {{ $gestasiBadge['label'] }}
                                            </span>
                                        </div>
                                    </td>

                                    <!-- BB / Perubahan -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <div class="font-bold text-slate-800 text-xs">
                                            {{ number_format($item->berat_badan, 1) }} kg
                                        </div>
                                        @if($item->perubahan_bb_formatted)
                                        <div class="text-[10.5px] font-semibold mt-0.5 {{ str_contains($item->perubahan_bb_formatted, '↓') ? 'text-rose-600' : 'text-emerald-600' }}">
                                            {{ $item->perubahan_bb_formatted }}
                                        </div>
                                        @else
                                        <div class="text-[10px] text-slate-400 mt-0.5">Basis pertama</div>
                                        @endif
                                    </td>

                                    <!-- Tekanan Darah -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <div class="font-bold text-xs {{ in_array($item->status_tekanan_darah, ['pra_hipertensi', 'hipertensi']) ? 'text-red-600' : 'text-slate-800' }}">
                                            {{ $item->tekanan_darah }} <span class="font-normal text-[10px] text-slate-400">mmHg</span>
                                        </div>
                                        <div class="text-[10.5px] font-semibold mt-0.5">
                                            @if($item->status_tekanan_darah === 'hipertensi')
                                                <span class="text-red-700 font-extrabold">• Hipertensi</span>
                                            @elseif($item->status_tekanan_darah === 'pra_hipertensi')
                                                <span class="text-rose-600 font-bold">• Pra-Hipertensi</span>
                                            @elseif($item->status_tekanan_darah === 'optimal')
                                                <span class="text-emerald-700 font-bold">• Optimal</span>
                                            @elseif($item->status_tekanan_darah === 'normal_rendah')
                                                <span class="text-slate-500">Normal Rendah</span>
                                            @else
                                                <span class="text-slate-500">Normal</span>
                                            @endif
                                        </div>
                                    </td>

                                    <!-- LiLA (Penanda Risiko KEK Standar Kemenkes RI: LiLA < 23.5 cm) -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <div class="flex items-center gap-1.5 font-bold text-xs {{ $lilaRisk['is_kek'] ? 'text-rose-700' : 'text-slate-800' }}">
                                            <span>{{ number_format($item->lila, 1) }} cm</span>
                                            @if($lilaRisk['is_kek'])
                                                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-rose-100 text-rose-700 text-[10px] font-black" title="{{ $lilaRisk['kategori'] }}: Selisih -{{ $lilaRisk['selisih'] }} cm dari standar batas Kemenkes 23.5 cm">!</span>
                                            @endif
                                        </div>
                                        <div class="mt-1">
                                            @if($item->lila < 21.0)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-extrabold bg-red-100 text-red-800 border border-red-300 shadow-2xs">
                                                    🚨 KEK Berat (-{{ $lilaRisk['selisih'] }} cm)
                                                </span>
                                            @elseif($lilaRisk['is_kek'])
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                    ⚠️ Risiko KEK (-{{ $lilaRisk['selisih'] }} cm)
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    ✓ &ge; 23.5 cm (Aman)
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <!-- Hb (Penanda Risiko Anemia Gestasional Standar WHO/Kemenkes RI) -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <div class="flex items-center gap-1.5 font-bold text-xs {{ $hbRisk['is_anemia'] ? 'text-red-700' : 'text-slate-800' }}">
                                            <span>{{ $item->hb ? number_format($item->hb, 1) . ' g/dL' : '-' }}</span>
                                            @if($hbRisk['is_anemia'])
                                                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-100 text-red-700 text-[10px] font-black" title="{{ $hbRisk['kategori'] }}: Selisih -{{ $hbRisk['selisih'] }} g/dL dari ambang batas">!</span>
                                            @endif
                                        </div>
                                        <div class="mt-1">
                                            @if($hbRisk['status'] === 'anemia_berat')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-black bg-red-100 text-red-800 border border-red-300 animate-pulse">
                                                    🚨 Anemia Berat (&lt;7)
                                                </span>
                                            @elseif($hbRisk['status'] === 'anemia_sedang')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-red-50 text-red-700 border border-red-200">
                                                    ⚠️ Anemia Sedang
                                                </span>
                                            @elseif($hbRisk['status'] === 'anemia_ringan')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                    ⚠️ Anemia Ringan
                                                </span>
                                            @elseif($hbRisk['status'] === 'belum_diperiksa')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                                    - Belum Periksa
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    ✓ Normal (&ge;{{ number_format($hbRisk['threshold'], 1) }})
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <!-- Aksi / Hapus / Detail -->
                                    <td class="py-4 px-4 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <!-- Tombol Lihat Detail (Biru Langit Aktif) -->
                                            <button
                                                type="button"
                                                onclick="lihatDetail({{ json_encode($item) }})"
                                                class="w-8 h-8 rounded-xl bg-sky-50 text-[#0284c7] border border-sky-200 hover:bg-[#0284c7] hover:text-white hover:border-[#0284c7] hover:shadow-sm transition-all duration-200 flex items-center justify-center shrink-0"
                                                title="Lihat Detail Pemeriksaan & Deteksi Risiko"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                            </button>

                                            <!-- Tombol Edit (Kuning Amber Aktif - PBI-015: Kelola Pemeriksaan) -->
                                            <button
                                                type="button"
                                                onclick="bukaModalEdit({{ json_encode($item) }})"
                                                class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 border border-amber-200 hover:bg-amber-500 hover:text-white hover:border-amber-500 hover:shadow-sm transition-all duration-200 flex items-center justify-center shrink-0"
                                                title="Edit Rekam Pemeriksaan"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </button>

                                            <!-- Tombol Hapus (Merah Mawar Aktif - Buka Modal Konfirmasi) -->
                                            <button
                                                type="button"
                                                onclick="konfirmasiHapus('{{ route('admin.pemeriksaan.destroy', $item->id) }}', '{{ addslashes($ibu ? $ibu->name : 'Ibu Hamil') }}')"
                                                class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-600 hover:text-white hover:border-rose-600 hover:shadow-sm transition-all duration-200 flex items-center justify-center shrink-0"
                                                title="Hapus Rekam Pemeriksaan"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="py-12 px-4 text-center">
                                        <div class="max-w-sm mx-auto text-center space-y-2">
                                            <div class="w-12 h-12 rounded-full bg-sky-50 text-sky-600 mx-auto flex items-center justify-center font-bold">
                                                🩺
                                            </div>
                                            <h3 class="text-sm font-bold text-slate-800">Belum Ada Rekam Pemeriksaan Kehamilan</h3>
                                            <p class="text-xs text-slate-500">Mulai catat antropometri dan rekam medis ibu hamil pertama Anda sekarang.</p>
                                            <button type="button" onclick="openTambahModal()" class="mt-2 inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-xs transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                                                <span>Tambah Pemeriksaan</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer Paginasi Sesuai Mockup -->
                    <div class="py-3 px-4 sm:px-6 bg-slate-50/70 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                        <div class="text-slate-500 font-medium">
                            Menampilkan <span class="font-bold text-slate-800">{{ $pemeriksaans->firstItem() ?? 1 }}-{{ $pemeriksaans->lastItem() ?? count($pemeriksaans) }}</span> dari <span class="font-bold text-slate-800">{{ $pemeriksaans->total() ?? '142' }}</span> data pemeriksaan ANC
                        </div>

                        <!-- Pagination Links -->
                        <div class="flex items-center gap-1">
                            @if($pemeriksaans->hasPages())
                                {{ $pemeriksaans->links() }}
                            @else
                                <span class="px-3 py-1.5 rounded-lg bg-[#0284c7] text-white font-bold text-xs">1</span>
                                <span class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 text-xs">2</span>
                                <span class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 text-xs">3</span>
                                <span class="px-2 text-slate-400">...</span>
                                <span class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 text-xs">24</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- =========================================================== -->
                <!-- 6. CATATAN PENUNJANG KEPUTUSAN KLINIS (ALERT BOX MOCKUP)    -->
                <!-- =========================================================== -->
                <div class="rounded-2xl bg-sky-50/70 border border-sky-100 p-4 sm:p-5 flex items-start gap-3.5">
                    <div class="w-8 h-8 rounded-full bg-sky-100 text-sky-700 flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="text-xs text-sky-900 leading-relaxed">
                        <p class="font-bold text-slate-900">Catatan Penunjang Keputusan Klinis:</p>
                        <p class="mt-0.5 text-slate-600">
                            Indikator risiko (KEK dan Anemia) merupakan sistem penunjang keputusan klinis otomatis berdasarkan standar antropometri Kemenkes RI dan WHO. Indikator ini berfungsi sebagai sinyal deteksi dini dan memerlukan konfirmasi asesmen langsung oleh dokter spesialis kandungan atau bidan penanggung jawab faskes.
                        </p>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- =================================================================== -->
    <!-- 7. MODAL POPUP FORMULIR TAMBAH PEMERIKSAAN KEHAMILAN BARU (IMAGE 2) -->
    <!-- =================================================================== -->
    <div id="modalTambahPemeriksaan" class="fixed inset-0 z-50 overflow-y-auto hidden">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" onclick="closeTambahModal()"></div>

        <div class="min-h-screen px-4 py-6 sm:py-10 flex items-center justify-center">
            <div class="relative bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-100 p-6 sm:p-8 z-10 space-y-6">

                <!-- Header Modal -->
                <div class="flex items-start justify-between pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-sky-100/80 text-sky-700 flex items-center justify-center font-bold text-lg shrink-0">
                            🤰
                        </div>
                        <div>
                            <h3 class="text-lg font-black text-slate-900 tracking-tight">Tambah Pemeriksaan Kehamilan Baru</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Lengkapi data rekam medis antropometri dan tanda vital ibu hamil</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeTambahModal()" class="p-1.5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition" aria-label="Tutup modal">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Formulir Tambah Rekam Medis -->
                <form id="formTambahPemeriksaan" method="POST" action="{{ route('admin.pemeriksaan.store') }}" class="space-y-6">
                    @csrf

                    <!-- 1. INFORMASI PASIEN & KEHAMILAN -->
                    <div class="space-y-3.5">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-sky-100 text-sky-700 text-[11px] font-black flex items-center justify-center">1</span>
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">INFORMASI PASIEN &amp; KEHAMILAN</h4>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <!-- Pilih Ibu Hamil (Custom Dropdown dengan Hover Biru Muda) -->
                            <div class="space-y-1 sm:col-span-1 relative z-30 custom-dropdown" id="dropdownModalTambahPasienWrapper">
                                <label class="block text-xs font-bold text-slate-700">
                                    Pilih Ibu Hamil <span class="text-rose-500">*</span>
                                </label>
                                <!-- Form backing native select hidden -->
                                <select
                                    id="inputKehamilanId"
                                    name="kehamilan_id"
                                    required
                                    onchange="onPasienSelected(this.value)"
                                    class="sr-only"
                                >
                                    <option value="">Pilih nama ibu hamil (NIK / No. KIA)...</option>
                                    @foreach($daftarIbuHamil as $ibuOption)
                                        <option
                                            value="{{ $ibuOption['kehamilan_id'] }}"
                                            data-gravida-hpl="{{ $ibuOption['gravida_hpl_label'] }}"
                                            data-gestasi="{{ $ibuOption['estimasi_gestasi'] }}"
                                            data-bb="{{ $ibuOption['bb_terakhir'] }}"
                                            data-lila="{{ $ibuOption['lila_terakhir'] }}"
                                        >
                                            {{ $ibuOption['nama'] }} (NIK: {{ $ibuOption['nik'] }})
                                        </option>
                                    @endforeach
                                </select>

                                <button
                                    type="button"
                                    onclick="toggleCustomDropdown('dropdownModalTambahPasienMenu', event)"
                                    class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl bg-white hover:bg-pink-50/40 border border-slate-300 text-xs font-semibold text-slate-800 focus:outline-hidden focus:border-pink-500 focus:ring-2 focus:ring-pink-500/20 transition text-left cursor-pointer"
                                    id="dropdownModalTambahPasienBtn"
                                >
                                    <span id="dropdownModalTambahPasienLabel" class="truncate text-slate-400 font-normal">Pilih nama ibu hamil (NIK / No. KIA)...</span>
                                    <svg class="w-4 h-4 text-slate-400 transition-transform shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </button>

                                <div id="dropdownModalTambahPasienMenu" class="hidden absolute left-0 right-0 top-full mt-1.5 max-h-64 overflow-y-auto custom-scrollbar bg-white rounded-2xl shadow-xl border border-pink-100 p-2 z-50 animate-scale-up space-y-1">
                                    <!-- Search Input Pencarian Ibu Hamil -->
                                    <div class="sticky top-0 bg-white pb-1.5 z-10" onclick="event.stopPropagation()">
                                        <div class="relative">
                                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-pink-400">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                            </span>
                                            <input
                                                type="text"
                                                id="searchIbuHamilModalInput"
                                                placeholder="Ketik nama, NIK, atau No. KIA..."
                                                oninput="filterIbuHamilDropdown(this.value)"
                                                onclick="event.stopPropagation()"
                                                class="w-full pl-8 pr-3 py-1.5 rounded-xl border border-pink-200 bg-pink-50/40 text-xs text-slate-800 placeholder-slate-400 focus:outline-hidden focus:border-pink-500 focus:bg-white focus:ring-2 focus:ring-pink-500/20 transition"
                                            >
                                        </div>
                                    </div>

                                    <div id="ibuHamilOptionsList" class="space-y-0.5 max-h-48 overflow-y-auto no-scrollbar">
                                        @forelse($daftarIbuHamil as $ibuOption)
                                            <div
                                                onclick="pilihPasienModalTambah('{{ $ibuOption['kehamilan_id'] }}', '{{ addslashes($ibuOption['nama'] . ' (NIK: ' . $ibuOption['nik'] . ')') }}', this)"
                                                data-search="{{ strtolower($ibuOption['nama'] . ' ' . $ibuOption['nik'] . ' ' . ($ibuOption['no_kia'] ?? '') . ' ' . $ibuOption['gravida']) }}"
                                                class="ibu-option-item custom-dropdown-option px-3 py-2 text-xs font-semibold rounded-xl text-slate-700 cursor-pointer transition flex items-center justify-between hover:bg-pink-100 hover:text-pink-900 border border-transparent hover:border-pink-200"
                                            >
                                                <div>
                                                    <span class="font-bold text-slate-900 block">{{ $ibuOption['nama'] }}</span>
                                                    <span class="text-[10.5px] text-slate-500 block mt-0.5">NIK: {{ $ibuOption['nik'] }} • {{ $ibuOption['gravida'] }}</span>
                                                </div>
                                                <span class="text-pink-600 text-xs font-bold shrink-0 ml-2 check-icon hidden">✓</span>
                                            </div>
                                        @empty
                                            <div class="p-3 text-center text-xs text-slate-400 font-semibold">
                                                Belum ada data ibu hamil aktif terdaftar
                                            </div>
                                        @endforelse
                                        <div id="noIbuHamilFound" class="p-3 text-center text-xs text-slate-400 hidden">
                                            Tidak ada data ibu hamil yang sesuai pencarian
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Status Gravida & HPL (Terisi Otomatis) -->
                            <div class="space-y-1 sm:col-span-1">
                                <label class="block text-xs font-bold text-slate-700">
                                    Status Gravida &amp; HPL <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="displayGravidaHpl"
                                    placeholder="Otomatis terisi setelah memilih ibu hamil..."
                                    readonly
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100/70 border border-slate-200 text-xs font-semibold text-slate-600 cursor-not-allowed placeholder:text-slate-400 placeholder:font-normal"
                                >
                            </div>

                            <!-- Tanggal Pemeriksaan -->
                            <div class="space-y-1 sm:col-span-1">
                                <label class="block text-xs font-bold text-slate-700">
                                    Tanggal Pemeriksaan <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="date"
                                    id="inputTglPeriksa"
                                    name="tgl_periksa"
                                    value="{{ date('Y-m-d') }}"
                                    required
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800 focus:outline-hidden focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition"
                                >
                            </div>

                            <!-- Usia Gestasi (Minggu) -->
                            <div class="space-y-1 sm:col-span-1">
                                <label class="block text-xs font-bold text-slate-700">
                                    Usia Gestasi (Minggu) <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        type="number"
                                        id="inputGestasi"
                                        name="usia_gestasi_minggu"
                                        min="1"
                                        max="45"
                                        value=""
                                        required
                                        oninput="liveClinicalAssessment()"
                                        placeholder="Contoh: 32"
                                        class="w-full pl-3.5 pr-14 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800 placeholder:text-slate-400 placeholder:font-normal focus:outline-hidden focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition"
                                    >
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs text-slate-400 font-medium pointer-events-none">
                                        Minggu
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. ANTROPOMETRI & TANDA VITAL -->
                    <div class="space-y-3.5 pt-2 border-t border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-sky-100 text-sky-700 text-[11px] font-black flex items-center justify-center">2</span>
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">ANTROPOMETRI &amp; TANDA VITAL</h4>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                            <!-- Berat Badan -->
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">
                                    Berat Badan <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        type="number"
                                        step="0.1"
                                        id="inputBb"
                                        name="berat_badan"
                                        value=""
                                        min="35"
                                        max="180"
                                        required
                                        oninput="liveClinicalAssessment()"
                                        placeholder="Contoh: 64.5"
                                        class="w-full pl-3.5 pr-10 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800 placeholder:text-slate-400 placeholder:font-normal focus:outline-hidden focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition"
                                    >
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400 font-medium pointer-events-none">
                                        kg
                                    </span>
                                </div>
                            </div>

                            <!-- Tekanan Darah -->
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">
                                    Tekanan Darah <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        type="text"
                                        id="inputTd"
                                        name="tekanan_darah"
                                        value=""
                                        required
                                        pattern="^\d{2,3}\/\d{2,3}$"
                                        title="Format tekanan darah harus sistol/diastol (contoh: 120/80)"
                                        oninput="liveClinicalAssessment()"
                                        placeholder="Contoh: 120/80"
                                        class="w-full pl-3.5 pr-14 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800 placeholder:text-slate-400 placeholder:font-normal focus:outline-hidden focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition"
                                    >
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400 font-medium pointer-events-none">
                                        mmHg
                                    </span>
                                </div>
                            </div>

                            <!-- LiLA (Lingkar Lengan) -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-bold text-slate-700">
                                        LiLA (Lingkar Lengan) <span class="text-rose-500">*</span>
                                    </label>
                                    <span class="text-[9.5px] font-bold text-rose-600 bg-rose-50 px-1.5 py-0.2 rounded border border-rose-200/60">&lt; 23.5 KEK</span>
                                </div>
                                <div class="relative">
                                    <input
                                        type="number"
                                        step="0.1"
                                        id="inputLila"
                                        name="lila"
                                        value=""
                                        min="15"
                                        max="50"
                                        required
                                        oninput="liveClinicalAssessment()"
                                        placeholder="Contoh: 25.0"
                                        class="w-full pl-3.5 pr-10 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800 placeholder:text-slate-400 placeholder:font-normal focus:outline-hidden focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition"
                                    >
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400 font-medium pointer-events-none">
                                        cm
                                    </span>
                                </div>
                            </div>

                            <!-- Hemoglobin (Hb) -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-bold text-slate-700">
                                        Hemoglobin (Hb) <span class="text-rose-500">*</span>
                                    </label>
                                    <span class="text-[9.5px] font-bold text-rose-600 bg-rose-50 px-1.5 py-0.2 rounded border border-rose-200/60">&lt; 11.0 Anemia</span>
                                </div>
                                <div class="relative">
                                    <input
                                        type="number"
                                        step="0.1"
                                        id="inputHb"
                                        name="hb"
                                        value=""
                                        min="4"
                                        max="20"
                                        required
                                        oninput="liveClinicalAssessment()"
                                        placeholder="Contoh: 12.0"
                                        class="w-full pl-3.5 pr-12 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800 placeholder:text-slate-400 placeholder:font-normal focus:outline-hidden focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition"
                                    >
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400 font-medium pointer-events-none">
                                        g/dL
                                    </span>
                                </div>
                            </div>

                            <!-- Tinggi Fundus (TFU) -->
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">
                                    Tinggi Fundus (TFU) <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        type="number"
                                        step="0.1"
                                        id="inputTfu"
                                        name="tfu"
                                        value=""
                                        min="5"
                                        max="50"
                                        required
                                        oninput="liveClinicalAssessment()"
                                        placeholder="Contoh: 28"
                                        class="w-full pl-3.5 pr-10 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800 placeholder:text-slate-400 placeholder:font-normal focus:outline-hidden focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition"
                                    >
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400 font-medium pointer-events-none">
                                        cm
                                    </span>
                                </div>
                            </div>

                            <!-- Denyut Janin (DJJ) -->
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">
                                    Denyut Janin (DJJ) <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        type="number"
                                        id="inputDjj"
                                        name="djj"
                                        value=""
                                        min="60"
                                        max="220"
                                        required
                                        oninput="liveClinicalAssessment()"
                                        placeholder="Contoh: 140"
                                        class="w-full pl-3.5 pr-12 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800 placeholder:text-slate-400 placeholder:font-normal focus:outline-hidden focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition"
                                    >
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400 font-medium pointer-events-none">
                                        dpm
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. PREVIEW PENILAIAN RISIKO OTOMATIS (DYNAMIC LIVE CARD) -->
                    <div class="space-y-2.5 pt-2 border-t border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-sky-100 text-sky-700 text-[11px] font-black flex items-center justify-center">3</span>
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">PREVIEW PENILAIAN RISIKO OTOMATIS</h4>
                        </div>

                        <div id="riskPreviewBox" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start gap-3 transition-colors duration-300">
                            <div id="riskIconContainer" class="w-6 h-6 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center shrink-0 mt-0.5 text-xs font-bold">
                                ℹ
                            </div>
                            <div class="text-xs leading-relaxed">
                                <p id="riskTitle" class="font-bold text-slate-700">Menunggu Input Data Antropometri</p>
                                <p id="riskDescription" class="text-slate-500 mt-0.5">
                                    Masukkan nilai Berat Badan, Tekanan Darah, LiLA, dan Hb untuk melihat hasil penapisan klinis otomatis.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- 4. CATATAN PETUGAS & JADWAL KONTROL -->
                    <div class="space-y-3.5 pt-2 border-t border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-sky-100 text-sky-700 text-[11px] font-black flex items-center justify-center">4</span>
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">CATATAN PETUGAS &amp; JADWAL KONTROL</h4>
                        </div>

                        <div class="space-y-3">
                            <!-- Catatan & Rekomendasi Klinis -->
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">
                                    Catatan &amp; Rekomendasi Klinis <span class="text-rose-500">*</span>
                                </label>
                                <textarea
                                    id="inputCatatan"
                                    name="catatan_klinis"
                                    rows="2"
                                    required
                                    minlength="3"
                                    placeholder="Contoh: Lanjutkan konsumsi Tablet Tambah Darah (TTD) 1x1 tablet malam hari, konseling gizi dan senam hamil..."
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-hidden focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition resize-none"
                                ></textarea>
                            </div>

                            <!-- Tanggal Kontrol Berikutnya + Quick Shortcuts -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 items-end">
                                <div class="space-y-1">
                                    <label class="block text-xs font-bold text-slate-700">
                                        Tanggal Kontrol Berikutnya <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="date"
                                        id="inputTglKontrol"
                                        name="tgl_kontrol_berikutnya"
                                        value=""
                                        required
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800 focus:outline-hidden focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition"
                                    >
                                </div>

                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onclick="tambahMingguKontrol(2)"
                                        class="flex-1 py-2.5 px-3 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200/70 text-xs font-bold transition text-center"
                                    >
                                        +2 Minggu
                                    </button>
                                    <button
                                        type="button"
                                        onclick="tambahMingguKontrol(4)"
                                        class="flex-1 py-2.5 px-3 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200/70 text-xs font-bold transition text-center"
                                    >
                                        +4 Minggu
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi Modal Footer -->
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button
                            type="button"
                            onclick="closeTambahModal()"
                            class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            id="btnSimpanPemeriksaan"
                            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-md hover:shadow-lg transition"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                            </svg>
                            <span>Simpan Rekam Pemeriksaan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- 7B. MODAL EDIT REKAM PEMERIKSAAN KEHAMILAN (PBI-015)                -->
    <!-- =================================================================== -->
    <div id="modalEditPemeriksaan" class="fixed inset-0 z-50 overflow-y-auto hidden">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" onclick="closeEditModal()"></div>

        <div class="min-h-screen px-4 py-6 sm:py-10 flex items-center justify-center">
            <div class="relative bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-100 p-6 sm:p-8 z-10 space-y-6 max-h-[92vh] overflow-y-auto custom-scrollbar">

                <!-- Header Modal -->
                <div class="flex items-start justify-between pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-lg shrink-0">
                            ✏️
                        </div>
                        <div>
                            <h3 class="text-lg font-black text-slate-900 tracking-tight">Edit Rekam Pemeriksaan Kehamilan</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Perbarui hasil penimbangan, tanda vital, dan catatan klinis</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeEditModal()" class="p-1.5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition" aria-label="Tutup modal">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Form Edit -->
                <form id="formEditPemeriksaan" method="POST" action="" class="space-y-6" onsubmit="event.preventDefault(); konfirmasiSimpanPerubahan();">
                    @csrf
                    @method('PUT')

                    <input type="hidden" id="editPemeriksaanId" name="pemeriksaan_id" value="">

                    <!-- 1. INFORMASI PASIEN & KEHAMILAN -->
                    <div class="space-y-3.5">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-amber-100 text-amber-700 text-[11px] font-black flex items-center justify-center">1</span>
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">INFORMASI PASIEN</h4>
                        </div>

                        <!-- Card Info Pasien (Readonly Reference) -->
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <span class="text-[10px] text-slate-400 font-semibold block uppercase">Nama Pasien:</span>
                                <span class="text-xs font-bold text-slate-900" id="editPasienNama">Ny. Pasien</span>
                                <span class="text-[11px] text-slate-500 block mt-0.5" id="editPasienNik">NIK: -</span>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-400 font-semibold block uppercase">Gravida &amp; HPL:</span>
                                <span class="text-xs font-bold text-slate-900" id="editPasienGravidaHpl">G1P0A0 • HPL -</span>
                                <span class="text-[11px] text-slate-500 block mt-0.5" id="editPasienNoKia">No. KIA: -</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-1">
                            <!-- Tanggal Pemeriksaan -->
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">
                                    Tanggal Pemeriksaan <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="date"
                                    id="editTglPeriksa"
                                    name="tgl_periksa"
                                    required
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-hidden focus:border-amber-500 transition"
                                >
                            </div>

                            <!-- Usia Gestasi (Minggu) -->
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">
                                    Usia Gestasi (Minggu) <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        type="number"
                                        id="editGestasi"
                                        name="usia_gestasi_minggu"
                                        min="1"
                                        max="45"
                                        required
                                        oninput="liveEditClinicalAssessment()"
                                        class="w-full pl-3.5 pr-14 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-hidden focus:border-amber-500 transition"
                                    >
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs text-slate-400 font-medium pointer-events-none">
                                        Minggu
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. ANTROPOMETRI & TANDA VITAL -->
                    <div class="space-y-3.5 pt-2 border-t border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-amber-100 text-amber-700 text-[11px] font-black flex items-center justify-center">2</span>
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">ANTROPOMETRI &amp; TANDA VITAL</h4>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <!-- Berat Badan -->
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Berat Badan Ibu <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <input type="number" step="0.1" id="editBb" name="berat_badan" min="35" max="180" required oninput="liveEditClinicalAssessment()" class="w-full pl-3.5 pr-12 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-hidden focus:border-amber-500 transition">
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs text-slate-400 font-medium pointer-events-none">kg</span>
                                </div>
                            </div>

                            <!-- Tekanan Darah -->
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Tekanan Darah <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <input type="text" id="editTd" name="tekanan_darah" placeholder="120/80" required oninput="liveEditClinicalAssessment()" class="w-full pl-3.5 pr-16 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-hidden focus:border-amber-500 transition">
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs text-slate-400 font-medium pointer-events-none">mmHg</span>
                                </div>
                            </div>

                            <!-- LiLA -->
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">LiLA (Lingkar Lengan Atas) <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <input type="number" step="0.1" id="editLila" name="lila" min="15" max="50" required oninput="liveEditClinicalAssessment()" class="w-full pl-3.5 pr-12 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-hidden focus:border-amber-500 transition">
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs text-slate-400 font-medium pointer-events-none">cm</span>
                                </div>
                            </div>

                            <!-- Hb -->
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Kadar Hemoglobin (Hb) <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <input type="number" step="0.1" id="editHb" name="hb" min="4" max="20" required oninput="liveEditClinicalAssessment()" class="w-full pl-3.5 pr-14 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-hidden focus:border-amber-500 transition">
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs text-slate-400 font-medium pointer-events-none">g/dL</span>
                                </div>
                            </div>

                            <!-- TFU -->
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Tinggi Fundus Uteri (TFU) <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <input type="number" step="0.1" id="editTfu" name="tfu" min="5" max="50" required oninput="liveEditClinicalAssessment()" class="w-full pl-3.5 pr-12 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-hidden focus:border-amber-500 transition">
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs text-slate-400 font-medium pointer-events-none">cm</span>
                                </div>
                            </div>

                            <!-- DJJ -->
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Denyut Jantung Janin (DJJ) <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <input type="number" id="editDjj" name="djj" min="60" max="220" required oninput="liveEditClinicalAssessment()" class="w-full pl-3.5 pr-14 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-hidden focus:border-amber-500 transition">
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs text-slate-400 font-medium pointer-events-none">dpm</span>
                                </div>
                            </div>
                        </div>

                        <!-- Live Decision Support Preview Box -->
                        <div id="editRiskPreviewBox" class="p-3.5 rounded-2xl bg-sky-50/80 border border-sky-200/80 flex items-start gap-3 transition-colors duration-300">
                            <div id="editRiskIconContainer" class="w-6 h-6 rounded-full bg-sky-600 text-white flex items-center justify-center shrink-0 mt-0.5 text-xs font-bold">✓</div>
                            <div class="text-xs">
                                <p id="editRiskTitle" class="font-bold text-sky-950">Status Parameter Evaluasi</p>
                                <p id="editRiskDescription" class="text-slate-600 mt-0.5 leading-relaxed">Nilai LiLA dan Hb terpantau baik.</p>
                            </div>
                        </div>
                    </div>

                    <!-- 3. CATATAN & TINDAKAN LANJUT -->
                    <div class="space-y-3.5 pt-2 border-t border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-amber-100 text-amber-700 text-[11px] font-black flex items-center justify-center">3</span>
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">CATATAN &amp; TINDAKAN LANJUT</h4>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Catatan &amp; Rekomendasi Klinis Nakes <span class="text-rose-500">*</span></label>
                            <textarea id="editCatatan" name="catatan_klinis" rows="2" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-hidden focus:border-amber-500 transition resize-none"></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 items-end">
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Tanggal Kontrol Berikutnya <span class="text-rose-500">*</span></label>
                                <input type="date" id="editTglKontrol" name="tgl_kontrol_berikutnya" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-hidden focus:border-amber-500 transition">
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="tambahMingguEditKontrol(2)" class="flex-1 py-2.5 px-3 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 text-xs font-bold transition text-center">+2 Minggu</button>
                                <button type="button" onclick="tambahMingguEditKontrol(4)" class="flex-1 py-2.5 px-3 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 text-xs font-bold transition text-center">+4 Minggu</button>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons Form -->
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button type="button" onclick="closeEditModal()" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-md hover:shadow-lg transition flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL POPUP KONFIRMASI SIMPAN PERUBAHAN (PBI-015)                   -->
    <!-- =================================================================== -->
    <div id="modalKonfirmasiEdit" class="fixed inset-0 z-[60] overflow-y-auto hidden items-center justify-center p-4">
        <!-- Backdrop Blur -->
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" onclick="closeKonfirmasiEditModal()"></div>

        <!-- Modal Card in Center -->
        <div class="relative bg-white rounded-[28px] max-w-sm sm:max-w-md w-full shadow-2xl border border-slate-100 p-6 sm:p-8 z-10 text-center transform transition-all animate-scale-up">
            
            <!-- Close Button -->
            <button
                type="button"
                onclick="closeKonfirmasiEditModal()"
                class="absolute top-5 right-5 text-slate-400 hover:text-slate-600 transition p-1 rounded-full hover:bg-slate-100"
                aria-label="Tutup"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

            <!-- Circular Icon Blue/Amber Check -->
            <div class="mx-auto w-16 h-16 rounded-full bg-sky-50 text-[#0284c7] flex items-center justify-center mb-5 ring-8 ring-sky-50/70 shadow-inner">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>

            <h3 class="text-xl font-bold text-slate-900 tracking-tight">Simpan Perubahan Pemeriksaan?</h3>
            <p class="text-xs sm:text-sm text-slate-600 mt-2.5 leading-relaxed px-1">
                Apakah Anda yakin ingin memperbarui data rekam medis untuk <strong id="konfirmasiEditNamaPasien" class="text-slate-900 font-bold">Pasien</strong>?
            </p>

            <div class="mt-4 p-3.5 rounded-2xl bg-sky-50/70 border border-sky-100 flex items-start gap-3 text-left">
                <div class="w-5 h-5 rounded-full bg-sky-600 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-2xs text-xs font-bold">
                    ℹ️
                </div>
                <p class="text-xs text-sky-900 font-medium leading-relaxed pt-0.5">
                    Perubahan nilai antropometri dan evaluasi risiko akan langsung tercermin pada riwayat dan dasbor pengguna.
                </p>
            </div>

            <!-- Action Buttons: Batal & Ya, Simpan -->
            <div class="mt-6 grid grid-cols-2 gap-3.5">
                <button
                    type="button"
                    onclick="closeKonfirmasiEditModal()"
                    class="w-full py-3 px-5 rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-bold shadow-2xs transition"
                >
                    Periksa Kembali
                </button>
                <button
                    type="button"
                    onclick="submitFormEdit()"
                    class="w-full py-3 px-5 rounded-2xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs sm:text-sm font-bold shadow-md hover:shadow-lg transition flex items-center justify-center gap-2"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Ya, Simpan</span>
                </button>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- 8. MODAL DETAIL REKOMENDASI & DETEKSI RISIKO KLINIS (PBI-014)        -->
    <!-- =================================================================== -->
    <div id="modalDetailPemeriksaan" class="fixed inset-0 z-50 overflow-y-auto hidden">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeDetailModal()"></div>
        <div class="min-h-screen px-4 py-8 flex items-center justify-center">
            <div class="relative bg-white rounded-3xl max-w-2xl w-full shadow-2xl p-6 sm:p-7 border border-slate-100 z-10 space-y-4 animate-scale-up max-h-[92vh] overflow-y-auto custom-scrollbar">
                
                <!-- Modal Header -->
                <div class="flex items-start justify-between pb-3.5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base sm:text-lg font-black text-slate-900" id="detailNamaIbu">Detail Hasil Pemeriksaan</h3>
                            <span id="detailGravidaBadge" class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[10px] border border-slate-200">G1P0A0</span>
                        </div>
                        <p class="text-[11.5px] text-slate-500 mt-1" id="detailMetaPasien">
                            NIK: - • No. KIA: - • Usia: - thn
                        </p>
                    </div>
                    <button onclick="closeDetailModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center text-lg font-bold transition shrink-0">&times;</button>
                </div>

                <!-- 1. Banner Ringkasan Deteksi Risiko Terpadu -->
                <div id="detailRiskBanner" class="p-3.5 sm:p-4 rounded-2xl flex items-start gap-3 transition">
                    <div id="detailRiskBannerIcon" class="w-7 h-7 rounded-full flex items-center justify-center shrink-0 mt-0.5 font-bold text-xs shadow-xs">
                        !
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <h4 id="detailRiskBannerTitle" class="font-extrabold text-xs sm:text-sm">Status Deteksi Risiko Klinis</h4>
                            <span id="detailRiskLevelBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider">Tingkat Risiko</span>
                        </div>
                        <p id="detailRiskBannerDesc" class="text-[11.5px] mt-1 leading-relaxed"></p>
                    </div>
                </div>

                <!-- 2. Dua Kartu Komponen Penanda Risiko (LiLA & Hb) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    
                    <!-- Kartu Deteksi Risiko LiLA (Penapisan KEK Standar Kemenkes RI) -->
                    <div id="detailCardLila" class="p-4 rounded-2xl border transition space-y-2.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                <span class="text-xs font-bold text-slate-700">Penapisan KEK (LiLA)</span>
                            </div>
                            <span id="detailBadgeLila" class="px-2 py-0.5 rounded-full text-[9.5px] font-bold">Risiko KEK</span>
                        </div>
                        <div class="flex items-baseline justify-between pt-0.5">
                            <div>
                                <span class="text-2xl font-black text-slate-900" id="detailValLila">21.5</span>
                                <span class="text-xs font-bold text-slate-500 ml-0.5">cm</span>
                            </div>
                            <span class="text-[10.5px] text-slate-500 font-medium">Batas: &ge; 23.5 cm</span>
                        </div>
                        <div id="detailSelisihLilaBox" class="text-[11px] font-semibold text-rose-700 bg-rose-50 px-2.5 py-1.5 rounded-xl border border-rose-200 flex items-center gap-1.5">
                            <span id="detailIconLila">⚠️</span>
                            <span id="detailSelisihLila">Selisih -2.0 cm dari batas Kemenkes</span>
                        </div>
                        <div class="text-[11px] text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-100 leading-relaxed">
                            <strong class="text-slate-800 block text-[10.5px] mb-0.5">Rekomendasi Penanganan KEK:</strong>
                            <span id="detailRekomendasiLila">Intervensi PMT pemulihan berbasis pangan lokal/biskuit dan pantau kenaikan BB.</span>
                        </div>
                    </div>

                    <!-- Kartu Deteksi Risiko Hb (Penapisan Anemia Standar WHO/Kemenkes) -->
                    <div id="detailCardHb" class="p-4 rounded-2xl border transition space-y-2.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-red-500"></span>
                                <span class="text-xs font-bold text-slate-700">Penapisan Anemia (Hb)</span>
                            </div>
                            <span id="detailBadgeHb" class="px-2 py-0.5 rounded-full text-[9.5px] font-bold">Anemia Ringan</span>
                        </div>
                        <div class="flex items-baseline justify-between pt-0.5">
                            <div>
                                <span class="text-2xl font-black text-slate-900" id="detailValHb">10.2</span>
                                <span class="text-xs font-bold text-slate-500 ml-0.5">g/dL</span>
                            </div>
                            <span class="text-[10.5px] text-slate-500 font-medium" id="detailThresholdHb">Batas: &ge; 11.0 g/dL</span>
                        </div>
                        <div id="detailSelisihHbBox" class="text-[11px] font-semibold text-rose-700 bg-rose-50 px-2.5 py-1.5 rounded-xl border border-rose-200 flex items-center gap-1.5">
                            <span id="detailIconHb">⚠️</span>
                            <span id="detailSelisihHb">Selisih -0.8 g/dL dari batas normal</span>
                        </div>
                        <div class="text-[11px] text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-100 leading-relaxed">
                            <strong class="text-slate-800 block text-[10.5px] mb-0.5">Rekomendasi Terapi Anemia:</strong>
                            <span id="detailRekomendasiHb">Tingkatkan kepatuhan konsumsi 1 tablet Tambah Darah (TTD) tiap malam.</span>
                        </div>
                    </div>
                </div>

                <!-- 3. Ringkasan Parameter Tanda Vital & Janin -->
                <div class="bg-slate-50/80 p-3.5 rounded-2xl border border-slate-200/80">
                    <p class="text-[10.5px] font-bold text-slate-700 mb-2 uppercase tracking-wider">Tanda Vital &amp; Parameter Obstetri:</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                        <div class="bg-white p-2.5 rounded-xl border border-slate-100 shadow-2xs">
                            <span class="text-[10px] text-slate-400 font-semibold block">Tekanan Darah</span>
                            <span class="text-xs font-black text-slate-800 block mt-0.5" id="detailValTd">120/80</span>
                            <span class="text-[9.5px] font-bold block mt-0.5" id="detailBadgeTd">Optimal</span>
                        </div>
                        <div class="bg-white p-2.5 rounded-xl border border-slate-100 shadow-2xs">
                            <span class="text-[10px] text-slate-400 font-semibold block">Berat Badan</span>
                            <span class="text-xs font-black text-slate-800 block mt-0.5" id="detailValBb">58.0 kg</span>
                            <span class="text-[9.5px] font-semibold block mt-0.5" id="detailBadgeDeltaBb">+0.5 kg</span>
                        </div>
                        <div class="bg-white p-2.5 rounded-xl border border-slate-100 shadow-2xs">
                            <span class="text-[10px] text-slate-400 font-semibold block">Tinggi Fundus</span>
                            <span class="text-xs font-black text-slate-800 block mt-0.5" id="detailValTfu">24 cm</span>
                            <span class="text-[9.5px] text-slate-500 font-medium block mt-0.5">Sesuai gestasi</span>
                        </div>
                        <div class="bg-white p-2.5 rounded-xl border border-slate-100 shadow-2xs">
                            <span class="text-[10px] text-slate-400 font-semibold block">Denyut Janin</span>
                            <span class="text-xs font-black text-slate-800 block mt-0.5" id="detailValDjj">142 dpm</span>
                            <span class="text-[9.5px] text-emerald-600 font-bold block mt-0.5">Normal (120-160)</span>
                        </div>
                    </div>
                </div>

                <!-- 4. Catatan Klinis & Jadwal Kontrol -->
                <div class="space-y-2.5 text-xs">
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                        <div class="flex items-center justify-between">
                            <p class="font-bold text-slate-800 text-[11px]">Catatan &amp; Tindakan Nakes:</p>
                            <span class="text-[10px] text-slate-400 font-medium" id="detailNakesPemeriksa">Pemeriksa: Nakes</span>
                        </div>
                        <p id="detailCatatan" class="text-slate-600 leading-relaxed text-[11.5px] pt-0.5"></p>
                    </div>

                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-sky-50 border border-sky-100 text-sky-900">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#0284c7]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span class="font-bold text-xs">Jadwal Kontrol Berikutnya:</span>
                        </div>
                        <span id="detailJadwalKontrol" class="font-extrabold text-[#0284c7] text-xs sm:text-sm"></span>
                    </div>
                </div>

                <!-- Modal Footer (PBI-015: Shortcut Penelusuran Riwayat Pasien & Edit) -->
                <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5">
                    <a id="detailLinkRiwayatIbu" href="#" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-sky-50 text-sky-700 hover:bg-sky-100 border border-sky-200/80 text-xs font-bold transition">
                        <span>🔎 Telusuri Seluruh Riwayat Pasien Ini</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" id="detailBtnEdit" class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200 text-xs font-bold transition flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Edit Data</span>
                        </button>
                        <button type="button" onclick="closeDetailModal()" class="flex-1 sm:flex-none px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition text-center">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL POPUP NOTIFIKASI BERHASIL (SIMPAN & EDIT SAJA)                -->
    <!-- =================================================================== -->
    @php
        $isEdit = session('action') === 'update' || ($successMsg && (str_contains(strtolower($successMsg), 'perubahan') || str_contains(strtolower($successMsg), 'diperbarui')));
    @endphp
    <div id="modalSuccessSave" class="fixed inset-0 z-50 overflow-y-auto hidden items-center justify-center p-4">
        <!-- Backdrop Blur -->
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" onclick="closeSuccessModal()"></div>

        <!-- Modal Card in Center -->
        <div class="relative bg-white rounded-3xl max-w-sm sm:max-w-md w-full shadow-2xl border border-slate-100 p-6 sm:p-8 z-10 text-center transform transition-all animate-scale-up">
            @if($isEdit)
                <!-- Icon Ubah Berhasil (Biru Langit) -->
                <div class="mx-auto w-20 h-20 rounded-full bg-sky-50 text-sky-600 flex items-center justify-center mb-5 ring-8 ring-sky-50/70 shadow-inner">
                    <div class="w-14 h-14 rounded-full bg-[#0284c7] text-white flex items-center justify-center shadow-md shadow-sky-500/20">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                </div>

                <h3 class="text-xl font-black text-slate-900 tracking-tight">Perubahan Berhasil Disimpan!</h3>
                <p id="successModalMessage" class="text-xs text-slate-600 mt-2 leading-relaxed px-2">
                    {{ $successMsg }}
                </p>

                <div class="mt-6">
                    <button
                        type="button"
                        onclick="closeSuccessModal()"
                        class="w-full py-3 px-5 rounded-2xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-md hover:shadow-lg transition flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Selesai &amp; Lihat Data</span>
                    </button>
                </div>
            @else
                <!-- Icon Simpan Baru Berhasil (Hijau Emerald) -->
                <div class="mx-auto w-20 h-20 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mb-5 ring-8 ring-emerald-50/70 shadow-inner">
                    <div class="w-14 h-14 rounded-full bg-emerald-500 text-white flex items-center justify-center shadow-md shadow-emerald-500/20">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                </div>

                <h3 class="text-xl font-black text-slate-900 tracking-tight">Pemeriksaan Berhasil Disimpan!</h3>
                <p id="successModalMessage" class="text-xs text-slate-600 mt-2 leading-relaxed px-2">
                    {{ $successMsg ?: 'Data rekam medis antropometri & tanda vital ibu hamil telah berhasil dicatat ke sistem NutriGrow.' }}
                </p>

                <div class="mt-6">
                    <button
                        type="button"
                        onclick="closeSuccessModal()"
                        class="w-full py-3 px-5 rounded-2xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-md hover:shadow-lg transition flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Selesai &amp; Lihat Data</span>
                    </button>
                </div>
            @endif
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL POPUP KONFIRMASI HAPUS (PERSIS MOCKUP DENGAN ANIMASI CUTE)   -->
    <!-- =================================================================== -->
    <div id="modalKonfirmasiHapus" class="fixed inset-0 z-50 overflow-y-auto hidden items-center justify-center p-4">
        <!-- Backdrop Blur -->
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" onclick="closeHapusModal()"></div>

        <!-- Modal Card in Center -->
        <div class="relative bg-white rounded-[28px] max-w-sm sm:max-w-md w-full shadow-2xl border border-slate-100 p-6 sm:p-8 z-10 text-center transform transition-all animate-scale-up">
            
            <!-- Tombol Close (X) di Pojok Kanan Atas Sesuai Mockup -->
            <button
                type="button"
                onclick="closeHapusModal()"
                class="absolute top-5 right-5 text-slate-400 hover:text-slate-600 transition p-1 rounded-full hover:bg-slate-100"
                aria-label="Tutup"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

            <!-- Lingkaran Pink dengan Animasi Lucu Goyang & Tutup Tong Sampah Pop-up -->
            <div id="hapusIconBounce" class="mx-auto w-16 h-16 rounded-full bg-[#fce7f3] text-[#e11d48] flex items-center justify-center mb-5 animate-cute-trash shadow-xs">
                <svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <!-- Tutup Tong Sampah yang Bergoyang Lucu -->
                    <path class="animate-cute-lid" d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    <!-- Badan Tong Sampah -->
                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                    <path d="M10 11v6M14 11v6"/>
                </svg>
            </div>

            <h3 class="text-xl font-bold text-slate-900 tracking-tight">Hapus Rekam Pemeriksaan?</h3>
            <p class="text-xs sm:text-sm text-slate-600 mt-2.5 leading-relaxed px-1">
                Apakah Anda yakin ingin menghapus data rekam medis untuk <strong id="hapusNamaPasien" class="text-slate-900 font-bold">Pasien</strong>?
            </p>

            <!-- Box Peringatan Segitiga Merah Sesuai Mockup -->
            <div class="mt-4 p-3.5 rounded-2xl bg-[#fee2e2]/70 border border-[#fecaca] flex items-start gap-3 text-left">
                <div class="w-5 h-5 rounded-full bg-[#ef4444] text-white flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">
                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                </div>
                <p class="text-xs text-[#b91c1c] font-medium leading-relaxed pt-0.5">
                    Tindakan ini permanen. Data riwayat &amp; deteksi risiko akan dihapus dari sistem.
                </p>
            </div>

            <!-- Action Buttons: Batal & Ya, Hapus (Persis Mockup) -->
            <div class="mt-6 grid grid-cols-2 gap-3.5">
                <button
                    type="button"
                    onclick="closeHapusModal()"
                    class="w-full py-3 px-5 rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-bold shadow-2xs transition"
                >
                    Batal
                </button>
                <form id="formHapusPemeriksaan" method="POST" action="" class="w-full">
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="w-full py-3 px-5 rounded-2xl bg-[#e11d48] hover:bg-[#be123c] text-white text-xs sm:text-sm font-bold shadow-md hover:shadow-lg transition flex items-center justify-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        <span>Ya, Hapus</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- 9. JAVASCRIPT LOGIC (MODAL, CLINICAL ASSESSMENT, QUICK SHORTCUTS)   -->
    <!-- =================================================================== -->
    <script>
        // ===================================================================
        // CUSTOM DROPDOWN SYSTEM (HOVER WARNA BIRU MUDA CANTIK)
        // ===================================================================
        function toggleCustomDropdown(menuId, event) {
            if (event) {
                event.stopPropagation();
            }
            const menu = document.getElementById(menuId);
            if (!menu) return;
            const isHidden = menu.classList.contains('hidden');

            // Tutup dropdown lain yang sedang terbuka
            closeAllCustomDropdowns();

            if (isHidden) {
                menu.classList.remove('hidden');
                if (menuId === 'dropdownModalTambahPasienMenu') {
                    setTimeout(() => {
                        const input = document.getElementById('searchIbuHamilModalInput');
                        if (input) input.focus();
                    }, 50);
                }
            }
        }

        function closeAllCustomDropdowns() {
            document.querySelectorAll('.custom-dropdown [id$="Menu"]').forEach(menu => {
                menu.classList.add('hidden');
            });
        }

        // Tutup dropdown jika klik di luar area
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.custom-dropdown')) {
                closeAllCustomDropdowns();
            }
        });

        // Tutup dropdown saat tombol Escape ditekan
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAllCustomDropdowns();
            }
        });

        // Fungsi memilih opsi dropdown filter
        function pilihCustomDropdown(inputId, value, labelText, labelElementId, submitForm = false) {
            const input = document.getElementById(inputId);
            const label = document.getElementById(labelElementId);
            if (input) input.value = value;
            if (label) {
                label.innerText = labelText;
            }
            closeAllCustomDropdowns();
            if (submitForm) {
                const form = document.getElementById('formFilterPemeriksaan');
                if (form) form.submit();
            }
        }

        // Filter Pencarian Ibu Hamil di Dalam Dropdown Modal Tambah
        function filterIbuHamilDropdown(keyword) {
            const query = (keyword || '').toLowerCase().trim();
            const items = document.querySelectorAll('#ibuHamilOptionsList .ibu-option-item');
            let foundCount = 0;
            items.forEach(el => {
                const searchData = el.getAttribute('data-search') || '';
                if (!query || searchData.includes(query)) {
                    el.classList.remove('hidden');
                    foundCount++;
                } else {
                    el.classList.add('hidden');
                }
            });
            const noFound = document.getElementById('noIbuHamilFound');
            if (noFound) {
                if (foundCount === 0) noFound.classList.remove('hidden');
                else noFound.classList.add('hidden');
            }
        }

        // Fungsi memilih pasien pada Modal Tambah Rekam Medis (Pink Highlight & Active State)
        function pilihPasienModalTambah(kehamilanId, labelText, el) {
            const selectEl = document.getElementById('inputKehamilanId');
            if (selectEl) {
                selectEl.value = kehamilanId;
                onPasienSelected(kehamilanId);
            }
            const label = document.getElementById('dropdownModalTambahPasienLabel');
            if (label) {
                label.innerText = labelText;
                label.classList.remove('text-slate-400', 'font-normal');
                label.classList.add('text-pink-900', 'font-bold');
            }
            const btn = document.getElementById('dropdownModalTambahPasienBtn');
            if (btn) {
                btn.classList.remove('border-rose-500', 'bg-rose-50/50');
                btn.classList.add('bg-pink-50/40', 'border-pink-300');
            }

            // Tandai item terpilih dengan warna pink & tampilkan centang
            document.querySelectorAll('#ibuHamilOptionsList .ibu-option-item').forEach(item => {
                item.classList.remove('is-selected', 'bg-pink-100', 'text-pink-900', 'border-pink-300', 'font-bold');
                const check = item.querySelector('.check-icon');
                if (check) check.classList.add('hidden');
            });
            if (el) {
                el.classList.add('is-selected', 'bg-pink-100', 'text-pink-900', 'border-pink-300', 'font-bold');
                const check = el.querySelector('.check-icon');
                if (check) check.classList.remove('hidden');
            }

            closeAllCustomDropdowns();
        }

        // Toggle Mobile Sidebar
        function toggleSidebar() {
            const menu = document.getElementById('sidebarMenu');
            const backdrop = document.getElementById('sidebarBackdrop');
            menu.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        }

        // Modal Tambah Pemeriksaan
        function openTambahModal() {
            document.getElementById('modalTambahPemeriksaan').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            
            // Inisialisasi jika opsi pertama sudah terpilih
            const selectEl = document.getElementById('inputKehamilanId');
            if (selectEl && selectEl.value) {
                onPasienSelected(selectEl.value);
                const selectedOpt = selectEl.querySelector('option[value="' + selectEl.value + '"]') || selectEl.options[selectEl.selectedIndex];
                if (selectedOpt) {
                    const label = document.getElementById('dropdownModalTambahPasienLabel');
                    if (label) {
                        label.innerText = selectedOpt.text;
                        label.classList.remove('text-slate-400', 'font-normal');
                        label.classList.add('text-slate-900', 'font-bold');
                    }
                }
            } else {
                const label = document.getElementById('dropdownModalTambahPasienLabel');
                if (label) {
                    label.innerText = 'Pilih nama ibu hamil (NIK / No. KIA)...';
                    label.classList.add('text-slate-400', 'font-normal');
                    label.classList.remove('text-slate-900', 'font-bold');
                }
                const disp = document.getElementById('displayGravidaHpl');
                if (disp) disp.value = '';
            }
            liveClinicalAssessment();
        }

        function closeTambahModal() {
            document.getElementById('modalTambahPemeriksaan').classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        // Event saat pasien dipilih dari dropdown
        function onPasienSelected(kehamilanId) {
            const selectEl = document.getElementById('inputKehamilanId');
            if (!selectEl) return;
            const selectedOption = selectEl.querySelector('option[value="' + kehamilanId + '"]') || selectEl.options[selectEl.selectedIndex];
            
            if (!kehamilanId || !selectedOption) {
                document.getElementById('displayGravidaHpl').value = '';
                return;
            }

            const gravidaHpl = selectedOption.getAttribute('data-gravida-hpl');
            const gestasi = selectedOption.getAttribute('data-gestasi');

            if (gravidaHpl) document.getElementById('displayGravidaHpl').value = gravidaHpl;
            if (gestasi && !document.getElementById('inputGestasi').value) {
                document.getElementById('inputGestasi').value = gestasi;
            }

            liveClinicalAssessment();
        }

        // Live Clinical Decision Support Evaluation
        function liveClinicalAssessment() {
            const bbVal = parseFloat(document.getElementById('inputBb').value) || 0;
            const lilaVal = parseFloat(document.getElementById('inputLila').value) || 0;
            const hbVal = parseFloat(document.getElementById('inputHb').value) || 0;
            const tfuVal = parseFloat(document.getElementById('inputTfu').value) || 0;
            const djjVal = parseInt(document.getElementById('inputDjj').value) || 0;
            const tdVal = (document.getElementById('inputTd').value || '').trim();
            const gestasiVal = parseInt(document.getElementById('inputGestasi').value) || 20;

            const box = document.getElementById('riskPreviewBox');
            const iconContainer = document.getElementById('riskIconContainer');
            const titleEl = document.getElementById('riskTitle');
            const descEl = document.getElementById('riskDescription');

            // Jika belum ada data antropometri yang diisi, tampilkan status menunggu input
            if (bbVal === 0 && lilaVal === 0 && hbVal === 0 && !tdVal) {
                box.className = 'p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start gap-3 transition-colors duration-300';
                iconContainer.className = 'w-6 h-6 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center shrink-0 mt-0.5 text-xs font-bold';
                iconContainer.innerHTML = 'ℹ';
                titleEl.className = 'font-bold text-slate-700';
                titleEl.innerHTML = 'Menunggu Input Data Antropometri';
                descEl.className = 'text-slate-500 mt-0.5 text-xs';
                descEl.innerHTML = 'Masukkan nilai Berat Badan, Tekanan Darah, LiLA, dan Hb untuk melihat hasil penapisan klinis otomatis.';
                return;
            }

            // Parse Tekanan Darah (Sistol / Diastol)
            let sistol = 120;
            let diastol = 80;
            let tdValid = false;
            if (tdVal.includes('/')) {
                const parts = tdVal.split('/');
                sistol = parseInt(parts[0]) || 0;
                diastol = parseInt(parts[1]) || 0;
                tdValid = sistol > 0 && diastol > 0;
            }

            // 1. Pengecekan Nilai Tidak Wajar (Out of Reasonable Medical Bounds)
            let outOfBounds = [];
            if (bbVal > 0 && (bbVal < 35 || bbVal > 180)) {
                outOfBounds.push(`Berat badan (${bbVal} kg) tidak wajar (35-180 kg)`);
            }
            if (lilaVal > 0 && (lilaVal < 15 || lilaVal > 50)) {
                outOfBounds.push(`LiLA (${lilaVal} cm) tidak wajar (15-50 cm)`);
            }
            if (hbVal > 0 && (hbVal < 4 || hbVal > 20)) {
                outOfBounds.push(`Kadar Hb (${hbVal} g/dL) tidak wajar (4-20 g/dL)`);
            }
            if (tdValid && (sistol < 70 || sistol > 240 || diastol < 40 || diastol > 150 || sistol <= diastol)) {
                outOfBounds.push(`Tekanan darah (${tdVal}) tidak wajar`);
            }
            if (tfuVal > 0 && (tfuVal < 5 || tfuVal > 50)) {
                outOfBounds.push(`Tinggi fundus (${tfuVal} cm) tidak wajar (5-50 cm)`);
            }
            if (djjVal > 0 && (djjVal < 60 || djjVal > 220)) {
                outOfBounds.push(`Denyut janin (${djjVal} dpm) tidak wajar (60-220 dpm)`);
            }

            if (outOfBounds.length > 0) {
                box.className = 'p-4 rounded-2xl bg-amber-50/90 border border-amber-300 flex items-start gap-3 transition-colors duration-300';
                iconContainer.className = 'w-6 h-6 rounded-full bg-amber-600 text-white flex items-center justify-center shrink-0 mt-0.5 font-bold text-xs';
                iconContainer.innerHTML = '!';

                titleEl.className = 'font-bold text-amber-950';
                titleEl.innerHTML = 'Peringatan: Nilai Tidak Wajar Terdeteksi';
                descEl.innerHTML = `<span class="text-amber-800 font-semibold">${outOfBounds.join(', ')}.</span> Mohon periksa kembali input sebelum menyimpan.`;
                return;
            }

            const isKek = lilaVal > 0 && lilaVal < 23.5;
            const anemiaThreshold = (gestasiVal >= 14 && gestasiVal <= 27) ? 10.5 : 11.0;
            const isAnemia = hbVal > 0 && hbVal < anemiaThreshold;
            const isHipertensi = sistol >= 140 || diastol >= 90;
            const isPraHipertensi = !isHipertensi && (sistol >= 120 || diastol >= 80);

            // Logika Evaluasi & Tampilan Warna
            if (isKek || isAnemia || isHipertensi) {
                // Ada Risiko Terdeteksi
                box.className = 'p-4 rounded-2xl bg-rose-50/90 border border-rose-200 flex items-start gap-3 transition-colors duration-300';
                iconContainer.className = 'w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center shrink-0 mt-0.5';
                iconContainer.innerHTML = `<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>`;

                let warnings = [];
                let rekomendasi = [];

                if (isKek) {
                    warnings.push(`Terdeteksi Risiko KEK (LiLA ${lilaVal} cm &lt; 23.5 cm)`);
                    rekomendasi.push('Berikan PMT pemulihan berbasis protein hewani dan konseling gizi.');
                }
                if (isAnemia) {
                    warnings.push(`Terdeteksi Anemia Gestasional (Hb ${hbVal} g/dL &lt; ${anemiaThreshold} g/dL)`);
                    rekomendasi.push('Tingkatkan dosis Tablet Tambah Darah (TTD) dan evaluasi asupan vitamin C.');
                }
                if (isHipertensi) {
                    warnings.push(`Hipertensi Gestasional (${tdVal} mmHg)`);
                    rekomendasi.push('Segera periksa proteinuria dan lakukan rujukan klinis ke dokter Sp.OG.');
                }

                titleEl.className = 'font-bold text-rose-900';
                titleEl.innerHTML = warnings.join(' &amp; ');
                descEl.innerHTML = `<strong>Rekomendasi Nakes:</strong> ${rekomendasi.join(' ')}`;
            } else if (isPraHipertensi) {
                // Perhatian Pra-Hipertensi
                box.className = 'p-4 rounded-2xl bg-amber-50/90 border border-amber-200 flex items-start gap-3 transition-colors duration-300';
                iconContainer.className = 'w-6 h-6 rounded-full bg-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5';
                iconContainer.innerHTML = `!`;

                titleEl.className = 'font-bold text-amber-900';
                titleEl.innerHTML = `Waspada Tekanan Darah (${tdVal} mmHg)`;
                descEl.innerHTML = 'LiLA dan Hb optimal. Pantau kenaikan tekanan darah dan anjurkan istirahat cukup serta diet rendah natrium.';
            } else {
                // Kondisi Normal / Baik
                box.className = 'p-4 rounded-2xl bg-sky-50/80 border border-sky-200/80 flex items-start gap-3 transition-colors duration-300';
                iconContainer.className = 'w-6 h-6 rounded-full bg-sky-600 text-white flex items-center justify-center shrink-0 mt-0.5';
                iconContainer.innerHTML = `<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>`;

                titleEl.className = 'font-bold text-sky-950';
                titleEl.innerHTML = 'Kondisi Parameter Terpantau Baik / Normal';
                descEl.innerHTML = `LiLA &ge; 23.5 cm (${lilaVal} cm, Nutrisi adekuat) dan Hb &ge; 11.0 g/dL (${hbVal > 0 ? hbVal + ' g/dL' : 'Normal'}). Tidak terdeteksi risiko KEK maupun anemia gestasional.`;
            }
        }

        // Helper Tombol Shortcut Jadwal Kontrol (+2 Minggu, +4 Minggu)
        function tambahMingguKontrol(minggu) {
            const inputTglPeriksa = document.getElementById('inputTglPeriksa');
            const basisTgl = inputTglPeriksa.value ? new Date(inputTglPeriksa.value) : new Date();
            
            basisTgl.setDate(basisTgl.getDate() + (minggu * 7));
            const yyyy = basisTgl.getFullYear();
            const mm = String(basisTgl.getMonth() + 1).padStart(2, '0');
            const dd = String(basisTgl.getDate()).padStart(2, '0');

            document.getElementById('inputTglKontrol').value = `${yyyy}-${mm}-${dd}`;
        }

        // Modal Detail Pemeriksaan & Deteksi Risiko Klinis (PBI-014)
        function lihatDetail(data) {
            const ibu = data.ibu || {};
            const kehamilan = data.kehamilan || {};
            const nakes = data.nakes || {};
            const lilaRisk = data.lila_risk || {};
            const hbRisk = data.hb_risk || {};

            // 1. Identitas Pasien
            document.getElementById('detailNamaIbu').innerText = ibu.name || 'Ibu Hamil';
            document.getElementById('detailGravidaBadge').innerText = kehamilan.gravida || 'G1P0A0';
            document.getElementById('detailMetaPasien').innerText = 
                `NIK: ${ibu.nik || '-'} • No. KIA: ${ibu.no_kia || '-'} • Usia: ${ibu.usia_tahun ? ibu.usia_tahun + ' thn' : '-'} • Gestasi: ${data.usia_gestasi_minggu || 20} mgg (Trimester ${data.trimester || 2})`;

            // 2. Banner Deteksi Risiko Terpadu
            const banner = document.getElementById('detailRiskBanner');
            const bannerIcon = document.getElementById('detailRiskBannerIcon');
            const bannerTitle = document.getElementById('detailRiskBannerTitle');
            const bannerLevel = document.getElementById('detailRiskLevelBadge');
            const bannerDesc = document.getElementById('detailRiskBannerDesc');

            const isKek = Boolean(lilaRisk.is_kek);
            const isAnemia = Boolean(hbRisk.is_anemia);
            const isHipertensi = data.status_tekanan_darah === 'hipertensi';
            const isPraHipertensi = data.status_tekanan_darah === 'pra_hipertensi';

            if (isKek || isAnemia || isHipertensi) {
                banner.className = 'p-3.5 sm:p-4 rounded-2xl bg-rose-50 border border-rose-200 flex items-start gap-3 transition';
                bannerIcon.className = 'w-7 h-7 rounded-full bg-rose-600 text-white flex items-center justify-center shrink-0 mt-0.5 font-bold text-xs shadow-xs';
                bannerIcon.innerText = '!';
                
                const isHigh = (lilaRisk.status === 'kek_berat' || hbRisk.status === 'anemia_berat' || isHipertensi);
                bannerLevel.className = isHigh 
                    ? 'px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-red-100 text-red-800 border border-red-300'
                    : 'px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-rose-100 text-rose-800 border border-rose-300';
                bannerLevel.innerText = isHigh ? '🚨 Risiko Tinggi' : '⚠️ Risiko Sedang';
                
                let warnings = [];
                if (isKek) warnings.push(lilaRisk.kategori || 'Risiko KEK');
                if (isAnemia) warnings.push(hbRisk.kategori || 'Anemia');
                if (isHipertensi) warnings.push('Hipertensi Gestasional');

                bannerTitle.className = 'font-extrabold text-xs sm:text-sm text-rose-950';
                bannerTitle.innerText = `Terdeteksi Risiko Klinis: ${warnings.join(' & ')}`;
                bannerDesc.className = 'text-[11.5px] mt-1 leading-relaxed text-rose-800';
                bannerDesc.innerText = 'Pasien memerlukan tindakan intervensi gizi intensif dan pengawasan klinis berkala sesuai standar Kemenkes RI.';
            } else if (isPraHipertensi) {
                banner.className = 'p-3.5 sm:p-4 rounded-2xl bg-amber-50 border border-amber-200 flex items-start gap-3 transition';
                bannerIcon.className = 'w-7 h-7 rounded-full bg-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5 font-bold text-xs shadow-xs';
                bannerIcon.innerText = '!';
                bannerLevel.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300';
                bannerLevel.innerText = '⚠️ Waspada Pra-Hipertensi';
                bannerTitle.className = 'font-extrabold text-xs sm:text-sm text-amber-950';
                bannerTitle.innerText = `Waspada Tekanan Darah (${data.tekanan_darah} mmHg)`;
                bannerDesc.className = 'text-[11.5px] mt-1 leading-relaxed text-amber-800';
                bannerDesc.innerText = 'LiLA dan Hb optimal. Pantau kenaikan tekanan darah dan anjurkan istirahat cukup serta pembatasan asupan natrium tinggi.';
            } else {
                banner.className = 'p-3.5 sm:p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-start gap-3 transition';
                bannerIcon.className = 'w-7 h-7 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0 mt-0.5 font-bold text-xs shadow-xs';
                bannerIcon.innerText = '✓';
                bannerLevel.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300';
                bannerLevel.innerText = '✓ Status Baik';
                bannerTitle.className = 'font-extrabold text-xs sm:text-sm text-emerald-950';
                bannerTitle.innerText = 'Hasil Pemeriksaan Dalam Batas Normal';
                bannerDesc.className = 'text-[11.5px] mt-1 leading-relaxed text-emerald-800';
                bannerDesc.innerText = 'Status gizi LiLA adekuat (≥ 23.5 cm) dan kadar hemoglobin optimal. Tidak ada indikasi komplikasi kehamilan.';
            }

            // 3. Kartu Deteksi Risiko LiLA
            const cardLila = document.getElementById('detailCardLila');
            const badgeLila = document.getElementById('detailBadgeLila');
            const selisihLilaBox = document.getElementById('detailSelisihLilaBox');
            document.getElementById('detailValLila').innerText = parseFloat(data.lila || 0).toFixed(1);
            badgeLila.innerText = lilaRisk.kategori || (isKek ? 'Risiko KEK' : 'Nutrisi Cukup');
            
            if (isKek) {
                cardLila.className = 'p-4 rounded-2xl border border-rose-200 bg-rose-50/40 transition space-y-2.5';
                badgeLila.className = `px-2 py-0.5 rounded-full text-[9.5px] font-bold ${lilaRisk.badge_class || 'bg-rose-50 text-rose-700 border border-rose-200'}`;
                selisihLilaBox.className = 'text-[11px] font-semibold text-rose-700 bg-rose-50 px-2.5 py-1.5 rounded-xl border border-rose-200 flex items-center gap-1.5';
                document.getElementById('detailIconLila').innerText = lilaRisk.icon || '⚠️';
                document.getElementById('detailSelisihLila').innerText = `Selisih -${lilaRisk.selisih || (23.5 - data.lila).toFixed(1)} cm dari standar Kemenkes (23.5 cm)`;
            } else {
                cardLila.className = 'p-4 rounded-2xl border border-emerald-100 bg-white transition space-y-2.5';
                badgeLila.className = 'px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
                selisihLilaBox.className = 'text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1.5 rounded-xl border border-emerald-200 flex items-center gap-1.5';
                document.getElementById('detailIconLila').innerText = '✓';
                document.getElementById('detailSelisihLila').innerText = 'Status Nutrisi Baik (LiLA ≥ 23.5 cm)';
            }
            document.getElementById('detailRekomendasiLila').innerText = lilaRisk.rekomendasi || (isKek ? 'Intervensi PMT pemulihan kaya protein hewani (telur, ikan, ayam).' : 'Pertahankan pola makan bergizi seimbang.');

            // 4. Kartu Deteksi Risiko Hb
            const cardHb = document.getElementById('detailCardHb');
            const badgeHb = document.getElementById('detailBadgeHb');
            const selisihHbBox = document.getElementById('detailSelisihHbBox');
            const hbVal = data.hb ? parseFloat(data.hb).toFixed(1) : '-';
            document.getElementById('detailValHb').innerText = hbVal;
            const hbThreshold = hbRisk.threshold || (data.trimester === 2 ? 10.5 : 11.0);
            document.getElementById('detailThresholdHb').innerText = `Batas: ≥ ${hbThreshold.toFixed(1)} g/dL`;
            badgeHb.innerText = hbRisk.kategori || (isAnemia ? 'Anemia' : 'Normal');

            if (isAnemia) {
                cardHb.className = 'p-4 rounded-2xl border border-rose-200 bg-rose-50/40 transition space-y-2.5';
                badgeHb.className = `px-2 py-0.5 rounded-full text-[9.5px] font-bold ${hbRisk.badge_class || 'bg-red-50 text-red-700 border border-red-200'}`;
                selisihHbBox.className = 'text-[11px] font-semibold text-rose-700 bg-rose-50 px-2.5 py-1.5 rounded-xl border border-rose-200 flex items-center gap-1.5';
                document.getElementById('detailIconHb').innerText = hbRisk.icon || '⚠️';
                document.getElementById('detailSelisihHb').innerText = `Defisit -${hbRisk.selisih || (hbThreshold - data.hb).toFixed(1)} g/dL dari ambang batas`;
            } else {
                cardHb.className = 'p-4 rounded-2xl border border-emerald-100 bg-white transition space-y-2.5';
                badgeHb.className = 'px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
                selisihHbBox.className = 'text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1.5 rounded-xl border border-emerald-200 flex items-center gap-1.5';
                document.getElementById('detailIconHb').innerText = '✓';
                document.getElementById('detailSelisihHb').innerText = `Kadar Hb Baik (≥ ${hbThreshold.toFixed(1)} g/dL)`;
            }
            document.getElementById('detailRekomendasiHb').innerText = hbRisk.rekomendasi || (isAnemia ? 'Tingkatkan dosis Tablet Tambah Darah (TTD) dan konsumsi vitamin C.' : 'Lanjutkan suplementasi TTD profilaksis rutin.');

            // 5. Tanda Vital Tambahan
            document.getElementById('detailValTd').innerText = data.tekanan_darah || '-';
            const badgeTd = document.getElementById('detailBadgeTd');
            if (isHipertensi) {
                badgeTd.innerText = 'Hipertensi';
                badgeTd.className = 'text-[9.5px] font-extrabold text-red-600 block mt-0.5';
            } else if (isPraHipertensi) {
                badgeTd.innerText = 'Pra-Hipertensi';
                badgeTd.className = 'text-[9.5px] font-bold text-amber-600 block mt-0.5';
            } else {
                badgeTd.innerText = 'Optimal';
                badgeTd.className = 'text-[9.5px] font-bold text-emerald-600 block mt-0.5';
            }

            document.getElementById('detailValBb').innerText = `${parseFloat(data.berat_badan || 0).toFixed(1)} kg`;
            const deltaBb = data.perubahan_bb_formatted || (data.perubahan_bb ? `${data.perubahan_bb > 0 ? '+' : ''}${data.perubahan_bb} kg` : 'Basis awal');
            document.getElementById('detailBadgeDeltaBb').innerText = deltaBb;
            document.getElementById('detailValTfu').innerText = data.tfu ? `${parseFloat(data.tfu).toFixed(1)} cm` : '-';
            document.getElementById('detailValDjj').innerText = data.djj ? `${data.djj} dpm` : '-';

            // 6. Catatan Klinis & Jadwal Kontrol
            document.getElementById('detailNakesPemeriksa').innerText = `Pemeriksa: ${nakes.name || 'Tenaga Kesehatan'}`;
            document.getElementById('detailCatatan').innerText = data.catatan_klinis || 'Tidak ada catatan klinis khusus.';
            
            let tglKontrolFormatted = data.tgl_kontrol_berikutnya || 'Sesuai instruksi nakes';
            if (data.tgl_kontrol_berikutnya) {
                try {
                    const parts = data.tgl_kontrol_berikutnya.split('-');
                    if (parts.length === 3) {
                        const dateObj = new Date(parts[0], parts[1] - 1, parts[2]);
                        const options = { day: 'numeric', month: 'long', year: 'numeric' };
                        tglKontrolFormatted = dateObj.toLocaleDateString('id-ID', options);
                    }
                } catch (e) {}
            }
            document.getElementById('detailJadwalKontrol').innerText = tglKontrolFormatted;

            // Hubungkan link Telusuri Riwayat & tombol Edit di Modal Detail
            const detailLinkRiwayat = document.getElementById('detailLinkRiwayatIbu');
            if (detailLinkRiwayat) {
                if (data.kehamilan_id) {
                    detailLinkRiwayat.href = "{{ route('admin.pemeriksaan.index') }}?kehamilan_id=" + data.kehamilan_id;
                    detailLinkRiwayat.classList.remove('hidden');
                } else {
                    detailLinkRiwayat.classList.add('hidden');
                }
            }

            const detailBtnEdit = document.getElementById('detailBtnEdit');
            if (detailBtnEdit) {
                detailBtnEdit.onclick = function() {
                    closeDetailModal();
                    bukaModalEdit(data);
                };
            }

            document.getElementById('modalDetailPemeriksaan').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeDetailModal() {
            document.getElementById('modalDetailPemeriksaan').classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        // ===================================================================
        // LOGIKA MODAL EDIT REKAM PEMERIKSAAN KEHAMILAN (PBI-015)
        // ===================================================================
        let currentEditingPemeriksaan = null;

        function bukaModalEdit(data) {
            currentEditingPemeriksaan = data;
            const form = document.getElementById('formEditPemeriksaan');
            
            // Set form action URL ke route update
            form.action = "{{ url('/admin/pemeriksaan-kehamilan') }}/" + data.id;
            document.getElementById('editPemeriksaanId').value = data.id;

            // Isi Informasi Pasien (Readonly Card)
            const ibu = data.ibu || {};
            const kehamilan = data.kehamilan || {};
            document.getElementById('editPasienNama').innerText = ibu.name || 'Ny. Pasien';
            document.getElementById('editPasienNik').innerText = `NIK: ${ibu.nik || '-'}`;
            document.getElementById('editPasienGravidaHpl').innerText = `${kehamilan.gravida || 'G1P0A0'} • HPL ${kehamilan.hpl || '-'}`;
            document.getElementById('editPasienNoKia').innerText = `No. KIA: ${ibu.no_kia || '-'}`;

            // Isi Nilai Formulir
            document.getElementById('editTglPeriksa').value = data.tgl_periksa || '';
            document.getElementById('editGestasi').value = data.usia_gestasi_minggu || '';
            document.getElementById('editBb').value = data.berat_badan || '';
            document.getElementById('editTd').value = data.tekanan_darah || '';
            document.getElementById('editLila').value = data.lila || '';
            document.getElementById('editHb').value = data.hb || '';
            document.getElementById('editTfu').value = data.tfu || '';
            document.getElementById('editDjj').value = data.djj || '';
            document.getElementById('editCatatan').value = data.catatan_klinis || '';
            document.getElementById('editTglKontrol').value = data.tgl_kontrol_berikutnya || '';

            // Buka Modal
            const modal = document.getElementById('modalEditPemeriksaan');
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';

            // Evaluasi Klinis Langsung pada data edit
            liveEditClinicalAssessment();
        }

        function closeEditModal() {
            const modal = document.getElementById('modalEditPemeriksaan');
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        // Live Clinical Decision Support Evaluation untuk Formulir Edit
        function liveEditClinicalAssessment() {
            const bbVal = parseFloat(document.getElementById('editBb').value) || 0;
            const lilaVal = parseFloat(document.getElementById('editLila').value) || 0;
            const hbVal = parseFloat(document.getElementById('editHb').value) || 0;
            const tfuVal = parseFloat(document.getElementById('editTfu').value) || 0;
            const djjVal = parseInt(document.getElementById('editDjj').value) || 0;
            const tdVal = (document.getElementById('editTd').value || '').trim();
            const gestasiVal = parseInt(document.getElementById('editGestasi').value) || 20;

            const box = document.getElementById('editRiskPreviewBox');
            const iconContainer = document.getElementById('editRiskIconContainer');
            const titleEl = document.getElementById('editRiskTitle');
            const descEl = document.getElementById('editRiskDescription');

            if (!box || !iconContainer || !titleEl || !descEl) return;

            // Parse Tekanan Darah (Sistol / Diastol)
            let sistol = 120;
            let diastol = 80;
            let tdValid = false;
            if (tdVal.includes('/')) {
                const parts = tdVal.split('/');
                sistol = parseInt(parts[0]) || 0;
                diastol = parseInt(parts[1]) || 0;
                tdValid = sistol > 0 && diastol > 0;
            }

            // Pengecekan Nilai Tidak Wajar
            let outOfBounds = [];
            if (bbVal > 0 && (bbVal < 35 || bbVal > 180)) {
                outOfBounds.push(`BB (${bbVal} kg) tidak wajar (35-180 kg)`);
            }
            if (lilaVal > 0 && (lilaVal < 15 || lilaVal > 50)) {
                outOfBounds.push(`LiLA (${lilaVal} cm) tidak wajar (15-50 cm)`);
            }
            if (hbVal > 0 && (hbVal < 4 || hbVal > 20)) {
                outOfBounds.push(`Hb (${hbVal} g/dL) tidak wajar (4-20 g/dL)`);
            }
            if (tdValid && (sistol < 70 || sistol > 240 || diastol < 40 || diastol > 150 || sistol <= diastol)) {
                outOfBounds.push(`TD (${tdVal}) tidak wajar`);
            }
            if (tfuVal > 0 && (tfuVal < 5 || tfuVal > 50)) {
                outOfBounds.push(`TFU (${tfuVal} cm) tidak wajar (5-50 cm)`);
            }
            if (djjVal > 0 && (djjVal < 60 || djjVal > 220)) {
                outOfBounds.push(`DJJ (${djjVal} dpm) tidak wajar (60-220 dpm)`);
            }

            if (outOfBounds.length > 0) {
                box.className = 'p-3.5 rounded-2xl bg-amber-50/90 border border-amber-300 flex items-start gap-3 transition-colors duration-300';
                iconContainer.className = 'w-6 h-6 rounded-full bg-amber-600 text-white flex items-center justify-center shrink-0 mt-0.5 font-bold text-xs';
                iconContainer.innerHTML = '!';

                titleEl.className = 'font-bold text-amber-950';
                titleEl.innerHTML = 'Peringatan: Nilai Tidak Wajar Terdeteksi';
                descEl.innerHTML = `<span class="text-amber-800 font-semibold">${outOfBounds.join(', ')}.</span> Mohon periksa kembali input sebelum menyimpan.`;
                return;
            }

            const isKek = lilaVal > 0 && lilaVal < 23.5;
            const anemiaThreshold = (gestasiVal >= 14 && gestasiVal <= 27) ? 10.5 : 11.0;
            const isAnemia = hbVal > 0 && hbVal < anemiaThreshold;
            const isHipertensi = sistol >= 140 || diastol >= 90;
            const isPraHipertensi = !isHipertensi && (sistol >= 120 || diastol >= 80);

            if (isKek || isAnemia || isHipertensi) {
                box.className = 'p-3.5 rounded-2xl bg-rose-50/90 border border-rose-200 flex items-start gap-3 transition-colors duration-300';
                iconContainer.className = 'w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center shrink-0 mt-0.5';
                iconContainer.innerHTML = `<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>`;

                let warnings = [];
                let rekomendasi = [];
                if (isKek) {
                    warnings.push(`Risiko KEK (LiLA ${lilaVal} cm &lt; 23.5 cm)`);
                    rekomendasi.push('PMT pemulihan &amp; konseling gizi');
                }
                if (isAnemia) {
                    warnings.push(`Anemia Gestasional (Hb ${hbVal} g/dL &lt; ${anemiaThreshold} g/dL)`);
                    rekomendasi.push('Dosis Tablet Tambah Darah (TTD) &amp; vitamin C');
                }
                if (isHipertensi) {
                    warnings.push(`Hipertensi Gestasional (${tdVal} mmHg)`);
                    rekomendasi.push('Rujukan dokter spesialis Sp.OG');
                }

                titleEl.className = 'font-bold text-rose-900';
                titleEl.innerHTML = warnings.join(' &amp; ');
                descEl.innerHTML = `<strong>Rekomendasi Nakes:</strong> ${rekomendasi.join(', ')}.`;
            } else if (isPraHipertensi) {
                box.className = 'p-3.5 rounded-2xl bg-amber-50/90 border border-amber-200 flex items-start gap-3 transition-colors duration-300';
                iconContainer.className = 'w-6 h-6 rounded-full bg-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5';
                iconContainer.innerHTML = '!';

                titleEl.className = 'font-bold text-amber-900';
                titleEl.innerHTML = `Waspada Tekanan Darah (${tdVal} mmHg)`;
                descEl.innerHTML = 'LiLA &amp; Hb optimal. Pantau kenaikan tensi, istirahat cukup dan kurangi garam.';
            } else {
                box.className = 'p-3.5 rounded-2xl bg-sky-50/80 border border-sky-200/80 flex items-start gap-3 transition-colors duration-300';
                iconContainer.className = 'w-6 h-6 rounded-full bg-sky-600 text-white flex items-center justify-center shrink-0 mt-0.5';
                iconContainer.innerHTML = `<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>`;

                titleEl.className = 'font-bold text-sky-950';
                titleEl.innerHTML = 'Kondisi Parameter Terpantau Baik / Normal';
                descEl.innerHTML = `LiLA adekuat (${lilaVal} cm) &amp; Hb normal (${hbVal > 0 ? hbVal + ' g/dL' : 'Normal'}). Tidak terindikasi komplikasi.`;
            }
        }

        // Helper Tombol Shortcut Jadwal Kontrol pada Modal Edit (+2 Minggu, +4 Minggu)
        function tambahMingguEditKontrol(minggu) {
            const inputTglPeriksa = document.getElementById('editTglPeriksa');
            const basisTgl = inputTglPeriksa.value ? new Date(inputTglPeriksa.value) : new Date();
            
            basisTgl.setDate(basisTgl.getDate() + (minggu * 7));
            const yyyy = basisTgl.getFullYear();
            const mm = String(basisTgl.getMonth() + 1).padStart(2, '0');
            const dd = String(basisTgl.getDate()).padStart(2, '0');

            document.getElementById('editTglKontrol').value = `${yyyy}-${mm}-${dd}`;
        }

        // Pop-up Konfirmasi Sebelum Simpan Perubahan (PBI-015: "Perubahan meminta konfirmasi")
        function konfirmasiSimpanPerubahan() {
            const form = document.getElementById('formEditPemeriksaan');
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const namaPasien = document.getElementById('editPasienNama').innerText || 'Pasien';
            document.getElementById('konfirmasiEditNamaPasien').innerText = namaPasien;

            const modal = document.getElementById('modalKonfirmasiEdit');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeKonfirmasiEditModal() {
            const modal = document.getElementById('modalKonfirmasiEdit');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function submitFormEdit() {
            const form = document.getElementById('formEditPemeriksaan');
            form.submit();
        }

        // Modal Pop-up Konfirmasi Hapus
        function konfirmasiHapus(actionUrl, namaPasien) {
            document.getElementById('hapusNamaPasien').innerText = namaPasien || 'Pasien';
            document.getElementById('formHapusPemeriksaan').action = actionUrl;
            
            const modal = document.getElementById('modalKonfirmasiHapus');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';

            // Mainkan Animasi Lucu Ikon Tong Sampah Setiap Kali Pop-up Dibuka
            const iconBounce = document.getElementById('hapusIconBounce');
            if (iconBounce) {
                iconBounce.classList.remove('animate-cute-trash');
                void iconBounce.offsetWidth; // Trigger reflow agar animasi selalu jalan
                iconBounce.classList.add('animate-cute-trash');
            }
        }

        function closeHapusModal() {
            const modal = document.getElementById('modalKonfirmasiHapus');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = 'auto';
        }

        // Dismiss Notifikasi Banner Hijau (Auto-dismiss 3 Detik / Klik Manual)
        function dismissAlertBanner() {
            const banner = document.getElementById('alertSuccessBanner');
            if (banner) {
                banner.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
                banner.style.opacity = '0';
                banner.style.transform = 'translateY(-10px)';
                setTimeout(function() {
                    banner.remove();
                }, 500);
            }
        }

        // Tutup Modal Pop-up Berhasil Simpan
        function closeSuccessModal() {
            const modal = document.getElementById('modalSuccessSave');
            if (modal) {
                modal.style.transition = 'opacity 0.3s ease-out';
                modal.style.opacity = '0';
                setTimeout(function() {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    modal.style.opacity = '1';
                    document.body.style.overflow = 'auto';
                }, 300);
            } else {
                document.body.style.overflow = 'auto';
            }
        }

        function exportExcelNotice() {
            alert('Mengunduh rekapitulasi data pemeriksaan kehamilan (Format XLS/Spreadsheet Dinkes)...');
        }

        // Inisialisasi Saat Halaman Dimuat
        document.addEventListener('DOMContentLoaded', function() {
            // Auto dismiss banner notifikasi hijau setelah 3 detik
            const alertBanner = document.getElementById('alertSuccessBanner');
            if (alertBanner) {
                setTimeout(function() {
                    dismissAlertBanner();
                }, 3000);
            }

            // Auto dismiss modal berhasil simpan/edit setelah 3 detik jika tampil
            const modalSuccess = document.getElementById('modalSuccessSave');
            if (modalSuccess && !modalSuccess.classList.contains('hidden')) {
                setTimeout(function() {
                    closeSuccessModal();
                }, 3000);
            }

            // Validasi Pemilihan Ibu Hamil Sebelum Submit Form Tambah
            const formTambah = document.getElementById('formTambahPemeriksaan');
            if (formTambah) {
                formTambah.addEventListener('submit', function(e) {
                    const selectEl = document.getElementById('inputKehamilanId');
                    if (!selectEl || !selectEl.value) {
                        e.preventDefault();
                        const btn = document.getElementById('dropdownModalTambahPasienBtn');
                        if (btn) {
                            btn.classList.add('border-rose-500', 'bg-rose-50/50');
                            btn.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                        toggleCustomDropdown('dropdownModalTambahPasienMenu');
                        alert('Silakan pilih salah satu ibu hamil dari daftar terlebih dahulu.');
                        return false;
                    }
                });
            }

            // PBI-056: Auto-buka modal tambah pemeriksaan jika dipanggil dari halaman Data Pengguna
            const urlParams = new URLSearchParams(window.location.search);
            const preselectKehamilanId = urlParams.get('kehamilan_id');
            if (urlParams.get('open_modal') === '1') {
                const selectEl = document.getElementById('inputKehamilanId');
                if (selectEl && preselectKehamilanId) {
                    selectEl.value = preselectKehamilanId;
                }
                openTambahModal();
            }
        });
    </script>
</body>
</html>
