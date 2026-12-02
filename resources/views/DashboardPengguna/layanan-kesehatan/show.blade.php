<!DOCTYPE html>
@php
    $userName = $userName ?? (Auth::check() ? Auth::user()->name : 'Ibu Sarah Rahmawati');
    $userId = $userId ?? 'NGW-88291-JKT';
    \Carbon\Carbon::setLocale('id');
    $tanggalHariIni = $tanggalHariIni ?? \Carbon\Carbon::now()->translatedFormat('l, j F Y');
    $is24Jam = str_contains(strtolower($fasilitas->jam_layanan ?? ''), '24 jam') || str_contains(strtolower($fasilitas->layanan_tambahan ?? ''), 'ugd');
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $fasilitas->nama_fasilitas }} - Layanan Kesehatan NutriGrow</title>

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
    @include('components.user-sidebar', ['active' => 'layanan-kesehatan'])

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

                <a href="{{ route('layanan-kesehatan.index', request()->only(['lat', 'lng'])) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 text-xs font-bold transition">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Kembali ke Daftar Layanan Kesehatan</span>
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
        <main class="flex-1 overflow-y-auto no-scrollbar p-4 sm:p-6 lg:p-8 space-y-6 max-w-5xl w-full mx-auto">

            <!-- BREADCRUMB -->
            <nav class="flex items-center gap-1.5 text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard.pengguna') }}" class="hover:text-brand-600 transition">Dashboard</a>
                <span>&gt;</span>
                <a href="{{ route('layanan-kesehatan.index') }}" class="hover:text-brand-600 transition">Layanan Kesehatan</a>
                <span>&gt;</span>
                <span class="text-brand-600 font-semibold truncate max-w-[200px] sm:max-w-md">{{ $fasilitas->nama_fasilitas }}</span>
            </nav>

            <!-- DETAIL CARD FASILITAS KESEHATAN -->
            <section class="bg-white rounded-3xl border border-pink-100/80 overflow-hidden shadow-sm">

                <!-- Header Banner Visual -->
                <div class="relative bg-gradient-to-r from-pink-50 via-rose-50 to-sky-50 p-6 sm:p-8 border-b border-slate-100">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold shadow-2xs {{ $fasilitas->jenis_badge }}">
                                    <span class="w-2 h-2 rounded-full {{ $fasilitas->jenis_dot_color }}"></span>
                                    <span>{{ $fasilitas->jenis_label }}</span>
                                </span>

                                @if ($is24Jam)
                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500 text-white shadow-2xs">
                                        ● UGD / Siaga 24 Jam
                                    </span>
                                @endif

                                @if ($fasilitas->akreditasi)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white border border-slate-200 text-slate-700">
                                        Akreditasi: {{ $fasilitas->akreditasi }}
                                    </span>
                                @endif

                                @if ($distanceFormatted)
                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-slate-900 text-white">
                                        <svg class="w-3.5 h-3.5 text-rose-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        </svg>
                                        <span>{{ $distanceFormatted }}</span>
                                    </span>
                                @endif
                            </div>

                            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-snug">
                                {{ $fasilitas->nama_fasilitas }}
                            </h1>

                            @if ($fasilitas->kode_faskes)
                                <p class="text-xs text-slate-500 font-mono">
                                    Kode Faskes Resmi: <strong class="text-slate-700">{{ $fasilitas->kode_faskes }}</strong>
                                </p>
                            @endif
                        </div>

                        <!-- Quick Call & Map Action Buttons -->
                        <div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $fasilitas->kontak) }}"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-pink-200 hover:bg-pink-50 text-brand-700 font-bold text-xs shadow-2xs transition">
                                <svg class="w-4 h-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                                <span>Hubungi Faskes</span>
                            </a>

                            <a href="{{ $mapsDirectionsUrl }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 hover:from-brand-700 hover:to-pink-600 text-white font-bold text-xs shadow-md shadow-pink-500/20 transition">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                                </svg>
                                <span>Petunjuk Arah Peta</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Informasi Utama: Alamat, Jam Layanan, Kontak, Layanan & Peta -->
                <div class="p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-12 gap-6">

                    <!-- Kolom Kiri: Info Kontak & Operasional -->
                    <div class="lg:col-span-7 space-y-5">
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                            Informasi Layanan &amp; Kontak Resmi
                        </h2>

                        <div class="space-y-4">
                            <!-- Alamat Lengkap -->
                            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-100 flex items-start gap-3.5">
                                <div class="w-9 h-9 rounded-xl bg-pink-50 text-brand-600 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Alamat Lengkap</div>
                                    <div class="text-xs sm:text-sm font-semibold text-slate-800 mt-0.5 leading-relaxed">
                                        {{ $fasilitas->alamat }}
                                    </div>
                                    @if ($fasilitas->wilayah)
                                        <div class="text-xs text-slate-500 mt-1">
                                            Wilayah / Kecamatan: <span class="font-semibold text-slate-700">{{ $fasilitas->wilayah }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Jam Layanan -->
                            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-100 flex items-start gap-3.5">
                                <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Jam Layanan Operasional</div>
                                    <div class="text-xs sm:text-sm font-bold text-slate-800 mt-0.5">
                                        {{ $fasilitas->jam_layanan ?: 'Setiap Hari • 24 Jam Operasional' }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        Pastikan datang sesuai jam poli KIA/Gizi atau hubungi kontak terlebih dahulu.
                                    </div>
                                </div>
                            </div>

                            <!-- Kontak Telepon & PIC -->
                            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-100 flex items-start gap-3.5">
                                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                </div>
                                <div>
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kontak Resmi Fasilitas</div>
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $fasilitas->kontak) }}"
                                       class="text-sm sm:text-base font-extrabold text-brand-600 hover:underline mt-0.5 inline-block">
                                        {{ $fasilitas->kontak }}
                                    </a>
                                    @if ($fasilitas->pic)
                                        <div class="text-xs text-slate-500 mt-1">
                                            Penanggung Jawab (PIC): <span class="font-semibold text-slate-700">{{ $fasilitas->pic }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Layanan Tersedia -->
                        <div class="pt-2">
                            <div class="text-xs font-extrabold text-slate-900 mb-2.5">Layanan Kesehatan yang Tersedia</div>
                            @if ($fasilitas->layanan_tambahan)
                                <div class="flex flex-wrap gap-2">
                                    @foreach (explode(',', $fasilitas->layanan_tambahan) as $lay)
                                        @if (trim($lay))
                                            <span class="px-3 py-1.5 rounded-xl bg-sky-50 text-sky-700 text-xs font-semibold border border-sky-100">
                                                ✓ {{ trim($lay) }}
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-slate-500">Pemeriksaan Kehamilan (ANC), Pemantauan Tumbuh Kembang Anak, dan Konsultasi Gizi.</p>
                            @endif
                        </div>
                    </div>

                    <!-- Kolom Kanan: Integrasi Peta & Tautan Lokasi -->
                    <div class="lg:col-span-5 space-y-4">
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                            Peta Lokasi &amp; Navigasi
                        </h2>

                        <div class="rounded-2xl border border-slate-200 overflow-hidden bg-slate-100 shadow-2xs">
                            @if (is_numeric($fasilitas->latitude) && is_numeric($fasilitas->longitude))
                                <iframe
                                    title="Peta Lokasi {{ $fasilitas->nama_fasilitas }}"
                                    class="w-full h-60 border-0"
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade"
                                    src="https://maps.google.com/maps?q={{ $fasilitas->latitude }},{{ $fasilitas->longitude }}&hl=id&z=15&output=embed">
                                </iframe>
                            @else
                                <div class="h-60 flex items-center justify-center text-xs text-slate-400 p-6 text-center">
                                    Koordinat peta belum diatur untuk fasilitas ini.
                                </div>
                            @endif

                            <div class="bg-white p-4 border-t border-slate-100 space-y-3">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-slate-400 font-medium">Titik Koordinat:</span>
                                    <span class="font-mono font-bold text-slate-700">{{ $fasilitas->koordinat_formatted }}</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <a href="{{ $mapsSearchUrl }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
                                        <span>Buka Peta</span>
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                        </svg>
                                    </a>

                                    <a href="{{ $mapsDirectionsUrl }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-gradient-to-r from-brand-600 to-rose-600 hover:from-brand-700 hover:to-rose-700 text-white font-bold text-xs shadow-sm transition">
                                        <span>Mulai Rute</span>
                                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Info Sumber Data -->
                        <div class="p-4 rounded-2xl bg-sky-50/70 border border-sky-100 text-[11px] text-sky-900 leading-relaxed">
                            <strong>Data Terverifikasi Faskes:</strong> Informasi alamat, jam operasional, dan kontak dikelola langsung oleh admin dan tenaga kesehatan fasilitas terkait.
                        </div>
                    </div>
                </div>

                <!-- Footer Card -->
                <div class="px-6 sm:px-8 py-4 bg-slate-50/60 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('layanan-kesehatan.index', request()->only(['lat', 'lng'])) }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span>Kembali ke Daftar Fasilitas</span>
                    </a>

                    <span class="text-[11px] text-slate-400">
                        Diperbarui terakhir: {{ $fasilitas->updated_at ? $fasilitas->updated_at->translatedFormat('d M Y H:i') . ' WIB' : '-' }}
                    </span>
                </div>
            </section>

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
