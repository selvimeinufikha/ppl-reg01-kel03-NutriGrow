<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Notifikasi Kesehatan &amp; Jadwal Kontrol - NutriGrow</title>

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

        <!-- TOP HEADER -->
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

            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard.pengguna') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 text-xs font-bold transition">
                    <span>&larr; Dashboard</span>
                </a>
            </div>
        </header>

        <!-- MAIN CONTAINER -->
        <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 space-y-6 max-w-5xl w-full mx-auto">

            <!-- Title & Actions -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-pink-100/80 border border-pink-200 text-brand-700 text-[11px] font-bold mb-2">
                        Pusat Notifikasi Kesehatan Ibu &amp; Anak
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                        Notifikasi Hasil Pemeriksaan &amp; Jadwal Kontrol
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">
                        Pemberitahuan otomatis saat hasil pemeriksaan baru disimpan oleh tenaga kesehatan atau jadwal kontrol kehamilan Anda mendekat.
                    </p>
                </div>

                @if($unreadCount > 0)
                    <form action="{{ route('notifikasi.baca-semua') }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                            <span>Tandai Semua Dibaca ({{ $unreadCount }})</span>
                        </button>
                    </form>
                @endif
            </div>

            @if(session('success'))
                <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Filter & Search Bar -->
            <div class="bg-white rounded-3xl p-4 border border-slate-200/80 shadow-2xs space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('notifikasi.index', ['status' => 'semua', 'jenis' => $jenisFilter, 'q' => $searchQuery ?? '']) }}"
                           class="px-3.5 py-2 rounded-2xl text-xs font-bold transition {{ $statusFilter === 'semua' ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70' }}">
                            Semua ({{ $totalCount }})
                        </a>
                        <a href="{{ route('notifikasi.index', ['status' => 'belum_dibaca', 'jenis' => $jenisFilter, 'q' => $searchQuery ?? '']) }}"
                           class="px-3.5 py-2 rounded-2xl text-xs font-bold transition {{ $statusFilter === 'belum_dibaca' ? 'bg-brand-600 text-white' : 'bg-rose-50 text-brand-700 hover:bg-rose-100' }}">
                            Belum Dibaca ({{ $unreadCount }})
                        </a>
                        <a href="{{ route('notifikasi.index', ['status' => 'dibaca', 'jenis' => $jenisFilter, 'q' => $searchQuery ?? '']) }}"
                           class="px-3.5 py-2 rounded-2xl text-xs font-bold transition {{ $statusFilter === 'dibaca' ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70' }}">
                            Sudah Dibaca ({{ $readCount ?? max(0, $totalCount - $unreadCount) }})
                        </a>
                    </div>

                    <form method="GET" action="{{ route('notifikasi.index') }}" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                        <input
                            type="text"
                            name="q"
                            value="{{ $searchQuery ?? '' }}"
                            placeholder="Cari judul atau isi notifikasi..."
                            class="px-3.5 py-2 rounded-2xl border border-slate-200 bg-slate-50 text-xs text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                        />
                        <select name="jenis" onchange="this.form.submit()" class="px-3.5 py-2 rounded-2xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer focus:outline-none">
                            <option value="semua" {{ $jenisFilter === 'semua' ? 'selected' : '' }}>Semua Kategori</option>
                            <option value="hasil_pemeriksaan" {{ $jenisFilter === 'hasil_pemeriksaan' ? 'selected' : '' }}>Hasil Pemeriksaan</option>
                            <option value="jadwal_kontrol" {{ $jenisFilter === 'jadwal_kontrol' ? 'selected' : '' }}>Jadwal Kontrol Mendekat</option>
                            <option value="risiko_stunting" {{ $jenisFilter === 'risiko_stunting' ? 'selected' : '' }}>Risiko Stunting</option>
                            <option value="edukasi_baru" {{ $jenisFilter === 'edukasi_baru' ? 'selected' : '' }}>Edukasi Baru</option>
                        </select>
                        <button type="submit" class="px-3.5 py-2 rounded-2xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition cursor-pointer">
                            Cari
                        </button>
                    </form>
                </div>
            </div>

            <!-- Notifications List -->
            @if($notifikasis->isEmpty())
                <div id="emptyNotifikasiState" class="bg-white rounded-3xl p-10 border border-slate-200/80 text-center shadow-2xs">
                    <div class="w-14 h-14 rounded-full bg-rose-50 text-brand-600 flex items-center justify-center mx-auto mb-3">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                    </div>
                    @if($totalCount === 0)
                        <h3 class="text-base font-extrabold text-slate-800">Notifikasi masih kosong</h3>
                        <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                            Belum ada notifikasi untuk akun Anda. Notifikasi akan muncul otomatis saat ada hasil pemeriksaan baru, jadwal kontrol mendekat, risiko stunting terdeteksi, atau artikel edukasi baru diterbitkan.
                        </p>
                    @else
                        <h3 class="text-base font-extrabold text-slate-800">Tidak ada notifikasi yang sesuai filter</h3>
                        <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                            Tidak ditemukan notifikasi pada status atau kategori yang dipilih.
                        </p>
                        <a href="{{ route('notifikasi.index') }}" class="inline-flex items-center gap-1.5 mt-4 px-4 py-2 rounded-2xl bg-brand-600 text-white text-xs font-bold hover:bg-brand-700 transition">
                            Lihat Semua Notifikasi
                        </a>
                    @endif
                </div>
            @else
                <div class="space-y-3.5" id="notifikasiList">
                    @foreach($notifikasis as $notif)
                        @php
                            $style = match($notif->jenis) {
                                \App\Models\Notifikasi::JENIS_JADWAL_KONTROL => [
                                    'unreadBg' => 'bg-amber-50/50 border-amber-200',
                                    'iconBox'  => 'bg-amber-100 text-amber-700',
                                    'pill'     => 'bg-amber-100 text-amber-800',
                                ],
                                \App\Models\Notifikasi::JENIS_RISIKO_STUNTING => [
                                    'unreadBg' => 'bg-rose-50/70 border-rose-300',
                                    'iconBox'  => 'bg-rose-100 text-rose-700',
                                    'pill'     => 'bg-rose-100 text-rose-800',
                                ],
                                \App\Models\Notifikasi::JENIS_EDUKASI_BARU => [
                                    'unreadBg' => 'bg-purple-50/50 border-purple-200',
                                    'iconBox'  => 'bg-purple-100 text-purple-700',
                                    'pill'     => 'bg-purple-100 text-purple-800',
                                ],
                                default => [
                                    'unreadBg' => 'bg-rose-50/50 border-rose-200',
                                    'iconBox'  => 'bg-pink-100 text-brand-600',
                                    'pill'     => 'bg-sky-50 text-sky-700',
                                ],
                            };
                            $cardBg = $notif->is_read ? 'bg-white border-slate-200/80' : $style['unreadBg'];
                        @endphp
                        <div class="rounded-3xl p-5 border shadow-2xs transition flex flex-col sm:flex-row sm:items-start justify-between gap-4 {{ $cardBg }}">
                            <div class="flex items-start gap-3.5 flex-1">
                                <div class="w-10 h-10 rounded-2xl flex items-center justify-center shrink-0 mt-0.5 {{ $style['iconBox'] }}">
                                    @if($notif->jenis === \App\Models\Notifikasi::JENIS_JADWAL_KONTROL)
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                    @elseif($notif->jenis === \App\Models\Notifikasi::JENIS_RISIKO_STUNTING)
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                        </svg>
                                    @elseif($notif->jenis === \App\Models\Notifikasi::JENIS_EDUKASI_BARU)
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                        </svg>
                                    @else
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    @endif
                                </div>

                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                        @if(!$notif->is_read)
                                            <span class="px-2.5 py-0.5 rounded-full bg-brand-600 text-white text-[10px] font-extrabold uppercase tracking-wider">
                                                Belum Dibaca
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-bold">
                                                Sudah Dibaca
                                            </span>
                                        @endif

                                        <span class="px-2.5 py-0.5 rounded-full {{ $style['pill'] }} text-[10px] font-bold">
                                            {{ $notif->jenis_label }}
                                        </span>

                                        @if($notif->anak)
                                            <span class="px-2.5 py-0.5 rounded-full bg-pink-50 text-brand-700 border border-pink-200/70 text-[10px] font-bold">
                                                Anak: {{ $notif->anak->nama }}
                                            </span>
                                        @endif

                                        @if($notif->edukasiGizi)
                                            <span class="px-2.5 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200/70 text-[10px] font-bold">
                                                Topik: {{ $notif->edukasiGizi->title }}
                                            </span>
                                        @endif

                                        <span class="text-[11px] text-slate-400">
                                            {{ $notif->created_at ? $notif->created_at->diffForHumans() : '' }}
                                        </span>
                                    </div>

                                    <a href="{{ route('notifikasi.show', $notif->id) }}" class="block text-sm font-extrabold text-slate-900 hover:text-brand-600 transition">
                                        {{ $notif->judul }}
                                    </a>
                                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ $notif->pesan }}</p>

                                    <div class="flex flex-wrap items-center gap-3 mt-2.5">
                                        <a href="{{ route('notifikasi.show', $notif->id) }}" class="inline-flex items-center gap-1 text-xs font-bold text-brand-600 hover:text-brand-700">
                                            <span>Buka Notifikasi</span> &rarr;
                                        </a>
                                        @if($notif->tautan)
                                            <a href="{{ $notif->tautan }}" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-slate-700">
                                                <span>Halaman Terkait</span>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0 self-start">
                                @if(!$notif->is_read)
                                    <form action="{{ route('notifikasi.baca', $notif->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:border-brand-300 text-slate-700 hover:text-brand-600 text-xs font-bold transition cursor-pointer">
                                            Tandai Dibaca
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('notifikasi.belum-dibaca', $notif->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 hover:border-amber-300 text-slate-600 hover:text-amber-700 text-xs font-bold transition cursor-pointer">
                                            Tandai Belum Dibaca
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

        </main>
    </div>

</body>
</html>
