<!DOCTYPE html>
@php
    $adminName = $adminName ?? (Auth::check() ? Auth::user()->name : 'dr. Siti Nurhaliza, Sp.A');
    $adminRole = $adminRole ?? (Auth::check() ? Auth::user()->role_label : 'Super Administrator');
    $faskesName = $faskesName ?? (Auth::check() && Auth::user()->faskes_name ? Auth::user()->faskes_name : 'Kementerian Kesehatan RI');
    \Carbon\Carbon::setLocale('id');
    $tanggalHariIni = $tanggalHariIni ?? \Carbon\Carbon::now()->translatedFormat('l, j F Y');
    $backRoute = request()->routeIs('superadmin.*') || request()->is('superadmin/*') 
        ? route('superadmin.akun.index') 
        : route('admin.akun.index');
    $storeRoute = request()->routeIs('superadmin.*') || request()->is('superadmin/*') 
        ? route('superadmin.akun.store') 
        : route('admin.akun.store');
    $nakesBaseUrl = request()->routeIs('superadmin.*') || request()->is('superadmin/*')
        ? url('/superadmin/manajemen-akun/nakes')
        : url('/admin/manajemen-akun/nakes');
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Detail {{ $posyandu->nama_fasilitas }} - Akun Nakes | NutriGrow</title>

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
        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px #ffffff inset !important;
            box-shadow: 0 0 0 1000px #ffffff inset !important;
            -webkit-text-fill-color: #1e293b !important;
            background-color: #ffffff !important;
            transition: background-color 9999s ease-in-out 0s;
        }
    </style>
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

        <!-- MAIN CONTENT -->
        <main class="flex-1 flex flex-col min-w-0 overflow-y-auto">

            <!-- Top Header Bar -->
            <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between sticky top-0 z-30">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <a href="{{ request()->routeIs('superadmin.*') || request()->is('superadmin/*') ? route('superadmin.dashboard') : route('admin.dashboard') }}" class="hover:text-sky-600 transition">Portal Admin</a>
                    <span>/</span>
                    <a href="{{ $backRoute }}" class="hover:text-sky-600 transition">Manajemen Akun</a>
                    <span>/</span>
                    <span class="text-slate-800 font-bold truncate max-w-[200px] sm:max-w-none">{{ $posyandu->nama_fasilitas }}</span>
                </div>
                <div class="flex items-center gap-2 text-xs text-slate-500 font-medium bg-slate-50 px-3 py-1.5 rounded-full border border-slate-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>{{ $tanggalHariIni }}</span>
                </div>
            </header>

            <div class="p-6 md:p-8 max-w-7xl w-full mx-auto space-y-6">

                <!-- Flash Success Notification -->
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
                        }, 3500);
                    </script>
                @endif

                <!-- Navigation Back Button -->
                <div class="flex items-center justify-between">
                    <a href="{{ $backRoute }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs hover:shadow transition group">
                        <svg class="w-4 h-4 text-slate-400 group-hover:text-[#0284c7] transition-colors" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="group-hover:text-[#0284c7] transition-colors">Kembali ke Data Posyandu</span>
                    </a>

                    <div class="hidden sm:flex items-center gap-2">
                        <span class="text-xs text-slate-400 font-medium">Unit Kerja:</span>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-pink-50 text-pink-700 border border-pink-200">
                            Posyandu Wilayah Purwokerto
                        </span>
                    </div>
                </div>

                <!-- MAIN CARD DETAIL POSYANDU & DAFTAR AKUN -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-xs p-6 md:p-8 space-y-6">

                    <!-- Posyandu Info Banner -->
                    <div class="p-6 rounded-2xl bg-gradient-to-r from-sky-50/80 via-blue-50/40 to-slate-50 border border-sky-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-pink-500 to-rose-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            </div>
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="inline-block px-3 py-0.5 rounded-full text-[10.5px] font-bold bg-white text-sky-700 border border-sky-200 shadow-2xs">
                                        {{ str_replace('Kecamatan ', '', $posyandu->wilayah) }}
                                    </span>
                                    <span class="text-xs text-slate-300">|</span>
                                    <span class="text-xs text-slate-500 font-medium">Kontak: {{ $posyandu->kontak ?? '-' }}</span>
                                </div>
                                <h1 class="text-xl md:text-2xl font-black text-slate-900">{{ $posyandu->nama_fasilitas }}</h1>
                                <p class="text-xs text-slate-500 flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span>{{ $posyandu->alamat }}</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Schedule & PIC Info -->
                    <div class="px-5 py-3 bg-slate-50/80 rounded-2xl border border-slate-200/80 flex flex-wrap items-center justify-between gap-4 text-xs">
                        <div class="flex items-center gap-2 text-slate-600">
                            <span class="font-bold text-slate-400 uppercase text-[10.5px] tracking-wider">Jadwal Pelayanan Rutin:</span>
                            <span class="font-semibold text-slate-800">{{ $posyandu->jam_layanan ?? 'Setiap Rabu (08.30 - 11.30 WIB)' }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-slate-600">
                            <span class="font-bold text-slate-400 uppercase text-[10.5px] tracking-wider">Ketua / PIC Posyandu:</span>
                            <span class="font-semibold text-slate-800">{{ $posyandu->pic ?? '-' }}</span>
                        </div>
                    </div>

                    <!-- Bar di Atas Tabel: Judul & Tombol Tambah Akun Nakes -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-extrabold text-slate-900">Daftar Akun Tenaga Kesehatan</h2>
                                <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-sky-100 text-[#0284c7]">
                                    {{ count($assignedNakes) }} Akun
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">Seluruh petugas kesehatan yang terdaftar dan bertugas di Posyandu ini.</p>
                        </div>

                        <!-- Tombol Tambah Akun Nakes (NutriGrow Blue) -->
                        <button type="button" onclick="openModalBuatAkunNakes()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#0284c7] hover:bg-sky-700 text-white text-xs font-bold shadow-xs hover:shadow transition shrink-0 cursor-pointer">
                            <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="9.5"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v8m-4-4h8"/>
                            </svg>
                            <span>Tambah Akun Nakes</span>
                        </button>
                    </div>

                    <!-- TABEL DATA NAMA-NAMA AKUN SESUAI YANG DIISIKAN -->
                    <div class="overflow-x-auto border border-slate-200 rounded-2xl bg-white shadow-2xs">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                <tr>
                                    <th class="px-5 py-3.5">Nama &amp; Email</th>
                                    <th class="px-5 py-3.5">Jabatan / Penugasan</th>
                                    <th class="px-5 py-3.5">NIP / STR</th>
                                    <th class="px-5 py-3.5">No. WhatsApp / HP</th>
                                    <th class="px-5 py-3.5 text-center">Status</th>
                                    <th class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-normal">
                                @forelse ($assignedNakes as $nakes)
                                    <tr class="hover:bg-slate-50/70 transition">
                                        <td class="px-5 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-sky-500 to-blue-600 text-white font-black text-xs flex items-center justify-center shrink-0 shadow-2xs">
                                                    {{ $nakes->inisial }}
                                                </div>
                                                <div class="min-w-0">
                                                    <p class="font-extrabold text-slate-900 text-xs truncate">{{ $nakes->name }}</p>
                                                    <p class="text-slate-400 text-[11px] font-mono truncate">{{ $nakes->email }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-5 py-4 text-slate-700 font-medium">
                                            {{ $nakes->jabatan ?? '-' }}
                                        </td>
                                        <td class="px-5 py-4 whitespace-nowrap font-mono text-slate-600">
                                            {{ $nakes->nip_str ?? '-' }}
                                        </td>
                                        <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                            {{ $nakes->phone && $nakes->phone !== '-' ? $nakes->phone : '-' }}
                                        </td>
                                        <td class="px-5 py-4 text-center whitespace-nowrap">
                                            @if (($nakes->status ?? 'active') === 'active')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold border border-emerald-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    <span>Aktif</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold border border-slate-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                    <span>Nonaktif</span>
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-4 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5 justify-end">
                                                <!-- Lihat Detail -->
                                                <button type="button" onclick="openModalDetailNakes({{ json_encode([
                                                    'id' => $nakes->id,
                                                    'name' => $nakes->name,
                                                    'email' => $nakes->email,
                                                    'phone' => $nakes->phone && $nakes->phone !== '-' ? $nakes->phone : '-',
                                                    'jabatan' => $nakes->jabatan ?? '-',
                                                    'nip_str' => $nakes->nip_str ?? '-',
                                                    'status' => $nakes->status ?? 'active',
                                                    'inisial' => $nakes->inisial,
                                                    'faskes_name' => $posyandu->nama_fasilitas,
                                                    'wilayah' => str_replace('Kecamatan ', '', $posyandu->wilayah),
                                                    'created_at' => $nakes->created_at ? $nakes->created_at->translatedFormat('d F Y, H:i') : '-',
                                                ]) }})" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition shadow-2xs cursor-pointer" title="Lihat Detail Akun">
                                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                    <span>Detail</span>
                                                </button>

                                                <!-- Edit Data -->
                                                <button type="button" onclick="openModalEditNakes({{ json_encode([
                                                    'id' => $nakes->id,
                                                    'name' => $nakes->name,
                                                    'email' => $nakes->email,
                                                    'phone' => $nakes->phone && $nakes->phone !== '-' ? $nakes->phone : '',
                                                    'jabatan' => $nakes->jabatan ?? '',
                                                    'nip_str' => $nakes->nip_str ?? '',
                                                    'status' => $nakes->status ?? 'active',
                                                ]) }})" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-[#0284c7] font-bold text-xs border border-sky-200 transition shadow-2xs cursor-pointer" title="Edit Data Akun">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                    <span>Edit Data</span>
                                                </button>

                                                <!-- Hapus -->
                                                <button type="button" onclick="openModalHapusNakes({{ $nakes->id }}, '{{ addslashes($nakes->name) }}')" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-xs border border-rose-200 transition shadow-2xs cursor-pointer" title="Hapus Akun">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    <span>Hapus</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-5 py-14 text-center text-slate-400">
                                            <div class="w-12 h-12 mx-auto mb-3 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                            </div>
                                            <p class="font-bold text-slate-800 text-sm">Belum Ada Akun Tenaga Kesehatan Terdaftar</p>
                                            <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">Posyandu {{ $posyandu->nama_fasilitas }} belum memiliki akun nakes yang bertugas. Silakan klik tombol 'Tambah Akun Nakes' di atas untuk mendaftarkan akun baru.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                </div>

            </div>

        </main>
    </div>

    <!-- ============================================================= -->
    <!-- MODAL BUAT AKUN ADMIN TENAGA KESEHATAN (SESUAI POSYANDU) -->
    <!-- ============================================================= -->
    <div id="modalBuatAkunNakes" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-xl w-full overflow-hidden my-8 transform transition-all">
            <!-- Modal Header -->
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-sky-100 text-[#0284c7] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Buat Akun Tenaga Kesehatan</h3>
                        <p class="text-xs text-slate-400">Daftarkan akun login nakes untuk {{ $posyandu->nama_fasilitas }}</p>
                    </div>
                </div>
                <button type="button" onclick="closeModalBuatAkunNakes()" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Posyandu Banner Info -->
            <div class="mx-6 mt-5 p-3.5 rounded-2xl bg-gradient-to-r from-sky-50 to-blue-50 border border-sky-100 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Penugasan Unit Posyandu</p>
                    <p class="text-sm font-black text-sky-800 mt-0.5">{{ $posyandu->nama_fasilitas }}</p>
                </div>
                <span class="inline-block px-3 py-1 rounded-full text-[10.5px] font-bold bg-white text-sky-700 border border-sky-200 shadow-2xs">
                    {{ str_replace('Kecamatan ', '', $posyandu->wilayah) }}
                </span>
            </div>

            <!-- Modal Form -->
            <form id="formBuatAkunNakes" action="{{ $storeRoute }}" method="POST" autocomplete="off" class="p-6 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="posyandu_id" value="{{ $posyandu->id }}">
                <input type="hidden" name="faskes_name" value="{{ $posyandu->nama_fasilitas }}">
                <input type="hidden" name="status" value="active">
                <input type="hidden" name="role" value="nakes">

                <!-- Nama Lengkap & Gelar -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Nama Lengkap &amp; Gelar Tenaga Kesehatan <span class="text-rose-500">*</span></label>
                    <input type="text" id="createNakesName" name="name" value="" required autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                </div>

                <!-- Email & No WhatsApp -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Alamat Email Dinas (Login) <span class="text-rose-500">*</span></label>
                        <input type="email" id="createNakesEmail" name="email" value="" required autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Nomor WhatsApp / HP Aktif</label>
                        <input type="text" id="createNakesPhone" name="phone" value="" autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                    </div>
                </div>

                <!-- Jabatan & NIP/STR -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Jabatan / Penugasan</label>
                        <input type="text" id="createNakesJabatan" name="jabatan" value="" autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Nomor NIP / STR</label>
                        <input type="text" id="createNakesNipStr" name="nip_str" value="" autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                    </div>
                </div>

                <!-- Kata Sandi & Konfirmasi dengan Toggle Mata (Eye) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Kata Sandi Akun <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="password" id="nakesPasswordInput" name="password" value="" required autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                            <button type="button" onclick="togglePasswordVisibility('nakesPasswordInput', 'nakesEyeIconPass')" class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-600 focus:outline-none transition cursor-pointer" title="Lihat / Sembunyikan Kata Sandi">
                                <span id="nakesEyeIconPass">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </span>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Ulangi Kata Sandi <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="password" id="nakesPasswordConfirmInput" name="password_confirmation" value="" required autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                            <button type="button" onclick="togglePasswordVisibility('nakesPasswordConfirmInput', 'nakesEyeIconPassConfirm')" class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-600 focus:outline-none transition cursor-pointer" title="Lihat / Sembunyikan Kata Sandi">
                                <span id="nakesEyeIconPassConfirm">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeModalBuatAkunNakes()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0284c7] hover:bg-sky-700 text-white font-bold text-xs shadow-xs transition cursor-pointer">
                        Daftarkan Akun Nakes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================= -->
    <!-- MODAL LIHAT DETAIL AKUN TENAGA KESEHATAN -->
    <!-- ============================================================= -->
    <div id="modalDetailNakes" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full overflow-hidden my-8 transform transition-all">
            <!-- Modal Header -->
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-sky-100 text-[#0284c7] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Detail Akun Tenaga Kesehatan</h3>
                        <p class="text-xs text-slate-400">Informasi profil akun petugas {{ $posyandu->nama_fasilitas }}</p>
                    </div>
                </div>
                <button type="button" onclick="closeModalDetailNakes()" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Profile Overview Card -->
            <div class="p-6 space-y-4 text-xs">
                <div class="p-4 rounded-2xl bg-gradient-to-tr from-sky-50 to-blue-50 border border-sky-100 flex items-center gap-4">
                    <div id="detailNakesAvatar" class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-sky-500 to-blue-600 text-white font-black text-lg flex items-center justify-center shrink-0 shadow-md">
                        -
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <h4 id="detailNakesName" class="font-extrabold text-slate-900 text-sm truncate">-</h4>
                            <span id="detailNakesStatusBadge" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold">
                                -
                            </span>
                        </div>
                        <p id="detailNakesEmail" class="text-slate-500 font-mono text-xs mt-0.5 truncate">-</p>
                        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-md bg-white border border-sky-200 text-[#0284c7] font-bold text-[10.5px]">
                            Tenaga Kesehatan (Posyandu)
                        </span>
                    </div>
                </div>

                <!-- Detail Grid Info -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Jabatan / Penugasan</p>
                        <p id="detailNakesJabatan" class="font-bold text-slate-800 text-xs mt-1">-</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Nomor NIP / STR</p>
                        <p id="detailNakesNip" class="font-bold text-slate-800 text-xs mt-1 font-mono">-</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Nomor WhatsApp / HP</p>
                        <p id="detailNakesPhone" class="font-bold text-slate-800 text-xs mt-1 font-mono">-</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Terdaftar Sejak</p>
                        <p id="detailNakesCreated" class="font-bold text-slate-800 text-xs mt-1">-</p>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Fasilitas Penugasan</p>
                    <p class="font-bold text-slate-800 text-xs mt-1">{{ $posyandu->nama_fasilitas }} &bull; {{ str_replace('Kecamatan ', '', $posyandu->wilayah) }}</p>
                </div>

                <!-- Footer Buttons -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeModalDetailNakes()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs transition cursor-pointer">
                        Tutup
                    </button>
                    <button type="button" onclick="switchToEditFromDetail()" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#0284c7] hover:bg-sky-700 text-white font-bold text-xs shadow-xs transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Edit Data Ini</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================= -->
    <!-- MODAL EDIT DATA AKUN TENAGA KESEHATAN -->
    <!-- ============================================================= -->
    <div id="modalEditNakes" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-xl w-full overflow-hidden my-8 transform transition-all">
            <!-- Modal Header -->
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-sky-100 text-[#0284c7] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Edit Data Tenaga Kesehatan</h3>
                        <p class="text-xs text-slate-400">Perbarui data akun nakes untuk {{ $posyandu->nama_fasilitas }}</p>
                    </div>
                </div>
                <button type="button" onclick="closeModalEditNakes()" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Posyandu Banner Info -->
            <div class="mx-6 mt-5 p-3.5 rounded-2xl bg-gradient-to-r from-sky-50 to-blue-50 border border-sky-100 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Penugasan Unit Posyandu</p>
                    <p class="text-sm font-black text-sky-800 mt-0.5">{{ $posyandu->nama_fasilitas }}</p>
                </div>
                <span class="inline-block px-3 py-1 rounded-full text-[10.5px] font-bold bg-white text-sky-700 border border-sky-200 shadow-2xs">
                    {{ str_replace('Kecamatan ', '', $posyandu->wilayah) }}
                </span>
            </div>

            <!-- Form Edit -->
            <form id="formEditNakes" action="" method="POST" class="p-6 space-y-4 text-xs">
                @csrf
                @method('PUT')
                <input type="hidden" name="posyandu_id" value="{{ $posyandu->id }}">

                <!-- Nama Lengkap & Gelar -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Nama Lengkap &amp; Gelar Tenaga Kesehatan <span class="text-rose-500">*</span></label>
                    <input type="text" id="editNakesName" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                </div>

                <!-- Email & No WhatsApp -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Alamat Email Dinas (Login) <span class="text-rose-500">*</span></label>
                        <input type="email" id="editNakesEmail" name="email" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Nomor WhatsApp / HP Aktif</label>
                        <input type="text" id="editNakesPhone" name="phone" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                    </div>
                </div>

                <!-- Jabatan & NIP/STR -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Jabatan / Penugasan</label>
                        <input type="text" id="editNakesJabatan" name="jabatan" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Nomor NIP / STR</label>
                        <input type="text" id="editNakesNipStr" name="nip_str" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                    </div>
                </div>

                <!-- Status Akun -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Status Akun <span class="text-rose-500">*</span></label>
                    <select id="editNakesStatus" name="status" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition cursor-pointer">
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>

                <!-- Ganti Kata Sandi (Opsional) -->
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                    <p class="font-bold text-slate-700 text-xs">Ubah Kata Sandi (Opsional)</p>
                    <p class="text-[11px] text-slate-400">Kosongkan jika tidak ingin mengubah kata sandi akun nakes ini.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-600 mb-1 text-[11px]">Kata Sandi Baru</label>
                            <div class="relative">
                                <input type="password" id="editNakesPassword" name="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" class="w-full pl-3.5 pr-10 py-2 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                                <button type="button" onclick="togglePasswordVisibility('editNakesPassword', 'editEyeIconPass')" class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-600 focus:outline-none transition cursor-pointer" title="Lihat / Sembunyikan Kata Sandi">
                                    <span id="editEyeIconPass">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </span>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1 text-[11px]">Ulangi Kata Sandi Baru</label>
                            <div class="relative">
                                <input type="password" id="editNakesPasswordConfirm" name="password_confirmation" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" class="w-full pl-3.5 pr-10 py-2 rounded-xl border border-slate-300 bg-white hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#0284c7] text-slate-800 transition">
                                <button type="button" onclick="togglePasswordVisibility('editNakesPasswordConfirm', 'editEyeIconPassConfirm')" class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-600 focus:outline-none transition cursor-pointer" title="Lihat / Sembunyikan Kata Sandi">
                                    <span id="editEyeIconPassConfirm">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeModalEditNakes()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0284c7] hover:bg-sky-700 text-white font-bold text-xs shadow-xs transition cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================= -->
    <!-- MODAL KONFIRMASI HAPUS AKUN TENAGA KESEHATAN -->
    <!-- ============================================================= -->
    <div id="modalHapusNakes" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden my-8 transform transition-all text-center p-6">
            <div class="w-14 h-14 mx-auto mb-4 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </div>
            <h3 class="text-base font-extrabold text-slate-900">Hapus Akun Tenaga Kesehatan?</h3>
            <p class="text-xs text-slate-500 mt-2 leading-relaxed">
                Apakah Anda yakin ingin menghapus akun nakes <span id="hapusNakesNamaText" class="font-bold text-slate-800"></span>? Akun ini tidak akan dapat login lagi ke sistem NutriGrow.
            </p>
            <form id="formHapusNakes" action="" method="POST" class="mt-6 flex items-center justify-center gap-2.5">
                @csrf
                @method('DELETE')
                <input type="hidden" name="posyandu_id" value="{{ $posyandu->id }}">
                <button type="button" onclick="closeModalHapusNakes()" class="w-full px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-xs transition cursor-pointer">
                    Ya, Hapus Akun
                </button>
            </form>
        </div>
    </div>

    <script>
        const nakesBaseUrl = "{{ $nakesBaseUrl }}";
        let currentDetailNakes = null;

        function toggleAdminSidebar() {
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('adminSidebarBackdrop');
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        }

        // Modal Buat Akun Nakes
        function openModalBuatAkunNakes() {
            const form = document.getElementById('formBuatAkunNakes');
            if (form) {
                form.reset();
                ['createNakesName', 'createNakesEmail', 'createNakesPhone', 'createNakesJabatan', 'createNakesNipStr', 'nakesPasswordInput', 'nakesPasswordConfirmInput'].forEach(function(id) {
                    const el = document.getElementById(id);
                    if (el) {
                        el.value = '';
                        el.setAttribute('readonly', 'readonly');
                    }
                });
            }
            document.getElementById('modalBuatAkunNakes').classList.remove('hidden');
        }

        function closeModalBuatAkunNakes() {
            document.getElementById('modalBuatAkunNakes').classList.add('hidden');
        }

        // Modal Detail Nakes
        function openModalDetailNakes(nakes) {
            currentDetailNakes = nakes;
            document.getElementById('detailNakesAvatar').textContent = nakes.inisial || nakes.name.charAt(0).toUpperCase();
            document.getElementById('detailNakesName').textContent = nakes.name;
            document.getElementById('detailNakesEmail').textContent = nakes.email;
            document.getElementById('detailNakesJabatan').textContent = nakes.jabatan || '-';
            document.getElementById('detailNakesNip').textContent = nakes.nip_str || '-';
            document.getElementById('detailNakesPhone').textContent = nakes.phone || '-';
            document.getElementById('detailNakesCreated').textContent = nakes.created_at || '-';

            const badge = document.getElementById('detailNakesStatusBadge');
            if (nakes.status === 'active') {
                badge.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
                badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif';
            } else {
                badge.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200';
                badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Nonaktif';
            }

            document.getElementById('modalDetailNakes').classList.remove('hidden');
        }

        function closeModalDetailNakes() {
            document.getElementById('modalDetailNakes').classList.add('hidden');
        }

        function switchToEditFromDetail() {
            closeModalDetailNakes();
            if (currentDetailNakes) {
                openModalEditNakes(currentDetailNakes);
            }
        }

        // Modal Edit Nakes
        function openModalEditNakes(nakes) {
            document.getElementById('formEditNakes').action = nakesBaseUrl + '/' + nakes.id;
            document.getElementById('editNakesName').value = nakes.name || '';
            document.getElementById('editNakesEmail').value = nakes.email || '';
            document.getElementById('editNakesPhone').value = nakes.phone && nakes.phone !== '-' ? nakes.phone : '';
            document.getElementById('editNakesJabatan').value = nakes.jabatan && nakes.jabatan !== '-' ? nakes.jabatan : '';
            document.getElementById('editNakesNipStr').value = nakes.nip_str && nakes.nip_str !== '-' ? nakes.nip_str : '';
            document.getElementById('editNakesStatus').value = nakes.status || 'active';
            document.getElementById('editNakesPassword').value = '';
            document.getElementById('editNakesPasswordConfirm').value = '';
            document.getElementById('modalEditNakes').classList.remove('hidden');
        }

        function closeModalEditNakes() {
            document.getElementById('modalEditNakes').classList.add('hidden');
        }

        // Modal Hapus Nakes
        function openModalHapusNakes(id, name) {
            document.getElementById('formHapusNakes').action = nakesBaseUrl + '/' + id;
            document.getElementById('hapusNakesNamaText').textContent = '"' + name + '"';
            document.getElementById('modalHapusNakes').classList.remove('hidden');
        }

        function closeModalHapusNakes() {
            document.getElementById('modalHapusNakes').classList.add('hidden');
        }

        // Toggle Visibility Kata Sandi (Eye Icon)
        function togglePasswordVisibility(inputId, iconContainerId) {
            const input = document.getElementById(inputId);
            const container = document.getElementById(iconContainerId);
            if (!input || !container) return;

            if (input.type === 'password') {
                input.type = 'text';
                container.innerHTML = `
                    <svg class="w-4 h-4 text-[#0284c7]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                    </svg>
                `;
            } else {
                input.type = 'password';
                container.innerHTML = `
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                `;
            }
        }

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModalBuatAkunNakes();
                closeModalDetailNakes();
                closeModalEditNakes();
                closeModalHapusNakes();
            }
        });
    </script>
</body>
</html>