<style>
    .mf-confirm-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        z-index: 9999;
    }
    .mf-confirm-backdrop.open {
        display: flex;
    }
    .mf-confirm-box {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        width: 100%;
        max-width: 400px;
        padding: 1.5rem;
        box-shadow: 0 20px 35px -10px rgba(15, 23, 42, 0.18);
    }
    .mf-confirm-title {
        font-size: 1.05rem;
        font-weight: 700;
        color: #111827;
        margin: 0 0 0.45rem 0;
    }
    .mf-confirm-msg {
        font-size: 0.9rem;
        color: #6b7280;
        line-height: 1.5;
        margin: 0 0 1.35rem 0;
    }
    .mf-confirm-actions {
        display: flex;
        justify-content: flex-end;
        gap: 0.6rem;
    }
    .mf-confirm-btn {
        padding: 0.55rem 1.05rem;
        border-radius: 8px;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid transparent;
        transition: background-color 0.15s, border-color 0.15s;
    }
    .mf-confirm-btn:focus-visible {
        outline: 2px solid #2563eb;
        outline-offset: 2px;
    }
    .mf-confirm-cancel {
        background: #ffffff;
        color: #374151;
        border-color: #d1d5db;
    }
    .mf-confirm-cancel:hover {
        background: #f9fafb;
    }
    .mf-confirm-ok {
        background: #dc2626;
        color: #ffffff;
    }
    .mf-confirm-ok:hover {
        background: #b91c1c;
    }
    .mf-confirm-ok.neutral {
        background: #111827;
    }
    .mf-confirm-ok.neutral:hover {
        background: #374151;
    }
</style>

<div class="mf-confirm-backdrop" id="mfConfirmModal" role="dialog" aria-modal="true" aria-labelledby="mfConfirmTitle">
    <div class="mf-confirm-box">
        <h3 class="mf-confirm-title" id="mfConfirmTitle">Konfirmasi</h3>
        <p class="mf-confirm-msg" id="mfConfirmMsg"></p>
        <div class="mf-confirm-actions">
            <button type="button" class="mf-confirm-btn mf-confirm-cancel" id="mfConfirmCancel">Batal</button>
            <button type="button" class="mf-confirm-btn mf-confirm-ok" id="mfConfirmOk">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<script>
(function() {
    const modal = document.getElementById('mfConfirmModal');
    const titleEl = document.getElementById('mfConfirmTitle');
    const msgEl = document.getElementById('mfConfirmMsg');
    const cancelBtn = document.getElementById('mfConfirmCancel');
    const okBtn = document.getElementById('mfConfirmOk');
    let pendingForm = null;

    function closeModal() {
        modal.classList.remove('open');
        pendingForm = null;
    }

    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (!form || !form.dataset || !form.dataset.confirm) return;
        if (form.dataset.confirmed === '1') return;

        e.preventDefault();
        pendingForm = form;
        titleEl.textContent = form.dataset.confirmTitle || 'Konfirmasi';
        msgEl.textContent = form.dataset.confirm;
        okBtn.textContent = form.dataset.confirmBtn || 'Hapus';
        okBtn.classList.toggle('neutral', form.dataset.confirmTone === 'neutral');
        modal.classList.add('open');
        cancelBtn.focus();
    });

    cancelBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function(e) {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('open')) closeModal();
    });
    okBtn.addEventListener('click', function() {
        if (!pendingForm) return;
        const form = pendingForm;
        form.dataset.confirmed = '1';
        closeModal();
        form.submit();
    });
})();
</script>
