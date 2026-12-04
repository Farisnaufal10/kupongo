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
