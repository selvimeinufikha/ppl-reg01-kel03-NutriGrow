<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $notifikasi->judul }} - Notifikasi | NutriGrow</title>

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
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-[#f8fafc] flex overflow-hidden selection:bg-brand-500 selection:text-white">

@include('components.user-sidebar', ['active' => 'notifikasi'])

    <div class="flex-1 flex flex-col h-full overflow-hidden">

        <header class="h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between flex-shrink-0 z-20">
            <div class="flex items-center gap-2.5 sm:gap-3">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-50 border border-slate-200/90 text-slate-700 text-xs font-semibold">
                    <span>{{ $tanggalHariIni }}</span>
                </div>

                <div class="hidden md:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-pink-50/80 border border-pink-200/80 text-slate-700 text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-brand-500"></span>
                    <span>{{ $userName }}</span>
                </div>
            </div>

            <a href="{{ route('notifikasi.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 text-xs font-bold transition">
                <span>&larr; Daftar Notifikasi</span>
            </a>
        </header>

        <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 space-y-6 max-w-4xl w-full mx-auto">

            <nav class="flex items-center gap-2 text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard.pengguna') }}" class="hover:text-slate-600 transition">Dashboard</a>
                <span>&gt;</span>
                <a href="{{ route('notifikasi.index') }}" class="hover:text-slate-600 transition">Notifikasi</a>
                <span>&gt;</span>
                <span class="text-slate-800 font-bold">Detail Notifikasi</span>
            </nav>

            @if(session('success'))
                <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-2xs space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex flex-wrap items-center gap-2">
                        @if($notifikasi->is_read)
                            <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-extrabold">
                                Sudah Dibaca
                            </span>
                        @else
                            <span class="px-3 py-1 rounded-full bg-brand-600 text-white text-xs font-extrabold">
                                Belum Dibaca
                            </span>
                        @endif

                        <span class="px-3 py-1 rounded-full bg-sky-50 text-sky-700 border border-sky-200/70 text-xs font-bold">
                            {{ $notifikasi->jenis_label }}
                        </span>
                    </div>

                    <span class="text-xs text-slate-400">
                        Diterima: {{ $notifikasi->created_at ? $notifikasi->created_at->translatedFormat('d F Y, H:i') . ' WIB' : '-' }}
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">{{ $notifikasi->judul }}</h1>
                    <p class="text-sm text-slate-600 mt-3 leading-relaxed">{{ $notifikasi->pesan }}</p>
                </div>

                @if($notifikasi->anak || $notifikasi->edukasiGizi || $notifikasi->jadwal_kontrol_tanggal)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                        @if($notifikasi->anak)
                            <div class="p-4 rounded-2xl bg-pink-50/60 border border-pink-200/70 text-xs">
                                <span class="text-[10px] font-bold uppercase text-brand-700 block">Anak Terkait</span>
                                <div class="font-extrabold text-slate-900 mt-1">{{ $notifikasi->anak->nama }}</div>
                            </div>
                        @endif

                        @if($notifikasi->edukasiGizi)
                            <div class="p-4 rounded-2xl bg-purple-50/60 border border-purple-200/70 text-xs">
                                <span class="text-[10px] font-bold uppercase text-purple-700 block">Topik Edukasi</span>
                                <div class="font-extrabold text-slate-900 mt-1">{{ $notifikasi->edukasiGizi->title }}</div>
                            </div>
                        @endif

                        @if($notifikasi->jadwal_kontrol_tanggal)
                            <div class="p-4 rounded-2xl bg-amber-50/60 border border-amber-200/70 text-xs">
                                <span class="text-[10px] font-bold uppercase text-amber-800 block">Tanggal Terkait</span>
                                <div class="font-extrabold text-slate-900 mt-1">{{ $notifikasi->jadwal_kontrol_tanggal->translatedFormat('l, d F Y') }}</div>
                            </div>
                        @endif
                    </div>
                @endif

                @if($notifikasi->read_at)
                    <p class="text-[11px] text-slate-400">
                        Dibaca pada: {{ $notifikasi->read_at->translatedFormat('d F Y, H:i') }} WIB
                    </p>
                @endif

                <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <a href="{{ route('notifikasi.index') }}" class="px-4 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 text-xs font-bold transition">
                            &larr; Kembali ke Daftar Notifikasi
                        </a>

                        @if($notifikasi->is_read)
                            <form action="{{ route('notifikasi.belum-dibaca', $notifikasi->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-4 py-2.5 rounded-2xl bg-white border border-slate-200 hover:border-amber-300 text-slate-700 hover:text-amber-700 text-xs font-bold transition cursor-pointer">
                                    Tandai Belum Dibaca
                                </button>
                            </form>
                        @endif
                    </div>

                    @if($notifikasi->tautan)
                        <a href="{{ $notifikasi->tautan }}" class="px-5 py-2.5 rounded-2xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-xs transition">
                            Buka Halaman Terkait &rarr;
                        </a>
                    @endif
                </div>
            </div>

        </main>
    </div>

</body>
</html>
