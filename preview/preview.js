'use strict';

const storageKey = 'crud-inventaris-barang-v1';
const sample = JSON.parse(document.querySelector('#preview-items').textContent);
const params = new URLSearchParams(location.search);
const view = params.get('view');
const id = Number(params.get('id'));
const perPage = 5;
const number = new Intl.NumberFormat('id-ID');
const list = document.querySelector('tbody');
const rowTemplate = list.querySelector('.item-row').cloneNode(true);
const footer = document.querySelector('.panel-footer');
const pagination = footer.querySelector('.pagination') ?? document.createElement('nav');
pagination.className = 'pagination';
pagination.setAttribute('aria-label', 'Halaman daftar barang');

function load() {
    try {
        const stored = JSON.parse(localStorage.getItem(storageKey));
        if (Array.isArray(stored?.items) && Number.isSafeInteger(stored.lastId)) return stored;
    } catch {
        // Keep the demo readable when browser storage is blocked.
    }
    return {items: sample, lastId: Math.max(...sample.map(item => item.id))};
}

const state = load();
const pages = Math.max(1, Math.ceil(state.items.length / perPage));
const requested = Number(params.get('page'));
const page = Number.isInteger(requested) ? Math.min(Math.max(1, requested), pages) : 1;
const offset = (page - 1) * perPage;

function link(pageNumber, options = {}) {
    return '?' + new URLSearchParams({page: pageNumber, ...options}).toString();
}

function message(text, type, container) {
    let element = container.querySelector(':scope > .message');
    if (!element) {
        element = document.createElement('p');
        container.prepend(element);
    }
    element.className = 'message ' + type;
    element.setAttribute('role', type === 'error' ? 'alert' : 'status');
    element.textContent = text;
}

function renderList() {
    list.replaceChildren();
    const damaged = state.items.filter(item => item.condition === 'Rusak').length;
    const stats = document.querySelectorAll('.stats dd');
    [state.items.length, state.items.length - damaged, damaged].forEach((value, i) => {
        stats[i].textContent = number.format(value);
    });

    for (const item of state.items.slice(offset, offset + perPage)) {
        const row = rowTemplate.cloneNode(true);
        row.querySelector('.row-id').lastChild.textContent = number.format(item.id);
        row.querySelector('.row-name').textContent = item.name;
        row.querySelector('.row-count').lastChild.textContent = number.format(item.quantity);
        row.querySelector('.code').textContent = item.code;
        const condition = row.querySelector('.condition');
        condition.className = 'condition ' + (item.condition === 'Baik' ? 'good' : 'bad');
        condition.textContent = item.condition;
        for (const [action, label, mode] of [['edit', 'Ubah', 'ubah'], ['delete', 'Hapus', 'hapus']]) {
            const control = row.querySelector('.action-' + action);
            control.href = link(page, {view: mode, id: item.id});
            control.setAttribute('aria-label', label + ' ' + item.name);
        }
        list.append(row);
    }

    const total = state.items.length;
    if (total === 0) {
        const empty = list.insertRow().insertCell();
        empty.className = 'empty';
        empty.colSpan = 6;
        empty.textContent = 'Belum ada barang. Tambahkan barang pertama.';
    }
    document.querySelector('.panel-top .primary').href = link(page, {view: 'tambah'});
    footer.querySelector('p').textContent = total > 0 ? (offset + 1) + '–' + Math.min(offset + perPage, total) + ' dari ' + total + ' barang' : '0 barang';
    pagination.replaceChildren();
    for (let index = 1; index <= pages && pages > 1; index++) {
        const anchor = document.createElement('a');
        anchor.href = link(index);
        anchor.textContent = index;
        anchor.setAttribute('aria-label', 'Halaman ' + index);
        if (index === page) anchor.setAttribute('aria-current', 'page');
        pagination.append(anchor);
    }
    if (pages > 1) footer.append(pagination);
    else pagination.remove();
}

function readItem(form) {
    const values = new FormData(form);
    const code = String(values.get('code')).trim().toUpperCase();
    const name = String(values.get('name')).trim();
    const quantity = String(values.get('quantity')).trim();
    const condition = values.get('condition');
    if (!/^[A-Z0-9-]{2,20}$/.test(code) || !name || name.startsWith('=') || [...name].length > 100
        || !/^\d{1,7}$/.test(quantity) || !['Baik', 'Rusak'].includes(condition)) {
        throw new Error('Periksa kode, nama, jumlah, dan kondisi barang.');
    }
    if (state.items.some(item => item.code === code && (view === 'tambah' || item.id !== id))) {
        throw new Error('Kode barang sudah digunakan.');
    }
    return {id: view === 'tambah' ? state.lastId + 1 : id, code, name, quantity: Number(quantity), condition};
}

function openDialog() {
    if (!['tambah', 'ubah', 'hapus'].includes(view)) return;
    const selected = state.items.find(item => item.id === id);
    if (view !== 'tambah' && !selected) {
        message('Barang sudah tidak tersedia.', 'error', document.querySelector('.ledger'));
        return;
    }

    const overlay = document.querySelector('#preview-' + view).content.firstElementChild.cloneNode(true);
    const dialog = overlay.querySelector('.dialog');
    const form = overlay.querySelector('form');
    const close = overlay.querySelector('.close');
    const cancel = overlay.querySelector('.secondary');
    close.href = cancel.href = link(page);
    document.title = overlay.querySelector('#dialog-title').textContent + ' | Inventaris Barang';

    if (view === 'ubah') {
        overlay.querySelector('.item-id span').textContent = selected.id;
        for (const key of ['code', 'name', 'quantity', 'condition']) form.elements.namedItem(key).value = selected[key];
    } else if (view === 'hapus') {
        overlay.querySelector('.delete-copy strong').textContent = selected.name;
        overlay.querySelector('.delete-code').textContent = selected.code;
    }

    document.querySelector('.inventory-page').inert = true;
    document.body.append(overlay);
    (view === 'hapus' ? cancel : form.elements.namedItem('code')).focus();
    dialog.addEventListener('keydown', event => {
        if (event.key === 'Escape') close.click();
        if (event.key !== 'Tab') return;
        const controls = dialog.querySelectorAll('a[href], input:not([type="hidden"]), select, button');
        const first = controls[0];
        const last = controls[controls.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
    for (const button of [close, cancel]) {
        button.addEventListener('click', async event => {
            if (event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
            event.preventDefault();
            if (overlay.classList.contains('is-closing')) return;
            overlay.classList.add('is-closing');
            await Promise.allSettled((overlay.getAnimations?.() ?? []).map(animation => animation.finished));
            location.assign(close.href);
        });
    }
    form.addEventListener('submit', event => {
        event.preventDefault();
        let item;
        if (view !== 'hapus') {
            try {
                item = readItem(form);
            } catch (error) {
                message(error.message, 'error', form);
                return;
            }
        }

        const items = view === 'tambah' ? [...state.items, item]
            : view === 'ubah' ? state.items.map(old => old.id === id ? item : old)
            : state.items.filter(old => old.id !== id);
        const lastId = view === 'tambah' ? item.id : state.lastId;
        try {
            localStorage.setItem(storageKey, JSON.stringify({items, lastId}));
        } catch {
            message('Penyimpanan browser tidak tersedia. Perubahan belum disimpan.', 'error', form);
            return;
        }
        const lastPage = Math.max(1, Math.ceil(items.length / perPage));
        location.assign(link(view === 'tambah' ? lastPage : Math.min(page, lastPage), {status: view}));
    });
}

renderList();
const notices = new Map([['tambah', 'Barang berhasil ditambahkan.'], ['ubah', 'Perubahan barang berhasil disimpan.'], ['hapus', 'Barang berhasil dihapus.']]);
if (notices.has(params.get('status'))) {
    message(notices.get(params.get('status')), 'success', document.querySelector('.ledger'));
    const current = new URL(location.href);
    current.searchParams.delete('status');
    history.replaceState(null, '', current);
}
openDialog();
