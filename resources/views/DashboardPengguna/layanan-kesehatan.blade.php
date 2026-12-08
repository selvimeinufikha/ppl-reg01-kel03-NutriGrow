<!DOCTYPE html>
@php
    $userName = $namaKeluarga ?? ($user->name ?? 'Keluarga NutriGrow');
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Layanan Kesehatan Terdekat - NutriGrow</title>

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
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-[#f8fafc] flex overflow-hidden selection:bg-brand-500 selection:text-white">

@include('components.user-sidebar', ['active' => 'layanan-kesehatan'])

    <div class="flex-1 flex flex-col h-full overflow-hidden">

        <header class="h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between flex-shrink-0 z-20">
            <div class="flex items-center gap-2.5 sm:gap-3 flex-wrap">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-50 border border-slate-200/80 text-slate-700 text-xs font-semibold">
                    <span>{{ $tanggalHariIni }}</span>
                </div>
                <div class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-sky-50/80 border border-sky-200/70 text-sky-800 text-xs font-semibold">
                    <span>{{ $faskesInfo }}</span>
                </div>
                <div class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-rose-50/80 border border-rose-200/70 text-rose-800 text-xs font-semibold">
                    <span>{{ $userName }}</span>
                </div>
            </div>
            <div class="flex items-center gap-3">
                @include('components.user-notification-bell')
                <a href="{{ route('profil.index') }}" class="w-9 h-9 rounded-full bg-rose-700 text-white flex items-center justify-center font-bold text-xs shadow-xs">
                    {{ $user ? $user->inisial : 'NG' }}
                </a>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto px-4 sm:px-8 py-6 space-y-6">

            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-400 font-medium mb-2">
                    <a href="{{ route('dashboard.pengguna') }}" class="hover:text-slate-600 transition">Dashboard</a>
                    <span>&gt;</span>
                    <span>Rekam Medis</span>
                    <span>&gt;</span>
                    <span class="text-slate-800 font-bold">Layanan Kesehatan Terdekat</span>
                </nav>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Layanan Kesehatan Terdekat
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-2xl leading-relaxed">
                    Temukan Posyandu, Puskesmas, Klinik, atau Rumah Sakit rujukan KIA terdekat untuk konsultasi tumbuh kembang dan tindak lanjut risiko stunting.
                </p>
            </div>

            @if($anakTerkait)
                <div class="rounded-3xl bg-rose-50/80 border border-rose-200 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[11px] font-bold">
                            Rujukan Tindak Lanjut Risiko Stunting
                        </span>
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900">
                            Fasilitas Kesehatan yang Disarankan untuk {{ $anakTerkait->nama }}
                        </h2>
                        <p class="text-xs text-slate-600">
                            Bawa hasil skrining peringatan dini dari NutriGrow dan Buku KIA saat berkunjung ke fasilitas kesehatan di bawah ini.
                        </p>
                    </div>
                    <a href="{{ route('risiko-stunting.detail', ['anak' => $anakTerkait->id]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-rose-200 text-brand-700 font-bold text-xs hover:bg-rose-50 transition shrink-0">
                        <span>Lihat Detail Risiko Anak</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            @endif

            <!-- SEARCH & FILTER FASKES -->
            <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-2xs">
                <form method="GET" action="{{ route('layanan-kesehatan.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                    @if($anakTerkait)
                        <input type="hidden" name="anak_id" value="{{ $anakTerkait->id }}">
                    @endif
                    @if($kategoriRisiko)
                        <input type="hidden" name="kategori" value="{{ $kategoriRisiko }}">
                    @endif
                    <div class="sm:col-span-6 relative">
                        <input type="text" name="q" value="{{ $searchQ }}" placeholder="Cari nama puskesmas, posyandu, klinik, atau alamat..." class="w-full pl-4 pr-4 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <div class="sm:col-span-4">
                        <select name="jenis" class="w-full px-3.5 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="">Semua Jenis Fasilitas</option>
                            <option value="posyandu" {{ $jenis === 'posyandu' ? 'selected' : '' }}>Posyandu</option>
                            <option value="puskesmas" {{ $jenis === 'puskesmas' ? 'selected' : '' }}>Puskesmas</option>
                            <option value="klinik" {{ $jenis === 'klinik' ? 'selected' : '' }}>Klinik Pratama</option>
                            <option value="rumah_sakit" {{ $jenis === 'rumah_sakit' ? 'selected' : '' }}>Rumah Sakit</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="w-full py-2.5 px-4 rounded-2xl bg-brand-800 hover:bg-brand-900 text-white text-xs font-bold transition cursor-pointer">
                            Cari Faskes
                        </button>
                    </div>
                </form>
            </div>

            <!-- REKOMENDASI TERDEKAT BERDASARKAN ALAMAT PROFIL -->
            <div class="space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <span class="text-[10px] uppercase font-bold tracking-wider text-sky-600 block">REKOMENDASI TERDEKAT</span>
                        <h2 class="text-lg font-extrabold text-slate-900">
                            Rekomendasi Sekitar {{ $rekomendasiLokasi['acuan_lokasi'] }}
                        </h2>
                        <p class="text-xs text-slate-500">{{ $rekomendasiLokasi['wilayah'] }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach($rekomendasiLokasi['fasilitas'] as $faskes)
                        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-2xs flex flex-col justify-between space-y-4">
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">
                                        {{ $faskes['kategori'] }}
                                    </span>
                                    <span class="text-[11px] font-bold text-emerald-700">{{ $faskes['jarak'] }}</span>
                                </div>
                                <h3 class="text-sm sm:text-base font-extrabold text-slate-900">{{ $faskes['nama'] }}</h3>
                                <p class="text-xs text-slate-600">{{ $faskes['alamat'] }}</p>
                                <p class="text-[11px] text-slate-500">🕒 {{ $faskes['jam_buka'] }}</p>
                                <p class="text-[11px] text-slate-500">📞 {{ $faskes['telepon'] }}</p>
                            </div>
                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($faskes['nama'] . ' ' . $faskes['alamat']) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-800 text-xs font-bold transition">
                                <span>Buka Peta Lokasi</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- DAFTAR FASILITAS KESEHATAN TERDAFTAR DI DATABASE -->
            @if($fasilitasList->isNotEmpty())
                <div class="space-y-4">
                    <div>
                        <span class="text-[10px] uppercase font-bold tracking-wider text-rose-600 block">DIREKTORI FASKES NUTRIGROW</span>
                        <h2 class="text-lg font-extrabold text-slate-900">Fasilitas Kesehatan Terdaftar</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($fasilitasList as $item)
                            <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-2xs flex flex-col justify-between space-y-3">
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $item->jenis_badge }}">
                                            {{ $item->jenis_label }}
                                        </span>
                                        <span class="text-[11px] font-semibold text-slate-500">{{ $item->wilayah }}</span>
                                    </div>
                                    <h3 class="text-base font-extrabold text-slate-900">{{ $item->nama_fasilitas }}</h3>
                                    <p class="text-xs text-slate-600">{{ $item->alamat }}</p>
                                    @if($item->layanan_tambahan)
                                        <p class="text-[11px] text-slate-500">Layanan: {{ $item->layanan_tambahan }}</p>
                                    @endif
                                    <div class="flex flex-wrap gap-3 text-[11px] text-slate-500 pt-1">
                                        @if($item->jam_layanan)
                                            <span>🕒 {{ $item->jam_layanan }}</span>
                                        @endif
                                        @if($item->kontak)
                                            <span>📞 {{ $item->kontak }}</span>
                                        @endif
                                    </div>
                                </div>
                                <a href="{{ $item->maps_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-700 hover:underline">
                                    <span>Lihat di Google Maps</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </main>
    </div>

</body>
</html>
