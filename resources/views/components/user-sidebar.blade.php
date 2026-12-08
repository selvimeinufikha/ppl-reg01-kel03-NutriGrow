@props(['active' => 'dashboard'])

<!-- ========================================== -->
<!-- LEFT SIDEBAR: NAVIGASI UTAMA (GRADASI PINK KE BIRU) -->
<!-- ========================================== -->
<aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 xl:w-72 border-r border-pink-100/70 flex flex-col justify-between transition-transform duration-300 transform -translate-x-full lg:translate-x-0 lg:static lg:inset-auto shadow-sm" style="background: linear-gradient(180deg, #fff0f3 0%, #fdf2f6 30%, #f3f3fc 70%, #eaf3ff 100%);">
    
    <!-- Sidebar Top: Brand & Menu -->
    <div class="p-5 overflow-y-auto no-scrollbar flex-1 bg-transparent">
        <!-- Brand Logo -->
        <div class="flex items-center justify-between mb-7 pl-1">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                <img src="{{ asset('images/nutrigrow-logo.png') }}" alt="NutriGrow" class="h-7 w-auto object-contain transition group-hover:scale-102">
            </a>
            <button type="button" onclick="toggleSidebar()" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-white/80" title="Tutup Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Group: UTAMA -->
        <div class="mb-5">
            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 px-3 mb-2 block">
                UTAMA
            </span>
            <a href="{{ route('dashboard.pengguna') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ ($active ?? 'dashboard') === 'dashboard' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                <svg class="w-4 h-4 transition-colors {{ ($active ?? 'dashboard') === 'dashboard' ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                </svg>
                <span>Dashboard</span>
            </a>
            <a href="{{ Route::has('notifikasi.index') ? route('notifikasi.index') : route('dashboard.pengguna') }}" class="mt-1 group flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-2xl {{ ($active ?? '') === 'notifikasi' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                <div class="flex items-center gap-3">
                    <svg class="w-4 h-4 transition-colors {{ ($active ?? '') === 'notifikasi' ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    <span>Notifikasi</span>
                </div>
                @php
                    $sidebarUnread = (Auth::check() && \Illuminate\Support\Facades\Schema::hasTable('notifikasis'))
                        ? \App\Models\Notifikasi::where('user_id', Auth::id())->where('is_read', false)->count()
                        : 0;
                @endphp
                @if($sidebarUnread > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold {{ ($active ?? '') === 'notifikasi' ? 'bg-white/25 text-white' : 'bg-brand-600 text-white' }}">
                        {{ $sidebarUnread }}
                    </span>
                @endif
            </a>
        </div>

        <!-- Group: DATA KELUARGA -->
        <div class="mb-5">
            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 px-3 mb-2 block">
                DATA KELUARGA
            </span>
            <nav class="space-y-1">
                <!-- Data Pasangan -->
                <a href="{{ Route::has('pasangan.index') ? route('pasangan.index') : route('dashboard.pengguna') . '#data-pasangan' }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ ($active ?? '') === 'pasangan' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                    <svg class="w-4 h-4 transition-colors {{ ($active ?? '') === 'pasangan' ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                    <span>Data Pasangan</span>
                </a>

                <!-- Data Kehamilan -->
                <a href="{{ Route::has('kehamilan.index') ? route('kehamilan.index') : route('dashboard.pengguna') . '#data-kehamilan' }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ ($active ?? '') === 'kehamilan' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                    <svg class="w-4 h-4 transition-colors {{ ($active ?? '') === 'kehamilan' ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <span>Data Kehamilan</span>
                </a>

                <!-- Data Anak -->
                <a href="{{ Route::has('data-anak.index') ? route('data-anak.index') : route('dashboard.pengguna') . '#data-anak' }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ in_array(($active ?? ''), ['data-anak', 'anak']) ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                    <svg class="w-4 h-4 transition-colors {{ in_array(($active ?? ''), ['data-anak', 'anak']) ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Data Anak</span>
                </a>
            </nav>
        </div>

        <!-- Group: REKAM MEDIS -->
        <div class="mb-5">
            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 px-3 mb-2 block">
                REKAM MEDIS
            </span>
            <nav class="space-y-1">
                <!-- Pemeriksaan Kehamilan -->
                <a href="{{ route('pemeriksaan-kehamilan.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ ($active ?? '') === 'pemeriksaan-kehamilan' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                    <svg class="w-4 h-4 transition-colors {{ ($active ?? '') === 'pemeriksaan-kehamilan' ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Pemeriksaan Kehamilan</span>
                </a>

                <!-- Tumbuh Kembang Anak -->
                <a href="{{ Route::has('tumbuh-kembang.index') ? route('tumbuh-kembang.index') : route('dashboard.pengguna') . '#tumbuh-kembang' }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ ($active ?? '') === 'tumbuh-kembang' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                    <svg class="w-4 h-4 transition-colors {{ ($active ?? '') === 'tumbuh-kembang' ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                    <span>Tumbuh Kembang Anak</span>
                </a>

                <!-- Reminder Pemeriksaan -->
                <a href="{{ route('reminder-pemeriksaan.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ ($active ?? '') === 'reminder' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                    <svg class="w-4 h-4 transition-colors {{ ($active ?? '') === 'reminder' ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>Reminder Pemeriksaan</span>
                </a>

                <!-- Layanan Kesehatan -->
                <a href="{{ Route::has('layanan-kesehatan.index') ? route('layanan-kesehatan.index') : route('dashboard.pengguna') . '#layanan-kesehatan' }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ ($active ?? '') === 'layanan-kesehatan' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                    <svg class="w-4 h-4 transition-colors {{ ($active ?? '') === 'layanan-kesehatan' ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>Layanan Kesehatan</span>
                </a>
            </nav>
        </div>

        <!-- Group: NUTRISI & PANTAUAN -->
        <div class="mb-4">
            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 px-3 mb-2 block">
                NUTRISI &amp; PANTAUAN
            </span>
            <nav class="space-y-1">
                <!-- Rekomendasi Gizi Berdasarkan Fase (PBI-043) -->
                <a href="{{ Route::has('rekomendasi-nutrisi.index') ? route('rekomendasi-nutrisi.index') : route('dashboard.pengguna') . '#rekomendasi-nutrisi' }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ ($active ?? '') === 'rekomendasi-gizi-fase' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                    <svg class="w-4 h-4 transition-colors {{ ($active ?? '') === 'rekomendasi-gizi-fase' ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    <span>Rekomendasi Gizi Fase</span>
                </a>

                <!-- Rekomendasi Makanan Hasil Pemeriksaan (PBI-044) -->
                <a href="{{ Route::has('rekomendasi-makanan.index') ? route('rekomendasi-makanan.index') : route('dashboard.pengguna') . '#pemeriksaan-kehamilan' }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ ($active ?? '') === 'rekomendasi-makanan' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                    <svg class="w-4 h-4 transition-colors {{ ($active ?? '') === 'rekomendasi-makanan' ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                    <span>Rekomendasi Hasil Periksa</span>
                </a>

                <!-- Rekomendasi MPASI & Gizi Anak (PBI-045) -->
                <a href="{{ Route::has('rekomendasi-mpasi.index') ? route('rekomendasi-mpasi.index') : route('dashboard.pengguna') . '#tumbuh-kembang' }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ ($active ?? '') === 'rekomendasi-mpasi' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                    <svg class="w-4 h-4 transition-colors {{ ($active ?? '') === 'rekomendasi-mpasi' ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Rekomendasi MPASI Anak</span>
                </a>

                <!-- Rekomendasi Nutrisi (Katalog) -->
                <a href="{{ Route::has('informasi-nutrisi.index') ? route('informasi-nutrisi.index') : route('dashboard.pengguna') . '#rekomendasi-nutrisi' }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ in_array(($active ?? ''), ['rekomendasi-nutrisi', 'nutrisi']) ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                    <svg class="w-4 h-4 transition-colors {{ in_array(($active ?? ''), ['rekomendasi-nutrisi', 'nutrisi']) ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>Rekomendasi Nutrisi</span>
                </a>

                <!-- Risiko Stunting -->
                <a href="{{ Route::has('risiko-stunting.index') ? route('risiko-stunting.index') : route('dashboard.pengguna') . '#risiko-stunting' }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ ($active ?? '') === 'risiko-stunting' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                    <svg class="w-4 h-4 transition-colors {{ ($active ?? '') === 'risiko-stunting' ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <span>Risiko Stunting</span>
                </a>

                <!-- Edukasi Gizi -->
                <a href="{{ Route::has('edukasi-gizi.index') ? route('edukasi-gizi.index') : route('dashboard.pengguna') . '#edukasi-gizi' }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-2xl {{ ($active ?? '') === 'edukasi-gizi' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white font-bold text-xs shadow-md shadow-pink-500/20' : 'text-slate-600 hover:text-brand-600 hover:bg-pink-50/60 font-semibold text-xs transition' }}">
                    <svg class="w-4 h-4 transition-colors {{ ($active ?? '') === 'edukasi-gizi' ? 'text-white' : 'text-slate-400 group-hover:text-brand-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>Edukasi Gizi</span>
                </a>
            </nav>
        </div>
    </div>

    <!-- Sidebar Bottom: Logout -->
    <div class="p-4 border-t border-sky-100/60 bg-transparent">
        <!-- Logout Button -->
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-xs font-bold text-rose-600 hover:text-rose-700 hover:bg-rose-50/60 transition cursor-pointer">
                <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>

<!-- Overlay backdrop for mobile sidebar -->
<div id="sidebarBackdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-30 hidden lg:hidden"></div>

<script>
    if (typeof window.toggleSidebar !== 'function') {
        window.toggleSidebar = function() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebarBackdrop') || document.getElementById('sidebarOverlay');
            if (sidebar) sidebar.classList.toggle('-translate-x-full');
            if (backdrop) backdrop.classList.toggle('hidden');
        };
    }
</script>
