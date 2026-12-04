/** US-04: Validasi form menu sebelum handler API yang sudah ada berjalan. */
export function initMenuValidation(root = document) {
    const form = root.getElementById('menu-form');
    if (!form || form.dataset.us04Validation === 'ready') return;
    form.dataset.us04Validation = 'ready';
    const names = ['name', 'category_id', 'price'];

    function errorFor(name, message) {
        const input = form.elements[name];
        const target = root.getElementById(`error-${name}`);
        if (target) target.textContent = message;
        if (message) input.setAttribute('aria-invalid', 'true');
        else input.removeAttribute('aria-invalid');
    }

    function validate() {
        const name = form.elements.name.value.trim();
        const category = form.elements.category_id.value;
        const price = form.elements.price.value.trim();
        // Sama dengan aturan backend: positif, maksimal 2 desimal dan 9.999.999.999,99.
        const validPrice = /^(?:\d+)(?:\.\d{1,2})?$/.test(price)
            && Number(price) > 0 && Number(price) <= 9999999999.99;
        const errors = {
            name: !name ? 'Nama menu wajib diisi.' : name.length > 100 ? 'Nama menu maksimal 100 karakter.' : '',
            category_id: !category ? 'Pilih kategori terlebih dahulu.' : '',
            price: !validPrice ? 'Masukkan harga lebih dari 0, maksimal 2 angka desimal.' : '',
        };
        names.forEach((key) => errorFor(key, errors[key]));
        const first = names.find((key) => errors[key]);
        if (first) form.elements[first].focus();
        return !first;
    }

    form.addEventListener('submit', (event) => {
        if (!validate()) {
            // Hentikan handler fetch aplikasi. Data belum dikirim ke server.
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    names.forEach((name) => {
        form.elements[name].addEventListener('input', () => errorFor(name, ''));
        form.elements[name].addEventListener('change', () => errorFor(name, ''));
    });
}

if (typeof document !== 'undefined') initMenuValidation();
