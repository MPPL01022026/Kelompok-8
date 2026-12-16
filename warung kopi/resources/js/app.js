import { confirmDialog } from './confirm-dialog';
import './order-create';
import './payment';
import './order-list';
import './report';

const app = document.getElementById('menu-app');

if (app) {
    const api = app.dataset.apiUrl.replace(/\/$/, '');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const grid = document.getElementById('menu-grid');
    const form = document.getElementById('menu-form');
    const modal = document.getElementById('menu-modal');
    const openButton = document.getElementById('menu-open');
    const closeButton = document.getElementById('menu-close');
    const notice = document.getElementById('menu-notice');
    const loading = document.getElementById('menu-loading');
    const empty = document.getElementById('menu-empty');
    const count = document.getElementById('menu-count');
    const save = document.getElementById('menu-save');
    const cancel = document.getElementById('menu-cancel');
    const title = document.getElementById('form-title');
    const imageInput = document.getElementById('menu-image');
    const preview = document.getElementById('menu-preview');
    const previewEmpty = document.getElementById('menu-preview-empty');
    const fields = ['name', 'category_id', 'price', 'image'];
    // Hanya admin yang boleh menambah, mengubah, dan menghapus menu.
    const canManage = app.dataset.canManage === '1';
    const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
    const categoryNames = new Map();
    if (form) {
        [...form.elements.category_id.options].forEach((option) => {
            if (option.value) categoryNames.set(String(option.value), option.textContent.trim());
        });
    }
    let editingId = null;
    let busy = false;
    let loadedOnce = false;
    let menus = [];
    let previewUrl = null;

    function showNotice(message, error = false) {
        notice.textContent = message;
        notice.className = error ? 'notice notice-error' : 'notice notice-ok';
        notice.setAttribute('role', error ? 'alert' : 'status');
    }

    function releasePreview() {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }
    }

    function setPreview(src) {
        if (src) {
            preview.src = src;
            preview.classList.remove('hidden');
            previewEmpty.classList.add('hidden');
        } else {
            preview.removeAttribute('src');
            preview.classList.add('hidden');
            previewEmpty.classList.remove('hidden');
        }
    }

    function clearPreview() {
        releasePreview();
        setPreview(null);
    }

    function clearErrors() {
        fields.forEach((field) => {
            document.getElementById(`error-${field}`).textContent = '';
            form.elements[field]?.removeAttribute('aria-invalid');
        });
    }

    function resetForm() {
        form.reset();
        clearErrors();
        clearPreview();
        editingId = null;
        title.textContent = 'Tambah menu';
        save.textContent = 'Simpan menu';
    }

    async function request(url, options = {}) {
        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': token, ...options.headers };
        // Formulir bergambar dikirim sebagai FormData, biar browser yang mengatur batasnya.
        if (!(options.body instanceof FormData)) headers['Content-Type'] = 'application/json';

        let response;
        try {
            response = await fetch(url, { credentials: 'same-origin', ...options, headers });
        } catch {
            throw new Error('Tidak dapat menghubungi server. Periksa koneksi lalu coba lagi.');
        }
        if (response.redirected || !response.headers.get('content-type')?.includes('application/json')) {
            throw new Error('Sesi mungkin telah berakhir. Muat ulang halaman dan masuk kembali.');
        }
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const detail = data.errors ? Object.values(data.errors).flat().join(' ') : '';
            const error = new Error(response.status === 419 ? 'Sesi berakhir. Muat ulang halaman dan masuk kembali.' : response.status === 401 ? 'Sesi berakhir. Silakan masuk kembali.' : response.status === 403 ? 'Anda tidak memiliki akses untuk mengelola menu.' : detail || data.message || 'Permintaan gagal. Coba lagi.');
            error.errors = data.errors || {};
            throw error;
        }
        return data;
    }

    function setBusy(value, activeButton = null) {
        busy = value;
        // Tombol simpan dan batal hanya ada di modal admin.
        if (save) {
            save.disabled = value || form.elements.category_id.options.length <= 1;
            save.classList.toggle('is-loading', value && activeButton === save);
        }
        if (cancel) cancel.disabled = value;
        if (activeButton) {
            activeButton.disabled = value;
            activeButton.classList.toggle('is-loading', value);
            if (value) activeButton.setAttribute('aria-busy', 'true');
            else activeButton.removeAttribute('aria-busy');
        }
    }

    function normalizeMenu(menu, fallback = {}) {
        const categoryId = String(menu.category_id ?? fallback.category_id ?? '');
        return {
            ...fallback,
            ...menu,
            id: Number(menu.id ?? fallback.id),
            category_id: menu.category_id ?? fallback.category_id,
            category_name: menu.category_name ?? fallback.category_name ?? categoryNames.get(categoryId) ?? '',
            is_available: Boolean(menu.is_available ?? fallback.is_available),
        };
    }

    function sortMenus() {
        menus.sort((a, b) => String(a.name).localeCompare(String(b.name), 'id', { sensitivity: 'base' }) || Number(a.id) - Number(b.id));
    }

    function menuSignature(menu) {
        return JSON.stringify([menu.id, menu.name, menu.category_id, menu.category_name, menu.price, menu.is_available, menu.image_path, menu.image_url]);
    }

    function actionButton(label, style, handler) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.className = style;
        button.addEventListener('click', handler);
        return button;
    }

    function openModal(menu = null) {
        resetForm();
        if (menu) {
            editingId = menu.id;
            form.elements.name.value = menu.name;
            form.elements.category_id.value = String(menu.category_id);
            form.elements.price.value = menu.price;
            title.textContent = 'Ubah menu';
            save.textContent = 'Simpan perubahan';
            if (menu.image_url) setPreview(menu.image_url);
        }
        modal.showModal();
        form.elements.name.focus();
    }

    function placeholderMedia() {
        const wrap = document.createElement('div');
        wrap.className = 'menu-photo-empty';
        wrap.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h13v6a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4V8Z"/><path d="M17 9h2a2 2 0 0 1 0 4h-2M6 4v1M10 3v2M14 4v1"/></svg><span>Tanpa gambar</span>';
        return wrap;
    }

    function buildCard(menu) {
        const card = document.createElement('article');
        card.className = menu.is_available ? 'menu-card' : 'menu-card is-off';
        card.setAttribute('role', 'listitem');
        card.dataset.menuId = String(menu.id);
        card.dataset.signature = menuSignature(menu);

        const media = document.createElement('div');
        media.className = 'menu-media';
        if (menu.image_url) {
            const img = document.createElement('img');
            img.className = 'menu-photo';
            img.src = menu.image_url;
            img.alt = `Gambar ${menu.name}`;
            img.loading = 'lazy';
            media.append(img);
        } else {
            media.append(placeholderMedia());
        }

        const body = document.createElement('div');
        body.className = 'menu-card-body';

        const name = document.createElement('h3');
        name.className = 'menu-card-name';
        name.textContent = menu.name;

        const meta = document.createElement('p');
        meta.className = 'menu-card-meta';
        const price = document.createElement('span');
        price.className = 'menu-card-price money';
        price.textContent = rupiah.format(Number(menu.price));
        const badge = document.createElement('span');
        badge.className = menu.is_available ? 'tag tag-ok' : 'tag tag-plain';
        badge.textContent = menu.is_available ? 'Tersedia' : 'Habis';
        meta.append(price, badge);

        const category = document.createElement('p');
        category.className = 'text-xs text-muted';
        category.textContent = menu.category_name;

        const actions = document.createElement('div');
        actions.className = 'menu-card-actions';
        const buttonStyle = 'btn btn-quiet btn-sm';

        const toggle = actionButton(menu.is_available ? 'Tandai habis' : 'Tandai tersedia', buttonStyle, async () => {
            if (busy) return;
            setBusy(true, toggle);
            try {
                const result = await request(`${api}/${encodeURIComponent(menu.id)}/availability`, {
                    method: 'PATCH',
                    body: JSON.stringify({ is_available: !menu.is_available }),
                });
                const updated = normalizeMenu({ ...menu, ...(result.data || {}), is_available: result.data?.is_available ?? !menu.is_available }, menu);
                upsertLocal(updated);
                showNotice(result.message || 'Menu berhasil diperbarui.');
            } catch (error) {
                showNotice(error.message || 'Tidak dapat menghubungi server.', true);
            } finally {
                setBusy(false, toggle);
            }
        });
        toggle.setAttribute('aria-label', `${menu.is_available ? 'Tandai habis' : 'Tandai tersedia'} ${menu.name}`);

        actions.append(toggle);

        if (canManage) {
            const edit = actionButton('Ubah', buttonStyle, () => { if (!busy) openModal(menu); });
            edit.setAttribute('aria-label', `Ubah ${menu.name}`);
            actions.append(edit);
        }

        if (canManage) {
            const remove = actionButton('Hapus', 'btn btn-danger btn-sm', async () => {
                if (busy) return;
                if (!await confirmDialog({
                    title: 'Hapus menu?',
                    message: `Menu "${menu.name}" akan dihapus dan gambarnya ikut dihapus.`,
                    confirmLabel: 'Ya, hapus',
                    danger: true,
                })) return;
                if (busy) return;
                setBusy(true, remove);
                try {
                    const result = await request(`${api}/${encodeURIComponent(menu.id)}`, { method: 'DELETE' });
                    if (editingId === menu.id) { modal.close(); resetForm(); }
                    menus = menus.filter((entry) => entry.id !== menu.id);
                    reconcileMenus(menus);
                    showNotice(result.message || 'Menu berhasil dihapus.');
                } catch (error) {
                    showNotice(error.message || 'Tidak dapat menghubungi server.', true);
                } finally {
                    setBusy(false, remove);
                }
            });
            remove.setAttribute('aria-label', `Hapus ${menu.name}`);
            actions.append(remove);
        }

        body.append(name, meta, category, actions);
        card.append(media, body);
        return card;
    }

    function updateSummary() {
        const habis = menus.filter((menu) => !menu.is_available).length;
        const label = menus.length === 0 ? '0 menu' : `${menus.length} menu${habis ? `, ${habis} habis` : ''}`;
        if (count.textContent !== label) count.textContent = label;
        empty.classList.toggle('hidden', menus.length !== 0);
    }

    // Perbarui kartu di tempat: kartu yang isinya sama tidak disentuh.
    function reconcileMenus(incoming) {
        menus = incoming.map((menu) => normalizeMenu(menu));
        sortMenus();
        const existing = new Map([...grid.children].map((card) => [card.dataset.menuId, card]));
        const desired = menus.map((menu) => {
            const id = String(menu.id);
            const signature = menuSignature(menu);
            let card = existing.get(id);
            if (!card) {
                card = buildCard(menu);
            } else if (card.dataset.signature !== signature) {
                const fresh = buildCard(menu);
                card.replaceWith(fresh);
                card = fresh;
            }
            return card;
        });
        const ids = new Set(menus.map((menu) => String(menu.id)));
        existing.forEach((card, id) => { if (!ids.has(id)) card.remove(); });

        let cursor = grid.firstElementChild;
        for (const card of desired) {
            if (card === cursor) {
                cursor = cursor.nextElementSibling;
                continue;
            }
            grid.insertBefore(card, cursor);
        }
        updateSummary();
    }

    function upsertLocal(updated) {
        const index = menus.findIndex((menu) => menu.id === updated.id);
        if (index >= 0) menus[index] = updated;
        else menus.push(updated);
        reconcileMenus(menus);
    }

    async function loadMenus({ background = false } = {}) {
        if (background && (busy || modal?.open || document.hidden)) return;
        if (!background && !loadedOnce) {
            loading.classList.remove('hidden');
            empty.classList.add('hidden');
        }
        try {
            const result = await request(api);
            if (!Array.isArray(result.data)) throw new Error('Data menu tidak dapat dibaca. Coba muat ulang.');
            reconcileMenus(result.data);
            loadedOnce = true;
        } catch (error) {
            showNotice(error.message || 'Tidak dapat menghubungi server.', true);
            if (!loadedOnce) {
                count.textContent = 'Data belum tersedia';
                grid.replaceChildren();
            }
        } finally {
            if (!background) loading.classList.add('hidden');
        }
    }

    // Modal hanya ada untuk admin; kasir cukup memakai tombol Tandai habis/tersedia.
    if (openButton && modal && form && closeButton && cancel && imageInput) {
        openButton.addEventListener('click', () => { if (!busy) openModal(); });
        closeButton.addEventListener('click', () => modal.close());
        cancel.addEventListener('click', () => modal.close());
        modal.addEventListener('click', (event) => {
            // Klik di luar kartu formulir menutup modal, sama seperti tombol Batal.
            if (event.target === modal) modal.close();
        });
        modal.addEventListener('close', resetForm);

        imageInput.addEventListener('change', () => {
            const file = imageInput.files?.[0];
            if (!file) { clearPreview(); return; }
            releasePreview();
            previewUrl = URL.createObjectURL(file);
            setPreview(previewUrl);
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (busy) return;
            clearErrors();
            const body = new FormData(form);
            const editedId = editingId;
            // Method spoofing agar unggahan file tetap memakai jalur POST multipart.
            if (editedId !== null) body.set('_method', 'PUT');
            setBusy(true, save);
            try {
                const result = await request(editedId === null ? api : `${api}/${encodeURIComponent(editedId)}`, { method: 'POST', body });
                const existing = editedId === null ? null : menus.find((menu) => menu.id === editedId);
                const saved = normalizeMenu(result.data || {}, existing || {});
                modal.close();
                upsertLocal(saved);
                showNotice(result.message || 'Menu berhasil disimpan.');
            } catch (error) {
                let firstInvalid = null;
                fields.forEach((field) => {
                    if (error.errors?.[field]) {
                        document.getElementById(`error-${field}`).textContent = error.errors[field].join(' ');
                        form.elements[field]?.setAttribute('aria-invalid', 'true');
                        firstInvalid ||= form.elements[field];
                    }
                });
                showNotice(error.message || 'Tidak dapat menghubungi server.', true);
                firstInvalid?.focus();
            } finally {
                setBusy(false, save);
            }
        });
    }

    // Segarkan otomatis tiap 15 detik, kecuali saat sibuk, modal terbuka, atau tab tidak aktif.
    setInterval(() => {
        if (!busy && !modal?.open && !document.hidden) loadMenus({ background: true });
    }, 15000);
    loadMenus();
}

// Konfirmasi sebelum keluar, memakai dialog bergaya aplikasi.
const logoutForm = document.getElementById('logout-form');
if (logoutForm) {
    logoutForm.addEventListener('submit', async (event) => {
        if (logoutForm.dataset.confirmed) return;
        event.preventDefault();
        if (await confirmDialog({
            title: 'Keluar dari aplikasi?',
            message: 'Kamu harus masuk lagi untuk melanjutkan pekerjaan kasir.',
            confirmLabel: 'Ya, keluar',
        })) {
            logoutForm.dataset.confirmed = '1';
            logoutForm.submit();
        }
    });
}
