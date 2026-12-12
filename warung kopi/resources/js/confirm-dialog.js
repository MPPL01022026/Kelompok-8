// Dialog konfirmasi bergaya aplikasi, pengganti window.confirm bawaan browser.
// Pakai: if (!await confirmDialog({ title, message, confirmLabel, danger })) return;
export function confirmDialog({ title = 'Konfirmasi', message = '', confirmLabel = 'Ya, lanjutkan', cancelLabel = 'Batal', danger = false } = {}) {
    return new Promise((resolve) => {
        const sebelumnya = document.activeElement;

        const overlay = document.createElement('div');
        overlay.className = 'fixed inset-0 z-50 grid place-items-center bg-espresso-900/50 p-4 backdrop-blur-[2px] opacity-0 transition-opacity duration-150';

        const panel = document.createElement('div');
        panel.setAttribute('role', 'alertdialog');
        panel.setAttribute('aria-modal', 'true');
        panel.setAttribute('aria-labelledby', 'confirm-dialog-title');
        panel.setAttribute('aria-describedby', 'confirm-dialog-message');
        panel.className = 'w-full max-w-md scale-95 rounded-2xl border border-latte-200 bg-paper p-6 shadow-[0_24px_48px_rgba(43,26,18,0.28)] transition-transform duration-150';

        const judul = document.createElement('h2');
        judul.id = 'confirm-dialog-title';
        judul.className = 'text-xl font-bold text-espresso-800';
        judul.textContent = title;

        const pesan = document.createElement('p');
        pesan.id = 'confirm-dialog-message';
        pesan.className = 'mt-2 text-sm leading-6 text-cocoa';
        pesan.textContent = message;

        const aksi = document.createElement('div');
        aksi.className = 'mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end';

        const tombolBatal = document.createElement('button');
        tombolBatal.type = 'button';
        tombolBatal.textContent = cancelLabel;
        tombolBatal.className = 'min-h-11 rounded-lg border border-latte-300 bg-paper px-5 text-sm font-semibold text-espresso-800 transition hover:bg-cream focus-visible:outline-2 focus-visible:outline-caramel-500';

        const tombolOk = document.createElement('button');
        tombolOk.type = 'button';
        tombolOk.textContent = confirmLabel;
        tombolOk.className = `min-h-11 rounded-lg px-5 text-sm font-bold text-white transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-caramel-500 ${danger ? 'bg-red-700 hover:bg-red-800' : 'bg-espresso-800 hover:bg-espresso-700'}`;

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
            panel.classList.add('scale-95');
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
