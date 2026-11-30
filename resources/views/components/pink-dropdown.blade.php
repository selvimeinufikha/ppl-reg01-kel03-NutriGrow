@props([
    'id' => 'dropdown_' . uniqid(),
    'name' => null,
    'value' => '',
    'options' => [],
    'autoSubmit' => false,
    'onChange' => null,
    'triggerClass' => 'px-4 py-2.5 rounded-full bg-slate-50 border border-slate-200/90 text-xs font-semibold text-slate-700',
    'menuClass' => 'min-w-full w-56',
])

@php
    $normalizedOptions = [];
    foreach ($options as $key => $opt) {
        if (is_array($opt) && array_key_exists('val', $opt) && array_key_exists('label', $opt)) {
            $normalizedOptions[] = ['val' => (string) $opt['val'], 'label' => (string) $opt['label']];
        } else {
            $normalizedOptions[] = ['val' => (string) $key, 'label' => (string) $opt];
        }
    }

    $currentVal = (string) $value;
    $currentLabel = $normalizedOptions[0]['label'] ?? '';
    foreach ($normalizedOptions as $opt) {
        if ($opt['val'] === $currentVal) {
            $currentLabel = $opt['label'];
            break;
        }
    }
@endphp

<div class="relative pink-dropdown-root" data-pink-dropdown="{{ $id }}">
    <input
        type="hidden"
        id="{{ $id }}"
        @if($name) name="{{ $name }}" @endif
        value="{{ $currentVal }}"
    >

    <button
        type="button"
        id="{{ $id }}_trigger"
        onclick="togglePinkDropdown('{{ $id }}', event)"
        aria-haspopup="listbox"
        aria-expanded="false"
        class="{{ $triggerClass }} flex items-center justify-between gap-2.5 hover:border-pink-300 hover:bg-pink-50/40 focus:bg-white focus:outline-none focus:border-[#be185d] focus:ring-2 focus:ring-pink-100 transition cursor-pointer text-left"
    >
        <span id="{{ $id }}_label" class="truncate">{{ $currentLabel }}</span>
        <svg id="{{ $id }}_chevron" class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-150" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div
        id="{{ $id }}_menu"
        role="listbox"
        class="hidden absolute left-0 top-full mt-1.5 {{ $menuClass }} max-h-64 overflow-y-auto bg-white border border-pink-200 rounded-2xl shadow-xl shadow-pink-900/10 p-1.5 z-50 space-y-0.5"
    >
        @foreach($normalizedOptions as $opt)
            @php $isSelected = $opt['val'] === $currentVal; @endphp
            <button
                type="button"
                role="option"
                data-pink-option="{{ $opt['val'] }}"
                aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                onclick="selectPinkDropdownOption('{{ $id }}', @js($opt['val']), @js($opt['label']), {{ $autoSubmit ? 'true' : 'false' }}, @js($onChange))"
                class="w-full px-3 py-2 rounded-xl text-xs text-left transition cursor-pointer flex items-center justify-between gap-2 {{ $isSelected ? 'bg-pink-50 text-[#be185d] font-bold border border-pink-200/80' : 'text-slate-700 font-semibold hover:bg-pink-100 hover:text-[#be185d] border border-transparent' }}"
            >
                <span class="truncate">{{ $opt['label'] }}</span>
                <svg class="w-3.5 h-3.5 text-[#be185d] shrink-0 pink-check {{ $isSelected ? '' : 'hidden' }}" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </button>
        @endforeach
    </div>
</div>

@once
    <script>
        function closeAllPinkDropdowns(exceptId = null) {
            document.querySelectorAll('.pink-dropdown-root').forEach(function (root) {
                const rootId = root.getAttribute('data-pink-dropdown');
                if (rootId === exceptId) return;
                document.getElementById(rootId + '_menu')?.classList.add('hidden');
                document.getElementById(rootId + '_chevron')?.classList.remove('rotate-180');
                document.getElementById(rootId + '_trigger')?.setAttribute('aria-expanded', 'false');
            });
        }

        function togglePinkDropdown(id, event) {
            if (event) event.stopPropagation();
            const menu = document.getElementById(id + '_menu');
            const trigger = document.getElementById(id + '_trigger');
            const chevron = document.getElementById(id + '_chevron');
            if (!menu) return;

            const isHidden = menu.classList.contains('hidden');
            closeAllPinkDropdowns(id);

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

        function selectPinkDropdownOption(id, val, label, autoSubmit, onChangeCallback) {
            const input = document.getElementById(id);
            const labelEl = document.getElementById(id + '_label');
            const menu = document.getElementById(id + '_menu');

            if (input) {
                input.value = val;
            }
            if (labelEl) {
                labelEl.textContent = label;
            }

            if (menu) {
                menu.querySelectorAll('[data-pink-option]').forEach(function (btn) {
                    const isMatch = btn.getAttribute('data-pink-option') === String(val);
                    btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
                    btn.className = 'w-full px-3 py-2 rounded-xl text-xs text-left transition cursor-pointer flex items-center justify-between gap-2 ' + (
                        isMatch
                            ? 'bg-pink-50 text-[#be185d] font-bold border border-pink-200/80'
                            : 'text-slate-700 font-semibold hover:bg-pink-100 hover:text-[#be185d] border border-transparent'
                    );
                    const check = btn.querySelector('.pink-check');
                    if (check) check.classList.toggle('hidden', !isMatch);
                });
            }

            closeAllPinkDropdowns();

            if (onChangeCallback && typeof window[onChangeCallback] === 'function') {
                window[onChangeCallback](val, id);
            }

            if (autoSubmit && input && input.form) {
                input.form.submit();
            }
        }

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.pink-dropdown-root')) {
                closeAllPinkDropdowns();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeAllPinkDropdowns();
            }
        });
    </script>
@endonce
