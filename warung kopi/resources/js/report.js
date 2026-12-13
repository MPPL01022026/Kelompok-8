// MSP-33: halaman riwayat transaksi dan laporan penjualan.
const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

async function ambil(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.message || 'Data tidak dapat dimuat. Coba lagi.');
    return result;
}

function tampilkanGalat(notice, pesan) {
    notice.textContent = pesan;
    notice.className = 'rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-900';
}

const historyApp = document.getElementById('history-app');
if (historyApp) {
    const api = historyApp.dataset.apiUrl;
    const list = document.getElementById('history-list');
    const loading = document.getElementById('history-loading');
    const empty = document.getElementById('history-empty');
    const count = document.getElementById('history-count');
    const notice = document.getElementById('history-notice');
    const dari = document.getElementById('history-dari');
    const sampai = document.getElementById('history-sampai');

    async function muat() {
        loading.classList.remove('hidden');
        empty.classList.add('hidden');
        list.replaceChildren();
        count.textContent = 'Memuat…';
        const params = new URLSearchParams();
        if (dari.value) params.set('dari', dari.value);
        if (sampai.value) params.set('sampai', sampai.value);
        try {
            const result = await ambil(params.size ? `${api}?${params}` : api);
            const data = Array.isArray(result.data) ? result.data : [];
            count.textContent = `${data.length} transaksi lunas`;
            empty.classList.toggle('hidden', data.length > 0);
            data.forEach((order) => {
                const item = document.createElement('li');
                item.className = 'px-5 py-4';
                const atas = document.createElement('div');
                atas.className = 'flex flex-wrap items-center gap-x-4 gap-y-1';
                const nomor = document.createElement('span');
                nomor.className = 'font-semibold';
                nomor.textContent = order.order_number;
                const meta = document.createElement('span');
                meta.className = 'text-sm text-cocoa';
                const waktu = order.payment?.paid_at
                    ? new Date(order.payment.paid_at).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })
                    : '';
                meta.textContent = [waktu, order.dining_table ? `Meja ${order.dining_table.number}` : 'Bawa pulang', order.payment?.method].filter(Boolean).join(' · ');
                const total = document.createElement('span');
                total.className = 'ml-auto font-bold text-espresso-800';
                total.textContent = rupiah.format(Number(order.payment?.total_amount ?? order.total_amount));
                atas.append(nomor, meta, total);
                const rincian = document.createElement('p');
                rincian.className = 'mt-1 text-sm text-cocoa';
                rincian.textContent = (order.items || []).map((i) => `${i.menu?.name ?? 'Menu'} × ${i.quantity}`).join(', ');
                item.append(atas, rincian);
                list.append(item);
            });
        } catch (error) {
            count.textContent = 'Data belum tersedia';
            tampilkanGalat(notice, error.message);
        } finally {
            loading.classList.add('hidden');
        }
    }

    document.getElementById('history-filter').addEventListener('click', muat);
    document.getElementById('history-reset').addEventListener('click', () => {
        dari.value = '';
        sampai.value = '';
        muat();
    });
    muat();
}

const salesApp = document.getElementById('sales-app');
if (salesApp) {
    const api = salesApp.dataset.apiUrl;
    const tanggal = document.getElementById('sales-tanggal');
    const loading = document.getElementById('sales-loading');
    const notice = document.getElementById('sales-notice');
    tanggal.value = new Date().toLocaleDateString('en-CA');

    async function muat() {
        loading.classList.remove('hidden');
        try {
            const result = await ambil(`${api}?tanggal=${encodeURIComponent(tanggal.value)}`);
            const data = result.data || {};
            document.getElementById('sales-pendapatan').textContent = rupiah.format(Number(data.total_pendapatan || 0));
            document.getElementById('sales-transaksi').textContent = String(data.total_transaksi ?? 0);
            document.getElementById('sales-tanggal-label').textContent = data.tanggal
                ? new Date(`${data.tanggal}T00:00:00`).toLocaleDateString('id-ID', { dateStyle: 'full' })
                : '';
            const terlaris = Array.isArray(data.menu_terlaris) ? data.menu_terlaris : [];
            const list = document.getElementById('sales-terlaris');
            list.replaceChildren();
            document.getElementById('sales-terlaris-empty').classList.toggle('hidden', terlaris.length > 0);
            terlaris.forEach((menu, index) => {
                const item = document.createElement('li');
                item.className = 'flex items-center gap-4 px-5 py-4';
                const peringkat = document.createElement('span');
                peringkat.className = 'grid h-9 w-9 shrink-0 place-items-center rounded-full bg-caramel-100 text-sm font-bold text-espresso-800';
                peringkat.textContent = String(index + 1);
                const nama = document.createElement('span');
                nama.className = 'flex-1 font-semibold';
                nama.textContent = menu.nama;
                const jumlah = document.createElement('span');
                jumlah.className = 'text-sm text-cocoa';
                jumlah.textContent = `${menu.jumlah} terjual`;
                item.append(peringkat, nama, jumlah);
                list.append(item);
            });
        } catch (error) {
            tampilkanGalat(notice, error.message);
        } finally {
            loading.classList.add('hidden');
        }
    }

    document.getElementById('sales-filter').addEventListener('click', muat);
    muat();
}
