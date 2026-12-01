<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reminder Pemeriksaan Kehamilan - NutriGrow | Pemantauan Kesehatan Ibu &amp; Anak</title>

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
        <main class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-8 py-6 space-y-6 max-w-7xl w-full mx-auto">

            <!-- 1. BREADCRUMB -->
            <div class="flex items-center justify-between flex-wrap gap-3">
                <nav class="flex items-center gap-2 text-xs text-slate-400 font-medium">
                    <a href="{{ route('dashboard.pengguna') }}" class="inline-flex items-center gap-1 hover:text-slate-600 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                        </svg>
                        <span>Dashboard</span>
                    </a>
                    <span>&rsaquo;</span>
                    <span>Rekam Medis</span>
                    <span>&rsaquo;</span>
                    <span class="text-brand-700 font-bold">Reminder Pemeriksaan</span>
                </nav>

                @if ($jumlahBelumDibaca > 0)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-100 text-brand-700 border border-rose-200 text-xs font-extrabold">
                        <span class="w-2 h-2 rounded-full bg-brand-600 animate-pulse"></span>
                        {{ $jumlahBelumDibaca }} Pengingat Belum Dibaca
                    </span>
                @endif
            </div>

            @if (session('success'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-semibold text-emerald-700 flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- 2. HERO BANNER -->
            <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-rose-50/90 via-pink-50/70 to-indigo-50/60 border border-pink-100/90 p-6 sm:p-8 shadow-xs">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
                    <div class="flex items-start gap-4 sm:gap-5">
                        <div class="w-14 h-14 rounded-2xl bg-pink-100/90 border border-pink-200/80 text-brand-700 flex items-center justify-center flex-shrink-0 shadow-2xs">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                                    Reminder Pemeriksaan Kehamilan
                                </h1>
                                <span class="px-2.5 py-0.5 rounded-full bg-white text-brand-700 border border-pink-200 text-[11px] font-bold shadow-2xs">
                                    Otomatis H-3
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-600 mt-1.5 max-w-2xl leading-relaxed">
                                Pantau pengingat jadwal kontrol kehamilan berikutnya yang dijadwalkan oleh tenaga kesehatan agar kunjungan ANC Anda selalu tepat waktu.
                            </p>
                        </div>
                    </div>

                    <a href="{{ route('pemeriksaan-kehamilan.index') }}" class="self-start md:self-center inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-white hover:bg-pink-50 border border-pink-200 text-brand-700 text-xs font-bold shadow-2xs transition">
                        <span>Lihat Riwayat Pemeriksaan</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            </section>

            <!-- 3. SUMMARY CARDS -->
            <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <!-- Card 1: Pengingat Aktif -->
                <div class="rounded-3xl bg-white border border-slate-200/80 p-5 shadow-2xs flex items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Pengingat Aktif (H-3 s.d. Hari H)</p>
                        <p class="text-2xl font-black text-brand-700 mt-1">{{ $pengingatAktif->count() }}</p>
                        <p class="text-[11px] text-slate-400 mt-1">
                            {{ $jumlahBelumDibaca > 0 ? $jumlahBelumDibaca . ' belum dibaca' : 'Semua sudah terbaca' }}
                        </p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-rose-50 text-brand-600 flex items-center justify-center flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>

                <!-- Card 2: Jadwal Terdekat -->
                <div class="rounded-3xl bg-white border border-slate-200/80 p-5 shadow-2xs flex items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Jadwal Kontrol Terdekat</p>
                        @if ($jadwalTerdekat)
                            <p class="text-lg font-black text-slate-900 mt-1">
                                {{ $jadwalTerdekat->tgl_kontrol->translatedFormat('j M Y') }}
                            </p>
                            <p class="text-[11px] font-bold text-brand-600 mt-1">
                                {{ $jadwalTerdekat->labelWaktuTersisa($today) }}
                            </p>
                        @else
                            <p class="text-lg font-black text-slate-400 mt-1">Belum Dijadwalkan</p>
                            <p class="text-[11px] text-slate-400 mt-1">Menunggu jadwal dari nakes</p>
                        @endif
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-pink-50 text-brand-600 flex items-center justify-center flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                </div>

                <!-- Card 3: Jadwal Mendatang -->
                <div class="rounded-3xl bg-white border border-slate-200/80 p-5 shadow-2xs flex items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Jadwal Mendatang Terjadwal</p>
                        <p class="text-2xl font-black text-slate-900 mt-1">{{ $jadwalMendatang->count() }}</p>
                        <p class="text-[11px] text-slate-400 mt-1">Notifikasi dikirim 3 hari sebelumnya</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                </div>
            </section>

            <!-- 4. PENGINGAT AKTIF (SEGERA KONTROL: H-3 s.d. HARI H) -->
            <section class="rounded-3xl bg-white border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-rose-100 text-brand-700 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-extrabold text-sm sm:text-base text-slate-900">
                                Pengingat Aktif (Segera Kontrol)
                            </h2>
                            <p class="text-xs text-slate-500">Pengingat otomatis muncul sejak H-3 hingga hari jadwal kontrol tiba.</p>
                        </div>
                    </div>
                </div>

                @if ($pengingatAktif->isEmpty())
                    <div class="rounded-2xl bg-slate-50 border border-dashed border-slate-200 p-6 text-center">
                        <p class="text-sm font-bold text-slate-700">
                            @if ($jadwalMendatang->isEmpty() && $riwayatPengingat->isEmpty())
                                Belum ada pengingat jadwal kontrol pemeriksaan kehamilan.
                            @else
                                Tidak ada jadwal kontrol dalam rentang 3 hari ke depan.
                            @endif
                        </p>
                        <p class="text-xs text-slate-500 mt-1">
                            @if ($jadwalMendatang->isNotEmpty())
                                Jadwal Anda masih tercatat pada bagian Jadwal Kontrol Mendatang di bawah dan akan mengingatkan Anda otomatis 3 hari sebelum tanggal kontrol.
                            @else
                                Pengingat akan dibuat secara otomatis setelah tenaga kesehatan mengisi tanggal kontrol berikutnya pada pemeriksaan kehamilan Anda.
                            @endif
                        </p>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach ($pengingatAktif as $item)
                            @php
                                $sisaHari = $item->sisaHariDari($today);
                                $isUrgent = $sisaHari <= 1;
                                $isUnread = $item->status_pengiriman === 'terkirim';
                            @endphp
                            <article class="rounded-2xl border p-5 transition {{ $isUrgent ? 'bg-rose-50/70 border-rose-200' : 'bg-pink-50/40 border-pink-200/80' }}">
                                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                    <div class="space-y-2">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $isUrgent ? 'bg-brand-600 text-white' : 'bg-pink-100 text-brand-700 border border-pink-200' }}">
                                                {{ $item->labelWaktuTersisa($today) }}
                                            </span>
                                            @if ($isUnread)
                                                <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[11px] font-bold">
                                                    Baru
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-md bg-white text-slate-600 border border-slate-200 text-[11px] font-bold">
                                                    Sudah Dibaca
                                                </span>
                                            @endif
                                            <span class="text-xs font-semibold text-slate-500">
                                                Dipicu sejak {{ $item->tgl_mulai_pengingat->translatedFormat('j M Y') }}
                                            </span>
                                        </div>

                                        <h3 class="text-base font-extrabold text-slate-900">
                                            {{ $item->judul }}
                                        </h3>
                                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                                            {{ $item->pesan }}
                                        </p>

                                        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 pt-1 text-xs font-semibold text-slate-700">
                                            <span class="inline-flex items-center gap-1.5">
                                                <svg class="w-4 h-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                </svg>
                                                Jadwal Kontrol: {{ $item->tgl_kontrol->translatedFormat('l, j F Y') }}
                                            </span>
                                            <span class="inline-flex items-center gap-1.5">
                                                <svg class="w-4 h-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                </svg>
                                                {{ $item->faskes_tujuan ?: ($item->pemeriksaan?->faskes_pemeriksa ?? 'Posyandu / Faskes') }}
                                            </span>
                                            @if ($item->nama_pemeriksa || $item->pemeriksaan?->nakes)
                                                <span class="inline-flex items-center gap-1.5 text-slate-600">
                                                    Petugas: {{ $item->nama_pemeriksa ?: $item->pemeriksaan->nakes->name }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Actions -->
                                    <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                                        @if ($item->pemeriksaan_kehamilan_id)
                                            <a href="{{ route('pemeriksaan-kehamilan.show', $item->pemeriksaan_kehamilan_id) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white hover:bg-pink-50 border border-pink-200 text-brand-700 text-xs font-bold transition">
                                                <span>Detail Pemeriksaan</span>
                                            </a>
                                        @endif

                                        @if ($isUnread)
                                            <form action="{{ route('reminder-pemeriksaan.baca', $item->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-pink-100 hover:bg-pink-200 text-brand-800 text-xs font-bold transition cursor-pointer">
                                                    <span>Tandai Dibaca</span>
                                                </button>
                                            </form>
                                        @endif

                                        <form action="{{ route('reminder-pemeriksaan.selesai', $item->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-gradient-to-r from-brand-600 to-rose-600 hover:from-brand-700 hover:to-rose-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                                                <span>Selesai Kontrol</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- 5. JADWAL KONTROL MENDATANG (TERJADWAL > H-3) -->
            <section class="rounded-3xl bg-white border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <h2 class="font-extrabold text-sm sm:text-base text-slate-900">
                            Jadwal Kontrol Mendatang
                        </h2>
                        <p class="text-xs text-slate-500">
                            Daftar jadwal kontrol berikutnya dari tenaga kesehatan sebelum jendela pengingat H-3 tiba.
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 border border-sky-200/80 text-[11px] font-bold">
                        {{ $jadwalMendatang->count() }} Jadwal
                    </span>
                </div>

                @if ($jadwalMendatang->isEmpty())
                    <div class="rounded-2xl bg-slate-50 border border-slate-200/70 p-4 text-xs text-slate-500">
                        Belum ada jadwal kontrol mendatang yang menunggu waktu pengingat.
                    </div>
                @else
                    <div class="overflow-x-auto rounded-2xl border border-slate-200/80">
                        <table class="min-w-full divide-y divide-slate-200/80 text-xs">
                            <thead class="bg-pink-50/70 text-slate-700 uppercase tracking-wider text-[11px] font-bold">
                                <tr>
                                    <th class="px-4 py-3 text-left">Tanggal Kontrol</th>
                                    <th class="px-4 py-3 text-left">Waktu Pengingat Otomatis</th>
                                    <th class="px-4 py-3 text-left">Faskes / Pemeriksa</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($jadwalMendatang as $jadwal)
                                    <tr class="hover:bg-pink-50/30 transition">
                                        <td class="px-4 py-3.5 font-bold text-slate-900 whitespace-nowrap">
                                            {{ $jadwal->tgl_kontrol->translatedFormat('l, j F Y') }}
                                            <div class="text-[11px] font-semibold text-brand-600 mt-0.5">
                                                {{ $jadwal->labelWaktuTersisa($today) }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 text-slate-600 whitespace-nowrap">
                                            {{ $jadwal->tgl_mulai_pengingat->translatedFormat('j F Y') }}
                                            <span class="text-slate-400">(H-{{ $jadwal->hari_sebelum }})</span>
                                        </td>
                                        <td class="px-4 py-3.5 text-slate-700">
                                            <div class="font-semibold">{{ $jadwal->faskes_tujuan ?: 'Posyandu / Faskes' }}</div>
                                            @if ($jadwal->nama_pemeriksa || $jadwal->pemeriksaan?->nakes)
                                                <div class="text-[11px] text-slate-400">{{ $jadwal->nama_pemeriksa ?: $jadwal->pemeriksaan->nakes->name }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-bold text-[11px]">
                                                Terjadwal
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                            @if ($jadwal->pemeriksaan_kehamilan_id)
                                                <a href="{{ route('pemeriksaan-kehamilan.show', $jadwal->pemeriksaan_kehamilan_id) }}" class="inline-flex items-center px-3 py-1.5 rounded-full bg-pink-50 hover:bg-pink-100 text-brand-700 font-bold transition">
                                                    Lihat Pemeriksaan
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <!-- 6. RIWAYAT PENGINGAT SEBELUMNYA -->
            @if ($riwayatPengingat->isNotEmpty())
                <section class="rounded-3xl bg-white border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                    <h2 class="font-extrabold text-sm sm:text-base text-slate-900">
                        Riwayat Pengingat Sebelumnya
                    </h2>
                    <div class="overflow-x-auto rounded-2xl border border-slate-200/80">
                        <table class="min-w-full divide-y divide-slate-200/80 text-xs">
                            <thead class="bg-slate-50 text-slate-600 uppercase tracking-wider text-[11px] font-bold">
                                <tr>
                                    <th class="px-4 py-3 text-left">Tanggal Kontrol</th>
                                    <th class="px-4 py-3 text-left">Faskes</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-right">Rujukan Rekam</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($riwayatPengingat as $riwayat)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-slate-800 whitespace-nowrap">
                                            {{ $riwayat->tgl_kontrol->translatedFormat('j F Y') }}
                                        </td>
                                        <td class="px-4 py-3 text-slate-600">
                                            {{ $riwayat->faskes_tujuan ?: 'Posyandu / Faskes' }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            @if ($riwayat->status_pengiriman === 'selesai')
                                                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[11px]">
                                                    Selesai Kontrol
                                                </span>
                                            @else
                                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 font-bold text-[11px]">
                                                    Jadwal Terlewati
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            @if ($riwayat->pemeriksaan_kehamilan_id)
                                                <a href="{{ route('pemeriksaan-kehamilan.show', $riwayat->pemeriksaan_kehamilan_id) }}" class="text-brand-700 font-bold hover:underline">
                                                    Detail Pemeriksaan
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

        </main>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('user-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (sidebar) {
                sidebar.classList.toggle('-translate-x-full');
            }
            if (backdrop) {
                backdrop.classList.toggle('hidden');
            }
        }
    </script>
</body>
</html>
