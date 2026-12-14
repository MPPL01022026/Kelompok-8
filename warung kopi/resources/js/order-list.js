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
    // Pesanan yang diklik di Dashboard datang lewat ?order=ID: sorot barisnya sekali.
    const targetOrder = new URLSearchParams(window.location.search).get('order');
    let targetShown = false;

    function showNotice(message, error = false) {
        notice.textContent = message;
        notice.className = error ? 'notice notice-error' : 'notice notice-ok';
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
        span.className = classes;
        span.textContent = text;
        return span;
    }

    function statusBadge(status) {
        const warna = {
            menunggu: 'tag tag-wait',
            diproses: 'tag tag-plain',
            selesai: 'tag tag-ok',
            dibatalkan: 'tag tag-danger',
        };
        const label = status ? status.charAt(0).toUpperCase() + status.slice(1) : status;
        return badge(label, warna[status] || 'tag tag-plain');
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
            item.className = 'px-4 py-3.5 sm:px-5';
            item.dataset.orderId = String(order.id);
            if (targetOrder && String(order.id) === targetOrder) item.classList.add('is-highlight');

            const atas = document.createElement('div');
            atas.className = 'flex items-start gap-3';

            const meja = document.createElement('span');
            meja.className = 'table-chip';
            meja.innerHTML = `<span>Meja</span><strong>${order.dining_table?.number ?? '-'}</strong>`;

            const info = document.createElement('div');
            info.className = 'min-w-0 flex-1';

            // Baris 1: nomor pesanan dan total, dua hal yang paling dicari mata.
            const baris1 = document.createElement('div');
            baris1.className = 'flex items-baseline justify-between gap-3';
            const nomor = document.createElement('span');
            nomor.className = 'money min-w-0 truncate text-sm font-semibold';
            nomor.textContent = order.order_number;
            const total = document.createElement('span');
            total.className = 'money shrink-0 text-sm font-semibold';
            total.textContent = rupiah.format(Number(order.total_amount));
            baris1.append(nomor, total);

            // Baris 2: status proses, status bayar, lalu waktu dan jenis pesanan.
            const baris2 = document.createElement('div');
            baris2.className = 'mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1';
            baris2.append(statusBadge(order.status));
            // Pesanan dibatalkan tidak akan pernah dibayar, jadi badge
            // pembayarannya disembunyikan agar tidak membingungkan.
            if (order.status !== 'dibatalkan') {
                baris2.append(badge(order.payment_status === 'lunas' ? 'Lunas' : 'Belum dibayar',
                    order.payment_status === 'lunas' ? 'tag tag-ok' : 'tag tag-wait'));
            }
            const waktu = order.ordered_at
                ? new Date(order.ordered_at).toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' })
                : '';
            const meta = document.createElement('span');
            meta.className = 'text-xs text-muted';
            meta.textContent = [
                order.order_type === 'take_away' ? 'Bawa pulang' : 'Makan di tempat',
                waktu,
                order.creator ? `oleh ${order.creator.name}` : '',
            ].filter(Boolean).join(', ');
            baris2.append(meta);

            info.append(baris1, baris2);
            atas.append(meja, info);

            const itemsEl = document.createElement('p');
            itemsEl.className = 'mt-2 text-xs leading-5 text-muted';
            itemsEl.textContent = order.items.map((entry) => `${entry.menu?.name ?? 'Menu'} x ${entry.quantity}`).join(', ')
                + (order.notes ? `. Catatan: ${order.notes}` : '');

            const aksi = document.createElement('div');
            aksi.className = 'mt-2.5 flex flex-wrap gap-2';
            const tombolUtama = 'btn btn-solid btn-sm';
            const tombolBiasa = 'btn btn-quiet btn-sm';
            if (order.status === 'menunggu') {
                aksi.append(actionButton('Proses', tombolUtama, () => changeStatus(order, 'diproses')));
            }
            if (order.status === 'diproses') {
                aksi.append(actionButton('Selesai', tombolUtama, () => changeStatus(order, 'selesai')));
            }
            // Selesai berarti proses pesanan selesai, bukan pembayaran selesai.
            // Tombol Bayar tetap ada selama pesanan belum lunas.
            if (order.payment_status !== 'lunas' && order.status !== 'dibatalkan') {
                const bayar = document.createElement('a');
                bayar.href = `/pembayaran?order=${order.id}`;
                bayar.textContent = 'Bayar';
                bayar.className = tombolBiasa;
                aksi.append(bayar);
            }
            // Batalkan hanya untuk pesanan yang belum selesai.
            if (['menunggu', 'diproses'].includes(order.status) && order.payment_status !== 'lunas') {
                aksi.append(actionButton('Batalkan', 'btn btn-danger btn-sm', () => changeStatus(order, 'dibatalkan')));
            }

            item.append(atas, itemsEl);
            if (aksi.children.length) item.append(aksi);
            list.append(item);
        });
    }

    async function loadOrders() {
        const seq = ++loadSeq;
        // Kosongkan daftar lama dulu: yang terlihat selama memuat hanya
        // tulisan "Memuat pesanan...", bukan sisa filter sebelumnya.
        loading.classList.remove('hidden');
        empty.classList.add('hidden');
        list.replaceChildren();
        count.textContent = 'Memuat...';
        try {
            const url = filter ? `${api}?status=${encodeURIComponent(filter)}` : api;
            const result = await request(url);
            if (seq !== loadSeq) return; // sudah ada permintaan yang lebih baru
            if (!Array.isArray(result.data)) throw new Error('Data pesanan tidak dapat dibaca. Coba muat ulang.');
            renderOrders(result.data);
            if (!targetShown && targetOrder) {
                const target = [...list.children].find((row) => row.dataset.orderId === targetOrder);
                if (target) {
                    target.scrollIntoView({ block: 'center' });
                    targetShown = true;
                }
            }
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
                lain.setAttribute('aria-pressed', String(lain === button));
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
