@props([
    'value' => '',
    'options' => [],
    'metaMap' => [],
    'label' => 'Hubungkan ke Data Kehamilan (Opsional)',
    'helperText' => 'Hubungkan anak ini dengan catatan kehamilan untuk integrasi rekam medis ANC.',
])

<div>
    <div class="flex items-center justify-between gap-2 mb-1.5">
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
            {{ $label }}
        </label>
        @if(count($options) <= 1)
            <a href="{{ route('kehamilan.create') }}" class="text-[11px] font-bold text-brand-700 hover:underline">
                + Catat Data Kehamilan
            </a>
        @endif
    </div>

    <x-pink-dropdown
        id="kehamilan_id"
        name="kehamilan_id"
        :value="$value"
        :options="$options"
        onChange="onKehamilanSelected"
        triggerClass="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm font-medium text-slate-800"
        menuClass="w-full"
    />

    <p class="text-[10px] text-slate-400 mt-1">{{ $helperText }}</p>

    <!-- Pratinjau Integrasi Data Kehamilan Terpilih -->
    <div id="kehamilanPreviewCard" class="hidden mt-2.5 p-3.5 rounded-2xl bg-pink-50/70 border border-pink-200/80 text-xs space-y-2">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-white text-brand-700 shadow-2xs shrink-0">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                    </svg>
                </span>
                <span id="khmPreviewTitle" class="font-extrabold text-brand-900 truncate">-</span>
            </div>
            <a id="khmPreviewLink" href="#" target="_blank" class="shrink-0 text-[11px] font-bold text-brand-700 hover:underline">
                Lihat Detail &rarr;
            </a>
        </div>

        <div class="grid grid-cols-3 gap-2 pt-1 text-[11px]">
            <div class="bg-white/90 rounded-xl px-2.5 py-1.5 border border-pink-100">
                <span class="text-[9px] font-bold uppercase text-slate-400 block">Status</span>
                <span id="khmPreviewStatus" class="font-bold text-slate-800">-</span>
            </div>
            <div class="bg-white/90 rounded-xl px-2.5 py-1.5 border border-pink-100">
                <span class="text-[9px] font-bold uppercase text-slate-400 block">HPHT</span>
                <span id="khmPreviewHpht" class="font-bold text-slate-800">-</span>
            </div>
            <div class="bg-white/90 rounded-xl px-2.5 py-1.5 border border-pink-100">
                <span id="khmPreviewTglLabel" class="text-[9px] font-bold uppercase text-slate-400 block">HPL</span>
                <span id="khmPreviewTglValue" class="font-bold text-brand-700">-</span>
            </div>
        </div>

        <div id="khmPreviewAnc" class="text-[11px] text-slate-600 font-medium flex flex-wrap items-center gap-x-3 gap-y-1"></div>
    </div>
</div>

@once
    <script>
        window.kehamilanMetaMap = @json($metaMap);

        function renderKehamilanPreview(val, autoFillFields = false) {
            const card = document.getElementById('kehamilanPreviewCard');
            const meta = val ? (window.kehamilanMetaMap?.[String(val)] || null) : null;
            if (!card) return;

            if (!meta) {
                card.classList.add('hidden');
                return;
            }

            document.getElementById('khmPreviewTitle').textContent = `${meta.gravida} • Kehamilan Ke-${meta.kehamilan_ke || '-'}`;
            document.getElementById('khmPreviewStatus').textContent = meta.status || '-';
            document.getElementById('khmPreviewHpht').textContent = meta.hpht || '-';
            document.getElementById('khmPreviewTglLabel').textContent = meta.label_tgl || 'HPL';
            document.getElementById('khmPreviewTglValue').textContent = meta.hpl_atau_lahir || '-';

            const linkEl = document.getElementById('khmPreviewLink');
            if (linkEl && meta.detail_url) {
                linkEl.href = meta.detail_url;
            }

            const ancParts = [`Terhubung dengan <strong>${meta.anc_count}</strong> catatan pemeriksaan ANC`];
            if (meta.linked_anak_names) {
                ancParts.push(`Anak tercatat: <strong>${meta.linked_anak_names}</strong>`);
            }
            document.getElementById('khmPreviewAnc').innerHTML = ancParts.join(' &bull; ');

            card.classList.remove('hidden');

            if (autoFillFields) {
                const anakKeInput = document.getElementById('anak_ke');
                if (anakKeInput && meta.kehamilan_ke && (!anakKeInput.value || anakKeInput.dataset.autofilled === '1')) {
                    anakKeInput.value = meta.kehamilan_ke;
                    anakKeInput.dataset.autofilled = '1';
                }

                const tglLahirInput = document.getElementById('tanggal_lahir');
                if (tglLahirInput && meta.tanggal_persalinan_raw && (!tglLahirInput.value || tglLahirInput.dataset.autofilled === '1')) {
                    tglLahirInput.value = meta.tanggal_persalinan_raw;
                    tglLahirInput.dataset.autofilled = '1';
                }

                const namaInput = document.getElementById('nama');
                if (namaInput && meta.nama_anak && (!namaInput.value || namaInput.dataset.autofilled === '1')) {
                    namaInput.value = meta.nama_anak;
                    namaInput.dataset.autofilled = '1';
                }
            }
        }

        function onKehamilanSelected(val) {
            renderKehamilanPreview(val, true);
        }

        document.addEventListener('DOMContentLoaded', function () {
            ['anak_ke', 'tanggal_lahir', 'nama'].forEach(function (id) {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('input', function () {
                        delete el.dataset.autofilled;
                    });
                }
            });

            const initialVal = document.getElementById('kehamilan_id')?.value;
            if (initialVal) {
                renderKehamilanPreview(initialVal, false);
            }
        });
    </script>
@endonce
