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
    <title>Detail Alasan Risiko &amp; Saran Tindak Lanjut - NutriGrow</title>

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

@include('components.user-sidebar', ['active' => 'risiko-stunting'])

    <div class="flex-1 flex flex-col h-full overflow-hidden">

        <!-- TOP HEADER BAR -->
        <header class="h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between flex-shrink-0 z-20">
            <div class="flex items-center gap-2.5 sm:gap-3 flex-wrap">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-50 border border-slate-200/80 text-slate-700 text-xs font-semibold">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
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
                <a href="{{ route('profil.index') }}" class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-full bg-rose-700 text-white flex items-center justify-center font-bold text-xs shadow-xs">
                        {{ $user ? $user->inisial : 'NG' }}
                    </div>
                </a>
            </div>
        </header>

        <!-- MAIN SCROLLABLE BODY -->
        <main class="flex-1 overflow-y-auto px-4 sm:px-8 py-6 space-y-6">

            <!-- BREADCRUMB & HEADER -->
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-400 font-medium mb-2 flex-wrap">
                    <a href="{{ route('dashboard.pengguna') }}" class="hover:text-slate-600 transition">Dashboard</a>
                    <span>&gt;</span>
                    <a href="{{ route('risiko-stunting.index', $selectedAnak ? ['anak_id' => $selectedAnak->id] : []) }}" class="hover:text-slate-600 transition">Risiko Stunting</a>
                    <span>&gt;</span>
                    <span class="text-slate-800 font-bold">Alasan Risiko &amp; Saran Tindak Lanjut</span>
                </nav>

                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-800 text-[11px] font-bold mb-2">
                            <span>ℹ️</span>
                            <span>{{ $keteranganPeringatanDini['badge'] }}</span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                            Detail Alasan Risiko &amp; Saran Tindak Lanjut
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-2xl leading-relaxed">
                            Penjelasan rinci indikator penilaian risiko stunting serta langkah tindak lanjut yang direkomendasikan untuk keluarga.
                        </p>
                    </div>

                    @if($selectedAnak)
                        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                            <a href="{{ route('risiko-stunting.index', ['anak_id' => $selectedAnak->id]) }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-2xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-bold text-slate-700 transition shadow-2xs">
                                <span>&larr;</span>
                                <span>Kembali ke Ringkasan</span>
                            </a>

                            <div class="relative">
                                <button type="button" onclick="toggleDetailChildDropdown()" class="flex items-center gap-2.5 px-4 py-2.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:border-pink-300 transition cursor-pointer">
                                    <span class="text-sm">👶</span>
                                    <div class="text-left">
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">PROFIL ANAK</span>
                                        <span class="text-xs font-extrabold text-slate-900 block">{{ $selectedAnak->nama }}</span>
                                    </div>
                                    <svg class="w-4 h-4 text-slate-400 ml-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>

                                <div id="detailChildDropdownMenu" class="hidden absolute right-0 mt-2 w-72 bg-white rounded-2xl shadow-xl border border-slate-100 p-2 z-30">
                                    @foreach($anaks as $anakItem)
                                        <a href="{{ route('risiko-stunting.detail', ['anak' => $anakItem->id]) }}" class="flex items-center justify-between p-2.5 rounded-xl hover:bg-pink-50/70 transition {{ $anakItem->id === $selectedAnak->id ? 'bg-pink-50/90 font-bold text-brand-700' : 'text-slate-700' }}">
                                            <div>
                                                <div class="text-xs font-bold leading-tight">{{ $anakItem->nama }}</div>
                                                <div class="text-[10px] text-slate-400">{{ $anakItem->usia_formatted }} &bull; {{ $anakItem->jenis_kelamin }}</div>
                                            </div>
                                            @if($anakItem->id === $selectedAnak->id)
                                                <span class="text-brand-600 text-xs font-bold">&check;</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- KETERANGAN PERINGATAN DINI, BUKAN DIAGNOSIS MEDIS (Acceptance Criterion) -->
            <div class="rounded-3xl bg-sky-50/90 border border-sky-200 p-5 flex items-start gap-4 shadow-2xs">
                <div class="w-10 h-10 rounded-2xl bg-sky-600 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-extrabold text-sky-950">{{ $keteranganPeringatanDini['judul'] }}</h2>
                    </div>
                    <p class="text-xs text-sky-900/80 leading-relaxed">
                        {{ $keteranganPeringatanDini['isi'] }}
                    </p>
                </div>
            </div>

            @if(!$selectedAnak)
                <div class="bg-white rounded-3xl border border-dashed border-slate-300 p-10 text-center space-y-3">
                    <h2 class="text-lg font-extrabold text-slate-900">Data Anak Belum Tersedia</h2>
                    <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto">
                        Tambahkan data anak terlebih dahulu untuk melihat detail alasan penilaian risiko dan saran tindak lanjut.
                    </p>
                    <a href="{{ route('data-anak.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-brand-800 text-white text-xs font-bold">
                        <span>Lengkapi Data Anak</span>
                    </a>
                </div>
            @else
                <!-- RINGKASAN KATEGORI RISIKO -->
                @php
                    $kKey = $assessment['kategori_key'];
                    $bannerStyle = match ($assessment['alert_theme']) {
                        'emerald' => 'bg-emerald-50/70 border-emerald-200',
                        'amber'   => 'bg-amber-50/70 border-amber-200',
                        'rose'    => 'bg-rose-50/70 border-rose-200',
                        default   => 'bg-slate-100/80 border-slate-200',
                    };
                @endphp
                <div class="rounded-3xl border p-6 shadow-2xs space-y-3 {{ $bannerStyle }}">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="px-3.5 py-1 rounded-full border text-xs font-extrabold {{ $assessment['badge_class'] }}">
                                {{ $assessment['kategori_label'] }}
                            </span>
                            <h2 class="text-base sm:text-lg font-extrabold text-slate-900">
                                {{ $assessment['judul_ringkasan'] }}
                            </h2>
                        </div>
                        @if($assessment['has_measurements'])
                            <span class="text-xs font-bold text-slate-600 bg-white/90 px-3 py-1 rounded-xl border border-slate-200/80">
                                Pengukuran Terakhir: {{ $assessment['pengukuran_terbaru']['tanggal'] }}
                            </span>
                        @endif
                    </div>
                    <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                        {{ $assessment['alasan_penilaian']['ringkasan'] }}
                    </p>
                    @if(!empty($assessment['peringatan']['perlu_peringatan']))
                        <div class="pt-2 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200/70">
                            <span class="text-xs font-bold text-slate-800">
                                🔔 {{ $assessment['peringatan']['judul'] }}
                            </span>
                            <a href="{{ $assessment['peringatan']['tautan_layanan_url'] }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs shadow-xs transition">
                                <span>{{ $assessment['peringatan']['tautan_layanan_label'] }}</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    @endif
                </div>

                <!-- SECTION 1: ALASAN PENILAIAN RISIKO -->
                <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-2xs space-y-5">
                    <div>
                        <span class="text-[10px] uppercase font-bold tracking-wider text-rose-600 block">TRANSKRIP EVALUASI INDIKATOR</span>
                        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Alasan Penilaian Risiko</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Rincian alasan mengapa <strong class="text-slate-700">{{ $selectedAnak->nama }}</strong> memperoleh kategori <strong class="text-slate-700">{{ $assessment['kategori_label'] }}</strong> berdasarkan 4 komponen penilaian.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($assessment['alasan_penilaian']['rincian'] as $item)
                            @php
                                $itemBadge = match ($item['status_level']) {
                                    'danger'  => 'bg-rose-50 text-rose-700 border-rose-200',
                                    'warning' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'normal'  => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    default   => 'bg-slate-100 text-slate-600 border-slate-200',
                                };
                            @endphp
                            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="text-xs font-extrabold text-slate-900 block">{{ $item['komponen'] }}</span>
                                        <span class="text-[11px] font-bold text-slate-500">{{ $item['status_label'] }}</span>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold shrink-0 {{ $itemBadge }}">
                                        {{ $item['nilai'] }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-700 leading-relaxed">
                                    {{ $item['alasan'] }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- SECTION 2: SARAN TINDAK LANJUT -->
                <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-2xs space-y-5">
                    <div>
                        <span class="text-[10px] uppercase font-bold tracking-wider text-emerald-600 block">REKOMENDASI AKSI KELUARGA</span>
                        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Saran Tindak Lanjut</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Langkah tindak lanjut yang disarankan sesuai kategori risiko dan kondisi spesifik anak.
                        </p>
                    </div>

                    <div class="space-y-4">
                        @foreach($assessment['saran_tindak_lanjut'] as $saran)
                            <div class="rounded-2xl border border-slate-200/90 p-5 space-y-3 hover:border-pink-200 transition">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-bold {{ $saran['badge_class'] }}">
                                            {{ $saran['prioritas'] }}
                                        </span>
                                        <span class="text-[11px] font-semibold text-slate-500">{{ $saran['kategori'] }}</span>
                                    </div>
                                    @if(!empty($saran['tautan_url']))
                                        <a href="{{ $saran['tautan_url'] }}" class="inline-flex items-center gap-1 text-xs font-bold text-brand-700 hover:underline shrink-0">
                                            <span>{{ $saran['tautan_label'] }}</span>
                                            <span>&rarr;</span>
                                        </a>
                                    @endif
                                </div>

                                <h3 class="text-sm sm:text-base font-extrabold text-slate-900">{{ $saran['judul'] }}</h3>
                                <p class="text-xs text-slate-600 leading-relaxed">{{ $saran['deskripsi'] }}</p>

                                @if(!empty($saran['langkah']))
                                    <ul class="space-y-1.5 pt-1">
                                        @foreach($saran['langkah'] as $step)
                                            <li class="flex items-start gap-2 text-xs text-slate-700">
                                                <span class="w-4 h-4 rounded-full bg-rose-50 text-brand-700 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&check;</span>
                                                <span>{{ $step }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- SECTION 3: REKOMENDASI NUTRISI TERKAIT DARI KATALOG (JIKA TERSEDIA) -->
                @if($rekomendasiNutrisi->isNotEmpty())
                    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-2xs space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="text-[10px] uppercase font-bold tracking-wider text-amber-600 block">DUKUNGAN ASUPAN HARIAN</span>
                                <h2 class="text-lg font-extrabold text-slate-900">Referensi Menu &amp; Informasi Nutrisi</h2>
                            </div>
                            <a href="{{ route('informasi-nutrisi.index') }}" class="text-xs font-bold text-brand-700 hover:underline">
                                Lihat Semua &rarr;
                            </a>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            @foreach($rekomendasiNutrisi as $nutrisi)
                                <div class="rounded-2xl border border-slate-200/80 p-4 space-y-2 bg-slate-50/40">
                                    <span class="inline-block px-2 py-0.5 rounded-full bg-rose-50 text-brand-700 text-[10px] font-bold">
                                        {{ $nutrisi->kategori_kondisi }}
                                    </span>
                                    <h3 class="text-sm font-extrabold text-slate-900">{{ $nutrisi->nama_bahan_menu }}</h3>
                                    <p class="text-[11px] font-semibold text-amber-800">{{ $nutrisi->kandungan_gizi }}</p>
                                    <p class="text-xs text-slate-600 line-clamp-2">{{ $nutrisi->saran_penggunaan }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif

        </main>
    </div>

    <script>
        function toggleDetailChildDropdown() {
            const menu = document.getElementById('detailChildDropdownMenu');
            if (menu) menu.classList.toggle('hidden');
        }
    </script>
</body>
</html>
