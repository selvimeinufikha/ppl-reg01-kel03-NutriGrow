<!-- Modal Dialog Konfirmasi Aksi Akun Pengguna (PBI-057) -->
<div id="confirmAccountActionModal"
     class="fixed inset-0 z-[60] bg-slate-900/55 backdrop-blur-xs hidden items-center justify-center p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="confirmActionTitle"
     onclick="if (event.target === this) closeConfirmActionModal()">
    <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden animate-modal-pop">
        <div class="p-6 space-y-4">
            <div class="flex items-start gap-3.5">
                <div id="confirmActionIconWrap" class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center shrink-0">
                    <svg id="confirmActionIconSvg" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A2 2 0 004.53 20h14.94a2 2 0 001.74-3.14l-7.5-13a2 2 0 00-3.42 0z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 id="confirmActionTitle" class="text-base font-extrabold text-slate-900">Konfirmasi Aksi</h3>
                    <p id="confirmActionSubtitle" class="text-xs text-slate-500 mt-1 leading-relaxed">-</p>
                </div>
            </div>

            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs space-y-1">
                <p class="font-extrabold text-slate-800" id="confirmActionTargetName">-</p>
                <p class="text-[11px] text-slate-500 font-mono" id="confirmActionTargetEmail">-</p>
            </div>

            <form id="confirmAccountActionForm" action="#" method="POST" class="flex items-center justify-end gap-2.5 pt-2">
                @csrf
                <input type="hidden" name="_method" id="confirmActionMethod" value="POST">
                <input type="hidden" name="confirmed" value="1">

                <button type="button"
                        id="confirmActionCancelBtn"
                        onclick="closeConfirmActionModal()"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        id="confirmActionSubmitBtn"
                        class="px-5 py-2.5 rounded-xl bg-[#0369a1] hover:bg-[#075985] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                    Ya, Lanjutkan
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    const accountActionConfigs = {
        verify: {
            title: 'Konfirmasi Verifikasi Akun',
            subtitle: 'Pastikan identitas dan data pengguna sudah sesuai. Akun akan ditandai sebagai Terverifikasi Faskes.',
            submitText: 'Ya, Verifikasi Akun',
            method: 'POST',
            iconClass: 'w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center shrink-0',
            submitClass: 'px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition cursor-pointer',
            iconPath: '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>'
        },
        deactivate: {
            title: 'Konfirmasi Nonaktifkan Akun',
            subtitle: 'Akun yang dinonaktifkan tidak dapat digunakan untuk masuk ke sistem sampai diaktifkan kembali.',
            submitText: 'Ya, Nonaktifkan Akun',
            method: 'POST',
            iconClass: 'w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center shrink-0',
            submitClass: 'px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-xs transition cursor-pointer',
            iconPath: '<path stroke-linecap="round" stroke-linejoin="round" d="M5.636 5.636a9 9 0 1012.728 0M12 3v9"/>'
        },
        activate: {
            title: 'Konfirmasi Aktifkan Akun',
            subtitle: 'Akun ini akan diaktifkan kembali sehingga pengguna dapat masuk dan menggunakan layanan NutriGrow.',
            submitText: 'Ya, Aktifkan Akun',
            method: 'POST',
            iconClass: 'w-11 h-11 rounded-2xl bg-sky-50 text-[#0284c7] border border-sky-200 flex items-center justify-center shrink-0',
            submitClass: 'px-5 py-2.5 rounded-xl bg-[#0369a1] hover:bg-[#075985] text-white text-xs font-bold shadow-xs transition cursor-pointer',
            iconPath: '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>'
        },
        delete: {
            title: 'Konfirmasi Hapus Akun',
            subtitle: 'Akun pengguna akan dihapus secara permanen dari sistem. Tindakan ini tidak dapat dibatalkan.',
            submitText: 'Ya, Hapus Akun',
            method: 'DELETE',
            iconClass: 'w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center shrink-0',
            submitClass: 'px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition cursor-pointer',
            iconPath: '<path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>'
        }
    };

    function openConfirmActionModal(actionType, actionUrl, userName, userEmail) {
        const cfg = accountActionConfigs[actionType];
        if (!cfg) return;

        document.getElementById('confirmActionTitle').textContent = cfg.title;
        document.getElementById('confirmActionSubtitle').textContent = cfg.subtitle;
        document.getElementById('confirmActionTargetName').textContent = userName || '-';
        document.getElementById('confirmActionTargetEmail').textContent = userEmail || '-';

        document.getElementById('confirmActionIconWrap').className = cfg.iconClass;
        document.getElementById('confirmActionIconSvg').innerHTML = cfg.iconPath;

        const submitBtn = document.getElementById('confirmActionSubmitBtn');
        submitBtn.textContent = cfg.submitText;
        submitBtn.className = cfg.submitClass;

        const form = document.getElementById('confirmAccountActionForm');
        form.action = actionUrl;
        document.getElementById('confirmActionMethod').value = cfg.method;

        const modal = document.getElementById('confirmAccountActionModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeConfirmActionModal() {
        const modal = document.getElementById('confirmAccountActionModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeConfirmActionModal();
        }
    });
</script>
