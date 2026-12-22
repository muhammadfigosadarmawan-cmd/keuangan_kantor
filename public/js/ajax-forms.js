// Tambah, ubah, hapus tanpa memuat ulang halaman. Error validasi (422) tampil di bawah input.
(() => {
    const note = (text) => {
        document.getElementById('toast')?.remove();
        const el = document.createElement('div');
        el.id = 'toast';
        el.className = 'toast show';
        el.setAttribute('role', 'status');
        el.textContent = text;
        document.body.appendChild(el);
        setTimeout(() => el.classList.remove('show'), 3500);
    };

    const run = (old) => new Promise((done) => {
        const s = document.createElement('script');
        if (old.src) { s.src = old.src; s.onload = s.onerror = done; } else { s.textContent = old.textContent; }
        document.body.appendChild(s);
        if (!old.src) done();
    });

    document.addEventListener('submit', async (e) => {
        const form = e.target;
        const main = document.querySelector('.dashboard-content');
        if (e.defaultPrevented || !main?.contains(form) || form.getAttribute('method')?.toUpperCase() !== 'POST') return;
        e.preventDefault();
        if (form.dataset.busy) return;
        form.dataset.busy = '1';
        const buttons = form.querySelectorAll('button:not([type="button"])');
        buttons.forEach((b) => (b.disabled = true));
        form.querySelectorAll('.ajax-error').forEach((el) => el.remove());

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (res.status === 422) {
                const { errors } = await res.json();
                Object.entries(errors).forEach(([name, messages]) => {
                    const msg = document.createElement('small');
                    msg.className = 'ajax-error';
                    msg.style.color = '#dc2626';
                    msg.textContent = messages[0];
                    const field = form.querySelector(`[name="${name}"]`);
                    const visible = field?.type === 'hidden' ? field.parentElement : field;
                    visible ? visible.after(msg) : form.prepend(msg);
                });
                return;
            }
            if (!res.ok) {
                note(res.status === 403 ? 'Hanya admin yang boleh mengubah data.' : 'Gagal menyimpan. Muat ulang lalu coba lagi.');
                return;
            }
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            const fresh = doc.querySelector('.dashboard-content');
            if (!fresh) return location.assign(res.url);
            main.innerHTML = fresh.innerHTML;
            history.replaceState(null, '', res.url);
            await run({ src: '/js/format-amount-input.js' });
            for (const s of doc.querySelectorAll('#page-scripts script')) await run(s);
            const toast = doc.getElementById('toast');
            if (toast) note(toast.textContent.trim());
        } catch {
            note('Koneksi bermasalah. Coba lagi.');
        } finally {
            delete form.dataset.busy;
            buttons.forEach((b) => (b.disabled = false));
        }
    });
})();
