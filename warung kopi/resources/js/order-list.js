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
    let orders = [];
    const pending = new Set();
    let loadSeq = 0;
    let loadedOnce = false;
    // Pesanan yang diklik di Dashboard datang lewat ?order=ID: sorot barisnya sekali.
    const targetOrder = new URLSearchParams(window.location.search).get('order');
    let targetShown = false;

    function showNotice(message, error = false) {
        if (notice.textContent === message && notice.dataset.error === String(error)) return;
        notice.textContent = message;
        notice.dataset.error = String(error);
        notice.className = error ? 'notice notice-error' : 'notice notice-ok';
        notice.setAttribute('role', error ? 'alert' : 'status');
    }

    function hideNotice() {
        notice.className = 'hidden notice';
        notice.textContent = '';
        notice.dataset.error = '';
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
            const detail = data.errors ? Object.values(data.errors).flat().join(' ') : '';
            throw new Error(detail || data.message || 'Permintaan tidak dapat diproses.');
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

    function orderSignature(order) {
        return JSON.stringify(order);
    }

    function setRowPending(row, button, text) {
        row.setAttribute('aria-busy', 'true');
        row.querySelectorAll('button').forEach((el) => { el.disabled = true; });
        row.querySelectorAll('a.btn').forEach((el) => {
            el.setAttribute('aria-disabled', 'true');
            el.style.pointerEvents = 'none';
        });
        if (button) {
            button.classList.add('is-loading');
            button.textContent = text;
        }
    }

    async function changeStatus(order, status, button) {
        if (pending.has(order.id)) return;
        if (status === 'dibatalkan' && !await confirmDialog({
            title: 'Batalkan pesanan?',
            message: `Pesanan ${order.order_number} akan dibatalkan dan tidak dapat diproses lagi.`,
            confirmLabel: 'Ya, batalkan',
            danger: true,
        })) return;
        if (pending.has(order.id)) return;

        const row = button.closest('li');
        pending.add(order.id);
        setRowPending(row, button, status === 'dibatalkan' ? 'Membatalkan…' : 'Memproses…');
        try {
            const result = await request(`${api}/${encodeURIComponent(order.id)}/status`, {
                method: 'PATCH',
                body: JSON.stringify({ status }),
            });
            const updated = result.data;
            if (!updated || updated.id == null) throw new Error('Respons status tidak lengkap.');

            const currentRow = list.querySelector(`li[data-order-id="${order.id}"]`);
            if (filter && updated.status !== filter) {
                orders = orders.filter((entry) => entry.id !== order.id);
                currentRow?.remove();
                updateSummary();
            } else {
                const index = orders.findIndex((entry) => entry.id === order.id);
                if (index >= 0) orders[index] = updated;
                else orders.unshift(updated);
                if (currentRow) currentRow.replaceWith(buildRow(updated));
                else reconcileOrders(orders);
                updateSummary();
            }
            showNotice(result.message || 'Status pesanan diperbarui.');
        } catch (error) {
            // Kembalikan baris ke keadaan semula; data pesanan tidak dihapus.
            const currentRow = list.querySelector(`li[data-order-id="${order.id}"]`);
            if (currentRow) currentRow.replaceWith(buildRow(order));
            showNotice(error.message || 'Status tidak dapat diubah.', true);
        } finally {
            pending.delete(order.id);
        }
    }

    function buildRow(order) {
        const item = document.createElement('li');
        item.className = 'px-4 py-3.5 sm:px-5';
        item.dataset.orderId = String(order.id);
        item.dataset.signature = orderSignature(order);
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
            aksi.append(actionButton('Proses', tombolUtama, (event) => changeStatus(order, 'diproses', event.currentTarget)));
        }
        if (order.status === 'diproses') {
            aksi.append(actionButton('Selesai', tombolUtama, (event) => changeStatus(order, 'selesai', event.currentTarget)));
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
            aksi.append(actionButton('Batalkan', 'btn btn-danger btn-sm', (event) => changeStatus(order, 'dibatalkan', event.currentTarget)));
        }

        item.append(atas, itemsEl);
        if (aksi.children.length) item.append(aksi);
        return item;
    }

    function updateSummary() {
        const label = orders.length === 0 ? 'Tidak ada pesanan' : `${orders.length} pesanan`;
        if (count.textContent !== label) count.textContent = label;
        empty.classList.toggle('hidden', orders.length !== 0);
    }

    // Samakan daftar dengan data server tanpa mengganti baris yang tidak berubah.
    function reconcileOrders(incoming) {
        orders = incoming;
        const existing = new Map([...list.children].map((row) => [row.dataset.orderId, row]));
        const desired = orders.map((order) => {
            const id = String(order.id);
            const signature = orderSignature(order);
            let row = existing.get(id);
            if (!row) {
                row = buildRow(order);
            } else if (row.dataset.signature !== signature) {
                const fresh = buildRow(order);
                row.replaceWith(fresh);
                row = fresh;
            }
            return row;
        });
        const ids = new Set(orders.map((order) => String(order.id)));
        existing.forEach((row, id) => { if (!ids.has(id)) row.remove(); });

        let cursor = list.firstElementChild;
        for (const row of desired) {
            if (row === cursor) {
                cursor = cursor.nextElementSibling;
                continue;
            }
            list.insertBefore(row, cursor);
        }
        updateSummary();
    }

    async function loadOrders({ background = false } = {}) {
        if (background && (pending.size > 0 || document.hidden)) return;
        const seq = ++loadSeq;
        if (!loadedOnce) {
            loading.classList.remove('hidden');
            empty.classList.add('hidden');
        }
        list.setAttribute('aria-busy', 'true');
        try {
            const url = filter ? `${api}?status=${encodeURIComponent(filter)}` : api;
            const result = await request(url);
            if (seq !== loadSeq) return; // sudah ada permintaan yang lebih baru
            if (background && pending.size > 0) return;
            if (!Array.isArray(result.data)) throw new Error('Data pesanan tidak dapat dibaca. Coba muat ulang.');
            if (!background || notice.dataset.error === 'true') hideNotice();
            reconcileOrders(result.data);
            loadedOnce = true;
            if (!targetShown && targetOrder) {
                const target = [...list.children].find((row) => row.dataset.orderId === targetOrder);
                if (target) {
                    target.scrollIntoView({ block: 'center' });
                    targetShown = true;
                }
            }
        } catch (error) {
            if (seq !== loadSeq) return;
            if (!loadedOnce) {
                count.textContent = 'Data belum tersedia';
                empty.classList.add('hidden');
            }
            // Data yang sudah tampil dibiarkan; hanya pesan error yang diperbarui.
            showNotice(error.message || 'Tidak dapat menghubungi server.', true);
        } finally {
            if (seq === loadSeq) {
                loading.classList.add('hidden');
                list.removeAttribute('aria-busy');
            }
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
        if (pending.size === 0 && !document.hidden) loadOrders({ background: true });
    }, 15000);

    loadOrders();
}
