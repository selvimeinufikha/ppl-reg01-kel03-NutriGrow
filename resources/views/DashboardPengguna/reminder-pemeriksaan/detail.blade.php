<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Detail Jadwal Pemeriksaan - NutriGrow | Pemantauan Kesehatan Ibu &amp; Anak</title>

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
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-[#f8fafc] flex overflow-hidden selection:bg-brand-500 selection:text-white">

    @include('components.user-sidebar', ['active' => 'reminder'])

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col h-full overflow-hidden">

        <!-- TOP NAVBAR -->
        <header class="h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between flex-shrink-0 z-20">
            <div class="flex items-center gap-2 sm:gap-3 flex-wrap text-xs">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100" title="Buka Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-50 border border-slate-200/80 text-slate-600 font-medium">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>{{ $tanggalHariIni }}</span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                @include('components.user-notification-bell')
                <a href="{{ Route::has('profil.index') ? route('profil.index') : 'javascript:void(0)' }}" class="flex items-center gap-2 text-xs font-bold text-slate-700 hover:text-brand-700 transition" title="Profil Pengguna">
                    @if ($user && $user->foto_profil_url)
                        <img src="{{ $user->foto_profil_url }}" alt="{{ $userName }}" class="w-8 h-8 rounded-full object-cover ring-2 ring-pink-100 shadow-xs">
                    @else
                        <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-brand-700 to-pink-500 text-white font-bold text-xs flex items-center justify-center shadow-xs">
                            {{ $user ? $user->inisial : strtoupper(substr($userName, 0, 1)) }}
                        </div>
                    @endif
                    <span class="hidden sm:inline">{{ $userName }}</span>
                </a>
            </div>
        </header>

        <!-- SCROLLABLE PAGE CONTENT -->
        <main class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-8 py-6 space-y-6 max-w-5xl w-full mx-auto">

            <!-- Breadcrumb & Back Link -->
            <div class="flex items-center justify-between flex-wrap gap-3">
                <nav class="flex items-center gap-2 text-xs text-slate-400 font-medium">
                    <a href="{{ route('dashboard.pengguna') }}" class="hover:text-slate-600 transition">Dashboard</a>
                    <span>&rsaquo;</span>
                    <a href="{{ route('reminder-pemeriksaan.index') }}" class="hover:text-slate-600 transition">Reminder Pemeriksaan</a>
                    <span>&rsaquo;</span>
                    <span class="text-brand-700 font-bold">Detail Jadwal Pemeriksaan</span>
                </nav>

                <a href="{{ route('reminder-pemeriksaan.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white hover:bg-pink-50 border border-pink-200 text-brand-700 text-xs font-bold transition shadow-2xs">
                    <span>&larr; Kembali ke Daftar Jadwal</span>
                </a>
            </div>

            <!-- Main Detail Card -->
            <section class="rounded-3xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="bg-gradient-to-r from-rose-50/90 via-pink-50/80 to-indigo-50/60 border-b border-pink-100/90 p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-3 py-0.5 rounded-full text-xs font-extrabold {{ $jadwal['status_tab'] === 'segera' ? 'bg-brand-600 text-white' : ($jadwal['status_tab'] === 'terlewat' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                {{ ucfirst($jadwal['status_tab']) }}
                            </span>
                            <span class="px-3 py-0.5 rounded-full bg-white text-brand-700 border border-pink-200 text-xs font-bold">
                                {{ $jadwal['label_sisa'] }}
                            </span>
                        </div>
                        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                            {{ $jadwal['judul'] }}
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-600">
                            Sasaran Pemeriksaan: <strong class="text-slate-900">{{ $jadwal['sasaran'] }}</strong>
                        </p>
                    </div>
                </div>

                <div class="p-6 sm:p-8 space-y-6">
                    <!-- Informasi Inti: Jenis Pemeriksaan, Tanggal, Waktu -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="rounded-2xl bg-rose-50/50 border border-rose-100 p-4">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-brand-600">Jenis Pemeriksaan</span>
                            <p class="text-sm sm:text-base font-extrabold text-slate-900 mt-1">
                                {{ $jadwal['jenis_pemeriksaan'] }}
                            </p>
                            @if (!empty($jadwal['rencana_imunisasi']))
                                <p class="text-xs font-semibold text-sky-700 mt-1">
                                    Vaksin: {{ $jadwal['rencana_imunisasi'] }}
                                </p>
                            @endif
                        </div>

                        <div class="rounded-2xl bg-pink-50/50 border border-pink-100 p-4">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-brand-600">Tanggal Pemeriksaan</span>
                            <p class="text-sm sm:text-base font-extrabold text-slate-900 mt-1">
                                {{ $jadwal['tanggal_formatted'] }}
                            </p>
                            <p class="text-xs text-slate-500 mt-1">
                                Pengingat aktif: {{ $jadwal['waktu_pengingat'] }}
                            </p>
                        </div>

                        <div class="rounded-2xl bg-sky-50/60 border border-sky-100 p-4">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700">Waktu Pemeriksaan</span>
                            <p class="text-sm sm:text-base font-extrabold text-slate-900 mt-1">
                                {{ $jadwal['waktu'] }}
                            </p>
                            <p class="text-xs text-slate-500 mt-1">
                                Status notifikasi: {{ ucfirst($jadwal['status_pengiriman']) }}
                            </p>
                        </div>
                    </div>

                    <!-- Informasi Faskes, Petugas & Catatan -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="rounded-2xl bg-slate-50 border border-slate-200/70 p-4 space-y-2 text-xs">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Lokasi &amp; Tenaga Kesehatan</div>
                            <p class="font-bold text-slate-900 text-sm">{{ $jadwal['faskes'] }}</p>
                            <p class="text-slate-600">Pemeriksa / Petugas: <strong class="text-slate-800">{{ $jadwal['petugas'] }}</strong></p>
                            @if ($jadwal['terkirim_at'])
                                <p class="text-emerald-700 font-semibold">
                                    Notifikasi dikirim pada {{ $jadwal['terkirim_at']->translatedFormat('j M Y, H:i') }} WIB
                                    @if ($jadwal['tepat_waktu'])
                                        (Tepat waktu)
                                    @endif
                                </p>
                            @endif
                        </div>

                        <div class="rounded-2xl bg-slate-50 border border-slate-200/70 p-4 space-y-2 text-xs">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Ringkasan &amp; Catatan Petugas</div>
                            <p class="text-slate-700 leading-relaxed">{{ $jadwal['pesan'] }}</p>
                            @if (!empty($jadwal['catatan_klinis']))
                                <p class="text-slate-600 pt-1 border-t border-slate-200/70">
                                    <span class="font-bold text-slate-800">Catatan Klinis:</span> {{ $jadwal['catatan_klinis'] }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            @if ($jadwal['rute_rekam'])
                                <a href="{{ $jadwal['rute_rekam'] }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-white hover:bg-pink-50 border border-pink-200 text-brand-700 text-xs font-bold transition">
                                    <span>{{ $jadwal['label_rekam'] }}</span>
                                </a>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($jadwal['status_pengiriman'] === 'terkirim')
                                <form action="{{ $jadwal['rute_baca'] }}" method="POST">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-pink-100 hover:bg-pink-200 text-brand-800 text-xs font-bold transition cursor-pointer">
                                        <span>Tandai Dibaca</span>
                                    </button>
                                </form>
                            @endif

                            @if ($jadwal['status_pengiriman'] !== 'selesai')
                                <form action="{{ $jadwal['rute_selesai'] }}" method="POST">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-gradient-to-r from-brand-600 to-rose-600 hover:from-brand-700 hover:to-rose-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                                        <span>Selesai Kunjungan</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

        </main>
    </div>
</body>
</html>
