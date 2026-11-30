<!DOCTYPE html>
@php
    $userName = $userName ?? (Auth::check() ? Auth::user()->name : 'Ibu Sarah Rahmawati');
    $userId = $userId ?? 'NGW-88291-JKT';
    \Carbon\Carbon::setLocale('id');
    $tanggalHariIni = $tanggalHariIni ?? \Carbon\Carbon::now()->translatedFormat('l, j F Y');
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $artikel->title }} - Edukasi Gizi NutriGrow</title>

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
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-[#f8fafc] flex overflow-hidden selection:bg-brand-500 selection:text-white">

    <!-- SIDEBAR PENGGUNA -->
    @include('components.user-sidebar', ['active' => 'edukasi-gizi'])

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col h-full overflow-hidden">

        <!-- STICKY TOP HEADER BAR -->
        <header class="h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between flex-shrink-0 z-20">
            <div class="flex items-center gap-2.5 sm:gap-3">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <a href="{{ route('edukasi-gizi.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 text-xs font-bold transition">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Kembali ke Daftar Artikel</span>
                </a>
            </div>

            <!-- Right Profile & Notification Controls -->
            <div class="flex items-center gap-3">
                <div class="relative">
                    <button type="button" class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200/80 text-slate-600 flex items-center justify-center transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                    </button>
                    <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-brand-600 text-white text-[10px] font-extrabold flex items-center justify-center ring-2 ring-white">
                        3
                    </span>
                </div>

                <a href="{{ Route::has('profil.index') ? route('profil.index') : 'javascript:void(0)' }}" class="flex items-center gap-2 hover:opacity-90 transition">
                    @if (isset($user) && $user && $user->foto_profil_url)
                        <img src="{{ $user->foto_profil_url }}" alt="{{ $userName }}" class="w-9 h-9 rounded-full object-cover ring-2 ring-pink-100 shadow-xs">
                    @else
                        <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-brand-600 to-pink-500 text-white font-bold text-xs flex items-center justify-center shadow-xs">
                            {{ strtoupper(substr($userName, 4, 1) ?: 'S') }}
                        </div>
                    @endif
                </a>
            </div>
        </header>

        <!-- SCROLLABLE MAIN CONTENT -->
        <main class="flex-1 overflow-y-auto no-scrollbar p-4 sm:p-6 lg:p-8 space-y-6 max-w-4xl w-full mx-auto">

            <!-- BREADCRUMB -->
            <nav class="flex items-center gap-1.5 text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard.pengguna') }}" class="hover:text-brand-600 transition">Dashboard</a>
                <span>&gt;</span>
                <a href="{{ route('edukasi-gizi.index') }}" class="hover:text-brand-600 transition">Edukasi Gizi</a>
                <span>&gt;</span>
                <span class="text-brand-600 font-semibold truncate max-w-[200px] sm:max-w-md">{{ $artikel->title }}</span>
            </nav>

            <!-- ARTICLE DETAIL CARD -->
            <article class="bg-white rounded-3xl border border-pink-100/80 p-6 sm:p-10 shadow-sm space-y-6">

                <!-- Meta Header: Fase Badge, Waktu Baca, Views -->
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold shadow-2xs {{ $artikel->phase_config['badge'] ?? 'bg-sky-50 text-sky-700 border border-sky-200/60' }}">
                            <span>{{ $artikel->phase_config['icon'] ?? '👶' }}</span>
                            <span>Fase {{ $artikel->phase_config['label'] ?? ucfirst($artikel->phase) }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1 text-xs text-slate-400 font-medium">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>{{ $artikel->read_time }}</span>
                        </span>
                    </div>

                    <div class="flex items-center gap-3 text-xs text-slate-400">
                        <span>Diterbitkan: <strong>{{ $artikel->publish_date ?: \Carbon\Carbon::parse($artikel->created_at)->translatedFormat('d M Y') }}</strong></span>
                        <span>&bull;</span>
                        <span>{{ number_format($artikel->views, 0, ',', '.') }} x dibaca</span>
                    </div>
                </div>

                <!-- Judul Artikel -->
                <div>
                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">
                        {{ $artikel->full_title ?: $artikel->title }}
                    </h1>

                    <!-- Author Info -->
                    <div class="flex items-center gap-3 mt-4 pt-4 border-t border-slate-100">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-600 to-pink-500 text-white font-bold text-sm flex items-center justify-center shadow-xs">
                            {{ strtoupper(substr($artikel->author ?: 'D', 0, 1)) }}
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-800">
                                Ditulis &amp; Ditinjau oleh: {{ $artikel->author ?: 'dr. Sarah Diana' }}
                            </div>
                            <div class="text-[11px] text-slate-400">
                                Tim Kesehatan NutriGrow &amp; Dinas Kesehatan
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cover Image -->
                <div class="relative rounded-3xl overflow-hidden aspect-[16/9] bg-slate-100 shadow-sm">
                    <img src="{{ $artikel->image ? (str_starts_with($artikel->image, 'http') ? $artikel->image : asset($artikel->image)) : asset('images/nutrition-food.jpg') }}" 
                         alt="{{ $artikel->title }}" 
                         class="w-full h-full object-cover">
                </div>

                <!-- Ringkasan Singkat / Lead Paragraph -->
                @if ($artikel->summary)
                    <div class="p-4 sm:p-5 rounded-2xl bg-pink-50/60 border border-pink-100 text-brand-900 text-xs sm:text-sm font-medium leading-relaxed italic">
                        "{{ $artikel->summary }}"
                    </div>
                @endif

                <!-- Isi Lengkap Artikel -->
                <div class="text-slate-700 text-sm sm:text-base leading-relaxed space-y-4 font-normal">
                    @if ($artikel->content)
                        {!! nl2br(e($artikel->content)) !!}
                    @else
                        <p>
                            Pemberian gizi yang seimbang merupakan kunci utama pencegahan stunting pada 1000 Hari Pertama Kehidupan (HPK). Periode emas ini dimulai sejak janin di dalam kandungan hingga anak berusia dua tahun, di mana pertumbuhan sel otak dan fisik berlangsung dengan sangat pesat.
                        </p>
                        <p>
                            Pastikan asupan protein hewani seperti telur, hati ayam, ikan kembung, dan daging tercukupi setiap kali makan. Protein hewani mengandung spektrum asam amino esensial lengkap yang langsung diserap tubuh untuk membentuk massa otot dan merangsang lempeng pertumbuhan tulang (epiphyseal plate).
                        </p>
                        <p>
                            Selain protein, mikronutrien penting seperti zat besi, seng (zinc), asam folat, kalsium, dan vitamin A juga memegang peranan krusial dalam metabolisme jaringan serta mencegah anemia pada ibu dan balita.
                        </p>
                    @endif
                </div>

                <!-- Callout Edukasi & Rekomendasi -->
                <div class="mt-8 p-5 rounded-2xl bg-gradient-to-r from-sky-50 to-pink-50 border border-sky-100 flex items-start gap-3.5">
                    <div class="w-8 h-8 rounded-xl bg-sky-500 text-white flex items-center justify-center flex-shrink-0 font-bold text-sm shadow-xs">
                        i
                    </div>
                    <div class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                        <strong class="text-slate-900 block font-bold mb-0.5">Saran &amp; Catatan Medis:</strong>
                        Jika Anda membutuhkan panduan spesifik atau balita mengalami kesulitan kenaikan berat badan, segera konsultasikan dengan tenaga kesehatan di Puskesmas atau Posyandu terdekat melalui menu Layanan Kesehatan.
                    </div>
                </div>

                <!-- Footer Artikel: Tombol Kembali & Share -->
                <div class="pt-6 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('edukasi-gizi.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span>Kembali ke Edukasi Gizi</span>
                    </a>

                    <a href="{{ Route::has('layanan-kesehatan.index') ? route('layanan-kesehatan.index') : route('dashboard.pengguna') . '#layanan-kesehatan' }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 hover:from-brand-700 hover:to-pink-600 text-white font-bold text-xs shadow-md shadow-pink-500/20 transition">
                        <span>Cari Fasilitas Kesehatan Terdekat</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                </div>
            </article>

        </main>
    </div>

    <!-- SCRIPT MOBILE SIDEBAR TOGGLE -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.toggle('-translate-x-full');
            }
        }
    </script>
</body>
</html>
