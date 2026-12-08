<!DOCTYPE html>
@php
    $userName = $user->name ?? 'Ibu Hamil';
    $pemeriksaan = $hasil['pemeriksaan'] ?? null;
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Rekomendasi Makanan Berdasarkan Hasil Pemeriksaan - NutriGrow</title>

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
    @include('components.user-sidebar', ['active' => 'rekomendasi-makanan'])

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
                        Anjuran Gizi Berbasis Pemeriksaan ANC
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
                    <span class="text-brand-600 font-bold">Rekomendasi Makanan Hasil Pemeriksaan</span>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('rekomendasi-nutrisi.index', ['subjek' => 'ibu_hamil']) }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-pink-200 text-brand-700 hover:bg-pink-50 text-[11px] font-bold transition">
                        <span>🥗 Rekomendasi Fase Kehamilan</span>
                    </a>
                    <a href="{{ route('informasi-nutrisi.index', ['fase' => 'Masa Kehamilan']) }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-700 hover:bg-slate-200 text-[11px] font-bold transition">
                        <span>📚 Katalog Nutrisi</span>
                    </a>
                </div>
            </div>

            @include('components.rekomendasi-nutrisi-tabs', ['activeTab' => 'hasil-periksa'])

            <!-- HERO BANNER -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-rose-50/90 via-pink-50/70 to-purple-50/40 border border-pink-100 p-6 sm:p-8 shadow-xs">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                    <div class="space-y-3 max-w-2xl">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-100/80 text-brand-800 text-xs font-bold border border-rose-200/80">
                            <span>🩺 Sinkronisasi Rekam Medis &amp; Katalog Informasi Nutrisi</span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">
                            Rekomendasi Makanan Berdasarkan Hasil Pemeriksaan
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Anjuran makanan disesuaikan otomatis dengan hasil pemeriksaan kehamilan (ANC) terbaru Anda (seperti kadar Hb, LiLA, tekanan darah, dan perubahan berat badan) menggunakan data nutrisi terverifikasi yang dikelola tenaga kesehatan/admin.
                        </p>
                    </div>
                </div>
            </div>

            @if(!$hasil['has_pemeriksaan'])
                <!-- EMPTY STATE: BELUM ADA HASIL PEMERIKSAAN KEHAMILAN -->
                <section class="bg-white rounded-3xl border-2 border-dashed border-pink-200 p-8 sm:p-12 text-center space-y-4 shadow-xs">
                    <div class="w-16 h-16 mx-auto rounded-2xl bg-rose-50 text-brand-600 flex items-center justify-center text-3xl">
                        🩺
                    </div>
                    <div class="max-w-lg mx-auto space-y-2">
                        <span class="inline-flex px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold">
                            Belum Ada Hasil Pemeriksaan Kehamilan
                        </span>
                        <h2 class="text-xl font-extrabold text-slate-900">
                            Data Pemeriksaan ANC Terbaru Belum Tersedia
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                            Sistem belum menemukan catatan pemeriksaan kehamilan (Hb, LiLA, dan tekanan darah) pada akun Anda. Silakan lakukan pemeriksaan kehamilan bersama bidan/tenaga kesehatan di Posyandu/Puskesmas agar rekomendasi makanan dapat disesuaikan dengan kondisi klinis terbaru Anda.
                        </p>
                    </div>
                    <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                        <a href="{{ route('rekomendasi-nutrisi.index', ['subjek' => 'ibu_hamil']) }}"
                           class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-gradient-to-r from-[#b8235a] to-[#e11d48] text-white font-bold text-xs shadow-md shadow-pink-500/20 transition">
                            <span>Lihat Rekomendasi Berdasarkan Fase Kehamilan</span>
                            <span>&rarr;</span>
                        </a>
                        <a href="{{ route('informasi-nutrisi.index', ['fase' => 'Masa Kehamilan']) }}"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                            <span>Buka Katalog Informasi Nutrisi</span>
                        </a>
                    </div>
                </section>
            @else
                @php
                    $hbRisk = $pemeriksaan->hb_risk;
                    $lilaRisk = $pemeriksaan->lila_risk;
                    $tglPeriksaLabel = $pemeriksaan->tgl_periksa
                        ? \Carbon\Carbon::parse($pemeriksaan->tgl_periksa)->locale('id')->translatedFormat('d F Y')
                        : '-';
                @endphp

                <!-- SECTION 1: RINGKASAN HASIL PEMERIKSAAN KEHAMILAN TERBARU (AC #1) -->
                <section class="bg-white rounded-3xl border border-pink-100 p-6 sm:p-8 shadow-xs space-y-6">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-5 border-b border-slate-100">
                        <div class="space-y-1">
                            <span class="text-[10px] uppercase font-bold tracking-wider text-rose-500 block">
                                ACUAN REKOMENDASI • PEMERIKSAAN TERBARU
                            </span>
                            <h2 class="text-xl font-extrabold text-slate-900">
                                Hasil Pemeriksaan Tanggal {{ $tglPeriksaLabel }}
                            </h2>
                            <p class="text-xs text-slate-500 font-medium">
                                Usia Kehamilan: <strong class="text-slate-700">{{ $pemeriksaan->usia_gestasi_minggu }} Minggu (Trimester {{ $hasil['ringkasan_klinis']['trimester'] }})</strong>
                                • Pemeriksa: <strong class="text-slate-700">{{ $pemeriksaan->nakes?->name ?? 'Tenaga Kesehatan' }}</strong>
                                @if($pemeriksaan->faskes_label !== '-')
                                    ({{ $pemeriksaan->faskes_label }})
                                @endif
                            </p>
                        </div>
                        <span class="px-3.5 py-1.5 rounded-full text-xs font-bold self-start {{ $hasil['ringkasan_klinis']['status_risiko_utama'] === 'Normal' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                            Status: {{ $hasil['ringkasan_klinis']['status_risiko_utama'] }}
                        </span>
                    </div>

                    <!-- 4 Metrik Klinis Pemeriksaan -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <!-- Hb -->
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Hemoglobin (Hb)</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $hbRisk['badge_class'] }}">
                                    {{ $hbRisk['kategori'] }}
                                </span>
                            </div>
                            <div class="text-2xl font-black text-slate-900">
                                {{ $pemeriksaan->hb !== null ? number_format((float) $pemeriksaan->hb, 1) . ' g/dL' : '-' }}
                            </div>
                            <p class="text-[11px] text-slate-500">Ambang normal: ≥ {{ number_format((float) $hbRisk['threshold'], 1) }} g/dL</p>
                        </div>

                        <!-- LiLA -->
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">LiLA (Status KEK)</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $lilaRisk['badge_class'] }}">
                                    {{ $lilaRisk['kategori'] }}
                                </span>
                            </div>
                            <div class="text-2xl font-black text-slate-900">
                                {{ $pemeriksaan->lila !== null ? number_format((float) $pemeriksaan->lila, 1) . ' cm' : '-' }}
                            </div>
                            <p class="text-[11px] text-slate-500">Ambang normal: ≥ 23.5 cm</p>
                        </div>

                        <!-- Tekanan Darah -->
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Tekanan Darah</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ in_array($pemeriksaan->status_tekanan_darah, ['hipertensi', 'pra_hipertensi']) ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                    {{ ucfirst(str_replace('_', ' ', $pemeriksaan->status_tekanan_darah ?: 'optimal')) }}
                                </span>
                            </div>
                            <div class="text-2xl font-black text-slate-900">
                                {{ $pemeriksaan->tekanan_darah ?: '-' }} <span class="text-xs font-bold text-slate-500">mmHg</span>
                            </div>
                            <p class="text-[11px] text-slate-500">Target normal: &lt; 120/80 mmHg</p>
                        </div>

                        <!-- Berat Badan -->
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Berat Badan</span>
                                @if($pemeriksaan->perubahan_bb_formatted)
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ (float) $pemeriksaan->perubahan_bb < 0 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-sky-50 text-sky-700 border border-sky-200' }}">
                                        {{ $pemeriksaan->perubahan_bb_formatted }}
                                    </span>
                                @endif
                            </div>
                            <div class="text-2xl font-black text-slate-900">
                                {{ $pemeriksaan->berat_badan !== null ? number_format((float) $pemeriksaan->berat_badan, 1) . ' kg' : '-' }}
                            </div>
                            <p class="text-[11px] text-slate-500">TFU: {{ $pemeriksaan->tfu ? $pemeriksaan->tfu . ' cm' : '-' }} • DJJ: {{ $pemeriksaan->djj ? $pemeriksaan->djj . ' dpm' : '-' }}</p>
                        </div>
                    </div>

                    @if($pemeriksaan->catatan_klinis)
                        <div class="p-4 rounded-2xl bg-rose-50/50 border border-rose-100 text-xs text-slate-700 leading-relaxed">
                            <span class="font-bold text-rose-700">Catatan Klinis Pemeriksa:</span> {{ $pemeriksaan->catatan_klinis }}
                        </div>
                    @endif
                </section>

                <!-- SECTION 2: ANALISIS KONDISI & KEBUTUHAN NUTRISI -->
                <section class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="text-[10px] uppercase font-bold tracking-wider text-rose-500 block">PENCOCOKAN KONDISI &amp; KEBUTUHAN GIZI</span>
                            <h2 class="text-xl font-extrabold text-slate-900">Kebutuhan Nutrisi Berdasarkan Hasil Pemeriksaan</h2>
                        </div>
                        @if(count($hasil['kondisi_terdeteksi']) > 1)
                            <div class="flex flex-wrap gap-1.5">
                                <a href="{{ route('rekomendasi-makanan.index') }}"
                                   class="px-3 py-1.5 rounded-full text-xs font-bold transition {{ empty($filterKondisi) ? 'bg-[#b8235a] text-white' : 'bg-white border border-pink-200 text-brand-700 hover:bg-pink-50' }}">
                                    Semua Kondisi
                                </a>
                                @foreach($hasil['kondisi_terdeteksi'] as $kItem)
                                    <a href="{{ route('rekomendasi-makanan.index', ['kondisi' => $kItem['kode']]) }}"
                                       class="px-3 py-1.5 rounded-full text-xs font-bold transition {{ $filterKondisi === $kItem['kode'] ? 'bg-[#b8235a] text-white' : 'bg-white border border-pink-200 text-brand-700 hover:bg-pink-50' }}">
                                        {{ $kItem['judul'] }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        @foreach($hasil['kondisi_terdeteksi'] as $kondisi)
                            <div class="bg-white rounded-3xl border border-pink-100 p-5 sm:p-6 shadow-2xs space-y-3">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <h3 class="text-base font-extrabold text-slate-900">{{ $kondisi['judul'] }}</h3>
                                    <span class="text-[11px] font-bold px-3 py-1 rounded-full {{ $kondisi['badge_class'] }}">
                                        {{ $kondisi['nilai'] }}
                                    </span>
                                </div>

                                <div class="p-3 rounded-2xl bg-rose-50/60 border border-rose-100 text-xs">
                                    <span class="font-bold text-rose-700 block mb-0.5">Fokus Zat Gizi Dibutuhkan:</span>
                                    <span class="font-semibold text-slate-800">{{ $kondisi['kebutuhan_utama'] }}</span>
                                </div>

                                <p class="text-xs text-slate-600 leading-relaxed">
                                    <strong class="text-slate-800">Anjuran Klinis:</strong> {{ $kondisi['anjuran'] }}
                                </p>
                                <p class="text-xs text-emerald-800 bg-emerald-50/70 border border-emerald-100 p-3 rounded-2xl leading-relaxed">
                                    💡 <strong>Panduan Konsumsi:</strong> {{ $kondisi['tips_makan'] }}
                                </p>
                            </div>
                        @endforeach
                    </div>

                    <!-- Ringkasan Kebutuhan Nutrisi -->
                    <div class="bg-white rounded-3xl border border-slate-200/80 p-4 sm:p-5 flex flex-wrap items-center gap-2">
                        <span class="text-xs font-extrabold text-slate-700 mr-1">Prioritas Asupan Anda:</span>
                        @foreach($hasil['kebutuhan_nutrisi'] as $keb)
                            <span class="px-3 py-1 rounded-full bg-pink-50 text-brand-700 border border-pink-200 text-xs font-semibold">
                                ✓ {{ $keb }}
                            </span>
                        @endforeach
                    </div>
                </section>

                <!-- SECTION 3: ANJURAN MAKANAN DARI DATA INFORMASI NUTRISI ADMIN (AC #2) -->
                <section class="space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <span class="text-[10px] uppercase font-bold tracking-wider text-rose-500 block">KATALOG INFORMASI NUTRISI TERVERIFIKASI ADMIN</span>
                            <h2 class="text-xl font-extrabold text-slate-900">Anjuran Makanan yang Sesuai Kondisi Anda</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Daftar menu dan bahan makanan di bawah bersumber langsung dari tabel <strong>Informasi Nutrisi</strong> yang dikelola Admin &amp; Tenaga Kesehatan.
                            </p>
                        </div>
                        <span class="text-xs font-bold text-slate-500 shrink-0">
                            Menampilkan <strong class="text-slate-900">{{ $hasil['rekomendasis']->count() }}</strong> rekomendasi makanan
                        </span>
                    </div>

                    <!-- Pencarian dalam Rekomendasi -->
                    <form method="GET" action="{{ route('rekomendasi-makanan.index') }}" class="bg-white rounded-3xl p-4 border border-pink-100 shadow-2xs flex flex-col sm:flex-row gap-3">
                        @if(!empty($filterKondisi))
                            <input type="hidden" name="kondisi" value="{{ $filterKondisi }}">
                        @endif
                        <div class="flex-1 relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#b8235a]">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input type="text" name="q" value="{{ $searchTerm }}"
                                   placeholder="Cari nama makanan atau zat gizi (misal: zat besi, daging, ikan, kalsium)..."
                                   class="w-full pl-10 pr-4 py-2.5 bg-white border border-pink-200 focus:border-[#b8235a] rounded-xl text-xs font-semibold text-slate-800">
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="px-5 py-2.5 bg-[#b8235a] hover:bg-[#9f1239] text-white rounded-xl text-xs font-bold transition cursor-pointer">
                                Cari Menu
                            </button>
                            @if($searchTerm || $filterKondisi)
                                <a href="{{ route('rekomendasi-makanan.index') }}" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition">
                                    Reset
                                </a>
                            @endif
                        </div>
                    </form>

                    @if($hasil['rekomendasis']->isEmpty())
                        <div class="bg-white rounded-3xl border border-slate-200 p-10 text-center space-y-3">
                            <div class="text-2xl">🥗</div>
                            <h3 class="text-base font-bold text-slate-900">Belum Ada Data Makanan yang Cocok di Katalog</h3>
                            <p class="text-xs text-slate-500 max-w-md mx-auto">
                                Tidak ditemukan data informasi nutrisi yang cocok dengan pencarian saat ini. Anda dapat mereset filter atau melihat seluruh katalog nutrisi kehamilan.
                            </p>
                            <a href="{{ route('informasi-nutrisi.index', ['fase' => 'Masa Kehamilan']) }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#b8235a] text-white text-xs font-bold">
                                Lihat Katalog Informasi Nutrisi
                            </a>
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            @foreach($hasil['rekomendasis'] as $item)
                                <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs hover:shadow-lg transition-all duration-300 flex flex-col justify-between group">
                                    <div>
                                        <div class="relative h-48 bg-slate-100 overflow-hidden">
                                            <img src="{{ $item->foto ?: 'https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=600&q=80' }}"
                                                 alt="{{ $item->nama_bahan_menu }}"
                                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                                 onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1498837167922-ddd27525d352?auto=format&fit=crop&w=600&q=80';">

                                            <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                                                <span class="text-[11px] font-bold px-3 py-1 rounded-full bg-[#b8235a] text-white shadow-xs">
                                                    {{ $item->kategori_fase }}
                                                </span>
                                            </div>

                                            <div class="absolute bottom-3 right-3">
                                                <span class="text-[11px] font-bold px-3 py-1 rounded-xl bg-white/95 text-slate-800 shadow-xs border border-slate-100">
                                                    {{ $item->kategori_kondisi }}
                                                </span>
                                            </div>
                                        </div>

                                        <div class="p-5 sm:p-6 space-y-3">
                                            @if(!empty($item->kondisi_cocok))
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach($item->kondisi_cocok as $cocok)
                                                        <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full {{ $cocok['badge_class'] }}">
                                                            ✓ Sesuai: {{ $cocok['label'] }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif

                                            <div class="flex items-center gap-1.5 text-xs font-bold text-sky-700">
                                                <span>⚡</span>
                                                <span class="truncate">{{ $item->kandungan_gizi }}</span>
                                            </div>

                                            <h3 class="text-base font-extrabold text-slate-900 leading-snug group-hover:text-brand-600 transition line-clamp-2">
                                                {{ $item->nama_bahan_menu }}
                                            </h3>

                                            <p class="text-xs text-slate-600 line-clamp-3 leading-relaxed">
                                                {{ $item->saran_penggunaan }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="px-5 sm:px-6 pb-6 pt-2">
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
