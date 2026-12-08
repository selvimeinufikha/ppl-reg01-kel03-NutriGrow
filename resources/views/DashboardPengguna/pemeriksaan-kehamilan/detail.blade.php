<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Detail Pemeriksaan Kehamilan ({{ $tglPeriksaFormatted }}) - NutriGrow</title>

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

    @include('components.user-sidebar', ['active' => 'pemeriksaan-kehamilan'])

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

        <!-- SCROLLABLE CONTENT -->
        <main class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-8 py-6 space-y-5 max-w-6xl w-full mx-auto">

            <!-- 1. BREADCRUMB & TOMBOL KEMBALI -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <nav class="flex items-center gap-2 text-xs text-slate-400 font-medium flex-wrap">
                    <a href="{{ route('dashboard.pengguna') }}" class="hover:text-slate-600 transition">Dashboard</a>
                    <span>&rsaquo;</span>
                    <a href="{{ route('pemeriksaan-kehamilan.index') }}" class="hover:text-slate-600 transition">Pemeriksaan Kehamilan</a>
                    <span>&rsaquo;</span>
                    <span class="text-brand-700 font-bold">Detail Pemeriksaan</span>
                </nav>

                <a href="{{ route('pemeriksaan-kehamilan.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition self-start sm:self-auto">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Kembali ke Riwayat</span>
                </a>
            </div>

            <!-- 2. HEADER INFORMASI PEMERIKSAAN -->
            <section class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-6 sm:p-7 space-y-5">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-3 py-1 rounded-full bg-pink-50 text-brand-800 border border-pink-100 text-xs font-bold">
                                Pemeriksaan ANC (Trimester {{ $pemeriksaan->trimester }})
                            </span>
                            <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100 text-xs font-bold inline-flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Terverifikasi Faskes</span>
                            </span>
                        </div>
                        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                            Detail Hasil Pemeriksaan — {{ $tglPeriksaFormatted }}
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-500">
                            Usia Kehamilan saat pemeriksaan: <strong class="text-slate-800">{{ $pemeriksaan->usia_gestasi_minggu }} Minggu</strong>
                            @if($pemeriksaan->kehamilan && $pemeriksaan->kehamilan->gravida)
                                &bull; Status: <strong class="text-slate-800">{{ $pemeriksaan->kehamilan->gravida }}</strong>
                            @endif
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-1 gap-2.5 text-xs bg-slate-50 rounded-2xl border border-slate-100 p-4 min-w-[230px]">
                        <div>
                            <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block">PETUGAS PEMERIKSA</span>
                            <span class="font-bold text-slate-900 mt-0.5 block">{{ $pemeriksaLabel }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block">FASILITAS KESEHATAN</span>
                            <span class="font-semibold text-sky-700 mt-0.5 block">{{ $faskesLabel }}</span>
                        </div>
                    </div>
                </div>

                <!-- 3. PENANDA RISIKO KLINIS (TAMPIL MENONJOL JIKA DITEMUKAN) -->
                @if(count($penandaRisiko) > 0)
                    <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 sm:p-5 space-y-3" data-risk-alert="true">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-full bg-rose-600 text-white flex items-center justify-center shrink-0 font-black text-sm mt-0.5">
                                !
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <h2 class="text-sm sm:text-base font-black text-rose-950">
                                        Penanda Risiko Ditemukan
                                    </h2>
                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 border border-rose-300 text-[10.5px] font-black uppercase tracking-wider">
                                        Perlu Perhatian Klinis
                                    </span>
                                </div>
                                <p class="text-xs text-rose-800 mt-1">
                                    Berdasarkan hasil pemeriksaan tanggal {{ $tglPeriksaFormatted }}, ditemukan indikator risiko berikut yang perlu diperhatikan:
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                            @foreach($penandaRisiko as $risiko)
                                <div class="bg-white rounded-2xl border border-rose-200/80 p-3.5 space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-extrabold text-rose-900">⚠️ {{ $risiko['judul'] }}</span>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $risiko['tingkat'] === 'tinggi' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $risiko['parameter'] }}
                                        </span>
                                    </div>
                                    <p class="text-[11.5px] text-slate-600 leading-relaxed">
                                        {{ $risiko['rekomendasi'] }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 flex items-center gap-3" data-risk-alert="false">
                        <div class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0 font-bold text-xs">
                            ✓
                        </div>
                        <div>
                            <h2 class="text-xs sm:text-sm font-extrabold text-emerald-950">Hasil Pemeriksaan Normal</h2>
                            <p class="text-xs text-emerald-800 mt-0.5">
                                Tidak ditemukan penanda risiko KEK, anemia, maupun hipertensi pada pemeriksaan ini.
                            </p>
                        </div>
                    </div>
                @endif

                <!-- 4. SELURUH HASIL PEMERIKSAAN (BB, TD, LILA, HB, TFU, DJJ) -->
                <div>
                    <h2 class="text-xs font-black uppercase tracking-wider text-slate-500 mb-3">
                        Hasil Pengukuran &amp; Tanda Vital
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <!-- Berat Badan -->
                        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 space-y-1.5">
                            <span class="text-[11px] font-bold text-slate-500 block">Berat Badan (BB)</span>
                            <div class="flex items-baseline justify-between">
                                <span class="text-2xl font-black text-slate-900">
                                    {{ $pemeriksaan->berat_badan !== null ? number_format((float) $pemeriksaan->berat_badan, 1) . ' kg' : '-' }}
                                </span>
                                @if($pemeriksaan->perubahan_bb_formatted)
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200">
                                        {{ $pemeriksaan->perubahan_bb_formatted }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Tekanan Darah -->
                        <div class="rounded-2xl border {{ ($isHipertensi || $isPraHipertensi) ? 'border-rose-200 bg-rose-50/30' : 'border-slate-200/90 bg-white' }} p-4 space-y-1.5">
                            <span class="text-[11px] font-bold text-slate-500 block">Tekanan Darah</span>
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-2xl font-black text-slate-900">
                                    {{ $pemeriksaan->tekanan_darah ? $pemeriksaan->tekanan_darah . ' mmHg' : '-' }}
                                </span>
                                @if($isHipertensi)
                                    <span class="text-[10.5px] font-bold px-2.5 py-0.5 rounded-full bg-red-100 text-red-800">Hipertensi</span>
                                @elseif($isPraHipertensi)
                                    <span class="text-[10.5px] font-bold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">Pra-Hipertensi</span>
                                @else
                                    <span class="text-[10.5px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Normal</span>
                                @endif
                            </div>
                        </div>

                        <!-- LiLA -->
                        <div class="rounded-2xl border {{ !empty($lilaRisk['is_kek']) ? 'border-rose-200 bg-rose-50/30' : 'border-slate-200/90 bg-white' }} p-4 space-y-1.5">
                            <span class="text-[11px] font-bold text-slate-500 block">Lingkar Lengan Atas (LiLA)</span>
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-2xl font-black text-slate-900">
                                    {{ $pemeriksaan->lila !== null ? number_format((float) $pemeriksaan->lila, 1) . ' cm' : '-' }}
                                </span>
                                <span class="text-[10.5px] font-bold px-2.5 py-0.5 rounded-full {{ $lilaRisk['badge_class'] ?? 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $lilaRisk['kategori'] ?? 'Normal' }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500">Batas standar Kemenkes RI: &ge; 23.5 cm</p>
                        </div>

                        <!-- Hemoglobin (Hb) -->
                        <div class="rounded-2xl border {{ !empty($hbRisk['is_anemia']) ? 'border-rose-200 bg-rose-50/30' : 'border-slate-200/90 bg-white' }} p-4 space-y-1.5">
                            <span class="text-[11px] font-bold text-slate-500 block">Hemoglobin (Hb)</span>
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-2xl font-black text-slate-900">
                                    {{ $pemeriksaan->hb !== null ? number_format((float) $pemeriksaan->hb, 1) . ' g/dL' : '-' }}
                                </span>
                                <span class="text-[10.5px] font-bold px-2.5 py-0.5 rounded-full {{ $hbRisk['badge_class'] ?? 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $hbRisk['kategori'] ?? 'Normal' }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500">Batas standar: &ge; {{ number_format((float) ($hbRisk['threshold'] ?? 11.0), 1) }} g/dL</p>
                        </div>

                        <!-- TFU -->
                        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 space-y-1.5">
                            <span class="text-[11px] font-bold text-slate-500 block">Tinggi Fundus Uteri (TFU)</span>
                            <span class="text-2xl font-black text-slate-900 block">
                                {{ $pemeriksaan->tfu !== null ? number_format((float) $pemeriksaan->tfu, 1) . ' cm' : '-' }}
                            </span>
                        </div>

                        <!-- DJJ -->
                        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 space-y-1.5">
                            <span class="text-[11px] font-bold text-slate-500 block">Denyut Jantung Janin (DJJ)</span>
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-2xl font-black text-slate-900">
                                    {{ $pemeriksaan->djj !== null ? $pemeriksaan->djj . ' bpm' : '-' }}
                                </span>
                                @if($pemeriksaan->djj !== null)
                                    <span class="text-[10.5px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        {{ ($pemeriksaan->djj >= 110 && $pemeriksaan->djj <= 160) ? 'Normal (110-160)' : 'Perlu Evaluasi' }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 5. CATATAN & SARAN PETUGAS SERTA JADWAL KONTROL -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 pt-2">
                    <div class="lg:col-span-2 rounded-2xl bg-slate-50 border border-slate-200/80 p-5 space-y-2">
                        <span class="text-[10.5px] font-black uppercase tracking-wider text-brand-700 block">
                            Catatan &amp; Saran Petugas ({{ $pemeriksaLabel }})
                        </span>
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                            {{ $pemeriksaan->catatan_klinis ?: 'Tidak ada catatan atau saran khusus dari petugas pemeriksa.' }}
                        </p>
                    </div>

                    <div class="rounded-2xl bg-sky-50 border border-sky-200/80 p-5 flex flex-col justify-between gap-2">
                        <span class="text-[10.5px] font-black uppercase tracking-wider text-sky-700 block">
                            Jadwal Kontrol Berikutnya
                        </span>
                        <div>
                            <div class="text-lg font-black text-sky-900">
                                {{ $tglKontrolFormatted ?? 'Belum dijadwalkan' }}
                            </div>
                            <p class="text-[11px] text-sky-700 mt-1">
                                Pastikan datang tepat waktu untuk pemantauan rutin ibu dan janin.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

        </main>
    </div>
</body>
</html>
