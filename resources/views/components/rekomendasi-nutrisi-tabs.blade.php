@props(['activeTab' => 'katalog'])

<div class="bg-white rounded-3xl border border-pink-100 p-2 sm:p-2.5 shadow-2xs flex flex-wrap items-center gap-2">
    <a href="{{ route('informasi-nutrisi.index') }}"
       class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl text-xs font-bold transition {{ $activeTab === 'katalog' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white shadow-sm shadow-pink-500/20' : 'text-slate-600 hover:text-brand-700 hover:bg-pink-50/70' }}">
        <span>Katalog Nutrisi</span>
    </a>

    @if(Route::has('rekomendasi-nutrisi.index'))
        <a href="{{ route('rekomendasi-nutrisi.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl text-xs font-bold transition {{ $activeTab === 'fase' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white shadow-sm shadow-pink-500/20' : 'text-slate-600 hover:text-brand-700 hover:bg-pink-50/70' }}">
            <span>Rekomendasi Gizi Fase</span>
        </a>
    @endif

    @if(Route::has('rekomendasi-makanan.index'))
        <a href="{{ route('rekomendasi-makanan.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl text-xs font-bold transition {{ $activeTab === 'hasil-periksa' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white shadow-sm shadow-pink-500/20' : 'text-slate-600 hover:text-brand-700 hover:bg-pink-50/70' }}">
            <span>Rekomendasi Hasil Periksa</span>
        </a>
    @endif

    @if(Route::has('rekomendasi-mpasi.index'))
        <a href="{{ route('rekomendasi-mpasi.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl text-xs font-bold transition {{ $activeTab === 'mpasi' ? 'bg-gradient-to-r from-brand-600 via-rose-500 to-pink-500 text-white shadow-sm shadow-pink-500/20' : 'text-slate-600 hover:text-brand-700 hover:bg-pink-50/70' }}">
            <span>Rekomendasi MPASI Anak</span>
        </a>
    @endif
</div>
