const app = document.getElementById('order-app');

if (app) {
    const form = document.getElementById('order-form');
    const fields = document.getElementById('order-fields');
    const items = document.getElementById('order-items');
    const template = document.getElementById('order-item-template');
    const picker = document.getElementById('menu-picker');
    const search = document.getElementById('menu-search');
    const pickerEmpty = document.getElementById('menu-picker-empty');
    const cartEmpty = document.getElementById('cart-empty');
    const cartCount = document.getElementById('cart-count');
    const notice = document.getElementById('order-notice');
    const submit = document.getElementById('order-submit');
    const retryLoad = document.getElementById('order-retry-load');
    const type = document.getElementById('order-type');
    const table = document.getElementById('order-table');
    const total = document.getElementById('order-total');
    const success = document.getElementById('order-success');
    const successDetail = document.getElementById('success-detail');
    const successDismiss = document.getElementById('success-dismiss');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    let menus = [];
    let tables = [];
    let nextId = 0;
    let sending = false;

    function showNotice(message, error = false) {
        notice.textContent = message;
        notice.className = error ? 'notice notice-error' : 'notice notice-ok';
        notice.setAttribute('role', error ? 'alert' : 'status');
    }

    async function request(url, options = {}) {
        let response;
        try {
            response = await fetch(url, { credentials: 'same-origin', ...options,
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, ...options.headers } });
        } catch {
            const error = new Error('Tidak dapat menghubungi server.');
            error.uncertain = true;
            throw error;
        }
        if (response.redirected || !response.headers.get('content-type')?.includes('application/json')) {
            const error = new Error('Respons server tidak dapat dipastikan.');
            error.uncertain = true;
            throw error;
        }
        let data;
        try { data = await response.json(); } catch {
            const error = new Error('Respons server tidak dapat dibaca.');
            error.uncertain = true;
            throw error;
        }
        if (!response.ok) {
            const error = new Error(response.status === 419 ? 'Sesi berakhir. Muat ulang halaman dan masuk kembali.' : response.status === 401 ? 'Sesi berakhir. Silakan masuk kembali.' : response.status === 403 ? 'Anda tidak memiliki akses untuk mencatat pesanan.' : data.message || 'Permintaan gagal.');
            error.errors = data.errors || {};
            error.uncertain = ![400, 401, 403, 419, 422].includes(response.status);
            throw error;
        }
        return data;
    }

    function priceInCents(price) {
        const match = /^(\d{1,10})(?:\.(\d{1,2}))?$/.exec(String(price));
        return match ? BigInt(match[1]) * 100n + BigInt((match[2] || '').padEnd(2, '0')) : null;
    }

    function rupiah(cents) {
        const whole = new Intl.NumberFormat('id-ID').format(cents / 100n);
        const fraction = cents % 100n;
        return `Rp ${whole}${fraction ? ',' + String(fraction).padStart(2, '0') : ''}`;
    }

    function rowMenu(row) {
        return menus.find((entry) => String(entry.id) === row.querySelector('.item-menu').value);
    }

    function quantityFor(menuId) {
        const row = [...items.children].find((entry) => entry.dataset.menuId === String(menuId));
        if (!row) return 0;
        const value = row.querySelector('.item-quantity').value;
        return /^\d+$/.test(value) ? Number(value) : 0;
    }

    function updatePickerMarks() {
        picker.querySelectorAll('.menu-pick').forEach((button) => {
            const qty = quantityFor(button.dataset.id);
            const badge = button.querySelector('.menu-pick-qty');
            if (badge) {
                badge.textContent = qty > 0 ? String(qty) : '';
                badge.classList.toggle('hidden', qty === 0);
            }
            button.classList.toggle('is-selected', qty > 0);
        });
    }

    function calculate() {
        let sum = 0n;
        let complete = true;
        let jumlah = 0;
        for (const row of items.children) {
            const menu = rowMenu(row);
            const value = row.querySelector('.item-quantity').value;
            const qty = /^\d+$/.test(value) ? Number(value) : 0;
            const price = menu ? priceInCents(menu.price) : null;
            const valid = price !== null && Number.isInteger(qty) && qty >= 1 && qty <= 65535;
            const subtotal = valid ? price * BigInt(qty) : null;
            row.querySelector('.item-price').textContent = price === null ? 'Harga belum tersedia' : `${rupiah(price)} per item`;
            row.querySelector('.item-subtotal').textContent = subtotal === null ? '-' : rupiah(subtotal);
            if (subtotal === null) complete = false;
            else { sum += subtotal; jumlah += qty; }
        }
        total.textContent = complete ? rupiah(sum) : '-';
        cartEmpty.classList.toggle('hidden', items.children.length !== 0);
        cartCount.textContent = items.children.length === 0 ? 'Belum ada item' : `${items.children.length} menu, ${jumlah} item`;
        updatePickerMarks();
    }

    function renumber() {
        [...items.children].forEach((row, index) => {
            row.querySelector('.item-remove').setAttribute('aria-label', `Hapus ${row.querySelector('.cart-name').textContent}, item ${index + 1}`);
        });
        calculate();
    }

    function addItem(menu) {
        const existing = [...items.children].find((row) => row.dataset.menuId === String(menu.id));
        if (existing) {
            // Menu yang sama cukup menambah jumlah, tidak membuat baris baru.
            const input = existing.querySelector('.item-quantity');
            const value = Number(input.value) || 0;
            if (value < 65535) input.value = String(value + 1);
            calculate();
            return;
        }
        if (items.children.length >= 100) return;

        const row = template.content.firstElementChild.cloneNode(true);
        const id = ++nextId;
        row.dataset.menuId = String(menu.id);
        row.querySelector('.item-menu').value = String(menu.id);
        row.querySelector('.cart-name').textContent = menu.name;

        const photo = row.querySelector('.cart-photo');
        if (menu.image_url) {
            photo.src = menu.image_url;
            photo.alt = '';
            photo.classList.remove('hidden');
            row.querySelector('.cart-initial').classList.add('hidden');
        } else {
            row.querySelector('.cart-initial').textContent = menu.name.trim().charAt(0).toUpperCase();
        }

        const quantity = row.querySelector('.item-quantity');
        quantity.id = `item-${id}-quantity`;
        row.querySelector('.item-quantity-error').id = `item-${id}-quantity-error`;
        row.querySelector('.item-menu-error').id = `item-${id}-menu-error`;
        quantity.setAttribute('aria-describedby', `item-${id}-quantity-error`);
        quantity.addEventListener('input', calculate);
        quantity.addEventListener('change', calculate);

        const step = (delta) => {
            const value = Number(quantity.value) || 1;
            quantity.value = String(Math.min(65535, Math.max(1, value + delta)));
            calculate();
        };
        row.querySelector('.qty-down').addEventListener('click', () => step(-1));
        row.querySelector('.qty-up').addEventListener('click', () => step(1));
        row.querySelector('.item-remove').addEventListener('click', () => { row.remove(); renumber(); });

        items.append(row);
        renumber();
    }

    function renderPicker() {
        picker.replaceChildren();
        const keyword = search.value.trim().toLowerCase();
        let shown = 0;
        menus.forEach((menu) => {
            if (keyword && !menu.name.toLowerCase().includes(keyword)) return;
            shown += 1;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'menu-pick';
            button.dataset.id = String(menu.id);
            button.setAttribute('aria-label', `Tambah ${menu.name}, ${rupiah(priceInCents(menu.price) ?? 0n)}`);

            const media = document.createElement('span');
            media.className = 'menu-pick-photo';
            if (menu.image_url) {
                const img = document.createElement('img');
                img.src = menu.image_url;
                img.alt = '';
                img.loading = 'lazy';
                media.append(img);
            } else {
                const blank = document.createElement('span');
                blank.className = 'menu-pick-placeholder';
                blank.textContent = 'Tanpa gambar';
                media.append(blank);
            }

            const body = document.createElement('span');
            body.className = 'menu-pick-body';
            const name = document.createElement('span');
            name.className = 'menu-pick-name';
            name.textContent = menu.name;
            const price = document.createElement('span');
            price.className = 'menu-pick-price money';
            price.textContent = rupiah(priceInCents(menu.price) ?? 0n);
            body.append(name, price);

            const badge = document.createElement('span');
            badge.className = 'menu-pick-qty hidden';
            badge.setAttribute('aria-hidden', 'true');

            button.append(media, body, badge);
            button.addEventListener('click', () => addItem(menu));
            picker.append(button);
        });
        pickerEmpty.classList.toggle('hidden', shown !== 0 || menus.length === 0);
        updatePickerMarks();
    }

    function clearErrors() {
        document.querySelectorAll('#order-form [aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
        document.querySelectorAll('#order-form [id^="error-"], #order-form .item-menu-error, #order-form .item-quantity-error').forEach((el) => { el.textContent = ''; });
    }

    function displayErrors(errors) {
        let first = null;
        for (const [key, messages] of Object.entries(errors)) {
            let input, error;
            const itemKey = /^items\.(\d+)\.(menu_id|quantity)$/.exec(key);
            if (itemKey) {
                const row = items.children[Number(itemKey[1])];
                const name = itemKey[2] === 'menu_id' ? 'menu' : 'quantity';
                input = row?.querySelector(`.item-${name}`);
                error = row?.querySelector(`.item-${name}-error`);
            } else if (['order_type', 'dining_table_id', 'notes'].includes(key)) {
                input = form.elements[key];
                error = document.getElementById(`error-${key}`);
            } else if (key === 'items') error = document.getElementById('error-items');
            if (error) {
                const text = Array.isArray(messages) ? messages.join(' ') : String(messages);
                // Translate Laravel's default field-key messages; preserve custom server messages.
                const defaults = {
                    items: 'Tambahkan setidaknya satu item (maksimal 100 item).',
                    order_type: 'Pilih jenis pesanan yang tersedia.',
                    dining_table_id: 'Pilih meja yang tersedia.',
                    notes: 'Catatan maksimal 255 karakter.',
                    menu_id: 'Menu tidak tersedia. Pilih menu lain.',
                    quantity: 'Jumlah harus berupa bilangan bulat antara 1 dan 65.535.',
                };
                const field = itemKey ? itemKey[2] : key;
                error.textContent = text.startsWith('The ') && defaults[field] ? defaults[field] : text;
            }
            if (input && input.type !== 'hidden') { input.setAttribute('aria-invalid', 'true'); first ||= input; }
        }
        first?.focus();
    }

    function renderTables(selectedId = '') {
        const placeholderMeja = new Option('Pilih meja', '');
        placeholderMeja.disabled = true;
        placeholderMeja.selected = true;
        table.replaceChildren(placeholderMeja);
        // Meja terisi tetap tampil supaya kasir tahu keadaannya, tetapi tidak bisa dipilih.
        tables.forEach((entry) => {
            const option = new Option(`Meja ${entry.number}${entry.is_occupied ? ' · Terisi' : ''}`, String(entry.id));
            option.disabled = Boolean(entry.is_occupied);
            if (!entry.is_occupied && String(entry.id) === String(selectedId)) option.selected = true;
            table.add(option);
        });
        const mejaBebas = tables.filter((entry) => !entry.is_occupied).length;
        document.getElementById('table-help').textContent = tables.length === 0
            ? 'Belum ada meja aktif. Tambahkan meja terlebih dahulu untuk pesanan makan di tempat.'
            : mejaBebas === 0
                ? 'Semua meja sedang terisi. Selesaikan pembayaran atau batalkan pesanan untuk membebaskan meja.'
                : 'Wajib dipilih untuk makan di tempat. Meja bertanda Terisi tidak bisa dipilih.';
    }

    async function loadData() {
        fields.disabled = true;
        retryLoad.classList.add('hidden');
        document.getElementById('order-loading').classList.remove('hidden');
        try {
            const result = await request(app.dataset.createUrl);
            if (!Array.isArray(result.data?.menus) || !Array.isArray(result.data?.dining_tables)) throw new Error('Data menu atau meja tidak dapat dibaca.');
            menus = result.data.menus;
            tables = result.data.dining_tables;
            search.value = '';
            renderTables();
            document.getElementById('order-empty-menus').classList.toggle('hidden', menus.length !== 0);
            items.replaceChildren();
            renderPicker();
            calculate();
            submit.disabled = menus.length === 0;
            fields.disabled = false;
        } catch (error) {
            showNotice(error.message || 'Data tidak dapat dimuat. Coba lagi.', true);
            retryLoad.classList.remove('hidden');
        } finally { document.getElementById('order-loading').classList.add('hidden'); }
    }

    // Sinkronkan menu dan status meja sesudah pesanan tersimpan tanpa mengunci formulir.
    async function syncDataAfterSave() {
        try {
            const result = await request(app.dataset.createUrl);
            if (!Array.isArray(result.data?.menus) || !Array.isArray(result.data?.dining_tables)) return;
            menus = result.data.menus;
            tables = result.data.dining_tables;
            renderTables(table.value);
            document.getElementById('order-empty-menus').classList.toggle('hidden', menus.length !== 0);
            renderPicker();
            calculate();
            submit.disabled = menus.length === 0;
        } catch {
            // Data lokal sudah menandai meja yang baru dipakai sebagai terisi.
        }
    }

    function resetForNextOrder(occupiedTableId) {
        items.replaceChildren();
        type.value = 'dine_in';
        document.getElementById('table-field').classList.remove('hidden');
        form.elements.notes.value = '';
        search.value = '';
        clearErrors();
        if (occupiedTableId !== null && occupiedTableId !== undefined) {
            const used = tables.find((entry) => String(entry.id) === String(occupiedTableId));
            if (used) used.is_occupied = true;
        }
        renderTables();
        renderPicker();
        calculate();
        submit.disabled = menus.length === 0;
    }

    search.addEventListener('input', renderPicker);
    type.addEventListener('change', () => {
        const takeaway = type.value === 'take_away';
        document.getElementById('table-field').classList.toggle('hidden', takeaway);
        if (takeaway) table.value = '';
    });
    retryLoad.addEventListener('click', () => { notice.classList.add('hidden'); loadData(); });
    successDismiss.addEventListener('click', () => {
        success.classList.add('hidden');
        app.classList.remove('has-success');
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (sending || fields.disabled || !menus.length) return;
        clearErrors();
        notice.classList.add('hidden');
        success.classList.add('hidden');
        app.classList.remove('has-success');
        const payload = {
            order_type: type.value,
            dining_table_id: type.value === 'take_away' ? null : (table.value || null),
            notes: form.elements.notes.value.trim() || null,
            items: [...items.children].map((row) => ({ menu_id: row.querySelector('.item-menu').value, quantity: row.querySelector('.item-quantity').value })),
        };
        sending = true;
        fields.disabled = true;
        submit.classList.add('is-loading');
        try {
            const result = await request(app.dataset.storeUrl, { method: 'POST', body: JSON.stringify(payload) });
            if (!result.data?.order_number || result.data.total_amount == null) {
                const error = new Error('Respons penyimpanan tidak lengkap.');
                error.uncertain = true;
                throw error;
            }
            const amount = priceInCents(result.data.total_amount);
            successDetail.textContent = `Nomor ${result.data.order_number} tersimpan. Total akhir: ${amount === null ? result.data.total_amount : rupiah(amount)}.`;
            // Langsung siap untuk pesanan berikutnya; kasir tidak perlu klik tambahan.
            resetForNextOrder(result.data.dining_table_id);
            fields.disabled = false;
            success.classList.remove('hidden');
            app.classList.add('has-success');
            syncDataAfterSave();
        } catch (error) {
            // Item yang sudah dipilih tetap di keranjang agar kasir tidak mengulang dari nol.
            fields.disabled = false;
            if (error.uncertain) {
                showNotice('Hasil penyimpanan belum dapat dipastikan. Periksa Daftar pesanan atau tanyakan kepada tim sebelum mengirim ulang agar tidak terjadi pesanan ganda.', true);
            } else {
                showNotice(Object.keys(error.errors || {}).length ? 'Periksa kembali isian yang ditandai.' : (error.message || 'Pesanan tidak dapat disimpan. Periksa kembali isian.'), true);
                displayErrors(error.errors || {});
            }
        } finally {
            sending = false;
            submit.classList.remove('is-loading');
            submit.disabled = menus.length === 0;
        }
    });
    loadData();
}
