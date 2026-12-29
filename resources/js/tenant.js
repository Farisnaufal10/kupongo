for (const element of document.querySelectorAll('[data-tenant-switch]')) {
    const input = element.querySelector('input');
    const label = element.querySelector('[data-switch-label]');
    const feedback = element.querySelector('[data-switch-feedback]');
    const { url, field, csrf, onLabel, offLabel, onValue, offValue } = element.dataset;
    let saved = input.checked;

    input.disabled = false;
    input.addEventListener('change', async () => {
        const checked = input.checked;
        const value = JSON.parse(checked ? onValue : offValue);

        input.disabled = true;
        feedback.classList.remove('text-state-danger', 'text-state-success');
        feedback.textContent = 'Menyimpan perubahan…';

        try {
            const response = await fetch(url, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ [field]: value }),
            });

            if (!response.ok) {
                throw new Error('Perubahan gagal disimpan');
            }

            const { message } = await response.json();
            saved = checked;
            feedback.classList.add('text-state-success');
            feedback.textContent = message;
        } catch {
            feedback.classList.add('text-state-danger');
            feedback.textContent = 'Perubahan gagal dikonfirmasi. Muat ulang halaman untuk memeriksa status.';
        } finally {
            input.checked = saved;
            label.textContent = saved ? onLabel : offLabel;
            input.disabled = false;
        }
    });
}

for (const form of document.querySelectorAll('[data-confirm-delete]')) {
    form.querySelector('button').disabled = false;
    form.addEventListener('submit', (event) => {
        if (!window.confirm(`Hapus “${form.dataset.confirmDelete}” dari katalog?`)) {
            event.preventDefault();
        }
    });
}

const cashModal = document.getElementById('cash-confirm-modal');
if (cashModal) {
    const backdrop = document.getElementById('cash-confirm-backdrop');
    const closeBtn = document.getElementById('cash-confirm-close');
    const cancelBtn = document.getElementById('cash-confirm-cancel');
    const submitBtn = document.getElementById('cash-confirm-submit');
    const orderCodeEl = document.getElementById('cash-confirm-order-code');
    const methodEl = document.getElementById('cash-confirm-method');
    const amountEl = document.getElementById('cash-confirm-amount');

    let activeForm = null;
    let isSubmitting = false;

    const openCashModal = (form) => {
        activeForm = form;
        isSubmitting = false;
        orderCodeEl.textContent = form.dataset.orderCode || '-';
        methodEl.textContent = form.dataset.paymentMethod || 'Tunai';
        amountEl.textContent = form.dataset.paymentAmount || 'Rp 0';
        submitBtn.disabled = false;
        submitBtn.textContent = 'Ya, Pembayaran Diterima';
        cancelBtn.disabled = false;
        closeBtn.disabled = false;

        cashModal.classList.remove('hidden');
        cashModal.classList.add('flex');
        submitBtn.focus();
    };

    const closeCashModal = () => {
        if (isSubmitting) {
            return;
        }
        cashModal.classList.add('hidden');
        cashModal.classList.remove('flex');
        activeForm = null;
    };

    for (const form of document.querySelectorAll('[data-confirm-cash-form]')) {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (isSubmitting) {
                return;
            }
            openCashModal(form);
        });
    }

    closeBtn?.addEventListener('click', closeCashModal);
    cancelBtn?.addEventListener('click', closeCashModal);
    backdrop?.addEventListener('click', closeCashModal);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !cashModal.classList.contains('hidden')) {
            closeCashModal();
        }
    });

    submitBtn?.addEventListener('click', () => {
        if (!activeForm || isSubmitting) {
            return;
        }
        isSubmitting = true;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Memproses...';
        cancelBtn.disabled = true;
        closeBtn.disabled = true;

        const triggerBtn = activeForm.querySelector('button[type="submit"]');
        if (triggerBtn) {
            triggerBtn.disabled = true;
        }

        HTMLFormElement.prototype.submit.call(activeForm);
    });
}
