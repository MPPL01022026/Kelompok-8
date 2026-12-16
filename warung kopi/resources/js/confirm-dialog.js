// Dialog konfirmasi bergaya aplikasi, pengganti window.confirm bawaan browser.
// Pakai: if (!await confirmDialog({ title, message, confirmLabel, danger })) return;
export function confirmDialog({ title = 'Konfirmasi', message = '', confirmLabel = 'Ya, lanjutkan', cancelLabel = 'Batal', danger = false } = {}) {
    return new Promise((resolve) => {
        const sebelumnya = document.activeElement;

        const overlay = document.createElement('div');
        overlay.className = 'fixed inset-0 z-50 grid place-items-center bg-ink/60 p-4 opacity-0 transition-opacity duration-150';

        const panel = document.createElement('div');
        panel.setAttribute('role', 'alertdialog');
        panel.setAttribute('aria-modal', 'true');
        panel.setAttribute('aria-labelledby', 'confirm-dialog-title');
        panel.setAttribute('aria-describedby', 'confirm-dialog-message');
        panel.className = 'w-full max-w-md border border-ink bg-paper p-6 shadow-[6px_6px_0_rgba(32,38,36,0.16)] transition-transform duration-150';

        const judul = document.createElement('h2');
        judul.id = 'confirm-dialog-title';
        judul.className = 'text-xl text-ink';
        judul.textContent = title;

        const pesan = document.createElement('p');
        pesan.id = 'confirm-dialog-message';
        pesan.className = 'mt-2 text-sm leading-6 text-muted';
        pesan.textContent = message;

        const aksi = document.createElement('div');
        aksi.className = 'mt-6 flex flex-col-reverse gap-2 border-t border-dashed border-line pt-4 sm:flex-row sm:justify-end';

        const tombolBatal = document.createElement('button');
        tombolBatal.type = 'button';
        tombolBatal.textContent = cancelLabel;
        tombolBatal.className = 'btn btn-quiet';

        const tombolOk = document.createElement('button');
        tombolOk.type = 'button';
        tombolOk.textContent = confirmLabel;
        tombolOk.className = danger ? 'btn btn-danger' : 'btn btn-solid';

        aksi.append(tombolBatal, tombolOk);
        panel.append(judul, pesan, aksi);
        overlay.append(panel);
        document.body.append(overlay);
        document.body.style.overflow = 'hidden';

        requestAnimationFrame(() => {
            overlay.classList.remove('opacity-0');
            panel.classList.remove('scale-95');
            // Aksi berbahaya: fokus awal di tombol Batal agar Enter tidak sengaja mengeksekusi.
            (danger ? tombolBatal : tombolOk).focus();
        });

        function tutup(hasil) {
            document.removeEventListener('keydown', onKey);
            overlay.classList.add('opacity-0');
            document.body.style.overflow = '';
            setTimeout(() => overlay.remove(), 150);
            sebelumnya?.focus?.();
            resolve(hasil);
        }

        function onKey(event) {
            if (event.key === 'Escape') tutup(false);
            if (event.key === 'Tab') {
                const tombol = [tombolBatal, tombolOk];
                const indeks = tombol.indexOf(document.activeElement);
                event.preventDefault();
                tombol[(indeks + (event.shiftKey ? -1 : 1) + tombol.length) % tombol.length].focus();
            }
        }

        document.addEventListener('keydown', onKey);
        overlay.addEventListener('click', (event) => { if (event.target === overlay) tutup(false); });
        tombolBatal.addEventListener('click', () => tutup(false));
        tombolOk.addEventListener('click', () => tutup(true));
    });
}
