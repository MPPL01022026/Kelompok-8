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

    function showNotice(message, error = false) {
        notice.textContent = message;
        notice.className = error
            ? 'rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-900'
            : 'rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900';
        notice.setAttribute('role', error ? 'alert' : 'status');
    }

    function hideNotice() {
        notice.className = 'hidden rounded-lg border p-4 text-sm';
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
    const badgeBelumDibayar = 'rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800';

    function renderList() {
        list.replaceChildren();
        empty.classList.toggle('hidden', orders.length !== 0);
        count.textContent = orders.length === 0 ? 'Tidak ada yang menunggu' : `${orders.length} pesanan menunggu pembayaran`;
        orders.forEach((order) => {
            const item = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'flex w-full flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4 text-left transition hover:bg-cream focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-caramel-500'
                + (selected?.id === order.id ? ' bg-caramel-100/60' : '');
            button.setAttribute('aria-label', `Bayar pesanan ${order.order_number}`);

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
            const waktu = order.ordered_at ? new Date(order.ordered_at).toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }) : '';
            meta.textContent = `${order.items_count} item · ${order.order_type === 'take_away' ? 'Bawa pulang' : 'Makan di tempat'} · ${waktu}`;
            info.append(nomor, meta);

            const badge = document.createElement('span');
            badge.className = badgeBelumDibayar;
            badge.textContent = 'Belum dibayar';

            const total = document.createElement('span');
            total.className = 'w-28 text-right font-bold text-espresso-800';
            total.textContent = rupiah.format(Number(order.total_amount));

            button.append(meja, info, badge, total);
            button.addEventListener('click', () => selectOrder(order.id));
            item.append(button);
            list.append(item);
        });
    }

    async function loadUnpaid() {
        loading.classList.remove('hidden');
        empty.classList.add('hidden');
        list.replaceChildren();
        count.textContent = 'Memuat…';
        try {
            const result = await request(unpaidUrl);
            if (!Array.isArray(result.data)) throw new Error('Data pesanan tidak dapat dibaca. Coba muat ulang.');
            orders = result.data;
            renderList();
        } catch (error) {
            count.textContent = 'Data belum tersedia';
            list.replaceChildren();
            showNotice(error.message || 'Tidak dapat menghubungi server.', true);
        } finally {
            loading.classList.add('hidden');
        }
    }

    function updateChange() {
        const total = Number(selected?.total_amount || 0);
        const diterima = Number(amountInput.value || 0);
        const kembalian = diterima - total;
        changeEl.textContent = rupiah.format(Math.max(kembalian, 0));
        changeEl.classList.toggle('text-red-700', kembalian < 0);
        changeEl.classList.toggle('text-espresso-800', kembalian >= 0);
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
                row.className = 'flex items-baseline justify-between gap-3';
                const kiri = document.createElement('span');
                kiri.textContent = `${item.menu?.name ?? 'Menu'} × ${item.quantity}`;
                const kanan = document.createElement('span');
                kanan.className = 'font-semibold';
                kanan.textContent = rupiah.format(Number(item.subtotal));
                row.append(kiri, kanan);
                itemsEl.append(row);
            });

            document.getElementById('pay-subtotal').textContent = rupiah.format(Number(selected.total_amount));
            document.getElementById('pay-total').textContent = rupiah.format(Number(selected.total_amount));
            amountInput.value = '';
            amountError.textContent = '';
            renderList();
            updateChange();
            amountInput.focus();
        } catch (error) {
            showNotice(error.message || 'Tidak dapat memuat rincian pesanan.', true);
        }
    }

    function renderReceipt(payment) {
        const order = payment.order;
        document.getElementById('receipt-summary').textContent =
            `${order.order_number} lunas. Kembalian ${rupiah.format(Number(payment.change_amount))}.`;
        const baris = [
            'MR. COFFEE',
            'POS & Order Desk',
            '--------------------------------',
            `No. transaksi : ${payment.transaction_number}`,
            `No. pesanan   : ${order.order_number}`,
            `Meja          : ${order.dining_table?.number ?? '-'}`,
            `Kasir         : ${payment.cashier?.name ?? '-'}`,
            `Waktu         : ${new Date(payment.paid_at).toLocaleString('id-ID')}`,
            '--------------------------------',
            ...order.items.map((item) => `${item.menu?.name ?? 'Menu'} x${item.quantity}  ${rupiah.format(Number(item.subtotal))}`),
            '--------------------------------',
            `Total         : ${rupiah.format(Number(payment.total_amount))}`,
            `Tunai         : ${rupiah.format(Number(payment.amount_received))}`,
            `Kembalian     : ${rupiah.format(Number(payment.change_amount))}`,
            '--------------------------------',
            'Terima kasih sudah mampir.',
        ];
        const paper = document.getElementById('receipt-paper');
        paper.replaceChildren();
        baris.forEach((teks) => {
            const p = document.createElement('p');
            p.textContent = teks;
            paper.append(p);
        });
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy || !selected) return;
        amountError.textContent = '';
        busy = true;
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
            selected = null;
            await loadUnpaid();
        } catch (error) {
            const pesan = error.errors?.amount_received?.join(' ') || error.errors?.order?.join(' ');
            if (pesan) amountError.textContent = pesan;
            showNotice(error.message || 'Pembayaran tidak dapat diproses.', true);
            await loadUnpaid();
        } finally {
            busy = false;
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
        if (!document.hidden && !selected) loadUnpaid();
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
