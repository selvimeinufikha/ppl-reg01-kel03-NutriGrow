<!DOCTYPE html>
@php
    $userName = $user->name ?? 'Orang Tua';
    $anak = $hasil['anak'] ?? null;
    $riwayat = $hasil['riwayat_terbaru'] ?? null;
    $profilUsia = $hasil['profil_usia'] ?? null;
    $profilStatus = $hasil['profil_status_gizi'] ?? null;
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Rekomendasi MPASI dan Gizi Anak - NutriGrow</title>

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
                        brand: {
                            50: '#fff1f2', 100: '#ffe4e6', 200: '#fecdd3', 300: '#fda4af',
                            400: '#fb7185', 500: '#f43f5e', 600: '#e11d48', 700: '#be123c',
                            800: '#9f1239', 900: '#881337',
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

    <!-- SIDEBAR TERPUSAT -->
    @include('components.user-sidebar', ['active' => 'rekomendasi-mpasi'])

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col h-full overflow-hidden">
        <!-- TOP HEADER -->
        <header class="h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between flex-shrink-0 z-20 sticky top-0">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100 transition" title="Buka Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="hidden sm:flex items-center gap-2 text-xs text-slate-500">
                    <span class="flex items-center gap-1.5 font-medium text-slate-600">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        {{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM Y') }}
                    </span>
                    <span class="text-slate-300">•</span>
                    <span class="px-2.5 py-1 rounded-full bg-rose-50 text-brand-700 text-[11px] font-semibold border border-pink-100">
                        Panduan MPASI &amp; Gizi Anak
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full bg-pink-50 border border-pink-100 text-xs font-semibold text-brand-700">
                    <span class="w-2 h-2 rounded-full bg-brand-500"></span>
                    <span>{{ $userName }}</span>
                </div>
                @include('components.user-notification-bell')
                <a href="{{ route('profil.index') }}" class="w-9 h-9 rounded-full bg-gradient-to-tr from-rose-600 via-pink-600 to-rose-500 text-white font-bold text-xs flex items-center justify-center shadow-xs ring-2 ring-white hover:ring-brand-200 transition" title="Profil Pengguna">
                    @if ($user?->foto_profil)
                        <img src="{{ asset('storage/' . $user->foto_profil) }}" class="w-full h-full rounded-full object-cover" alt="Profil">
                    @else
                        <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                        </svg>
                    @endif
                </a>
            </div>
        </header>

        <!-- MAIN SCROLLABLE BODY -->
        <main class="flex-1 overflow-y-auto no-scrollbar p-4 sm:p-6 lg:p-8 space-y-8 max-w-7xl w-full mx-auto">
            <!-- Breadcrumbs -->
            <div class="flex items-center justify-between flex-wrap gap-2 text-xs text-slate-500">
                <div class="flex items-center gap-1.5 font-medium">
                    <a href="{{ route('dashboard.pengguna') }}" class="hover:text-brand-600 transition flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Dashboard</span>
                    </a>
                    <span>&rsaquo;</span>
                    <span>Nutrisi &amp; Pantauan</span>
                    <span>&rsaquo;</span>
                    <span class="text-brand-600 font-bold">Rekomendasi MPASI &amp; Gizi Anak</span>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('data-anak.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-pink-200 text-brand-700 hover:bg-pink-50 text-[11px] font-bold transition">
                        <span>👶 Kelola Data Anak</span>
                    </a>
                    <a href="{{ route('tumbuh-kembang.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-700 hover:bg-slate-200 text-[11px] font-bold transition">
                        <span>📈 Tumbuh Kembang</span>
                    </a>
                </div>
            </div>

            @include('components.rekomendasi-nutrisi-tabs', ['activeTab' => 'mpasi'])

            <!-- HERO BANNER -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-rose-50/90 via-pink-50/70 to-emerald-50/40 border border-pink-100 p-6 sm:p-8 shadow-xs">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                    <div class="space-y-3 max-w-2xl">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-100/80 text-brand-800 text-xs font-bold border border-rose-200/80">
                            <span>🥣 Panduan MPASI &amp; Gizi Balita Terpersonalisasi</span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">
                            Rekomendasi MPASI dan Gizi Anak
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Pilihan makanan pendamping ASI (MPASI) dan gizi anak disesuaikan otomatis dengan <strong class="text-slate-800">umur terkini</strong> serta <strong class="text-slate-800">status gizi terbaru</strong> anak, lengkap dengan kandungan gizi dan saran penggunaannya.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2 text-[11px] font-semibold text-slate-600 shrink-0">
                        <span class="px-3 py-1.5 rounded-2xl bg-white/90 border border-pink-100 shadow-2xs">✓ Tekstur Sesuai Umur</span>
                        <span class="px-3 py-1.5 rounded-2xl bg-white/90 border border-pink-100 shadow-2xs">✓ Sesuai Status Gizi Terbaru</span>
                    </div>
                </div>
            </div>

            @if(!$hasil['has_anak'])
                <!-- EMPTY STATE: BELUM ADA DATA ANAK -->
                <section class="bg-white rounded-3xl border-2 border-dashed border-pink-200 p-8 sm:p-12 text-center space-y-4 shadow-xs">
                    <div class="w-16 h-16 mx-auto rounded-2xl bg-rose-50 text-brand-600 flex items-center justify-center text-3xl">
                        👶
                    </div>
                    <div class="max-w-lg mx-auto space-y-2">
                        <span class="inline-flex px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold">
                            Data Anak Belum Tersedia
                        </span>
                        <h2 class="text-xl font-extrabold text-slate-900">
                            Tambahkan Data Anak Terlebih Dahulu
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                            Sistem membutuhkan nama dan tanggal lahir anak untuk menghitung umur serta menyesuaikan pilihan MPASI dan gizi dengan status gizi terbarunya.
                        </p>
                    </div>
                    <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                        <a href="{{ route('data-anak.create') }}"
                           class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-gradient-to-r from-[#b8235a] to-[#e11d48] text-white font-bold text-xs shadow-md shadow-pink-500/20 transition">
                            <span>+ Tambah Data Anak</span>
                            <span>&rarr;</span>
                        </a>
                        <a href="{{ route('informasi-nutrisi.index', ['fase' => 'Tumbuh Kembang Anak']) }}"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                            <span>Lihat Katalog Gizi Anak</span>
                        </a>
                    </div>
                </section>
            @else
                <!-- PEMILIH ANAK (JIKA MEMILIKI > 1 ANAK) -->
                @if($hasil['daftar_anak']->count() > 1)
                    <section class="bg-white rounded-3xl border border-pink-100 p-4 sm:p-5 shadow-2xs flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-rose-500 block">PILIH PROFIL ANAK</span>
                            <p class="text-xs text-slate-600 font-semibold">Pilih anak untuk melihat rekomendasi MPASI sesuai umur dan status gizi terbarunya:</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($hasil['daftar_anak'] as $itemAnak)
                                @php $isSelected = $anak->id === $itemAnak->id; @endphp
                                <a href="{{ route('rekomendasi-mpasi.index', ['anak_id' => $itemAnak->id]) }}"
                                   class="px-4 py-2 rounded-full text-xs font-bold transition {{ $isSelected ? 'bg-[#b8235a] text-white shadow-xs' : 'bg-rose-50 text-brand-700 hover:bg-rose-100 border border-rose-200' }}">
                                    {{ $itemAnak->nama }} ({{ $itemAnak->usia_formatted }})
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                <!-- SECTION 1: PROFIL UMUR & STATUS GIZI TERBARU ANAK (AC #1) -->
                <section class="bg-white rounded-3xl border border-pink-100 p-6 sm:p-8 shadow-xs space-y-6">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-5 border-b border-slate-100">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-3 py-1 rounded-full bg-[#b8235a] text-white text-[11px] font-bold">
                                    {{ $profilUsia['label_fase'] }}
                                </span>
                                <span class="px-3 py-1 rounded-full text-[11px] font-bold {{ $profilStatus['badge_class'] }}">
                                    {{ $profilStatus['label'] }}
                                </span>
                            </div>
                            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                                {{ $anak->nama }} • Umur {{ $profilUsia['usia_formatted'] }}
                            </h2>
                            <p class="text-xs text-slate-500 font-medium">
                                Jenis Kelamin: <strong class="text-slate-700">{{ $anak->jenis_kelamin }}</strong>
                                • Tanggal Lahir: <strong class="text-slate-700">{{ $anak->tanggal_lahir_formatted }}</strong>
                                • Sumber Status: <strong class="text-slate-700">{{ $profilStatus['sumber'] }}</strong>
                            </p>
                        </div>

                        @if($riwayat)
                            <div class="flex flex-wrap gap-2 shrink-0">
                                <div class="px-3.5 py-2 rounded-2xl bg-slate-50 border border-slate-100 text-xs">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block">BB / TB Terbaru</span>
                                    <span class="font-extrabold text-slate-900">{{ $riwayat->berat_badan }} kg / {{ $riwayat->tinggi_badan }} cm</span>
                                </div>
                                @if($riwayat->z_score_bb_u || $riwayat->z_score_tb_u)
                                    <div class="px-3.5 py-2 rounded-2xl bg-slate-50 border border-slate-100 text-xs">
                                        <span class="text-[10px] uppercase font-bold text-slate-400 block">Z-Score BB/U • TB/U</span>
                                        <span class="font-extrabold text-slate-900">{{ $riwayat->z_score_bb_u ?: '-' }} • {{ $riwayat->z_score_tb_u ?: '-' }}</span>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- Panduan Tekstur, Porsi & Status Gizi -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <div class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div class="p-4 rounded-2xl bg-rose-50/60 border border-rose-100 space-y-1">
                                <span class="text-[10px] uppercase font-bold tracking-wider text-rose-600 block">TEKSTUR MAKANAN</span>
                                <p class="text-xs font-bold text-slate-800 leading-relaxed">{{ $profilUsia['tekstur'] }}</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-sky-50/60 border border-sky-100 space-y-1">
                                <span class="text-[10px] uppercase font-bold tracking-wider text-sky-700 block">FREKUENSI &amp; PORSI</span>
                                <p class="text-xs font-bold text-slate-800 leading-relaxed">{{ $profilUsia['frekuensi_porsi'] }}</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1 sm:col-span-2">
                                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-500 block">KEBUTUHAN ENERGI &amp; PANDUAN USIA</span>
                                <p class="text-xs font-extrabold text-slate-900">{{ $profilUsia['kebutuhan_energi'] }}</p>
                                <p class="text-xs text-slate-600 leading-relaxed mt-1">{{ $profilUsia['panduan_usia'] }}</p>
                            </div>
                        </div>

                        <div class="lg:col-span-6 p-5 rounded-2xl bg-emerald-50/50 border border-emerald-100 space-y-3">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">
                                    🎯 Penyesuaian Status Gizi Terbaru
                                </span>
                                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ $profilStatus['badge_class'] }}">
                                    {{ $profilStatus['kategori_ringkas'] }}
                                </span>
                            </div>

                            <div class="p-3 rounded-xl bg-white/80 border border-emerald-100 text-xs">
                                <span class="font-bold text-slate-700 block mb-0.5">Fokus Zat Gizi Dibutuhkan:</span>
                                <span class="font-semibold text-slate-900">{{ $profilStatus['fokus_gizi'] }}</span>
                            </div>

                            <p class="text-xs text-slate-700 leading-relaxed">
                                <strong>Saran Pemberian Makan:</strong> {{ $profilStatus['anjuran_status'] }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- SECTION 2: FILTER & PENCARIAN -->
                <section class="bg-white rounded-3xl p-4 sm:p-5 border border-pink-100 shadow-2xs">
                    <form method="GET" action="{{ route('rekomendasi-mpasi.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                        <input type="hidden" name="anak_id" value="{{ $anak->id }}">
                        <div class="sm:col-span-6 relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#b8235a]">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input type="text" name="q" value="{{ $searchTerm }}"
                                   placeholder="Cari menu MPASI atau zat gizi (contoh: hati ayam, salmon, zat besi)..."
                                   class="w-full pl-10 pr-4 py-2.5 bg-white border border-pink-200 focus:border-[#b8235a] rounded-xl text-xs font-semibold text-slate-800">
                        </div>

                        <div class="sm:col-span-4">
                            <select name="kondisi" onchange="this.form.submit()"
                                    class="w-full px-3.5 py-2.5 bg-white border border-pink-200 focus:border-[#b8235a] rounded-xl text-xs font-bold text-slate-800">
                                <option value="">Semua Kategori Kondisi</option>
                                @foreach($daftarKondisi as $kKey => $kLabel)
                                    <option value="{{ $kKey }}" {{ $filterKondisi === $kKey ? 'selected' : '' }}>{{ $kKey }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2 flex gap-2">
                            <button type="submit" class="w-full py-2.5 px-4 bg-[#b8235a] hover:bg-[#9f1239] text-white rounded-xl text-xs font-bold transition cursor-pointer">
                                Filter
                            </button>
                            @if($searchTerm || $filterKondisi)
                                <a href="{{ route('rekomendasi-mpasi.index', ['anak_id' => $anak->id]) }}"
                                   class="py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition">
                                    Reset
                                </a>
                            @endif
                        </div>
                    </form>
                </section>

                <!-- SECTION 3: PILIHAN MPASI & GIZI ANAK (AC #2: KANDUNGAN GIZI & SARAN PENGGUNAAN) -->
                <section class="space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="text-[10px] uppercase font-bold tracking-wider text-rose-500 block">PILIHAN MENU TERVERIFIKASI</span>
                            <h2 class="text-xl font-extrabold text-slate-900">
                                Rekomendasi MPASI &amp; Gizi untuk {{ $anak->nama }}
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Setiap rekomendasi menampilkan <strong>Kandungan Gizi</strong> dan <strong>Saran Penggunaan</strong> sesuai umur serta status gizi anak.
                            </p>
                        </div>
                        <span class="text-xs font-bold text-slate-500 shrink-0">
                            Menampilkan <strong class="text-slate-900">{{ $hasil['rekomendasis']->count() }}</strong> menu rekomendasi
                        </span>
                    </div>

                    @if($hasil['rekomendasis']->isEmpty())
                        <div class="bg-white rounded-3xl border border-slate-200 p-10 text-center space-y-3">
                            <div class="text-2xl">🥣</div>
                            <h3 class="text-base font-bold text-slate-900">Belum Ada Menu MPASI yang Cocok</h3>
                            <p class="text-xs text-slate-500 max-w-md mx-auto">
                                Tidak ada menu nutrisi yang cocok dengan filter saat ini. Silakan reset filter atau lihat seluruh katalog tumbuh kembang anak.
                            </p>
                            <a href="{{ route('informasi-nutrisi.index', ['fase' => $profilUsia['kategori_fase_db']]) }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#b8235a] text-white text-xs font-bold">
                                Lihat Katalog Informasi Nutrisi
                            </a>
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            @foreach($hasil['rekomendasis'] as $item)
                                <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs hover:shadow-lg transition-all duration-300 flex flex-col justify-between group">
                                    <div>
                                        <div class="relative h-48 bg-slate-100 overflow-hidden">
                                            <img src="{{ $item->foto ?: 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=600&q=80' }}"
                                                 alt="{{ $item->nama_bahan_menu }}"
                                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                                 onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1498837167922-ddd27525d352?auto=format&fit=crop&w=600&q=80';">

                                            <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                                                <span class="text-[11px] font-bold px-3 py-1 rounded-full bg-[#b8235a] text-white shadow-xs">
                                                    {{ $item->kategori_fase }}
                                                </span>
                                                @if($item->cocok_usia)
                                                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-emerald-500 text-white shadow-xs">
                                                        ★ Sesuai Umur
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="absolute bottom-3 right-3">
                                                <span class="text-[11px] font-bold px-3 py-1 rounded-xl bg-white/95 text-slate-800 shadow-xs border border-slate-100">
                                                    {{ $item->kategori_kondisi }}
                                                </span>
                                            </div>
                                        </div>

                                        <div class="p-5 sm:p-6 space-y-3">
                                            @if($item->cocok_status_gizi)
                                                <span class="inline-flex text-[10px] font-bold px-2.5 py-0.5 rounded-full {{ $profilStatus['badge_class'] }}">
                                                    ✓ Mendukung Status Gizi: {{ $profilStatus['kategori_ringkas'] }}
                                                </span>
                                            @endif

                                            <h3 class="text-base font-extrabold text-slate-900 leading-snug group-hover:text-brand-600 transition">
                                                {{ $item->nama_bahan_menu }}
                                            </h3>

                                            <!-- Kandungan Gizi (AC #2) -->
                                            <div class="p-3 rounded-2xl bg-sky-50/70 border border-sky-100 text-xs">
                                                <span class="text-[10px] uppercase font-bold tracking-wider text-sky-700 block mb-0.5">⚡ Kandungan Gizi</span>
                                                <p class="font-semibold text-sky-950 leading-relaxed">{{ $item->kandungan_gizi }}</p>
                                            </div>

                                            <!-- Saran Penggunaan (AC #2) -->
                                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 text-xs">
                                                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-500 block mb-0.5">🥄 Saran Penggunaan</span>
                                                <p class="text-slate-700 leading-relaxed">{{ $item->saran_penggunaan }}</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="px-5 sm:px-6 pb-6 pt-1">
                                        <button type="button"
                                                onclick="openNutrisiDetail({{ $item->id }})"
                                                class="w-full py-2.5 px-4 rounded-full bg-rose-50 hover:bg-rose-100 text-[#b8235a] font-bold text-xs transition flex items-center justify-center gap-2 cursor-pointer border border-rose-100">
                                            <span>Baca Selengkapnya</span>
                                            <span>📖</span>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif
        </main>
    </div>

    <!-- DETAIL REKOMENDASI NUTRISI MODAL -->
    <div id="detail-modal" class="fixed inset-0 bg-slate-900/50 z-50 hidden backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span id="modal-badge-fase" class="text-[11px] font-bold px-3 py-1 rounded-full bg-rose-100 text-rose-800">Fase</span>
                    <span id="modal-badge-kondisi" class="text-[11px] font-bold px-3 py-1 rounded-full bg-slate-100 text-slate-700">Kategori</span>
                </div>
                <button type="button" onclick="closeNutrisiDetail()" class="w-8 h-8 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center font-bold text-lg transition cursor-pointer">&times;</button>
            </div>

            <div>
                <h3 id="modal-title" class="text-xl font-extrabold text-slate-900 leading-snug">Judul Bahan/Menu</h3>
            </div>

            <div class="p-4 rounded-2xl bg-sky-50/80 border border-sky-100 text-xs text-sky-950 space-y-1.5">
                <div class="font-bold text-sky-900 flex items-center gap-1.5">
                    <span>⚡</span>
                    <span>Kandungan Gizi Utama:</span>
                </div>
                <p id="modal-kandungan" class="text-xs font-semibold leading-relaxed"></p>
            </div>

            <div class="space-y-1.5">
                <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Saran Penggunaan &amp; Anjuran Konsumsi:</h4>
                <p id="modal-saran" class="text-xs text-slate-600 leading-relaxed bg-slate-50 p-4 rounded-2xl border border-slate-100 whitespace-pre-line"></p>
            </div>

            <div id="modal-manfaat-wrap" class="space-y-1.5 hidden">
                <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Manfaat Klinis &amp; Pencegahan Stunting:</h4>
                <p id="modal-manfaat" class="text-xs text-slate-600 leading-relaxed bg-rose-50/40 p-4 rounded-2xl border border-rose-100/70 whitespace-pre-line"></p>
            </div>

            <div class="pt-3 flex justify-end">
                <button type="button" onclick="closeNutrisiDetail()" class="w-full sm:w-auto px-6 py-2.5 bg-[#b8235a] hover:bg-[#a01d4d] text-white font-bold text-xs rounded-full shadow-md transition cursor-pointer">
                    Tutup Panduan
                </button>
            </div>
        </div>
    </div>

    <script>
        function openNutrisiDetail(id) {
            fetch(`/informasi-nutrisi/${id}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(res => {
                if (res.success && res.data) {
                    const data = res.data;
                    document.getElementById('modal-title').textContent = data.nama_bahan_menu;
                    document.getElementById('modal-badge-fase').textContent = data.kategori_fase;
                    document.getElementById('modal-badge-kondisi').textContent = data.kategori_kondisi;
                    document.getElementById('modal-kandungan').textContent = data.kandungan_gizi;
                    document.getElementById('modal-saran').textContent = data.saran_penggunaan;

                    const manfaatWrap = document.getElementById('modal-manfaat-wrap');
                    if (data.deskripsi_manfaat) {
                        document.getElementById('modal-manfaat').textContent = data.deskripsi_manfaat;
                        manfaatWrap.classList.remove('hidden');
                    } else {
                        manfaatWrap.classList.add('hidden');
                    }

                    document.getElementById('detail-modal').classList.remove('hidden');
                }
            })
            .catch(err => console.error(err));
        }

        function closeNutrisiDetail() {
            document.getElementById('detail-modal').classList.add('hidden');
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeNutrisiDetail();
            }
        });
    </script>
</body>
</html>
