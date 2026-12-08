<!DOCTYPE html>
@php
    $userName = $user->name ?? 'Keluarga NutriGrow';
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Rekomendasi Asupan Gizi Berdasarkan Fase - NutriGrow</title>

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
    @include('components.user-sidebar', ['active' => 'rekomendasi-gizi-fase'])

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
                        Panduan Gizi Terpersonalisasi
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
                    <span class="text-brand-600 font-bold">Rekomendasi Gizi Berdasarkan Fase</span>
                </div>
                <a href="{{ route('informasi-nutrisi.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-pink-200 text-brand-700 hover:bg-pink-50 text-[11px] font-bold transition">
                    <span>📚 Lihat Katalog Nutrisi Lengkap</span>
                </a>
            </div>

            @include('components.rekomendasi-nutrisi-tabs', ['activeTab' => 'fase'])

            <!-- HERO BANNER -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-rose-50/90 via-pink-50/70 to-purple-50/40 border border-pink-100 p-6 sm:p-8 shadow-xs">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                    <div class="space-y-3 max-w-2xl">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-100/80 text-brand-800 text-xs font-bold border border-rose-200/80">
                            <span>🥗 Personalisasi Fase &amp; Usia Keluarga</span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">
                            Rekomendasi Asupan Gizi Berdasarkan Fase
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Pilih subjek keluarga — <strong class="text-slate-800">Pasangan Pra-Hamil</strong>, <strong class="text-slate-800">Ibu Hamil</strong>, atau <strong class="text-slate-800">Anak</strong> — untuk melihat saran asupan gizi dan makanan yang sesuai dengan fase atau usia terkini berdasarkan data profil Anda.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2 text-[11px] font-semibold text-slate-600 shrink-0">
                        <span class="px-3 py-1.5 rounded-2xl bg-white/90 border border-pink-100 shadow-2xs">✓ Deteksi Fase Otomatis</span>
                        <span class="px-3 py-1.5 rounded-2xl bg-white/90 border border-pink-100 shadow-2xs">✓ Sesuai Trimester &amp; Usia</span>
                    </div>
                </div>
            </div>

            <!-- STEP 1: PILIH SUBJEK -->
            <section class="space-y-4">
                <div>
                    <span class="text-[10px] uppercase font-bold tracking-wider text-rose-500 block">LANGKAH 1</span>
                    <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Pilih Subjek Keluarga</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Klik salah satu subjek di bawah untuk melihat rekomendasi nutrisi sesuai fase atau usianya.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    @foreach($subjekRingkasan as $kode => $item)
                        @php
                            $isActive = ($selectedSubjek === $kode);
                            $isLengkap = $item['data_lengkap'];
                        @endphp
                        <a href="{{ route('rekomendasi-nutrisi.index', ['subjek' => $kode]) }}"
                           class="rounded-3xl p-6 transition-all duration-300 flex flex-col justify-between cursor-pointer group {{ $isActive ? 'bg-gradient-to-b from-rose-50/90 via-pink-50/40 to-white border-2 border-[#b8235a] shadow-md shadow-pink-500/10' : 'bg-white border border-slate-200/90 hover:border-pink-300 hover:shadow-md' }}">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-4">
                                    <span class="w-12 h-12 rounded-2xl {{ $isActive ? 'bg-[#b8235a] text-white shadow-xs' : 'bg-rose-50 text-rose-600 group-hover:bg-rose-100' }} flex items-center justify-center text-xl transition">
                                        {{ $item['ikon'] }}
                                    </span>
                                    <span class="text-[11px] font-bold px-3 py-1 rounded-full {{ $isLengkap ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        {{ $isLengkap ? '✓ Data Lengkap' : '! Perlu Dilengkapi' }}
                                    </span>
                                </div>

                                <h3 class="text-base font-extrabold text-slate-900 group-hover:text-brand-600 transition">
                                    {{ $item['label'] }}
                                </h3>
                                <span class="text-[11px] font-bold text-rose-600 block mt-0.5 mb-2">
                                    {{ $item['subjudul'] }}
                                </span>
                                <p class="text-xs text-slate-500 leading-relaxed mb-3">
                                    {{ $item['deskripsi'] }}
                                </p>

                                <div class="px-3 py-2 rounded-xl {{ $isLengkap ? 'bg-slate-50 border border-slate-100 text-slate-700' : 'bg-amber-50/60 border border-amber-100 text-amber-800' }} text-[11px] font-semibold">
                                    Status: {{ $item['ringkasan_status'] }}
                                </div>
                            </div>

                            <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold {{ $isActive ? 'text-[#b8235a]' : 'text-slate-500 group-hover:text-brand-600' }}">
                                <span>{{ $isActive ? 'Subjek Dipilih' : 'Lihat Rekomendasi' }}</span>
                                <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>

            <!-- STEP 2: HASIL EVALUASI & REKOMENDASI -->
            @if($hasil === null)
                <section class="bg-white rounded-3xl border border-pink-100 p-8 sm:p-10 text-center space-y-3 shadow-xs">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-rose-50 text-brand-600 flex items-center justify-center text-2xl">
                        🍽️
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-900">Pilih Subjek Terlebih Dahulu</h3>
                    <p class="text-xs sm:text-sm text-slate-500 max-w-lg mx-auto leading-relaxed">
                        Klik salah satu kartu subjek di atas (<strong>Pasangan Pra-Hamil</strong>, <strong>Ibu Hamil</strong>, atau <strong>Anak</strong>) untuk menampilkan saran asupan gizi dan daftar makanan yang paling sesuai dengan fase saat ini.
                    </p>
                </section>
            @elseif(!$hasil['data_lengkap'])
                <!-- ACCEPTANCE CRITERIA #2: VALIDASI KELENGKAPAN DATA -->
                <section class="bg-white rounded-3xl border-2 border-amber-200 p-6 sm:p-8 shadow-sm space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                        <div class="w-14 h-14 rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center text-2xl shrink-0">
                            ⚠️
                        </div>
                        <div class="space-y-2 flex-1">
                            <span class="inline-flex items-center px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">
                                Data Subjek {{ $hasil['subjek_info']['label'] }} Belum Cukup
                            </span>
                            <h3 class="text-xl font-extrabold text-slate-900">
                                Lengkapi Data Terlebih Dahulu
                            </h3>
                            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                                Sistem belum dapat menentukan fase atau usia subjek <strong>{{ $hasil['subjek_info']['label'] }}</strong> untuk menghasilkan rekomendasi asupan gizi yang akurat. Mohon lengkapi data berikut terlebih dahulu:
                            </p>

                            <ul class="space-y-2 pt-2">
                                @foreach($hasil['missing_fields'] as $missingMsg)
                                    <li class="flex items-start gap-2.5 p-3 rounded-2xl bg-amber-50/70 border border-amber-100 text-xs font-semibold text-amber-900">
                                        <span class="text-amber-600 font-bold">•</span>
                                        <span>{{ $missingMsg }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="pt-4 flex flex-wrap items-center gap-3">
                                <a href="{{ $hasil['lengkapi_url'] }}"
                                   class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-gradient-to-r from-[#b8235a] to-[#e11d48] hover:opacity-95 text-white font-bold text-xs shadow-md shadow-pink-500/20 transition">
                                    <span>{{ $hasil['subjek_info']['lengkapi_label'] }}</span>
                                    <span>&rarr;</span>
                                </a>
                                <a href="{{ route('informasi-nutrisi.index') }}"
                                   class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                                    <span>Lihat Katalog Gizi Umum</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </section>
            @else
                <!-- ACCEPTANCE CRITERIA #1: HASIL REKOMENDASI SESUAI FASE / USIA -->
                <section class="space-y-6">
                    <!-- Pemilih Anak (jika punya > 1 anak) -->
                    @if($hasil['subjek'] === 'anak' && $hasil['daftar_anak']->count() > 1)
                        <div class="bg-white rounded-3xl border border-pink-100 p-4 sm:p-5 shadow-2xs flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-rose-500 block">PILIH PROFIL ANAK</span>
                                <p class="text-xs text-slate-600 font-semibold">Anda memiliki {{ $hasil['daftar_anak']->count() }} anak terdaftar. Pilih anak untuk menyesuaikan rekomendasi usia:</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach($hasil['daftar_anak'] as $anakItem)
                                    @php $isCurrentAnak = ($hasil['selected_anak_id'] === $anakItem->id); @endphp
                                    <a href="{{ route('rekomendasi-nutrisi.index', ['subjek' => 'anak', 'anak_id' => $anakItem->id]) }}"
                                       class="px-4 py-2 rounded-full text-xs font-bold transition {{ $isCurrentAnak ? 'bg-[#b8235a] text-white shadow-xs' : 'bg-rose-50 text-brand-700 hover:bg-rose-100 border border-rose-200' }}">
                                        {{ $anakItem->nama }} ({{ $anakItem->usia_formatted }})
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- PANEL PROFIL FASE & KEBUTUHAN HARIAN -->
                    <div class="bg-white rounded-3xl border border-pink-100 p-6 sm:p-8 shadow-xs space-y-6">
                        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-5 border-b border-slate-100">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-3 py-1 rounded-full bg-[#b8235a] text-white text-[11px] font-bold">
                                        {{ $hasil['subjek_info']['label'] }}
                                    </span>
                                    <span class="px-3 py-1 rounded-full bg-rose-50 text-brand-700 border border-rose-200 text-[11px] font-bold">
                                        Kategori: {{ $hasil['kategori_fase'] }}
                                    </span>
                                </div>
                                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                                    {{ $hasil['sub_fase'] }}
                                </h2>
                                <p class="text-xs text-slate-500 font-medium">
                                    Subjek: <strong class="text-slate-700">{{ $hasil['profil_subjek']['nama'] }}</strong> • {{ $hasil['profil_subjek']['detail_usia'] }}
                                </p>
                            </div>
                            <a href="{{ $hasil['lengkapi_url'] }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-rose-50 hover:bg-rose-100 text-brand-700 text-xs font-bold border border-rose-200 transition self-start">
                                <span>✏️ Perbarui Data {{ $hasil['subjek_info']['label'] }}</span>
                            </a>
                        </div>

                        <!-- Fokus & Target Kebutuhan Harian -->
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                            <div class="lg:col-span-7 space-y-4">
                                <div class="p-4 rounded-2xl bg-rose-50/60 border border-rose-100 space-y-1">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-600">FOKUS GIZI UTAMA FASE INI</span>
                                    <p class="text-xs sm:text-sm font-semibold text-slate-800 leading-relaxed">
                                        {{ $hasil['fokus_nutrisi'] }}
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach($hasil['kebutuhan_harian'] as $kLabel => $kNilai)
                                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                                            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">{{ $kLabel }}</span>
                                            <span class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5 block">{{ $kNilai }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="lg:col-span-5 bg-emerald-50/50 border border-emerald-100 rounded-2xl p-5 space-y-3">
                                <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700 flex items-center gap-1.5">
                                    <span>✅ Saran Asupan Praktis</span>
                                </span>
                                <ul class="space-y-2">
                                    @foreach($hasil['anjuran_praktis'] as $anjuran)
                                        <li class="flex items-start gap-2 text-xs text-slate-700 leading-relaxed">
                                            <span class="text-emerald-600 font-bold mt-0.5">•</span>
                                            <span>{{ $anjuran }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if(!empty($hasil['catatan_khusus']))
                                    <div class="pt-2 border-t border-emerald-100 text-[11px] text-emerald-900 font-medium leading-relaxed">
                                        💡 {{ $hasil['catatan_khusus'] }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- FILTER PENCARIAN DALAM REKOMENDASI FASE -->
                    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-pink-100 shadow-2xs">
                        <form method="GET" action="{{ route('rekomendasi-nutrisi.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                            <input type="hidden" name="subjek" value="{{ $selectedSubjek }}">
                            @if($hasil['selected_anak_id'])
                                <input type="hidden" name="anak_id" value="{{ $hasil['selected_anak_id'] }}">
                            @endif

                            <div class="sm:col-span-6 relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#b8235a]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                </span>
                                <input type="text" name="q" value="{{ $searchTerm }}"
                                       placeholder="Cari menu atau kandungan gizi (contoh: telur, zat besi, ikan)..."
                                       class="w-full pl-10 pr-4 py-2.5 bg-white border border-pink-200 focus:border-[#b8235a] focus:ring-2 focus:ring-pink-100 rounded-xl text-xs font-semibold text-slate-800">
                            </div>

                            <div class="sm:col-span-4">
                                <select name="kondisi" onchange="this.form.submit()"
                                        class="w-full px-3.5 py-2.5 bg-white border border-pink-200 focus:border-[#b8235a] rounded-xl text-xs font-bold text-slate-800">
                                    <option value="">Semua Kategori Kondisi</option>
                                    @foreach($daftarKondisi as $kKey => $kLabel)
                                        <option value="{{ $kKey }}" {{ $kondisiFilter === $kKey ? 'selected' : '' }}>{{ $kKey }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="sm:col-span-2 flex gap-2">
                                <button type="submit" class="w-full py-2.5 px-4 bg-[#b8235a] hover:bg-[#9f1239] text-white rounded-xl text-xs font-bold transition cursor-pointer">
                                    Filter
                                </button>
                                @if($searchTerm || $kondisiFilter)
                                    <a href="{{ route('rekomendasi-nutrisi.index', array_filter(['subjek' => $selectedSubjek, 'anak_id' => $hasil['selected_anak_id']])) }}"
                                       class="py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition">
                                        Reset
                                    </a>
                                @endif
                            </div>
                        </form>
                    </div>

                    <!-- DAFTAR MENU & SARAN ASUPAN GIZI -->
                    <div class="space-y-4">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <div>
                                <span class="text-[10px] uppercase font-bold tracking-wider text-rose-500 block">SARAN MENU &amp; BAHAN MAKANAN</span>
                                <h3 class="text-xl font-extrabold text-slate-900">
                                    Rekomendasi untuk {{ $hasil['kategori_fase'] }}
                                </h3>
                            </div>
                            <span class="text-xs font-bold text-slate-500">
                                Menampilkan <strong class="text-slate-800">{{ $hasil['rekomendasis']->count() }}</strong> menu rekomendasi
                            </span>
                        </div>

                        @if($hasil['rekomendasis']->isEmpty())
                            <div class="bg-white rounded-3xl border border-slate-200 p-10 text-center space-y-3">
                                <div class="text-2xl">🥗</div>
                                <h4 class="text-base font-bold text-slate-900">Belum Ada Menu yang Cocok</h4>
                                <p class="text-xs text-slate-500 max-w-md mx-auto">
                                    Belum ada item menu nutrisi di katalog untuk filter saat ini, namun Anda tetap dapat mengikuti target kebutuhan harian dan saran asupan praktis di atas.
                                </p>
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
                                                    @if($item->prioritas_fase)
                                                        <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-emerald-500 text-white shadow-xs">
                                                            ★ Sesuai Fase
                                                        </span>
                                                    @endif
                                                </div>

                                                <div class="absolute bottom-3 right-3">
                                                    <span class="text-[11px] font-bold px-3 py-1 rounded-xl bg-white/95 text-slate-800 shadow-xs border border-slate-100">
                                                        {{ $item->kategori_kondisi }}
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="p-5 sm:p-6 space-y-2.5">
                                                <div class="flex items-center gap-1.5 text-xs font-bold text-sky-700">
                                                    <span>⚡</span>
                                                    <span class="truncate">{{ $item->kandungan_gizi }}</span>
                                                </div>
                                                <h4 class="text-base font-extrabold text-slate-900 leading-snug group-hover:text-brand-600 transition line-clamp-2">
                                                    {{ $item->nama_bahan_menu }}
                                                </h4>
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
                    </div>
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
