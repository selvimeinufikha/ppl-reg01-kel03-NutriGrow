@php
    $bellUnreadNotif = $unreadNotifCount ?? (
        (Auth::check() && \Illuminate\Support\Facades\Schema::hasTable('notifikasis'))
            ? \App\Models\Notifikasi::where('user_id', Auth::id())->where('is_read', false)->count()
            : 0
    );
    $bellTotal = (int) $bellUnreadNotif + (int) ($unreadReminderCount ?? 0);
    $isNotifActive = ($active ?? '') === 'notifikasi' || request()->routeIs('notifikasi.*');
@endphp
<div class="relative">
    <a href="{{ Route::has('notifikasi.index') ? route('notifikasi.index') : route('dashboard.pengguna') }}"
       title="Notifikasi Kesehatan"
       class="w-9 h-9 rounded-full flex items-center justify-center transition {{ $isNotifActive ? 'bg-pink-100 text-brand-600 ring-2 ring-pink-200' : 'bg-slate-100 hover:bg-pink-50 text-slate-600 hover:text-brand-600' }}">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
    </a>
    @if($bellTotal > 0)
        <span class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-brand-600 text-white text-[10px] font-extrabold flex items-center justify-center ring-2 ring-white pointer-events-none">
            {{ $bellTotal }}
        </span>
    @endif
</div>
