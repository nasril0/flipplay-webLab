const API_BASE_URL = document.querySelector('meta[name="api-base-url"]').content;
const TOKEN_KEY = 'flipplay_token';
const ROLE_KEY = 'flipplay_role';
const NAME_KEY = 'flipplay_user';

const $ = (selector) => document.querySelector(selector);
const visitedAtFormatter = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'medium',
});
let editingId = null;
let routeSequence = 0;

function getSession() {
    return {
        token: localStorage.getItem(TOKEN_KEY),
        role: localStorage.getItem(ROLE_KEY),
        name: localStorage.getItem(NAME_KEY),
    };
}

function setSession(token, user) {
    localStorage.setItem(TOKEN_KEY, token);
    localStorage.setItem(ROLE_KEY, user.role);
    localStorage.setItem(NAME_KEY, user.name);
}

function clearSession() {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(ROLE_KEY);
    localStorage.removeItem(NAME_KEY);
}

function showNotice(message, type = 'info') {
    const box = $('#notice');
    box.textContent = message;
    box.className = 'notice' + (type === 'error' ? ' error' : type === 'ok' ? ' ok' : '');
    box.hidden = false;
}

function setStatus(el, text) {
    el.textContent = text;
    el.hidden = !text;
}

function setBusy(button, busy, label) {
    if (!button.dataset.label) button.dataset.label = button.textContent;
    button.disabled = busy;
    button.textContent = busy ? label : button.dataset.label;
}

function clearFieldErrors(form) {
    form.querySelectorAll('[data-error-for]').forEach((el) => { el.textContent = ''; });
    form.parentElement.querySelectorAll('.form-error').forEach((el) => { el.textContent = ''; });
}

function showValidationErrors(form, errors, generalSelector) {
    let hasFieldErrors = false;
    form.querySelectorAll('[data-error-for]').forEach((el) => {
        const field = el.dataset.errorFor;
        const messages = errors[field];
        el.textContent = Array.isArray(messages) ? messages.join(', ') : (messages || '');
        if (el.textContent) hasFieldErrors = true;
    });
    if (generalSelector) {
        $(generalSelector).textContent = hasFieldErrors ? '' : (errors.message || '');
    }
}

function handleUnauthorized() {
    clearSession();
    renderNav();
    showNotice('Sesi berakhir atau token tidak valid. Silakan login kembali.', 'error');
    history.replaceState(null, '', '/#/login');
    applyRoute();
}

function renderNav() {
    const { token, role, name } = getSession();
    $('#nav-history').hidden = !token;
    $('#nav-creator').hidden = role !== 'creator';
    $('#user-info').hidden = !token;
    $('#user-info').textContent = token ? `${name} (${role})` : '';
    $('#nav-login').hidden = !!token;
    $('#nav-register').hidden = !!token;
    $('#btn-logout').hidden = !token;
}

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
}

function mediaCard(item, { withEditButton = false, linkToDetail = false } = {}) {
    const card = el('article', 'tile');
    if (item.thumbnail_url) {
        const img = el('img');
        img.src = item.thumbnail_url;
        img.alt = `Thumbnail ${item.title}`;
        card.appendChild(img);
    }
    const title = el('h3');
    if (linkToDetail) {
        const link = el('a', '', item.title);
        link.href = `#/media/${item.id}`;
        title.appendChild(link);
    } else {
        title.textContent = item.title;
    }
    card.appendChild(title);
    card.appendChild(el('p', '', `${item.type} · ${item.genre}`));
    card.appendChild(el('p', '', `Tahun ${item.year} · Rating ${item.rating}`));
    if (linkToDetail) {
        const detailLink = el('a', 'tile-detail-link', 'Lihat detail');
        detailLink.href = `#/media/${item.id}`;
        card.appendChild(detailLink);
    }
    if (withEditButton) {
        const actions = el('div', 'actions');
        const button = el('button', 'btn btn-sm', 'Ubah');
        button.type = 'button';
        button.addEventListener('click', () => startEdit(item));
        actions.appendChild(button);
        card.appendChild(actions);
    }
    return card;
}

async function apiFetch(path, { method = 'GET', body = null, auth = true, redirectOn401 = true } = {}) {
    const headers = { Accept: 'application/json' };
    const token = getSession().token;
    if (auth && token) headers.Authorization = `Bearer ${token}`;

    const options = { method, headers };
    if (body instanceof FormData) {
        options.body = body;
    } else if (body !== null) {
        headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    let response;
    try {
        response = await fetch(API_BASE_URL + path, options);
    } catch (error) {
        throw {
            status: 0,
            message: 'Tidak dapat terhubung ke server. Periksa koneksi atau konfigurasi CORS.',
            errors: {},
        };
    }

    let data = {};
    try { data = await response.json(); } catch (error) { data = {}; }

    if (!response.ok) {
        if (response.status === 401 && redirectOn401) handleUnauthorized();
        throw {
            status: response.status,
            message: data.message || `Permintaan gagal (${response.status}).`,
            errors: data.errors || {},
        };
    }
    return data;
}

function go(hash) {
    if (window.location.hash === hash) applyRoute();
    else window.location.hash = hash;
}

function redirectToLogin(message) {
    showNotice(message, 'error');
    history.replaceState(null, '', '/#/login');
    applyRoute();
}

function showView(id) {
    ['#view-auth', '#view-catalog', '#view-detail', '#view-history', '#view-creator'].forEach((selector) => {
        $(selector).hidden = selector !== id;
    });
}

function applyRoute() {
    renderNav();
    const sequence = ++routeSequence;
    const directCreator = window.location.pathname === '/creator' && !window.location.hash;
    const hash = window.location.hash || '#/';

    if (directCreator || hash === '#/creator') {
        const { token, role } = getSession();
        if (!token) {
            redirectToLogin('Silakan login terlebih dahulu untuk membuka Creator Studio.');
            return;
        }
        if (role !== 'creator') {
            redirectToLogin('Akses ditolak. Halaman Creator Studio hanya untuk role creator.');
            return;
        }
        showView('#view-creator');
        loadCreatorMedia();
        return;
    }

    if (hash === '#/login' || hash === '#/register') {
        showView('#view-auth');
        const isLogin = hash === '#/login';
        $('#card-login').hidden = !isLogin;
        $('#card-register').hidden = isLogin;
        clearFieldErrors($('#login-form'));
        clearFieldErrors($('#register-form'));
        return;
    }

    const detailMatch = hash.match(/^#\/media\/(\d+)$/);
    if (detailMatch) {
        showView('#view-detail');
        loadMediaDetail(Number(detailMatch[1]), sequence);
        return;
    }

    if (hash === '#/recently-viewed') {
        if (!getSession().token) {
            redirectToLogin('Silakan login terlebih dahulu untuk melihat riwayat kunjungan.');
            return;
        }
        showView('#view-history');
        loadHistory(sequence);
        return;
    }

    showView('#view-catalog');
    loadCatalog();
}

async function loadCatalog() {
    const status = $('#catalog-status');
    const error = $('#catalog-error');
    const grid = $('#catalog-grid');
    grid.replaceChildren();
    setStatus(error, '');
    setStatus(status, 'Memuat konten...');

    try {
        const data = await apiFetch('/media', { auth: false });
        const items = data.data || [];
        if (!items.length) grid.appendChild(el('p', 'muted', 'Belum ada konten.'));
        items.forEach((item) => grid.appendChild(mediaCard(item, { linkToDetail: true })));
    } catch (err) {
        if (err.status !== 401) setStatus(error, err.message);
    } finally {
        setStatus(status, '');
    }
}

function formatVisitedAt(value) {
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? value : visitedAtFormatter.format(date);
}

function addDetailMeta(list, label, value) {
    if (value === null || value === undefined || value === '') return;
    const item = el('div', 'detail-meta-item');
    item.appendChild(el('dt', '', label));
    item.appendChild(el('dd', '', String(value)));
    list.appendChild(item);
}

function renderMediaDetail(item) {
    const container = $('#detail-content');
    container.replaceChildren();

    if (item.thumbnail_url) {
        const img = el('img', 'detail-thumbnail');
        img.src = item.thumbnail_url;
        img.alt = `Thumbnail ${item.title}`;
        container.appendChild(img);
    }

    container.appendChild(el('h1', '', item.title));
    container.appendChild(el('p', 'detail-summary', `${item.type} · ${item.genre} · ${item.year}`));
    container.appendChild(el('p', 'detail-rating', `Rating ${item.rating}`));

    const meta = el('dl', 'detail-meta-list');
    [
        ['Episode', item.episodes],
        ['Studio', item.studio],
        ['Chapter', item.chapters],
        ['Volume', item.volumes],
        ['Penulis', item.author],
        ['Network', item.network],
        ['Negara', item.country],
        ['Status', item.status],
    ].forEach(([label, value]) => addDetailMeta(meta, label, value));
    if (meta.children.length) container.appendChild(meta);
}

async function recordMediaView(mediaId) {
    if (!getSession().token) return;
    try {
        await apiFetch(`/recently-viewed/${mediaId}`, {
            method: 'POST',
            redirectOn401: false,
        });
    } catch (err) {
        // Pencatatan berjalan di latar belakang agar tidak mengganggu halaman detail.
    }
}

async function loadMediaDetail(mediaId, sequence) {
    const status = $('#detail-status');
    const error = $('#detail-error');
    const content = $('#detail-content');
    content.replaceChildren();
    content.hidden = true;
    setStatus(error, '');
    setStatus(status, 'Memuat detail media...');

    try {
        const data = await apiFetch(`/media/${mediaId}`, { auth: false });
        if (sequence !== routeSequence) return;
        renderMediaDetail(data.data);
        content.hidden = false;
        setStatus(status, '');
        recordMediaView(mediaId);
    } catch (err) {
        if (sequence !== routeSequence) return;
        setStatus(status, '');
        setStatus(error, err.status === 404 ? 'Media tidak ditemukan.' : err.message);
    }
}

function renderHistoryEmptyState(list) {
    if (!list.querySelector('.history-card')) {
        list.replaceChildren(el('p', 'muted', 'Belum ada riwayat kunjungan.'));
    }
}

function historyCard(entry) {
    const item = entry.media;
    const card = el('article', 'tile history-card');
    if (item.thumbnail_url) {
        const img = el('img');
        img.src = item.thumbnail_url;
        img.alt = `Thumbnail ${item.title}`;
        card.appendChild(img);
    }

    const title = el('h3');
    const link = el('a', '', item.title);
    link.href = `#/media/${item.id}`;
    title.appendChild(link);
    card.appendChild(title);
    card.appendChild(el('p', '', `${item.type} · ${item.genre}`));
    card.appendChild(el('p', '', `Tahun ${item.year} · Rating ${item.rating}`));
    card.appendChild(el('p', 'history-time', `Terakhir dikunjungi: ${formatVisitedAt(entry.visited_at)}`));

    const actions = el('div', 'actions');
    const remove = el('button', 'btn btn-sm btn-danger', 'Hapus');
    remove.type = 'button';
    remove.addEventListener('click', () => deleteHistoryItem(item.id, card, remove));
    actions.appendChild(remove);
    card.appendChild(actions);

    return card;
}

async function loadHistory(sequence) {
    const status = $('#history-status');
    const error = $('#history-error');
    const list = $('#history-list');
    list.replaceChildren();
    setStatus(error, '');
    setStatus(status, 'Memuat riwayat...');

    try {
        const data = await apiFetch('/recently-viewed');
        if (sequence !== routeSequence) return;
        const entries = data.data || [];
        if (!entries.length) list.appendChild(el('p', 'muted', 'Belum ada riwayat kunjungan.'));
        entries.forEach((entry) => list.appendChild(historyCard(entry)));
        setStatus(status, '');
    } catch (err) {
        if (sequence !== routeSequence) return;
        setStatus(status, '');
        if (err.status !== 401) setStatus(error, err.message);
    }
}

async function deleteHistoryItem(mediaId, card, button) {
    const list = $('#history-list');
    const error = $('#history-error');
    setStatus(error, '');
    setBusy(button, true, 'Menghapus...');

    try {
        await apiFetch(`/recently-viewed/${mediaId}`, { method: 'DELETE' });
        card.remove();
        renderHistoryEmptyState(list);
        showNotice('Media dihapus dari riwayat kunjungan.', 'ok');
    } catch (err) {
        if (err.status === 401) return;
        if (err.status === 404) {
            card.remove();
            renderHistoryEmptyState(list);
            showNotice('Media sudah tidak ada di riwayat kunjungan.', 'ok');
            return;
        }
        setStatus(error, err.message);
        setBusy(button, false);
    }
}

async function submitLogin(event) {
    event.preventDefault();
    const form = $('#login-form');
    const submit = $('#login-submit');
    clearFieldErrors(form);

    const payload = {
        email: form.elements.email.value.trim(),
        password: form.elements.password.value,
    };
    setBusy(submit, true, 'Memproses...');
    try {
        const data = await apiFetch('/auth/login', {
            method: 'POST',
            body: payload,
            auth: false,
            redirectOn401: false,
        });
        setSession(data.access_token, data.user);
        showNotice('Login berhasil.', 'ok');
        form.reset();
        go('#/');
    } catch (err) {
        if (Object.keys(err.errors).length) showValidationErrors(form, err.errors, '#login-error');
        else setStatus($('#login-error'), err.message);
    } finally {
        setBusy(submit, false);
    }
}

async function submitRegister(event) {
    event.preventDefault();
    const form = $('#register-form');
    const submit = $('#register-submit');
    clearFieldErrors(form);

    const payload = {
        name: form.elements.name.value.trim(),
        email: form.elements.email.value.trim(),
        password: form.elements.password.value,
    };
    setBusy(submit, true, 'Mendaftar...');
    try {
        await apiFetch('/auth/register', { method: 'POST', body: payload, auth: false });
        form.reset();
        showNotice('Registrasi berhasil. Silakan login.', 'ok');
        go('#/login');
    } catch (err) {
        if (Object.keys(err.errors).length) showValidationErrors(form, err.errors, '#register-error');
        else setStatus($('#register-error'), err.message);
    } finally {
        setBusy(submit, false);
    }
}

async function logout() {
    try {
        await apiFetch('/auth/logout', { method: 'POST', redirectOn401: false });
    } catch (err) {
    } finally {
        clearSession();
        renderNav();
        showNotice('Anda telah logout.', 'ok');
        history.replaceState(null, '', '/#/login');
        applyRoute();
    }
}

function resetCreatorForm() {
    editingId = null;
    $('#creator-form').reset();
    $('#creator-form-title').textContent = 'Tambah Konten';
    $('#creator-submit').dataset.label = 'Simpan Konten';
    $('#creator-submit').textContent = 'Simpan Konten';
    $('#creator-cancel').hidden = true;
    clearFieldErrors($('#creator-form'));
}

function startEdit(item) {
    editingId = item.id;
    const form = $('#creator-form');
    form.elements.title.value = item.title ?? '';
    form.elements.type.value = item.type ?? '';
    form.elements.genre.value = item.genre ?? '';
    form.elements.year.value = item.year ?? '';
    form.elements.rating.value = item.rating ?? '';
    form.elements.thumbnail.value = '';
    $('#creator-form-title').textContent = 'Ubah Konten';
    $('#creator-submit').dataset.label = 'Simpan Perubahan';
    $('#creator-submit').textContent = 'Simpan Perubahan';
    $('#creator-cancel').hidden = false;
    clearFieldErrors(form);
    setStatus($('#creator-error'), '');
    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

async function loadCreatorMedia() {
    const status = $('#creator-status');
    const error = $('#creator-error');
    const list = $('#creator-list');
    list.replaceChildren();
    setStatus(error, '');
    setStatus(status, 'Memuat konten...');

    try {
        const data = await apiFetch('/creator/media');
        const items = data.data || [];
        if (!items.length) list.appendChild(el('p', 'muted', 'Belum ada konten.'));
        items.forEach((item) => list.appendChild(mediaCard(item, { withEditButton: true })));
    } catch (err) {
        if (err.status === 403) setStatus(error, 'Akses ditolak (403). Role Anda tidak berhak mengakses Creator Studio.');
        else if (err.status !== 401) setStatus(error, err.message);
    } finally {
        setStatus(status, '');
    }
}

async function submitCreatorForm(event) {
    event.preventDefault();
    const form = $('#creator-form');
    const submit = $('#creator-submit');
    const cancel = $('#creator-cancel');
    clearFieldErrors(form);
    setStatus($('#creator-error'), '');

    const formData = new FormData(form);
    const file = formData.get('thumbnail');
    if (!file || !file.name) formData.delete('thumbnail');

    const path = editingId ? `/creator/media/${editingId}` : '/creator/media';
    const method = editingId ? 'PUT' : 'POST';

    setBusy(submit, true, 'Menyimpan...');
    cancel.disabled = true;
    try {
        await apiFetch(path, { method, body: formData });
        const message = editingId ? 'Perubahan konten tersimpan.' : 'Konten berhasil ditambahkan.';
        resetCreatorForm();
        showNotice(message, 'ok');
        await Promise.all([loadCreatorMedia(), loadCatalog()]);
    } catch (err) {
        if (err.status === 401) {
        } else if (err.status === 403) {
            setStatus($('#creator-error'), 'Akses ditolak (403). Role Anda tidak berhak mengakses Creator Studio.');
        } else if (Object.keys(err.errors).length) {
            showValidationErrors(form, err.errors, '#creator-error');
        } else {
            setStatus($('#creator-error'), err.message);
        }
    } finally {
        setBusy(submit, false);
        cancel.disabled = false;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    $('#login-form').addEventListener('submit', submitLogin);
    $('#register-form').addEventListener('submit', submitRegister);
    $('#creator-form').addEventListener('submit', submitCreatorForm);
    $('#creator-cancel').addEventListener('click', resetCreatorForm);
    $('#btn-logout').addEventListener('click', logout);
    window.addEventListener('hashchange', applyRoute);
    applyRoute();
});
