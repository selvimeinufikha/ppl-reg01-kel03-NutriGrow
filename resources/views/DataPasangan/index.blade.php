<!DOCTYPE html>
@php
    $user = $user ?? Auth::user();
    $userName = $user ? $user->name : 'Pengguna';
    \Carbon\Carbon::setLocale('id');

    $pasanganUtama = $pasangans->first();
    $pasanganCount = $pasangans->count();
    $hasPasangan = $pasanganCount > 0;
    $totalAnggota = 1 + $pasanganCount;

    // Cek kelengkapan data ibu dari tabel users
    $missingIbuFields = [];
    if (empty($user?->tanggal_lahir)) $missingIbuFields[] = 'Tanggal Lahir';
    if (empty($user?->golongan_darah)) $missingIbuFields[] = 'Golongan Darah';
    if (empty($user?->pekerjaan)) $missingIbuFields[] = 'Pekerjaan';
    if (empty($user?->nik)) $missingIbuFields[] = 'NIK';
    if (empty($user?->no_kia)) $missingIbuFields[] = 'No. KIA';
    if (empty($user?->no_telepon) && empty($user?->phone)) $missingIbuFields[] = 'No. Telepon';
    if (empty($user?->alamat)) $missingIbuFields[] = 'Alamat';
    $ibuBelumLengkap = count($missingIbuFields) > 0;

    $faskesLabel = $user?->faskes_name
        ?: ($user?->rekomendasi_faskes['fasilitas'][0]['nama'] ?? 'Terhubung Layanan KIA');

    $ibuTglLahirFormatted = $user?->tanggal_lahir
        ? \Carbon\Carbon::parse($user->tanggal_lahir)->locale('id')->translatedFormat('j M Y')
        : null;
    $ibuUsia = $user?->tanggal_lahir
        ? (int) \Carbon\Carbon::parse($user->tanggal_lahir)->age
        : null;
    $ibuKontak = $user?->no_telepon ?: ($user?->phone ?: null);
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Data Pasangan - NutriGrow</title>
    <link rel="icon" type="image/png" href="{{ asset('images/nutrigrow-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] },
                    colors: {
                        brand: { 50:'#fff1f2',100:'#ffe4e6',200:'#fecdd3',300:'#fda4af',400:'#fb7185',500:'#f43f5e',600:'#e11d48',700:'#be123c',800:'#9f1239',900:'#881337' }
                    }
                }
            }
        }
    </script>
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus,
        textarea:-webkit-autofill,
        textarea:-webkit-autofill:hover,
        textarea:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px #ffffff inset !important;
            box-shadow: 0 0 0 1000px #ffffff inset !important;
            -webkit-text-fill-color: #1e293b !important;
            background-color: #ffffff !important;
            transition: background-color 9999s ease-in-out 0s;
        }
    </style>
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-[#f8fafc] flex overflow-hidden selection:bg-brand-500 selection:text-white">

    <!-- SIDEBAR TERPUSAT -->
    @include('components.user-sidebar', ['active' => 'pasangan'])

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col h-full overflow-hidden">

        <!-- TOP NAVBAR / HEADER -->
        <header class="h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between flex-shrink-0 z-20 sticky top-0">
            <div class="flex items-center gap-2 sm:gap-3 flex-wrap text-xs">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100" title="Buka Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <!-- Tanggal Dinamis -->
                <div class="flex items-center gap-1.5 text-slate-600 font-medium">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>{{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM Y') }}</span>
                </div>
            </div>

            <!-- Right: Notifikasi & Avatar Profil -->
            <div class="flex items-center gap-3">
                @include('components.user-notification-bell')
                <a href="{{ route('profil.index') }}" class="flex items-center gap-2 text-xs font-bold text-slate-700 hover:text-brand-700 transition" title="Profil Pengguna">
                    @if ($user?->foto_profil_url)
                        <img src="{{ $user->foto_profil_url }}" class="w-8 h-8 rounded-full object-cover ring-2 ring-pink-100" alt="{{ $userName }}">
                    @else
                        <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-rose-600 via-pink-600 to-rose-500 text-white font-bold text-xs flex items-center justify-center shadow-xs">
                            {{ $user?->inisial ?? strtoupper(substr($userName, 0, 1)) }}
                        </div>
                    @endif
                    <span class="hidden sm:inline">{{ $userName }}</span>
                </a>
            </div>
        </header>

        <!-- MAIN SCROLLABLE CONTENT -->
        <main class="flex-1 overflow-y-auto no-scrollbar p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl w-full mx-auto">

            <!-- Flash Alerts -->
            @if (session('success'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 flex items-center gap-3 shadow-2xs">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="text-xs sm:text-sm font-semibold text-emerald-800">{{ session('success') }}</span>
                </div>
            @endif

            @if (session('info'))
                <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 flex items-center gap-3 shadow-2xs">
                    <svg class="w-5 h-5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="text-xs sm:text-sm font-semibold text-amber-800">{{ session('info') }}</span>
                </div>
            @endif

            @if (session('error') || session('login_error'))
                <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 flex items-center gap-3 shadow-2xs">
                    <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span class="text-xs sm:text-sm font-semibold text-rose-800">{{ session('error') ?: session('login_error') }}</span>
                </div>
            @endif

            @if (isset($errors) && $errors->any())
                <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 shadow-2xs">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <div class="flex-1">
                            <h4 class="text-xs sm:text-sm font-bold text-rose-800">Mohon periksa kembali isian formulir:</h4>
                            <ul class="mt-1 list-disc list-inside text-xs text-rose-700 space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Breadcrumbs -->
            <nav class="flex items-center gap-2 text-xs text-slate-500">
                <a href="{{ route('dashboard.pengguna') }}" class="hover:text-brand-600 flex items-center gap-1.5 transition">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span>Dashboard</span>
                </a>
                <span class="text-slate-300">&rsaquo;</span>
                <span class="text-slate-500">Data Keluarga &amp; Profil</span>
                <span class="text-slate-300">&rsaquo;</span>
                <span class="font-bold text-brand-600">Data Pasangan</span>
            </nav>

            <!-- Title & Contextual Action Button (Hilang otomatis setelah data pasangan terisi) -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-rose-50 border border-rose-100 text-brand-600 flex items-center justify-center flex-shrink-0 shadow-2xs">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Data Ibu &amp; Pasangan</h1>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-xl leading-relaxed">
                            Data ibu terhubung otomatis dari profil Anda. Lengkapi identitas ibu dan satu data pasangan untuk rekam medis keluarga di NutriGrow.
                        </p>
                    </div>
                </div>
                @if (!$hasPasangan)
                    <button type="button" onclick="openTambahPasanganModal()" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-full bg-[#b8235a] hover:bg-[#a01d4d] text-white font-bold text-xs sm:text-sm shadow-md shadow-pink-900/10 transition flex-shrink-0 cursor-pointer">
                        <span class="text-base font-light leading-none">+</span>
                        <span>Lengkapi Data Pasangan</span>
                    </button>
                @endif
            </div>

            <!-- HERO OVERVIEW BANNER: KELUARGA & RINGKASAN REKAM MEDIS -->
            <div class="rounded-3xl bg-gradient-to-r from-sky-50/40 via-white to-pink-50/40 border border-slate-200/80 p-5 lg:p-6 shadow-xs flex flex-col lg:flex-row items-center gap-6">

                <!-- Left: Family Image Container -->
                <div class="relative w-full lg:w-72 h-44 rounded-2xl overflow-hidden flex-shrink-0 shadow-xs border border-pink-100 bg-slate-100">
                    <img
                        src="{{ asset('images/hero-family-organic.png') }}"
                        alt="Keluarga {{ $userName }}"
                        class="w-full h-full object-cover object-center"
                        onerror="this.onerror=null; this.src='{{ asset('images/family-cropped.jpg') }}';"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-900/40 via-transparent to-transparent"></div>
                    <div class="absolute bottom-3 left-3 px-3 py-1 rounded-full bg-[#b8235a]/90 backdrop-blur-md text-white text-[11px] font-bold shadow-xs">
                        Keluarga {{ $userName }}
                    </div>
                </div>

                <!-- Right: Information & Mini Stats -->
                <div class="flex-1 flex flex-col justify-between space-y-4 w-full">
                    <!-- Status Badges -->
                    <div class="flex items-center gap-3 flex-wrap">
                        @if (!$ibuBelumLengkap && $hasPasangan)
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>Data Ibu &amp; Pasangan Lengkap</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-[#b8235a]">
                                <span class="w-2 h-2 rounded-full bg-[#b8235a]"></span>
                                <span>
                                    @if ($ibuBelumLengkap && !$hasPasangan)
                                        Data Ibu &amp; Pasangan Belum Lengkap
                                    @elseif ($ibuBelumLengkap)
                                        Profil Ibu Perlu Dilengkapi
                                    @else
                                        Data Pasangan Belum Dilengkapi
                                    @endif
                                </span>
                            </span>
                        @endif
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-100/80 border border-sky-200/80 text-sky-800 text-xs font-bold">
                            <svg class="w-3.5 h-3.5 text-sky-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            <span>Sinkron Otomatis Profil</span>
                        </span>
                    </div>

                    <!-- Paragraph Description -->
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Identitas ibu diambil langsung dari akun profil Anda, sedangkan data pasangan melengkapi pencatatan antenatal (ANC), golongan darah pendamping, dan tumbuh kembang anak di NutriGrow.
                    </p>

                    <!-- 2 Stat Mini Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <!-- 1. Data Ibu -->
                        <div class="bg-white/95 backdrop-blur-xs rounded-2xl border border-slate-100 p-3 flex items-center gap-3 shadow-2xs">
                            <div class="w-9 h-9 rounded-xl bg-pink-50 text-pink-600 flex items-center justify-center flex-shrink-0 font-bold text-sm">
                                &#9792;
                            </div>
                            <div class="min-w-0">
                                <div class="text-[10px] text-slate-400 font-semibold uppercase">Ibu / Calon Ibu</div>
                                <div class="text-sm font-extrabold text-slate-800 truncate" title="{{ $userName }}">
                                    {{ $userName }}
                                </div>
                            </div>
                        </div>

                        <!-- 3. Data Pasangan -->
                        <div class="bg-white/95 backdrop-blur-xs rounded-2xl border border-slate-100 p-3 flex items-center gap-3 shadow-2xs">
                            <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center flex-shrink-0 font-bold text-sm">
                                &#9794;
                            </div>
                            <div class="min-w-0">
                                <div class="text-[10px] text-slate-400 font-semibold uppercase">Pasangan</div>
                                <div class="text-sm font-extrabold {{ $pasanganUtama ? 'text-slate-800' : 'text-amber-600' }} truncate" title="{{ $pasanganUtama ? $pasanganUtama->nama : 'Belum dilengkapi' }}">
                                    {{ $pasanganUtama ? $pasanganUtama->nama : 'Belum dilengkapi' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- GRID UTAMA 2 KOLOM: KOTAK DATA IBU (KIRI) & SAMPING DATA PASANGAN (KANAN) -->
            <div id="pasanganGrid" class="grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">

                <!-- ========================================================= -->
                <!-- KOTAK 1 (KIRI): DATA IBU (OTOMATIS DARI PROFIL PENGGUNA) -->
                <!-- ========================================================= -->
                <div class="pasangan-card bg-white rounded-3xl border {{ $ibuBelumLengkap ? 'border-pink-200/90' : 'border-slate-200/80' }} shadow-xs hover:shadow-md transition-shadow relative overflow-hidden flex flex-col justify-between">
                    <!-- Top Colored Accent Stripe -->
                    <div class="h-1.5 w-full bg-gradient-to-r from-pink-500 to-rose-500"></div>

                    <!-- Card Body -->
                    <div class="p-6 flex-1">
                        <!-- Card Header: Foto/Avatar, Badges, Nama -->
                        <div class="flex items-start gap-4">
                            @if ($user?->foto_profil_url)
                                <img src="{{ $user->foto_profil_url }}" alt="{{ $userName }}" class="w-12 h-12 rounded-2xl object-cover border border-pink-200 flex-shrink-0">
                            @else
                                <div class="w-12 h-12 rounded-2xl bg-pink-50 text-pink-500 border border-pink-100 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                </div>
                            @endif

                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2.5 py-0.5 rounded-full bg-pink-50 text-pink-700 border border-pink-200 text-[11px] font-bold">
                                        Ibu / Calon Ibu
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                                        Dari Profil
                                    </span>
                                    @if ($user?->golongan_darah)
                                        <span class="px-2.5 py-0.5 rounded-full bg-slate-50 text-slate-700 border border-slate-200 text-[11px] font-bold">
                                            Gol. {{ $user->golongan_darah }}
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-bold">
                                            Gol. Darah Belum Diisi
                                        </span>
                                    @endif
                                </div>

                                <h3 class="font-extrabold text-base sm:text-lg text-slate-900 leading-tight mt-1.5 truncate" title="{{ $userName }}">
                                    {{ $userName }}
                                </h3>
                            </div>
                        </div>

                        <!-- Info Grid -->
                        <div class="grid grid-cols-2 gap-4 mt-5 pt-4 border-t border-slate-100">
                            <div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                                    TANGGAL LAHIR &amp; USIA
                                </div>
                                @if ($ibuTglLahirFormatted)
                                    <div class="text-xs font-semibold text-slate-800 leading-snug">
                                        {{ $ibuTglLahirFormatted }}
                                        <span class="text-rose-500 font-bold">({{ $ibuUsia }} thn)</span>
                                    </div>
                                @else
                                    <div class="text-xs font-semibold text-amber-600">Belum dilengkapi</div>
                                @endif
                            </div>

                            <div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                                    PEKERJAAN
                                </div>
                                <div class="text-xs font-semibold {{ $user?->pekerjaan ? 'text-slate-800' : 'text-amber-600' }} leading-snug truncate" title="{{ $user?->pekerjaan ?? 'Belum dilengkapi' }}">
                                    {{ $user?->pekerjaan ?: 'Belum dilengkapi' }}
                                </div>
                            </div>

                            <div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                                    NIK / NO. KIA
                                </div>
                                <div class="text-xs font-semibold {{ ($user?->nik || $user?->no_kia) ? 'text-slate-800' : 'text-amber-600' }} leading-snug truncate">
                                    @if ($user?->nik || $user?->no_kia)
                                        {{ $user?->nik ?: '-' }} {{ $user?->no_kia ? '/ ' . $user->no_kia : '' }}
                                    @else
                                        Belum dilengkapi
                                    @endif
                                </div>
                            </div>

                            <div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                                    NO. TELEPON
                                </div>
                                <div class="text-xs font-semibold {{ $ibuKontak ? 'text-slate-800' : 'text-amber-600' }} leading-snug truncate">
                                    {{ $ibuKontak ?: 'Belum dilengkapi' }}
                                </div>
                            </div>
                        </div>

                        @if ($ibuBelumLengkap)
                            <div class="mt-3 px-3.5 py-2 rounded-xl bg-amber-50/80 border border-amber-200/80 text-[11px] text-amber-800 font-medium">
                                Belum lengkap: <span class="font-bold">{{ implode(', ', $missingIbuFields) }}</span>
                            </div>
                        @endif

                        <!-- Meta -->
                        <div class="flex items-center justify-between text-[11px] text-slate-400 mt-4 pt-3 border-t border-slate-100">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full {{ $ibuBelumLengkap ? 'bg-amber-400' : 'bg-emerald-500' }}"></span>
                                <span>{{ $ibuBelumLengkap ? 'Profil Sebagian Terisi' : 'Data Ibu Lengkap' }}</span>
                            </div>
                            <span>Diperbarui {{ $user?->updated_at ? $user->updated_at->locale('id')->diffForHumans() : 'Baru saja' }}</span>
                        </div>
                    </div>

                    <!-- Card Footer Actions: Detail, Edit, + Lengkapi Data Ibu -->
                    <div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex flex-wrap items-center gap-2">
                        <button type="button" onclick="openDetailIbuModal()"
                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs border border-slate-200 transition cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <span>Lihat</span>
                        </button>

                        <button type="button" onclick="openLengkapiIbuModal()"
                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs border border-slate-200 transition cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                            </svg>
                            <span>Edit</span>
                        </button>

                        <button type="button" onclick="openLengkapiIbuModal()"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#b8235a] hover:bg-[#a01d4d] text-white font-bold text-xs shadow-sm transition cursor-pointer">
                            <span>+ Lengkapi Data Ibu</span>
                        </button>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- KOTAK 2 (KANAN / SAMPING DATA IBU): DATA PASANGAN         -->
                <!-- ========================================================= -->
                @if (!$hasPasangan)
                    <!-- Empty Partner Card dengan tombol + Lengkapi Data Pasangan -->
                    <div class="bg-white rounded-3xl border-2 border-dashed border-sky-200 shadow-xs relative overflow-hidden flex flex-col justify-between p-6 sm:p-8 text-center">
                        <div class="flex-1 flex flex-col items-center justify-center py-4">
                            <div class="w-16 h-16 rounded-2xl bg-sky-50 border border-sky-100 text-sky-600 flex items-center justify-center mb-4">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                                </svg>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[11px] font-bold mb-3">
                                Data Pasangan Belum Diisi
                            </span>
                            <h3 class="text-lg font-extrabold text-slate-900">Data Pasangan (Pendamping)</h3>
                            <p class="text-xs sm:text-sm text-slate-500 mt-2 max-w-sm leading-relaxed">
                                Tambahkan data pasangan (suami/istri) seperti tanggal lahir, pekerjaan, dan golongan darah untuk melengkapi profil keluarga.
                            </p>
                        </div>

                        <div class="pt-4 border-t border-slate-100">
                            <button type="button" onclick="openTambahPasanganModal()"
                                class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-[#b8235a] hover:bg-[#a01d4d] text-white font-bold text-xs sm:text-sm shadow-md shadow-pink-900/10 transition cursor-pointer">
                                <span class="text-base font-light leading-none">+</span>
                                <span>Lengkapi Data Pasangan</span>
                            </button>
                        </div>
                    </div>
                @else
                    @foreach ($pasangans as $p)
                        @php
                            $roleRaw = strtolower($p->status_pasangan ?? $p->hubungan ?? '');
                            $isIbu = in_array($roleRaw, ['istri', 'calon_istri', 'ibu', 'calon_ibu']);
                            $roleLabel = $isIbu ? 'Ibu / Calon Ibu' : 'Ayah / Calon Ayah';
                            $golDarah = $p->golongan_darah;
                        @endphp

                        <div class="pasangan-card bg-white rounded-3xl border border-slate-200/80 shadow-xs hover:shadow-md transition-shadow relative overflow-hidden flex flex-col justify-between">
                            <!-- Top Colored Accent Stripe -->
                            <div class="h-1.5 w-full {{ $isIbu ? 'bg-gradient-to-r from-pink-500 to-rose-500' : 'bg-gradient-to-r from-sky-500 to-blue-600' }}"></div>

                            <!-- Card Body -->
                            <div class="p-6 flex-1">
                                <!-- Card Header: Icon, Badges, Name -->
                                <div class="flex items-start gap-4">
                                    <div class="w-12 h-12 rounded-2xl {{ $isIbu ? 'bg-pink-50 text-pink-500 border border-pink-100' : 'bg-sky-50 text-sky-500 border border-sky-100' }} flex items-center justify-center flex-shrink-0">
                                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                                        </svg>
                                    </div>

                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="px-2.5 py-0.5 rounded-full {{ $isIbu ? 'bg-pink-50 text-pink-700 border border-pink-200' : 'bg-sky-50 text-sky-700 border border-sky-200' }} text-[11px] font-bold">
                                                {{ $roleLabel }}
                                            </span>
                                            <span class="px-2.5 py-0.5 rounded-full {{ $golDarah ? 'bg-slate-50 text-slate-600 border border-slate-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }} text-[11px] font-bold">
                                                {{ $golDarah ? 'Gol. ' . $golDarah : 'Gol. Darah Belum Diisi' }}
                                            </span>
                                        </div>

                                        <h3 class="font-extrabold text-base sm:text-lg text-slate-900 leading-tight mt-1.5 truncate" title="{{ $p->nama }}">
                                            {{ $p->nama }}
                                        </h3>
                                    </div>
                                </div>

                                <!-- Info Grid -->
                                <div class="grid grid-cols-2 gap-4 mt-5 pt-4 border-t border-slate-100">
                                    <div>
                                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                                            TANGGAL LAHIR &amp; USIA
                                        </div>
                                        <div class="text-xs font-semibold text-slate-800 leading-snug">
                                            {{ $p->tanggal_lahir_formatted }}
                                            @if ($p->usia)
                                                <span class="text-rose-500 font-bold">({{ $p->usia }} thn)</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div>
                                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                                            PEKERJAAN
                                        </div>
                                        <div class="text-xs font-semibold {{ $p->pekerjaan ? 'text-slate-800' : 'text-amber-600' }} leading-snug truncate" title="{{ $p->pekerjaan ?? 'Belum dilengkapi' }}">
                                            {{ $p->pekerjaan ?: 'Belum dilengkapi' }}
                                        </div>
                                    </div>

                                    <div>
                                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                                            NIK
                                        </div>
                                        <div class="text-xs font-semibold {{ $p->nik ? 'text-slate-800' : 'text-amber-600' }} leading-snug truncate">
                                            {{ $p->nik ?: 'Belum dilengkapi' }}
                                        </div>
                                    </div>

                                    <div>
                                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                                            NO. TELEPON
                                        </div>
                                        <div class="text-xs font-semibold {{ $p->no_telepon ? 'text-slate-800' : 'text-amber-600' }} leading-snug truncate">
                                            {{ $p->no_telepon ?: 'Belum dilengkapi' }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Connected Pill -->
                                <div class="mt-4 px-3.5 py-2.5 rounded-xl bg-sky-50/70 border border-sky-100/80 flex items-center gap-2 text-xs text-sky-900 font-medium">
                                    <svg class="w-4 h-4 text-sky-500 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                    </svg>
                                    <span class="truncate">Pendamping Utama Keluarga &amp; Donor Siaga</span>
                                </div>

                                <!-- Status & Pembaruan Footer Meta -->
                                <div class="flex items-center justify-between text-[11px] text-slate-400 mt-4 pt-3 border-t border-slate-100">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                        <span>Data Pasangan Terisi</span>
                                    </div>
                                    <span>Diperbarui {{ $p->updated_at ? $p->updated_at->locale('id')->diffForHumans() : 'Baru saja' }}</span>
                                </div>
                            </div>

                            <!-- Card Footer Actions: Lihat/Detail, Edit, Hapus -->
                            <div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex items-center gap-2.5">
                                @php
                                    $pasanganPayload = [
                                        'action' => route('pasangan.update', $p->id),
                                        'nama' => $p->nama,
                                        'tanggal_lahir' => $p->tanggal_lahir ? $p->tanggal_lahir->format('Y-m-d') : '',
                                        'tanggal_lahir_label' => $p->tanggal_lahir ? $p->tanggal_lahir_formatted . ($p->usia ? ' (' . $p->usia . ' thn)' : '') : 'Belum dilengkapi',
                                        'golongan_darah' => $p->golongan_darah ?? '',
                                        'pekerjaan' => $p->pekerjaan ?? '',
                                        'no_telepon' => $p->no_telepon ?? '',
                                        'nik' => $p->nik ?? '',
                                        'alamat' => $p->alamat ?? '',
                                    ];
                                @endphp
                                <button type="button" onclick='openDetailPasanganModal(@json($pasanganPayload))'
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs border border-slate-200 transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>Lihat</span>
                                </button>

                                <button type="button" onclick='openEditPasanganModal(@json($pasanganPayload))'
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs border border-slate-200 transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                    </svg>
                                    <span>Edit</span>
                                </button>

                                <button type="button" onclick="openDeleteModal('{{ route('pasangan.destroy', $p->id) }}', '{{ addslashes($p->nama) }}')"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs border border-rose-200 transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

        </main>
    </div>

    <!-- MODAL DETAIL DATA IBU -->
    <div id="detailIbuModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div class="relative w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-slate-200/80 p-6 sm:p-7 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between gap-3 mb-5">
                <h3 class="text-lg font-extrabold text-slate-900">Detail Data Ibu</h3>
                <button type="button" onclick="closeDetailIbuModal()" class="p-2 rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-600 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="p-3.5 rounded-2xl bg-white border border-slate-200">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">Nama Lengkap</span>
                    <span class="font-bold text-slate-900">{{ $userName }}</span>
                </div>
                <div class="p-3.5 rounded-2xl bg-white border border-slate-200">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">Email Akun</span>
                    <span class="font-bold text-slate-900">{{ $user?->email ?? '-' }}</span>
                </div>
                <div class="p-3.5 rounded-2xl bg-white border border-slate-200">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">Tanggal Lahir</span>
                    <span class="font-bold {{ $ibuTglLahirFormatted ? 'text-slate-900' : 'text-amber-600' }}">
                        {{ $ibuTglLahirFormatted ? $ibuTglLahirFormatted . ' (' . $ibuUsia . ' thn)' : 'Belum dilengkapi' }}
                    </span>
                </div>
                <div class="p-3.5 rounded-2xl bg-white border border-slate-200">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">Golongan Darah</span>
                    <span class="font-bold {{ $user?->golongan_darah ? 'text-slate-900' : 'text-amber-600' }}">
                        {{ $user?->golongan_darah ?: 'Belum dilengkapi' }}
                    </span>
                </div>
                <div class="p-3.5 rounded-2xl bg-white border border-slate-200">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">Pekerjaan</span>
                    <span class="font-bold {{ $user?->pekerjaan ? 'text-slate-900' : 'text-amber-600' }}">
                        {{ $user?->pekerjaan ?: 'Belum dilengkapi' }}
                    </span>
                </div>
                <div class="p-3.5 rounded-2xl bg-white border border-slate-200">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">No. Telepon</span>
                    <span class="font-bold {{ $ibuKontak ? 'text-slate-900' : 'text-amber-600' }}">
                        {{ $ibuKontak ?: 'Belum dilengkapi' }}
                    </span>
                </div>
                <div class="p-3.5 rounded-2xl bg-white border border-slate-200">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">NIK</span>
                    <span class="font-bold {{ $user?->nik ? 'text-slate-900' : 'text-amber-600' }}">
                        {{ $user?->nik ?: 'Belum dilengkapi' }}
                    </span>
                </div>
                <div class="p-3.5 rounded-2xl bg-white border border-slate-200">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">No. Buku KIA</span>
                    <span class="font-bold {{ $user?->no_kia ? 'text-slate-900' : 'text-amber-600' }}">
                        {{ $user?->no_kia ?: 'Belum dilengkapi' }}
                    </span>
                </div>
                <div class="sm:col-span-2 p-3.5 rounded-2xl bg-white border border-slate-200">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">Alamat Domisili</span>
                    <span class="font-bold {{ $user?->alamat ? 'text-slate-900' : 'text-amber-600' }}">
                        {{ $user?->alamat ?: 'Belum dilengkapi' }}
                    </span>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 mt-6 pt-4 border-t border-slate-100">
                <a href="{{ route('profil.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition">
                    Buka Halaman Profil
                </a>
                <button type="button" onclick="closeDetailIbuModal(); openLengkapiIbuModal();" class="px-4 py-2.5 rounded-xl bg-[#b8235a] hover:bg-[#a01d4d] text-white font-bold text-xs shadow-sm transition cursor-pointer">
                    + Lengkapi Data Ibu
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL LENGKAPI / EDIT DATA IBU -->
    <div id="lengkapiIbuModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div class="relative w-full max-w-xl bg-white rounded-3xl shadow-2xl border border-slate-200/80 p-6 sm:p-7 max-h-[92vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3 mb-5">
                <div>
                    <span class="px-2.5 py-0.5 rounded-full bg-pink-50 text-brand-700 border border-pink-200 text-[11px] font-bold">
                        Identitas Ibu / Calon Ibu
                    </span>
                    <h3 class="text-lg font-extrabold text-slate-900 mt-2">Lengkapi Data Ibu</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Lengkapi golongan darah, tanggal lahir, pekerjaan, dan identitas ibu yang masih kosong.</p>
                </div>
                <button type="button" onclick="closeLengkapiIbuModal()" class="p-2 rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-600 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ route('pasangan.update-ibu') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_form_type" value="ibu">

                @if ($errors->any() && old('_form_type') === 'ibu')
                    <div class="rounded-2xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-700">
                        <p class="font-bold text-rose-800 mb-1">Gagal menyimpan data ibu:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="ibu_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Nama Lengkap Ibu <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="ibu_name" name="name" value="{{ old('_form_type') === 'ibu' ? old('name') : $userName }}" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                    </div>

                    <div>
                        <label for="ibu_tanggal_lahir" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Tanggal Lahir
                        </label>
                        <input type="date" id="ibu_tanggal_lahir" name="tanggal_lahir"
                            max="{{ date('Y-m-d', strtotime('-1 day')) }}"
                            value="{{ old('_form_type') === 'ibu' ? old('tanggal_lahir') : ($user?->tanggal_lahir ? \Carbon\Carbon::parse($user->tanggal_lahir)->format('Y-m-d') : '') }}"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                    </div>

                    <div>
                        <label for="ibu_golongan_darah_trigger" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Golongan Darah
                        </label>
                        @php $selectedGoldarIbu = old('_form_type') === 'ibu' ? old('golongan_darah') : ($user?->golongan_darah ?? ''); @endphp
                        <x-goldar-dropdown id="ibu_golongan_darah" name="golongan_darah" :value="$selectedGoldarIbu" placeholder="-- Pilih Golongan Darah --" />
                    </div>

                    <div>
                        <label for="ibu_pekerjaan" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Pekerjaan
                        </label>
                        <input type="text" id="ibu_pekerjaan" name="pekerjaan"
                            value="{{ old('_form_type') === 'ibu' ? old('pekerjaan') : ($user?->pekerjaan ?? '') }}"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                    </div>

                    <div>
                        <label for="ibu_no_telepon" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            No. Telepon / WhatsApp
                        </label>
                        <input type="text" id="ibu_no_telepon" name="no_telepon" maxlength="20"
                            value="{{ old('_form_type') === 'ibu' ? old('no_telepon') : ($ibuKontak ?? '') }}"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                    </div>

                    <div>
                        <label for="ibu_nik" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            NIK
                        </label>
                        <input type="text" id="ibu_nik" name="nik" maxlength="20"
                            value="{{ old('_form_type') === 'ibu' ? old('nik') : ($user?->nik ?? '') }}"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                    </div>

                    <div>
                        <label for="ibu_no_kia" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            No. Buku KIA
                        </label>
                        <input type="text" id="ibu_no_kia" name="no_kia" maxlength="30"
                            value="{{ old('_form_type') === 'ibu' ? old('no_kia') : ($user?->no_kia ?? '') }}"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="ibu_alamat" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Alamat Domisili
                        </label>
                        <textarea id="ibu_alamat" name="alamat" rows="2"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">{{ old('_form_type') === 'ibu' ? old('alamat') : ($user?->alamat ?? '') }}</textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeLengkapiIbuModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#b8235a] hover:bg-[#a01d4d] text-white font-bold text-xs shadow-sm transition cursor-pointer">
                        Simpan Data Ibu
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if (!$hasPasangan)
        <!-- MODAL LENGKAPI DATA PASANGAN (Hanya tersedia saat pasangan belum diisi) -->
        <div id="tambahPasanganModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="relative w-full max-w-xl bg-white rounded-3xl shadow-2xl border border-slate-200/80 p-6 sm:p-7 max-h-[92vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 mb-5">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[11px] font-bold">
                            Identitas Ayah / Calon Ayah
                        </span>
                        <h3 class="text-lg font-extrabold text-slate-900 mt-2">Lengkapi Data Pasangan</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Lengkapi golongan darah, tanggal lahir, pekerjaan, dan identitas pasangan.</p>
                    </div>
                    <button type="button" onclick="closeTambahPasanganModal()" class="p-2 rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-600 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('pasangan.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_form_type" value="pasangan">

                    @if ($errors->any() && old('_form_type') === 'pasangan')
                        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-700">
                            <p class="font-bold text-rose-800 mb-1">Gagal menyimpan data pasangan:</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="pasangan_nama" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Nama Lengkap Pasangan <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" id="pasangan_nama" name="nama" value="{{ old('_form_type') === 'pasangan' ? old('nama') : '' }}" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                        </div>

                        <div>
                            <label for="pasangan_tanggal_lahir" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Tanggal Lahir <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" id="pasangan_tanggal_lahir" name="tanggal_lahir"
                                max="{{ date('Y-m-d', strtotime('-1 day')) }}"
                                value="{{ old('_form_type') === 'pasangan' ? old('tanggal_lahir') : '' }}" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                        </div>

                        <div>
                            <label for="pasangan_status" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Status Pasangan
                            </label>
                            @php $oldStatusPasangan = old('_form_type') === 'pasangan' ? old('status_pasangan', 'suami') : 'suami'; @endphp
                            <select id="pasangan_status" name="status_pasangan"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                                <option value="suami" {{ $oldStatusPasangan === 'suami' ? 'selected' : '' }}>Suami</option>
                                <option value="calon_suami" {{ $oldStatusPasangan === 'calon_suami' ? 'selected' : '' }}>Calon Suami</option>
                                <option value="istri" {{ $oldStatusPasangan === 'istri' ? 'selected' : '' }}>Istri</option>
                                <option value="calon_istri" {{ $oldStatusPasangan === 'calon_istri' ? 'selected' : '' }}>Calon Istri</option>
                            </select>
                        </div>

                        <div>
                            <label for="pasangan_golongan_darah_trigger" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Golongan Darah
                            </label>
                            @php $oldGoldarPasangan = old('_form_type') === 'pasangan' ? old('golongan_darah') : ''; @endphp
                            <x-goldar-dropdown id="pasangan_golongan_darah" name="golongan_darah" :value="$oldGoldarPasangan" placeholder="-- Pilih Golongan Darah --" />
                        </div>

                        <div>
                            <label for="pasangan_pekerjaan" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Pekerjaan
                            </label>
                            <input type="text" id="pasangan_pekerjaan" name="pekerjaan"
                                value="{{ old('_form_type') === 'pasangan' ? old('pekerjaan') : '' }}"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                        </div>

                        <div>
                            <label for="pasangan_no_telepon" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                No. Telepon / WhatsApp
                            </label>
                            <input type="text" id="pasangan_no_telepon" name="no_telepon" maxlength="20"
                                value="{{ old('_form_type') === 'pasangan' ? old('no_telepon') : '' }}"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                        </div>

                        <div>
                            <label for="pasangan_nik" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                NIK
                            </label>
                            <input type="text" id="pasangan_nik" name="nik" maxlength="20"
                                value="{{ old('_form_type') === 'pasangan' ? old('nik') : '' }}"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="pasangan_alamat" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Alamat Domisili
                            </label>
                            <textarea id="pasangan_alamat" name="alamat" rows="2"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">{{ old('_form_type') === 'pasangan' ? old('alamat') : '' }}</textarea>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                        <button type="button" onclick="closeTambahPasanganModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#b8235a] hover:bg-[#a01d4d] text-white font-bold text-xs shadow-sm transition cursor-pointer">
                            Simpan Data Pasangan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($hasPasangan)
        <!-- MODAL DETAIL DATA PASANGAN -->
        <div id="detailPasanganModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="relative w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-slate-200/80 p-6 sm:p-7 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between gap-3 mb-5">
                    <h3 class="text-lg font-extrabold text-slate-900">Detail Data Pasangan</h3>
                    <button type="button" onclick="closeDetailPasanganModal()" class="p-2 rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-600 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="sm:col-span-2 p-3.5 rounded-2xl bg-white border border-slate-200">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">Nama Lengkap Pasangan</span>
                        <span id="detail_pasangan_nama" class="font-bold text-slate-900">-</span>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-white border border-slate-200">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">Tanggal Lahir</span>
                        <span id="detail_pasangan_tanggal_lahir" class="font-bold text-slate-900">-</span>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-white border border-slate-200">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">Golongan Darah</span>
                        <span id="detail_pasangan_golongan_darah" class="font-bold text-slate-900">-</span>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-white border border-slate-200">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">Pekerjaan</span>
                        <span id="detail_pasangan_pekerjaan" class="font-bold text-slate-900">-</span>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-white border border-slate-200">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">No. Telepon / WhatsApp</span>
                        <span id="detail_pasangan_no_telepon" class="font-bold text-slate-900">-</span>
                    </div>
                    <div class="sm:col-span-2 p-3.5 rounded-2xl bg-white border border-slate-200">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">NIK</span>
                        <span id="detail_pasangan_nik" class="font-bold text-slate-900">-</span>
                    </div>
                    <div class="sm:col-span-2 p-3.5 rounded-2xl bg-white border border-slate-200">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block mb-0.5">Alamat Domisili</span>
                        <span id="detail_pasangan_alamat" class="font-bold text-slate-900">-</span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 mt-6 pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeDetailPasanganModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition cursor-pointer">
                        Tutup
                    </button>
                    <button type="button" onclick="switchDetailToEditPasangan()" class="px-4 py-2.5 rounded-xl bg-[#b8235a] hover:bg-[#a01d4d] text-white font-bold text-xs shadow-sm transition cursor-pointer">
                        Ubah Data
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL EDIT DATA PASANGAN -->
        <div id="editPasanganModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="relative w-full max-w-xl bg-white rounded-3xl shadow-2xl border border-slate-200/80 p-6 sm:p-7 max-h-[92vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 mb-5">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[11px] font-bold">
                            Identitas Ayah / Calon Ayah
                        </span>
                        <h3 class="text-lg font-extrabold text-slate-900 mt-2">Ubah Data Pasangan</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Perbarui informasi pasangan agar selalu sesuai dengan kondisi terbaru.</p>
                    </div>
                    <button type="button" onclick="closeEditPasanganModal()" class="p-2 rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-600 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form id="editPasanganForm" method="POST" action="{{ old('_form_type') === 'edit_pasangan' ? old('_edit_action') : '' }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form_type" value="edit_pasangan">
                    <input type="hidden" id="edit_pasangan_action" name="_edit_action" value="{{ old('_form_type') === 'edit_pasangan' ? old('_edit_action') : '' }}">

                    @if ($errors->any() && old('_form_type') === 'edit_pasangan')
                        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-700">
                            <p class="font-bold text-rose-800 mb-1">Gagal memperbarui data pasangan:</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="edit_pasangan_nama" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Nama Lengkap Pasangan <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" id="edit_pasangan_nama" name="nama"
                                value="{{ old('_form_type') === 'edit_pasangan' ? old('nama') : '' }}" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                        </div>

                        <div>
                            <label for="edit_pasangan_tanggal_lahir" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Tanggal Lahir <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" id="edit_pasangan_tanggal_lahir" name="tanggal_lahir"
                                max="{{ date('Y-m-d', strtotime('-1 day')) }}"
                                value="{{ old('_form_type') === 'edit_pasangan' ? old('tanggal_lahir') : '' }}" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                        </div>

                        <div>
                            <label for="edit_pasangan_golongan_darah_trigger" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Golongan Darah
                            </label>
                            @php $oldEditGoldar = old('_form_type') === 'edit_pasangan' ? old('golongan_darah') : ''; @endphp
                            <x-goldar-dropdown id="edit_pasangan_golongan_darah" name="golongan_darah" :value="$oldEditGoldar" placeholder="-- Pilih Golongan Darah --" />
                        </div>

                        <div>
                            <label for="edit_pasangan_pekerjaan" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Pekerjaan
                            </label>
                            <input type="text" id="edit_pasangan_pekerjaan" name="pekerjaan"
                                value="{{ old('_form_type') === 'edit_pasangan' ? old('pekerjaan') : '' }}"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                        </div>

                        <div>
                            <label for="edit_pasangan_no_telepon" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                No. Telepon / WhatsApp
                            </label>
                            <input type="text" id="edit_pasangan_no_telepon" name="no_telepon" maxlength="20"
                                value="{{ old('_form_type') === 'edit_pasangan' ? old('no_telepon') : '' }}"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="edit_pasangan_nik" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                NIK
                            </label>
                            <input type="text" id="edit_pasangan_nik" name="nik" maxlength="20"
                                value="{{ old('_form_type') === 'edit_pasangan' ? old('nik') : '' }}"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="edit_pasangan_alamat" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Alamat Domisili
                            </label>
                            <textarea id="edit_pasangan_alamat" name="alamat" rows="2"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:border-brand-500">{{ old('_form_type') === 'edit_pasangan' ? old('alamat') : '' }}</textarea>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                        <button type="button" onclick="closeEditPasanganModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#b8235a] hover:bg-[#a01d4d] text-white font-bold text-xs shadow-sm transition cursor-pointer">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL KONFIRMASI PENGHAPUSAN (PBI-003) -->
    <div id="deleteModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div class="relative w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200/80 p-6 transform transition-all">
            <div class="flex items-center gap-3.5 mb-4">
                <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Konfirmasi Hapus Data</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Tindakan ini memerlukan persetujuan Anda</p>
                </div>
            </div>

            <p class="text-sm text-slate-600 leading-relaxed mb-6">
                Apakah Anda yakin ingin menghapus data pasangan <strong id="deleteTargetName" class="text-slate-900"></strong>? Data yang dihapus tidak dapat dipulihkan kembali.
            </p>

            <form id="deleteForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="flex items-center justify-end gap-3">
                    <button type="button" onclick="closeDeleteModal()" class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white font-bold text-xs shadow-md shadow-rose-500/20 transition cursor-pointer">
                        Ya, Hapus Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- SCRIPTS: MODALS -->
    <script>
        function openDetailIbuModal() {
            document.getElementById('detailIbuModal')?.classList.remove('hidden');
        }
        function closeDetailIbuModal() {
            document.getElementById('detailIbuModal')?.classList.add('hidden');
        }

        function openLengkapiIbuModal() {
            document.getElementById('lengkapiIbuModal')?.classList.remove('hidden');
        }
        function closeLengkapiIbuModal() {
            document.getElementById('lengkapiIbuModal')?.classList.add('hidden');
        }

        function openTambahPasanganModal() {
            document.getElementById('tambahPasanganModal')?.classList.remove('hidden');
        }
        function closeTambahPasanganModal() {
            document.getElementById('tambahPasanganModal')?.classList.add('hidden');
        }

        let currentDetailPasanganData = null;

        function openDetailPasanganModal(data) {
            currentDetailPasanganData = data;
            const setText = (id, val) => {
                const el = document.getElementById(id);
                if (!el) return;
                const hasVal = Boolean(val && String(val).trim() !== '');
                el.textContent = hasVal ? val : 'Belum dilengkapi';
                el.className = hasVal ? 'font-bold text-slate-900' : 'font-bold text-amber-600';
            };
            setText('detail_pasangan_nama', data.nama);
            setText('detail_pasangan_tanggal_lahir', data.tanggal_lahir_label);
            setText('detail_pasangan_golongan_darah', data.golongan_darah);
            setText('detail_pasangan_pekerjaan', data.pekerjaan);
            setText('detail_pasangan_no_telepon', data.no_telepon);
            setText('detail_pasangan_nik', data.nik);
            setText('detail_pasangan_alamat', data.alamat);

            document.getElementById('detailPasanganModal')?.classList.remove('hidden');
        }
        function closeDetailPasanganModal() {
            document.getElementById('detailPasanganModal')?.classList.add('hidden');
        }
        function switchDetailToEditPasangan() {
            closeDetailPasanganModal();
            if (currentDetailPasanganData) {
                openEditPasanganModal(currentDetailPasanganData);
            }
        }

        function openEditPasanganModal(data) {
            const form = document.getElementById('editPasanganForm');
            if (form && data.action) {
                form.action = data.action;
            }
            const actionInput = document.getElementById('edit_pasangan_action');
            if (actionInput) actionInput.value = data.action || '';
            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val || '';
            };
            setVal('edit_pasangan_nama', data.nama);
            setVal('edit_pasangan_tanggal_lahir', data.tanggal_lahir);
            setVal('edit_pasangan_pekerjaan', data.pekerjaan);
            setVal('edit_pasangan_no_telepon', data.no_telepon);
            setVal('edit_pasangan_nik', data.nik);
            setVal('edit_pasangan_alamat', data.alamat);

            const goldar = data.golongan_darah || '';
            if (typeof selectGoldarOption === 'function') {
                selectGoldarOption('edit_pasangan_golongan_darah', goldar, goldar || '-- Pilih Golongan Darah --');
            }

            document.getElementById('editPasanganModal')?.classList.remove('hidden');
        }
        function closeEditPasanganModal() {
            document.getElementById('editPasanganModal')?.classList.add('hidden');
        }

        function openDeleteModal(actionUrl, nama) {
            document.getElementById('deleteForm').action = actionUrl;
            document.getElementById('deleteTargetName').textContent = nama;
            document.getElementById('deleteModal').classList.remove('hidden');
        }
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }

        @if (isset($errors) && $errors->any())
            document.addEventListener('DOMContentLoaded', function () {
                const formType = @json(old('_form_type'));
                if (formType === 'ibu') {
                    openLengkapiIbuModal();
                } else if (formType === 'pasangan') {
                    openTambahPasanganModal();
                } else if (formType === 'edit_pasangan') {
                    document.getElementById('editPasanganModal')?.classList.remove('hidden');
                }
            });
        @endif
    </script>
</body>
</html>
