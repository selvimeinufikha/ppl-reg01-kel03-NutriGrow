@props([
    'id' => 'golongan_darah',
    'name' => 'golongan_darah',
    'value' => '',
    'placeholder' => '-- Pilih Golongan Darah --',
    'sizeClass' => 'px-3.5 py-2.5',
])

@php
    $currentValue = in_array($value, ['A', 'B', 'AB', 'O'], true) ? $value : '';
    $options = [
        '' => $placeholder,
        'A' => 'A',
        'B' => 'B',
        'AB' => 'AB',
        'O' => 'O',
    ];
@endphp

<div class="relative goldar-dropdown" data-goldar-root="{{ $id }}">
    <input type="hidden" id="{{ $id }}" name="{{ $name }}" value="{{ $currentValue }}">

    <button
        type="button"
        id="{{ $id }}_trigger"
        onclick="toggleGoldarDropdown('{{ $id }}')"
        aria-haspopup="listbox"
        aria-expanded="false"
        class="w-full {{ $sizeClass }} rounded-xl border border-slate-200 hover:border-pink-300 focus:border-[#b8235a] focus:ring-2 focus:ring-pink-100 text-sm bg-white text-left flex items-center justify-between gap-2 focus:outline-none transition cursor-pointer"
    >
        <span id="{{ $id }}_label" class="{{ $currentValue ? 'text-slate-800 font-medium' : 'text-slate-600' }}">
            {{ $currentValue ?: $placeholder }}
        </span>
        <svg class="w-4 h-4 text-slate-500 flex-shrink-0 transition-transform duration-150" id="{{ $id }}_chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div
        id="{{ $id }}_menu"
        role="listbox"
        class="hidden absolute z-50 left-0 right-0 mt-1.5 bg-white border border-pink-200 rounded-2xl shadow-lg shadow-pink-900/10 py-1.5 overflow-hidden"
    >
        @foreach ($options as $optVal => $optLabel)
            @php $isSelected = $currentValue === $optVal; @endphp
            <button
                type="button"
                role="option"
                aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                data-goldar-option="{{ $optVal }}"
                onclick="selectGoldarOption('{{ $id }}', '{{ $optVal }}', '{{ addslashes($optLabel) }}')"
                class="w-full px-3.5 py-2 text-left text-sm transition cursor-pointer flex items-center justify-between {{ $isSelected ? 'bg-pink-100/80 text-[#b8235a] font-bold' : 'text-slate-700 hover:bg-pink-100/70 hover:text-[#b8235a]' }}"
            >
                <span>{{ $optLabel }}</span>
                @if ($isSelected)
                    <svg class="w-3.5 h-3.5 text-[#b8235a] goldar-check" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                @endif
            </button>
        @endforeach
    </div>
</div>

@once
    <script>
        function closeAllGoldarDropdowns(exceptId = null) {
            document.querySelectorAll('.goldar-dropdown').forEach(function (root) {
                const rootId = root.getAttribute('data-goldar-root');
                if (rootId === exceptId) return;
                document.getElementById(rootId + '_menu')?.classList.add('hidden');
                document.getElementById(rootId + '_chevron')?.classList.remove('rotate-180');
                document.getElementById(rootId + '_trigger')?.setAttribute('aria-expanded', 'false');
            });
        }

        function toggleGoldarDropdown(id) {
            const menu = document.getElementById(id + '_menu');
            const trigger = document.getElementById(id + '_trigger');
            const chevron = document.getElementById(id + '_chevron');
            if (!menu) return;

            const isHidden = menu.classList.contains('hidden');
            closeAllGoldarDropdowns(id);

            if (isHidden) {
                menu.classList.remove('hidden');
                chevron?.classList.add('rotate-180');
                trigger?.setAttribute('aria-expanded', 'true');
            } else {
                menu.classList.add('hidden');
                chevron?.classList.remove('rotate-180');
                trigger?.setAttribute('aria-expanded', 'false');
            }
        }

        function selectGoldarOption(id, val, label) {
            const input = document.getElementById(id);
            const labelEl = document.getElementById(id + '_label');
            const menu = document.getElementById(id + '_menu');
            if (input) input.value = val;
            if (labelEl) {
                labelEl.textContent = label;
                labelEl.className = val ? 'text-slate-800 font-medium' : 'text-slate-600';
            }
            if (menu) {
                menu.querySelectorAll('[data-goldar-option]').forEach(function (btn) {
                    const optVal = btn.getAttribute('data-goldar-option');
                    const existingCheck = btn.querySelector('.goldar-check');
                    if (existingCheck) existingCheck.remove();

                    if (optVal === val) {
                        btn.setAttribute('aria-selected', 'true');
                        btn.className = 'w-full px-3.5 py-2 text-left text-sm transition cursor-pointer flex items-center justify-between bg-pink-100/80 text-[#b8235a] font-bold';
                        btn.insertAdjacentHTML('beforeend', '<svg class="w-3.5 h-3.5 text-[#b8235a] goldar-check" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>');
                    } else {
                        btn.setAttribute('aria-selected', 'false');
                        btn.className = 'w-full px-3.5 py-2 text-left text-sm transition cursor-pointer flex items-center justify-between text-slate-700 hover:bg-pink-100/70 hover:text-[#b8235a]';
                    }
                });
            }
            closeAllGoldarDropdowns();
        }

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.goldar-dropdown')) {
                closeAllGoldarDropdowns();
            }
        });
    </script>
@endonce
