<!DOCTYPE html>
@php
    $adminName = $adminName ?? (Auth::check() ? Auth::user()->name : 'dr. Siti Nurhaliza, Sp.A');
    $adminRole = $adminRole ?? (Auth::check() ? Auth::user()->role_label : 'Administrator Faskes');
    $faskesName = $faskesName ?? (Auth::check() && Auth::user()->faskes_name ? Auth::user()->faskes_name : 'Puskesmas Gambir');
    \Carbon\Carbon::setLocale('id');
    $tanggalHariIni = $tanggalHariIni ?? \Carbon\Carbon::now()->translatedFormat('l, j F Y');
    $isActive = ($pengguna->status ?? 'active') === 'active';
    $kehamilanAktif = $pengguna->kehamilanAktif;
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Data Pemeriksaan: {{ $pengguna->name }} - NutriGrow | Portal Admin Faskes</title>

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

    <div id="adminSidebarBackdrop" onclick="toggleAdminSidebar()" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 hidden lg:hidden"></div>

    <div class="min-h-screen flex flex-col lg:flex-row">
        @include('components.admin-sidebar', ['active' => 'data-pengguna'])

        <main class="flex-1 min-w-0 flex flex-col">
            <!-- Top Header Bar -->
            <header class="bg-white border-b border-slate-200/90 px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-4 sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <a href="{{ route('admin.pengguna.index') }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 text-xs font-bold transition shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                        <span>Kembali ke Data Pengguna</span>
                    </a>
                    <span class="text-xs font-bold text-slate-500 hidden sm:inline truncate">
                        Ringkasan Klinis &amp; Data Pemeriksaan Pengguna
                    </span>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="hidden md:block text-right text-[11px] text-slate-400 font-medium">
                        {{ $tanggalHariIni }}
                    </div>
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

            <div class="p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto space-y-6">
                @if (session('success'))
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between shadow-xs">
                        <span class="font-bold">{{ session('success') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 cursor-pointer font-bold">✕</button>
                    </div>
                @endif
                @if (session('info'))
                    <div class="p-4 rounded-2xl bg-sky-50 border border-sky-200 text-sky-800 text-xs flex items-center justify-between shadow-xs">
                        <span class="font-bold">{{ session('info') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" class="text-sky-600 hover:text-sky-800 cursor-pointer font-bold">✕</button>
                    </div>
                @endif

                <!-- Breadcrumb & Patient Hero Header -->
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6">
                    <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-400 mb-4">
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-sky-600 transition">Portal Faskes</a>
                        <span>&rsaquo;</span>
                        <a href="{{ route('admin.pengguna.index') }}" class="hover:text-sky-600 transition">Data Pengguna</a>
                        <span>&rsaquo;</span>
                        <span class="text-[#0284c7] font-bold">Data Pemeriksaan Pasien</span>
                    </div>

                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                        <div class="flex items-start sm:items-center gap-4 min-w-0">
                            @if ($pengguna->foto_profil_url)
                                <img src="{{ $pengguna->foto_profil_url }}" alt="{{ $pengguna->name }}" class="w-16 h-16 rounded-2xl object-cover ring-2 ring-sky-100 shrink-0">
                            @else
                                <div class="w-16 h-16 rounded-2xl bg-[#0369a1] text-white flex items-center justify-center font-black text-lg shrink-0 shadow-xs">
                                    {{ $detail['inisial'] }}
                                </div>
                            @endif

                            <div class="min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">{{ $pengguna->name }}</h1>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $detail['is_terverifikasi'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        {{ $detail['status_verifikasi'] }}
                                    </span>
                                    @if (!($pengguna->is_registered ?? true))
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            Belum Daftar Aplikasi
                                        </span>
                                    @endif
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $isActive ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isActive ? 'bg-sky-500' : 'bg-slate-400' }}"></span>
                                        {{ $detail['status_akun'] }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 font-medium">
                                    <span class="font-bold text-[#0284c7]">{{ $detail['kategori_label'] }}</span>
                                    <span>&bull;</span>
                                    <span>ID KIA: <strong class="font-mono text-slate-700">{{ $detail['no_kia'] }}</strong></span>
                                    <span>&bull;</span>
                                    <span>{{ $detail['faskes_name'] }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Action Buttons for Examination & Account Management -->
                        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                            @if (!$detail['is_terverifikasi'])
                                <button type="button"
                                        onclick="openConfirmActionModal('verify', '{{ route('admin.pengguna.verify', $pengguna->id) }}', {{ json_encode($pengguna->name) }}, {{ json_encode($pengguna->email) }})"
                                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                                    <span>Verifikasi Akun</span>
                                </button>
                            @endif

                            <button type="button"
                                    onclick="openConfirmActionModal('{{ $isActive ? 'deactivate' : 'activate' }}', '{{ route('admin.pengguna.toggle-status', $pengguna->id) }}', {{ json_encode($pengguna->name) }}, {{ json_encode($pengguna->email) }})"
                                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 text-xs font-bold transition cursor-pointer">
                                <span>{{ $isActive ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}</span>
                            </button>

                            <button type="button"
                                    onclick="openConfirmActionModal('delete', '{{ route('admin.pengguna.destroy', $pengguna->id) }}', {{ json_encode($pengguna->name) }}, {{ json_encode($pengguna->email) }})"
                                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition cursor-pointer">
                                <span>Hapus Akun</span>
                            </button>

                            @if ($kehamilanAktif && Route::has('admin.pemeriksaan.index'))
                                <a href="{{ route('admin.pemeriksaan.index', ['kehamilan_id' => $kehamilanAktif->id, 'open_modal' => 1]) }}"
                                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-[#be123c] hover:bg-[#9f1239] text-white text-xs font-bold shadow-xs transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>+ Catat Pemeriksaan Kehamilan (ANC)</span>
                                </a>
                            @endif

                            @if ($pengguna->anaks->count() > 0 && Route::has('admin.pengukuran.index'))
                                @php $firstAnak = $pengguna->anaks->first(); @endphp
                                <a href="{{ route('admin.pengukuran.index', ['anak_id' => $firstAnak->id, 'open_modal' => 1]) }}"
                                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-[#0369a1] hover:bg-[#075985] text-white text-xs font-bold shadow-xs transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>+ Catat Pengukuran Balita</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Summary Mini Stats -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-5 pt-5 border-t border-slate-100">
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Kehamilan Terdata</p>
                            <p class="text-lg font-black text-slate-900 mt-1">{{ $pengguna->kehamilans->count() }} <span class="text-xs font-semibold text-slate-500">Kehamilan</span></p>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200/70">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-rose-500">Riwayat ANC</p>
                            <p class="text-lg font-black text-[#be123c] mt-1">{{ $detail['total_anc_count'] }} <span class="text-xs font-semibold text-rose-600/80">Kunjungan</span></p>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-sky-50/50 border border-sky-200/70">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-sky-600">Anak / Balita</p>
                            <p class="text-lg font-black text-[#0369a1] mt-1">{{ $pengguna->anaks->count() }} <span class="text-xs font-semibold text-sky-700/80">Anak</span></p>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-emerald-50/50 border border-emerald-200/70">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Total Pengukuran Anak</p>
                            <p class="text-lg font-black text-emerald-700 mt-1">{{ $detail['total_pengukuran_count'] }} <span class="text-xs font-semibold text-emerald-700/80">Catatan</span></p>
                        </div>
                    </div>
                </div>

                <!-- Grid: Identitas Pasien & Data Pasangan -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                    <!-- Identitas Pasien -->
                    <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-2 font-extrabold text-slate-800 text-sm">
                                <svg class="w-4 h-4 text-[#0284c7]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span>Identitas &amp; Data Klinis Pasien</span>
                            </div>
                            <span class="text-[11px] font-mono font-semibold text-slate-500">ID KIA: {{ $detail['no_kia'] }}</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                            <div>
                                <p class="text-[11px] text-slate-400 font-medium">Nomor Induk Kependudukan (NIK)</p>
                                <p class="font-bold text-slate-900 font-mono mt-0.5">{{ $detail['nik'] }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] text-slate-400 font-medium">Tanggal Lahir &amp; Usia</p>
                                <p class="font-bold text-slate-900 mt-0.5">{{ $detail['ttl'] }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] text-slate-400 font-medium">Golongan Darah</p>
                                <p class="font-bold text-slate-900 mt-0.5">{{ $detail['golongan_darah'] }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] text-slate-400 font-medium">Kontak WhatsApp / Telepon</p>
                                <p class="font-bold text-emerald-700 mt-0.5">{{ $detail['telepon'] }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] text-slate-400 font-medium">Alamat Email</p>
                                <p class="font-bold {{ $pengguna->email ? 'text-slate-800 font-mono' : 'text-slate-400 italic' }} mt-0.5">{{ $pengguna->email ?: 'Belum ada email (belum daftar aplikasi)' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] text-slate-400 font-medium">Faskes Terdaftar</p>
                                <p class="font-bold text-slate-800 mt-0.5">{{ $detail['faskes_name'] }}</p>
                            </div>
                            <div class="sm:col-span-2">
                                <p class="text-[11px] text-slate-400 font-medium">Alamat Domisili</p>
                                <p class="font-bold text-slate-800 mt-0.5">{{ $detail['alamat'] }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Data Pasangan -->
                    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 space-y-4">
                        <div class="flex items-center gap-2 font-extrabold text-slate-800 text-sm border-b border-slate-100 pb-3">
                            <svg class="w-4 h-4 text-[#e11d48]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                            </svg>
                            <span>Data Pasangan (Suami / Wali)</span>
                        </div>

                        @if ($detail['pasangan'])
                            <div class="space-y-3 text-xs">
                                <div>
                                    <p class="text-[11px] text-slate-400 font-medium">Nama Suami / Kepala Keluarga</p>
                                    <p class="font-bold text-slate-900 mt-0.5">{{ $detail['pasangan']['nama'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-slate-400 font-medium">NIK Suami</p>
                                    <p class="font-bold text-slate-900 font-mono mt-0.5">{{ $detail['pasangan']['nik'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-slate-400 font-medium">No. HP Suami</p>
                                    <p class="font-bold text-slate-900 mt-0.5">{{ $detail['pasangan']['no_hp'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-slate-400 font-medium">Pekerjaan</p>
                                    <p class="font-bold text-slate-900 mt-0.5">{{ $detail['pasangan']['pekerjaan'] }}</p>
                                </div>
                            </div>
                        @else
                            <div class="py-6 text-center text-xs text-slate-400 italic">
                                Belum ada data pasangan yang tercatat oleh pengguna.
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Section 3: Data Kehamilan & Riwayat Pemeriksaan Kehamilan (ANC) -->
                <div class="bg-white rounded-3xl border border-rose-200/80 shadow-2xs overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 bg-rose-50/60 border-b border-rose-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-rose-100 text-[#be123c] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-900">Data Kehamilan &amp; Riwayat Pemeriksaan (ANC)</h2>
                                <p class="text-[11px] text-slate-500">Informasi gestasi, parameter pra-hamil, dan riwayat pemeriksaan kehamilan.</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    onclick="document.getElementById('addKehamilanModal').classList.remove('hidden'); document.getElementById('addKehamilanModal').classList.add('flex');"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white hover:bg-rose-50 text-[#be123c] border border-rose-200 text-xs font-bold transition cursor-pointer">
                                <span>+ Tambah Data Kehamilan</span>
                            </button>
                            @if ($riwayatAnc->count() > 0 && Route::has('admin.pemeriksaan.index'))
                                <a href="{{ route('admin.pemeriksaan.index', ['user_id' => $pengguna->id]) }}"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white hover:bg-rose-50 text-[#be123c] border border-rose-200 text-xs font-bold transition">
                                    <span>Lihat Semua di Modul ANC</span>
                                </a>
                            @endif
                            @if ($kehamilanAktif && Route::has('admin.pemeriksaan.index'))
                                <a href="{{ route('admin.pemeriksaan.index', ['kehamilan_id' => $kehamilanAktif->id, 'open_modal' => 1]) }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#be123c] hover:bg-[#9f1239] text-white text-xs font-bold shadow-2xs transition">
                                    <span>+ Catat Pemeriksaan Kehamilan (ANC)</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="p-5 sm:p-6 space-y-5">
                        @if ($detail['kehamilan_aktif'])
                            <div class="rounded-2xl p-4 bg-rose-50/40 border border-rose-200/70 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full bg-[#be123c] text-white text-[10px] font-extrabold uppercase">Kehamilan Aktif</span>
                                        <span class="text-xs font-extrabold text-slate-800">{{ $detail['kehamilan_aktif']['gravida'] }}</span>
                                        <span class="text-xs font-semibold text-slate-500">&bull; {{ $detail['kehamilan_aktif']['trimester'] }}</span>
                                    </div>
                                    @if ($detail['kehamilan_aktif']['risiko_label'])
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10.5px] font-bold">
                                            Perhatian: {{ $detail['kehamilan_aktif']['risiko_label'] }}
                                        </span>
                                    @endif
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3 text-xs">
                                    <div class="bg-white rounded-xl p-3 border border-rose-100">
                                        <p class="text-[10px] text-slate-400 font-medium">Usia Gestasi</p>
                                        <p class="font-extrabold text-slate-900 mt-0.5">{{ $detail['kehamilan_aktif']['gestasi'] }}</p>
                                    </div>
                                    <div class="bg-white rounded-xl p-3 border border-rose-100">
                                        <p class="text-[10px] text-slate-400 font-medium">HPHT</p>
                                        <p class="font-extrabold text-slate-900 mt-0.5">{{ $detail['kehamilan_aktif']['hpht'] }}</p>
                                    </div>
                                    <div class="bg-white rounded-xl p-3 border border-rose-100">
                                        <p class="text-[10px] text-slate-400 font-medium">HPL</p>
                                        <p class="font-extrabold text-[#e11d48] mt-0.5">{{ $detail['kehamilan_aktif']['hpl'] }}</p>
                                    </div>
                                    <div class="bg-white rounded-xl p-3 border border-rose-100">
                                        <p class="text-[10px] text-slate-400 font-medium">BB / LiLA Terakhir</p>
                                        <p class="font-extrabold text-slate-900 mt-0.5">{{ $detail['kehamilan_aktif']['bb_terakhir'] }} / {{ $detail['kehamilan_aktif']['lila_terakhir'] }}</p>
                                    </div>
                                    <div class="bg-white rounded-xl p-3 border border-rose-100">
                                        <p class="text-[10px] text-slate-400 font-medium">TD / Hb Terakhir</p>
                                        <p class="font-extrabold text-slate-900 mt-0.5">{{ $detail['kehamilan_aktif']['tekanan_darah_terakhir'] }} / {{ $detail['kehamilan_aktif']['hb_terakhir'] }}</p>
                                    </div>
                                    <div class="bg-white rounded-xl p-3 border border-rose-100">
                                        <p class="text-[10px] text-slate-400 font-medium">Jadwal Kontrol</p>
                                        <p class="font-extrabold text-slate-900 mt-0.5">{{ $detail['kehamilan_aktif']['jadwal_kontrol'] }}</p>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 text-xs text-slate-500 italic">
                                Tidak ada data kehamilan aktif untuk pengguna ini.
                            </div>
                        @endif

                        @if ($riwayatAnc->count() > 0)
                            <div class="overflow-x-auto rounded-2xl border border-slate-200">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 border-b border-slate-200 text-[10.5px] uppercase text-slate-500 font-bold">
                                        <tr>
                                            <th class="px-4 py-3">Tanggal Periksa</th>
                                            <th class="px-4 py-3">Gestasi</th>
                                            <th class="px-4 py-3">BB</th>
                                            <th class="px-4 py-3">Tekanan Darah</th>
                                            <th class="px-4 py-3">LiLA &amp; Hb</th>
                                            <th class="px-4 py-3">TFU &amp; DJJ</th>
                                            <th class="px-4 py-3">Kesimpulan Risiko</th>
                                            <th class="px-4 py-3">Catatan Klinis</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($riwayatAnc as $anc)
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="px-4 py-3 font-bold text-slate-800 whitespace-nowrap">
                                                    {{ $anc->tgl_periksa ? \Carbon\Carbon::parse($anc->tgl_periksa)->translatedFormat('d M Y') : '-' }}
                                                    @if ($anc->tgl_kontrol_berikutnya)
                                                        <span class="block text-[10px] font-medium text-slate-400">
                                                            Kontrol: {{ \Carbon\Carbon::parse($anc->tgl_kontrol_berikutnya)->translatedFormat('d M Y') }}
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap">
                                                    <span class="font-bold text-slate-800">{{ $anc->usia_gestasi_minggu }} Minggu</span>
                                                    <span class="block text-[10px] text-slate-400">Trimester {{ $anc->trimester }}</span>
                                                </td>
                                                <td class="px-4 py-3 font-bold text-slate-800 whitespace-nowrap">
                                                    {{ number_format((float) $anc->berat_badan, 1) }} kg
                                                </td>
                                                <td class="px-4 py-3 font-semibold text-slate-800 whitespace-nowrap">
                                                    {{ $anc->tekanan_darah ?: '-' }} mmHg
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap">
                                                    <span class="block font-semibold text-slate-800">LiLA: {{ $anc->lila !== null ? number_format((float) $anc->lila, 1) . ' cm' : '-' }}</span>
                                                    <span class="block text-[10.5px] text-slate-500">Hb: {{ $anc->hb !== null ? number_format((float) $anc->hb, 1) . ' g/dL' : '-' }}</span>
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap">
                                                    <span class="block text-slate-700">TFU: {{ $anc->tfu !== null ? number_format((float) $anc->tfu, 1) . ' cm' : '-' }}</span>
                                                    <span class="block text-[10.5px] text-slate-500">DJJ: {{ $anc->djj !== null ? $anc->djj . ' dpm' : '-' }}</span>
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap">
                                                    @php
                                                        $risiko = $anc->kesimpulan_risiko ?: 'Normal';
                                                        $isNormalAnc = strtolower($risiko) === 'normal';
                                                    @endphp
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold {{ $isNormalAnc ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                                        {{ $risiko }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-slate-600 max-w-xs">
                                                    {{ $anc->catatan_klinis ?: '-' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-xs text-slate-500 italic">Belum ada catatan pemeriksaan kehamilan (ANC) untuk pengguna ini.</p>
                        @endif
                    </div>
                </div>

                <!-- Section 4: Data Anak / Balita & Riwayat Pengukuran Antropometri -->
                <div class="bg-white rounded-3xl border border-sky-200/80 shadow-2xs overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 bg-sky-50/60 border-b border-sky-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-sky-100 text-[#0369a1] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-900">Data Anak &amp; Balita untuk Pemeriksaan ({{ $pengguna->anaks->count() }} Anak)</h2>
                                <p class="text-[11px] text-slate-500">Data antropometri lahir, status gizi terkini, dan riwayat pengukuran tumbuh kembang.</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    onclick="document.getElementById('addAnakModal').classList.remove('hidden'); document.getElementById('addAnakModal').classList.add('flex');"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-[#0369a1] hover:bg-[#075985] text-white text-xs font-bold shadow-2xs transition cursor-pointer">
                                <span>+ Tambah Data Anak</span>
                            </button>
                            @if ($pengguna->anaks->count() > 0 && Route::has('admin.pengukuran.index'))
                                <a href="{{ route('admin.pengukuran.index', ['user_id' => $pengguna->id]) }}"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white hover:bg-sky-50 text-[#0369a1] border border-sky-200 text-xs font-bold transition">
                                    <span>Lihat Semua Pengukuran Keluarga</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="p-5 sm:p-6 space-y-5">
                        @forelse ($pengguna->anaks as $anak)
                            @php
                                $jkLabel = match (strtolower((string) $anak->jenis_kelamin)) {
                                    'l', 'laki-laki', 'male' => 'Laki-laki',
                                    'p', 'perempuan', 'female' => 'Perempuan',
                                    default => $anak->jenis_kelamin ?: '-',
                                };
                                $riwayatAnak = $anak->riwayatTumbuhKembang;
                                $latestMeasure = $riwayatAnak->first();
                                $statusGiziNow = $latestMeasure?->status_pertumbuhan ?: ($anak->status_gizi ?: 'Belum diukur');
                            @endphp
                            <div class="rounded-2xl border border-sky-200/80 bg-sky-50/20 p-4 sm:p-5 space-y-4">
                                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-sm font-extrabold text-slate-900">{{ $anak->nama }}</h3>
                                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10.5px] font-bold">
                                                {{ $statusGiziNow }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-500 font-medium">
                                            {{ $jkLabel }} &bull;
                                            Usia: <strong class="text-slate-700">{{ $anak->usia_bulan > 0 ? $anak->usia_bulan . ' Bulan' : $anak->usia_formatted }}</strong> &bull;
                                            Tgl Lahir: {{ $anak->tanggal_lahir ? \Carbon\Carbon::parse($anak->tanggal_lahir)->translatedFormat('d M Y') : '-' }} &bull;
                                            NIK: <span class="font-mono">{{ $anak->nik ?: '-' }}</span>
                                        </p>
                                        <p class="text-[11px] text-slate-500">
                                            Data Lahir: BB {{ $anak->berat_lahir ? number_format((float) $anak->berat_lahir, 1) . ' kg' : '-' }} &bull;
                                            PB {{ $anak->panjang_lahir ? number_format((float) $anak->panjang_lahir, 1) . ' cm' : '-' }} &bull;
                                            Gol. Darah: {{ $anak->golongan_darah ?: '-' }}
                                        </p>
                                    </div>

                                    @if (Route::has('admin.pengukuran.index'))
                                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                                            <a href="{{ route('admin.pengukuran.index', ['filter_anak' => $anak->id]) }}"
                                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white hover:bg-sky-50 text-[#0369a1] border border-sky-200 text-xs font-bold transition">
                                                <span>Riwayat Pengukuran ({{ $riwayatAnak->count() }})</span>
                                            </a>
                                            <a href="{{ route('admin.pengukuran.index', ['anak_id' => $anak->id, 'open_modal' => 1]) }}"
                                               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#0369a1] hover:bg-[#075985] text-white text-xs font-bold shadow-2xs transition">
                                                <span>+ Catat Pengukuran Balita</span>
                                            </a>
                                        </div>
                                    @endif
                                </div>

                                @if ($riwayatAnak->count() > 0)
                                    <div class="overflow-x-auto rounded-xl border border-sky-100 bg-white">
                                        <table class="w-full text-left text-xs">
                                            <thead class="bg-slate-50 border-b border-slate-200 text-[10.5px] uppercase text-slate-500 font-bold">
                                                <tr>
                                                    <th class="px-4 py-2.5">Tanggal Ukur</th>
                                                    <th class="px-4 py-2.5">Usia</th>
                                                    <th class="px-4 py-2.5">BB</th>
                                                    <th class="px-4 py-2.5">TB/PB</th>
                                                    <th class="px-4 py-2.5">LK / LiLA</th>
                                                    <th class="px-4 py-2.5">Status Pertumbuhan</th>
                                                    <th class="px-4 py-2.5">Catatan Klinis</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                @foreach ($riwayatAnak->take(5) as $ukur)
                                                    <tr>
                                                        <td class="px-4 py-2.5 font-bold text-slate-800 whitespace-nowrap">
                                                            {{ $ukur->tanggal_pemeriksaan ? \Carbon\Carbon::parse($ukur->tanggal_pemeriksaan)->translatedFormat('d M Y') : '-' }}
                                                        </td>
                                                        <td class="px-4 py-2.5 whitespace-nowrap">{{ $ukur->usia_bulan }} bln</td>
                                                        <td class="px-4 py-2.5 font-bold text-slate-800 whitespace-nowrap">{{ number_format((float) $ukur->berat_badan, 1) }} kg</td>
                                                        <td class="px-4 py-2.5 font-bold text-slate-800 whitespace-nowrap">{{ number_format((float) $ukur->tinggi_badan, 1) }} cm</td>
                                                        <td class="px-4 py-2.5 whitespace-nowrap">
                                                            {{ $ukur->lingkar_kepala ? number_format((float) $ukur->lingkar_kepala, 1) . ' cm' : '-' }}
                                                            / {{ $ukur->lingkar_lengan_atas ? number_format((float) $ukur->lingkar_lengan_atas, 1) . ' cm' : '-' }}
                                                        </td>
                                                        <td class="px-4 py-2.5 whitespace-nowrap">
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-bold {{ $ukur->status_type === 'normal' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                                                {{ $ukur->status_pertumbuhan ?: '-' }}
                                                            </span>
                                                        </td>
                                                        <td class="px-4 py-2.5 text-slate-600 max-w-xs">{{ $ukur->catatan_klinis ?: '-' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <p class="text-xs text-slate-500 italic">Belum ada catatan pengukuran antropometri untuk {{ $anak->nama }}.</p>
                                @endif
                            </div>
                        @empty
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 text-xs text-slate-500 italic">
                                Belum ada data anak atau balita yang terdaftar pada akun pengguna ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Section 5: Audit Akun -->
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-slate-500">
                    <div>
                        Terdaftar pada: <strong class="text-slate-800">{{ $detail['terdaftar_pada'] }}</strong>
                    </div>
                    <div>
                        Pembaruan terakhir: <strong class="text-slate-800">{{ $detail['diperbarui_pada'] }}</strong>
                    </div>
                </div>
            </div>
        </main>
    </div>
    @include('DashboardAdmin.pengguna._confirm-action-modal')

    <!-- Modal Tambah Data Kehamilan untuk Pasien -->
    <div id="addKehamilanModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs hidden items-center justify-center p-4" onclick="if(event.target === this){ this.classList.add('hidden'); this.classList.remove('flex'); }">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-900">Tambah Data Kehamilan</h3>
                <button type="button" onclick="document.getElementById('addKehamilanModal').classList.add('hidden'); document.getElementById('addKehamilanModal').classList.remove('flex');" class="text-slate-400 hover:text-slate-700">✕</button>
            </div>
            <form action="{{ route('admin.pengguna.kehamilan.store', $pengguna->id) }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status Gravida</label>
                    <input type="text" name="gravida" value="G1P0A0" class="w-full px-3.5 py-2 rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">HPHT <span class="text-rose-500">*</span></label>
                    <input type="date" name="hpht" required max="{{ date('Y-m-d') }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-200">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('addKehamilanModal').classList.add('hidden'); document.getElementById('addKehamilanModal').classList.remove('flex');" class="px-4 py-2 rounded-xl border border-slate-200 font-bold text-slate-600">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#be123c] hover:bg-[#9f1239] text-white font-bold">Simpan Kehamilan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tambah Data Anak untuk Pasien -->
    <div id="addAnakModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs hidden items-center justify-center p-4" onclick="if(event.target === this){ this.classList.add('hidden'); this.classList.remove('flex'); }">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-900">Tambah Data Anak</h3>
                <button type="button" onclick="document.getElementById('addAnakModal').classList.add('hidden'); document.getElementById('addAnakModal').classList.remove('flex');" class="text-slate-400 hover:text-slate-700">✕</button>
            </div>
            <form action="{{ route('admin.pengguna.anak.store', $pengguna->id) }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Anak <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama" required placeholder="Nama lengkap anak" class="w-full px-3.5 py-2 rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jenis Kelamin <span class="text-rose-500">*</span></label>
                    <select name="jenis_kelamin" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200">
                        <option value="">-- Pilih --</option>
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Lahir <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal_lahir" required max="{{ date('Y-m-d') }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-200">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('addAnakModal').classList.add('hidden'); document.getElementById('addAnakModal').classList.remove('flex');" class="px-4 py-2 rounded-xl border border-slate-200 font-bold text-slate-600">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#0369a1] hover:bg-[#075985] text-white font-bold">Simpan Anak</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
