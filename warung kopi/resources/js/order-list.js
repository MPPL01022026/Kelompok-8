import { confirmDialog } from './confirm-dialog';

// Halaman daftar pesanan: pantau dan ubah status proses pesanan (MSP-30).
const app = document.getElementById('order-list-app');

if (app) {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const api = app.dataset.apiUrl.replace(/\/$/, '');
    const notice = document.getElementById('order-list-notice');
    const list = document.getElementById('order-list');
    const loading = document.getElementById('order-list-loading');
    const empty = document.getElementById('order-list-empty');
    const count = document.getElementById('order-list-count');
    const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
    let filter = '';
    let busy = false;
    let loadSeq = 0;

    function showNotice(message, error = false) {
        notice.textContent = message;
        notice.className = error
            ? 'rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-900'
            : 'rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900';
        notice.setAttribute('role', error ? 'alert' : 'status');
    }

    async function request(url, options = {}) {
        let response;
        try {
            response = await fetch(url, {
                credentials: 'same-origin',
                ...options,
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, ...options.headers },
            });
        } catch {
            throw new Error('Tidak dapat menghubungi server. Periksa koneksi lalu coba lagi.');
        }
        if (response.redirected || !response.headers.get('content-type')?.includes('application/json')) {
            throw new Error('Sesi mungkin telah berakhir. Muat ulang halaman dan masuk kembali.');
        }
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const error = new Error(data.errors?.status?.join(' ') || data.message || 'Permintaan tidak dapat diproses.');
            throw error;
        }
        return data;
    }

    function badge(text, classes) {
        const span = document.createElement('span');
        span.className = `rounded-full px-2.5 py-1 text-xs font-bold capitalize ${classes}`;
        span.textContent = text;
        return span;
    }

    function statusBadge(status) {
        const warna = {
            menunggu: 'bg-amber-100 text-amber-800',
            diproses: 'bg-sky-100 text-sky-800',
            selesai: 'text-emerald-700',
            dibatalkan: 'text-red-700',
        };
        return badge(status, warna[status] || 'bg-stone-100 text-stone-700');
    }

    function actionButton(label, style, handler) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.className = style;
        button.addEventListener('click', handler);
        return button;
    }

    async function changeStatus(order, status) {
        if (busy) return;
        if (status === 'dibatalkan' && !await confirmDialog({
            title: 'Batalkan pesanan?',
            message: `Pesanan ${order.order_number} akan dibatalkan dan tidak dapat diproses lagi.`,
            confirmLabel: 'Ya, batalkan',
            danger: true,
        })) return;
        busy = true;
        try {
            const result = await request(`${api}/${encodeURIComponent(order.id)}/status`, {
                method: 'PATCH',
                body: JSON.stringify({ status }),
            });
            showNotice(result.message || 'Status pesanan diperbarui.');
            await loadOrders();
        } catch (error) {
            showNotice(error.message || 'Status tidak dapat diubah.', true);
            await loadOrders();
        } finally {
            busy = false;
        }
    }

    function renderOrders(orders) {
        list.replaceChildren();
        empty.classList.toggle('hidden', orders.length !== 0);
        count.textContent = orders.length === 0 ? 'Tidak ada pesanan' : `${orders.length} pesanan`;
        orders.forEach((order) => {
            const item = document.createElement('li');
            item.className = 'px-5 py-4';

            const atas = document.createElement('div');
            atas.className = 'flex flex-wrap items-center gap-x-4 gap-y-2';

            const meja = document.createElement('span');
            meja.className = 'grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-caramel-100 text-center leading-none';
            meja.innerHTML = `<span><span class="block text-[9px] font-bold uppercase tracking-wider text-caramel-700">Meja</span><span class="block text-sm font-bold text-espresso-800">${order.dining_table?.number ?? '—'}</span></span>`;

            const info = document.createElement('span');
            info.className = 'min-w-0 flex-1';
            const nomor = document.createElement('span');
            nomor.className = 'block truncate font-semibold';
            nomor.textContent = order.order_number;
            const meta = document.createElement('span');
            meta.className = 'mt-0.5 block text-sm text-cocoa';
            const waktu = order.ordered_at
                ? new Date(order.ordered_at).toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' })
                : '';
            meta.textContent = `${order.order_type === 'take_away' ? 'Bawa pulang' : 'Makan di tempat'} · ${waktu}${order.creator ? ` · oleh ${order.creator.name}` : ''}${order.notes ? ` · Catatan: ${order.notes}` : ''}`;
            info.append(nomor, meta);

            const total = document.createElement('span');
            total.className = 'w-28 text-right font-bold text-espresso-800';
            total.textContent = rupiah.format(Number(order.total_amount));

            atas.append(meja, info, statusBadge(order.status));
            // Pesanan dibatalkan tidak akan pernah dibayar, jadi badge
            // pembayarannya disembunyikan agar tidak membingungkan.
            if (order.status !== 'dibatalkan') {
                atas.append(badge(order.payment_status === 'lunas' ? 'Lunas' : 'Belum dibayar',
                    (order.payment_status === 'lunas' ? 'text-emerald-700' : 'bg-amber-100 text-amber-800') + ' normal-case'));
            }
            atas.append(total);

            const itemsEl = document.createElement('p');
            itemsEl.className = 'mt-2 pl-15 text-sm text-cocoa';
            itemsEl.textContent = order.items.map((entry) => `${entry.menu?.name ?? 'Menu'} × ${entry.quantity}`).join(' · ');

            const aksi = document.createElement('div');
            aksi.className = 'mt-3 flex flex-wrap gap-2 pl-15';
            const tombolUtama = 'min-h-11 rounded-lg bg-espresso-800 px-4 text-sm font-bold text-white transition hover:bg-espresso-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-caramel-500';
            const tombolBiasa = 'min-h-11 rounded-lg border border-latte-300 bg-paper px-4 text-sm font-semibold text-espresso-800 transition hover:bg-cream focus-visible:outline-2 focus-visible:outline-caramel-500';
            if (order.status === 'menunggu') {
                aksi.append(actionButton('Proses', tombolUtama, () => changeStatus(order, 'diproses')));
            }
            if (order.status === 'diproses') {
                aksi.append(actionButton('Selesai', tombolUtama, () => changeStatus(order, 'selesai')));
            }
            if (['menunggu', 'diproses'].includes(order.status) && order.payment_status !== 'lunas') {
                aksi.append(actionButton('Batalkan', tombolBiasa + ' text-red-700 hover:bg-red-50', () => changeStatus(order, 'dibatalkan')));
                const bayar = document.createElement('a');
                bayar.href = `/pembayaran?order=${order.id}`;
                bayar.textContent = 'Bayar';
                bayar.className = tombolBiasa + ' inline-flex items-center';
                aksi.append(bayar);
            }

            item.append(atas, itemsEl);
            if (aksi.children.length) item.append(aksi);
            list.append(item);
        });
    }

    async function loadOrders() {
        const seq = ++loadSeq;
        // Kosongkan daftar lama dulu: yang terlihat selama memuat hanya
        // tulisan "Memuat pesanan…", bukan sisa filter sebelumnya.
        loading.classList.remove('hidden');
        empty.classList.add('hidden');
        list.replaceChildren();
        count.textContent = 'Memuat…';
        try {
            const url = filter ? `${api}?status=${encodeURIComponent(filter)}` : api;
            const result = await request(url);
            if (seq !== loadSeq) return; // sudah ada permintaan yang lebih baru
            if (!Array.isArray(result.data)) throw new Error('Data pesanan tidak dapat dibaca. Coba muat ulang.');
            renderOrders(result.data);
        } catch (error) {
            if (seq !== loadSeq) return;
            count.textContent = 'Data belum tersedia';
            list.replaceChildren();
            showNotice(error.message || 'Tidak dapat menghubungi server.', true);
        } finally {
            if (seq === loadSeq) loading.classList.add('hidden');
        }
    }

    document.querySelectorAll('.filter-status').forEach((button) => {
        button.addEventListener('click', () => {
            filter = button.dataset.filter;
            document.querySelectorAll('.filter-status').forEach((lain) => {
                const aktif = lain === button;
                lain.className = 'filter-status min-h-11 rounded-full border px-4 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-caramel-500 '
                    + (aktif ? 'border-espresso-800 bg-espresso-800 text-white' : 'border-latte-300 bg-paper text-espresso-800 hover:bg-cream');
            });
            loadOrders();
        });
    });

    // Segarkan otomatis tiap 15 detik agar status terbaru terlihat tanpa klik,
    // kecuali saat sedang mengubah status atau tab tidak aktif.
    setInterval(() => {
        if (!busy && !document.hidden) loadOrders();
    }, 15000);

    loadOrders();
}
