// Halaman pembayaran kasir.
// Memakai endpoint backend pembayaran: preview, proses, dan struk per pesanan.
const app = document.getElementById('payment-app');

if (app) {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const unpaidUrl = app.dataset.unpaidUrl.replace(/\/$/, '');
    const notice = document.getElementById('payment-notice');
    const list = document.getElementById('unpaid-list');
    const loading = document.getElementById('unpaid-loading');
    const empty = document.getElementById('unpaid-empty');
    const count = document.getElementById('unpaid-count');
    const placeholder = document.getElementById('pay-placeholder');
    const detail = document.getElementById('pay-detail');
    const receiptBox = document.getElementById('receipt');
    const form = document.getElementById('pay-form');
    const amountInput = document.getElementById('pay-amount');
    const amountError = document.getElementById('error-amount_received');
    const changeEl = document.getElementById('pay-change');
    const submit = document.getElementById('pay-submit');
    const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
    let orders = [];
    let selected = null;
    let busy = false;
    let loadedOnce = false;
    let loadSeq = 0;

    function showNotice(message, error = false) {
        notice.textContent = message;
        notice.className = error ? 'notice notice-error' : 'notice notice-ok';
        notice.setAttribute('role', error ? 'alert' : 'status');
    }

    function hideNotice() {
        notice.className = 'hidden notice';
        notice.textContent = '';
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
            const error = new Error(data.message || 'Permintaan tidak dapat diproses.');
            error.errors = data.errors || {};
            throw error;
        }
        return data;
    }

    // Semua pesanan di halaman ini belum lunas, jadi badge-nya selalu sama.
    const badgeBelumDibayar = 'tag tag-plain';

    function buildOrderRow(order) {
        const item = document.createElement('li');
        item.dataset.orderId = String(order.id);
        item.dataset.signature = JSON.stringify(order);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'flex w-full items-start gap-3 px-4 py-3.5 text-left hover:bg-paper-2 sm:px-5';
        button.setAttribute('aria-label', `Bayar pesanan ${order.order_number}`);

        const meja = document.createElement('span');
        meja.className = 'table-chip';
        meja.innerHTML = `<span>Meja</span><strong>${order.dining_table?.number ?? '-'}</strong>`;

        const info = document.createElement('div');
        info.className = 'min-w-0 flex-1';

        const baris1 = document.createElement('div');
        baris1.className = 'flex items-baseline justify-between gap-3';
        const nomor = document.createElement('span');
        nomor.className = 'money min-w-0 truncate text-sm font-semibold';
        nomor.textContent = order.order_number;
        const total = document.createElement('span');
        total.className = 'money shrink-0 text-sm font-semibold';
        total.textContent = rupiah.format(Number(order.total_amount));
        baris1.append(nomor, total);

        const baris2 = document.createElement('div');
        baris2.className = 'mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1';
        const badge = document.createElement('span');
        badge.className = badgeBelumDibayar;
        badge.textContent = 'Belum dibayar';
        const waktu = order.ordered_at ? new Date(order.ordered_at).toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }) : '';
        const meta = document.createElement('span');
        meta.className = 'text-xs text-muted';
        meta.textContent = `${order.items_count} item, ${order.order_type === 'take_away' ? 'Bawa pulang' : 'Makan di tempat'}, ${waktu}`;
        baris2.append(badge, meta);

        info.append(baris1, baris2);
        button.append(meja, info);
        button.addEventListener('click', () => selectOrder(order.id));
        item.append(button);
        return item;
    }

    function applySelectionHighlight() {
        [...list.children].forEach((row) => {
            const button = row.querySelector('button');
            if (button) button.classList.toggle('bg-accent-soft', selected?.id === Number(row.dataset.orderId));
        });
    }

    function updateSummary() {
        const label = orders.length === 0 ? 'Tidak ada yang menunggu' : `${orders.length} pesanan menunggu pembayaran`;
        if (count.textContent !== label) count.textContent = label;
        empty.classList.toggle('hidden', orders.length !== 0);
    }

    // Samakan daftar dengan data server tanpa mengganti baris yang tidak berubah.
    function reconcileList(incoming) {
        orders = incoming;
        const existing = new Map([...list.children].map((row) => [row.dataset.orderId, row]));
        const desired = orders.map((order) => {
            const id = String(order.id);
            const signature = JSON.stringify(order);
            let row = existing.get(id);
            if (!row) {
                row = buildOrderRow(order);
            } else if (row.dataset.signature !== signature) {
                const fresh = buildOrderRow(order);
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
        applySelectionHighlight();
    }

    async function loadUnpaid({ background = false } = {}) {
        if (background && (busy || selected || document.hidden)) return;
        const seq = ++loadSeq;
        if (!loadedOnce && !background) {
            loading.classList.remove('hidden');
            empty.classList.add('hidden');
        }
        try {
            const result = await request(unpaidUrl);
            if (seq !== loadSeq) return;
            if (background && (busy || selected)) return;
            if (!Array.isArray(result.data)) throw new Error('Data pesanan tidak dapat dibaca. Coba muat ulang.');
            reconcileList(result.data);
            loadedOnce = true;
        } catch (error) {
            if (seq !== loadSeq) return;
            if (!loadedOnce) {
                count.textContent = 'Data belum tersedia';
                empty.classList.add('hidden');
            }
            showNotice(error.message || 'Tidak dapat menghubungi server.', true);
        } finally {
            if (seq === loadSeq && !background) loading.classList.add('hidden');
        }
    }

    function updateChange() {
        const total = Number(selected?.total_amount || 0);
        const diterima = Number(amountInput.value || 0);
        const kembalian = diterima - total;
        changeEl.textContent = rupiah.format(Math.max(kembalian, 0));
        changeEl.classList.toggle('text-danger', kembalian < 0);
        changeEl.classList.toggle('text-ink', kembalian >= 0);
        submit.disabled = busy || !selected || diterima < total;
    }

    async function selectOrder(id) {
        if (busy) return;
        hideNotice();
        receiptBox.classList.add('hidden');
        try {
            const result = await request(`/internal-api/orders/${encodeURIComponent(id)}/payment`);
            selected = result.data;
            placeholder.classList.add('hidden');
            detail.classList.remove('hidden');
            document.getElementById('pay-order-number').textContent = selected.order_number;
            document.getElementById('pay-order-meta').textContent =
                `${selected.dining_table ? `Meja ${selected.dining_table.number}` : 'Tanpa meja'} · ${selected.order_type === 'take_away' ? 'Bawa pulang' : 'Makan di tempat'}`;
            const badge = document.getElementById('pay-order-status');
            badge.textContent = 'Belum dibayar';
            badge.className = badgeBelumDibayar;

            const itemsEl = document.getElementById('pay-items');
            itemsEl.replaceChildren();
            selected.items.forEach((item) => {
                const row = document.createElement('li');
                row.className = 'flex items-baseline justify-between gap-3 text-sm';
                const kiri = document.createElement('span');
                kiri.textContent = `${item.menu?.name ?? 'Menu'} × ${item.quantity}`;
                const kanan = document.createElement('span');
                kanan.className = 'money font-semibold';
                kanan.textContent = rupiah.format(Number(item.subtotal));
                row.append(kiri, kanan);
                itemsEl.append(row);
            });

            document.getElementById('pay-subtotal').textContent = rupiah.format(Number(selected.total_amount));
            document.getElementById('pay-total').textContent = rupiah.format(Number(selected.total_amount));
            amountInput.value = '';
            amountError.textContent = '';
            applySelectionHighlight();
            updateChange();
            // Di ponsel panel rincian ada di bawah daftar, jadi bawa kasir ke sana.
            if (window.matchMedia('(max-width: 1023px)').matches) {
                detail.scrollIntoView({ block: 'start' });
            }
            amountInput.focus({ preventScroll: true });
        } catch (error) {
            showNotice(error.message || 'Tidak dapat memuat rincian pesanan.', true);
        }
    }

    function node(tag, className, text) {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined && text !== null) element.textContent = text;
        return element;
    }

    function barisDuaKolom(kiri, kanan, kelas = 'receipt-row') {
        const row = node('div', kelas);
        row.append(node('span', 'receipt-key', kiri), node('span', 'receipt-val', kanan));
        return row;
    }

    // Struk thermal: lebar 80mm, font monospace, kepala dan kaki di tengah.
    function renderReceipt(payment) {
        const order = payment.order;
        document.getElementById('receipt-summary').textContent =
            `${order.order_number} lunas. Kembalian ${rupiah.format(Number(payment.change_amount))}.`;

        const paper = document.getElementById('receipt-paper');
        paper.replaceChildren();

        const head = node('div', 'receipt-head');
        head.append(
            node('p', 'receipt-brand', 'MR. COFFEE'),
            node('p', 'receipt-sub', 'Warung Kopi · Layanan Tunai'),
            node('p', 'receipt-sub', 'Makan di tempat dan bawa pulang'),
        );
        paper.append(head, node('div', 'receipt-rule'));

        const waktu = payment.paid_at
            ? new Date(payment.paid_at).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' })
            : '-';
        const info = node('div', 'receipt-meta');
        info.append(
            barisDuaKolom('No. transaksi', payment.transaction_number ?? '-'),
            barisDuaKolom('No. pesanan', order.order_number),
            barisDuaKolom('Meja', order.dining_table ? `Meja ${order.dining_table.number}` : 'Bawa pulang'),
            barisDuaKolom('Kasir', payment.cashier?.name ?? '-'),
            barisDuaKolom('Waktu', waktu),
        );
        paper.append(info, node('div', 'receipt-rule'));

        const items = node('ul', 'receipt-items');
        (order.items || []).forEach((item) => {
            const row = node('li', 'receipt-item');
            row.append(
                node('span', 'receipt-item-name', item.menu?.name ?? 'Menu'),
                node('span', 'receipt-item-sub', rupiah.format(Number(item.subtotal))),
                node('span', 'receipt-item-calc', `${item.quantity} × ${rupiah.format(Number(item.unit_price))}`),
            );
            items.append(row);
        });
        paper.append(items, node('div', 'receipt-rule'));

        const total = node('div', 'receipt-total');
        total.append(
            barisDuaKolom('Total', rupiah.format(Number(payment.total_amount)), 'receipt-row receipt-row-grand'),
            barisDuaKolom('Tunai', rupiah.format(Number(payment.amount_received))),
            barisDuaKolom('Kembalian', rupiah.format(Number(payment.change_amount))),
        );
        paper.append(total, node('div', 'receipt-rule'));

        const foot = node('div', 'receipt-foot');
        foot.append(
            node('p', null, 'Terima kasih sudah mampir.'),
            node('p', null, 'Semoga harimu menyenangkan. Sampai jumpa lagi.'),
        );
        paper.append(foot);
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy || !selected) return;
        amountError.textContent = '';
        busy = true;
        submit.classList.add('is-loading');
        updateChange();
        try {
            const result = await request(`/internal-api/orders/${encodeURIComponent(selected.id)}/payment`, {
                method: 'POST',
                body: JSON.stringify({ amount_received: String(amountInput.value), method: 'tunai' }),
            });
            detail.classList.add('hidden');
            receiptBox.classList.remove('hidden');
            renderReceipt(result.data);
            showNotice(result.message || 'Pembayaran berhasil dicatat.');
            if (window.matchMedia('(max-width: 1023px)').matches) {
                receiptBox.scrollIntoView({ block: 'start' });
            }
            selected = null;
            await loadUnpaid();
        } catch (error) {
            const pesan = error.errors?.amount_received?.join(' ') || error.errors?.order?.join(' ');
            if (pesan) amountError.textContent = pesan;
            showNotice(error.message || 'Pembayaran tidak dapat diproses.', true);
            await loadUnpaid();
        } finally {
            busy = false;
            submit.classList.remove('is-loading');
            updateChange();
        }
    });

    amountInput.addEventListener('input', updateChange);
    document.querySelectorAll('[data-quick]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!selected) return;
            amountInput.value = button.dataset.quick === 'pas'
                ? String(Math.ceil(Number(selected.total_amount)))
                : button.dataset.quick;
            updateChange();
            amountInput.focus();
        });
    });
    // Segarkan otomatis tiap 15 detik, kecuali tab tidak aktif atau
    // kasir sedang mengisi pembayaran pesanan terpilih.
    setInterval(() => {
        if (!document.hidden && !selected && !busy) loadUnpaid({ background: true });
    }, 15000);
    document.getElementById('receipt-print').addEventListener('click', () => window.print());
    document.getElementById('receipt-next').addEventListener('click', () => {
        receiptBox.classList.add('hidden');
        placeholder.classList.remove('hidden');
        hideNotice();
    });

    loadUnpaid().then(() => {
        const awal = new URLSearchParams(window.location.search).get('order');
        if (awal && orders.some((order) => String(order.id) === awal)) {
            selectOrder(Number(awal));
        }
    });
}
