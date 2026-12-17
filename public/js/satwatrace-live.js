/**
 * SatwaTrace Live: shared Supabase client, sign-in modal, toasts and helpers
 * for the live sighting board (/supabase) and the animal detail page.
 */
import { createClient } from 'https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2/+esm';

const config = window.SATWA_SUPABASE ?? {};

export const supabase = createClient(config.url, config.key, {
    realtime: { params: { eventsPerSecond: 10 } },
});

let currentSession = null;
const sessionListeners = [];

export function currentUser() {
    return currentSession?.user ?? null;
}

export function onSessionChange(listener) {
    sessionListeners.push(listener);
    listener(currentSession);
}

/* ---------- Helpers ---------- */

export function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

export function timeAgo(value) {
    if (!value) return '';
    const seconds = Math.round((Date.now() - new Date(value).getTime()) / 1000);
    if (seconds < 45) return 'baru saja';
    const minutes = Math.round(seconds / 60);
    if (minutes < 60) return `${minutes} menit lalu`;
    const hours = Math.round(minutes / 60);
    if (hours < 24) return `${hours} jam lalu`;
    const days = Math.round(hours / 24);
    if (days < 7) return `${days} hari lalu`;
    return new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}

export function formatReward(value) {
    if (!value) return 'Tanpa imbalan';
    const digits = String(value).replace(/\D/g, '');
    if (digits && Number(digits) > 0) return 'Rp ' + Number(digits).toLocaleString('id-ID');
    return value;
}

export function statusBadge(status) {
    return status === 'found'
        ? '<span class="status-badge is-found">Sudah ditemukan</span>'
        : '<span class="status-badge is-lost">Masih dicari</span>';
}

/** Keep relative times ("5 menit lalu") fresh without reloading. */
export function refreshRelativeTimes() {
    document.querySelectorAll('[data-time]').forEach((el) => {
        el.textContent = timeAgo(el.dataset.time);
    });
}
setInterval(refreshRelativeTimes, 30000);

/** Call the Laravel API, sending the signed-in user's token so Supabase RLS knows who it is. */
export async function api(path, { method = 'GET', body } = {}) {
    const headers = { Accept: 'application/json' };
    if (body !== undefined) headers['Content-Type'] = 'application/json';
    if (currentSession?.access_token) headers.Authorization = `Bearer ${currentSession.access_token}`;

    const response = await fetch(path, {
        method,
        headers,
        body: body !== undefined ? JSON.stringify(body) : undefined,
    });

    const data = response.status === 204 ? null : await response.json().catch(() => null);
    if (!response.ok) {
        const firstError = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
        throw new Error(data?.error || firstError || data?.message || 'Terjadi kesalahan, coba lagi.');
    }

    return data;
}

/* ---------- Toasts ---------- */

export function toast(html, tone = 'info', duration = 6000) {
    const stack = document.getElementById('toast-stack');
    if (!stack) return;

    const item = document.createElement('div');
    item.className = `toast ${tone === 'good' ? 'is-good' : tone === 'alert' ? 'is-alert' : ''}`;
    item.setAttribute('role', 'status');
    item.innerHTML = `<div class="flex-1">${html}</div>
        <button type="button" class="text-satwa-muted hover:text-satwa-forest" aria-label="Tutup">&times;</button>`;
    item.querySelector('button').addEventListener('click', () => item.remove());
    stack.prepend(item);
    setTimeout(() => item.remove(), duration);
}

/* ---------- Live indicator ---------- */

export function bindLiveIndicator(status) {
    const pill = document.getElementById('live-pill');
    const label = document.getElementById('live-label');
    if (!pill || !label) return;

    const isLive = status === 'SUBSCRIBED';
    pill.classList.toggle('is-live', isLive);
    label.textContent = isLive ? 'Live' : status === 'CLOSED' ? 'Terputus' : 'Menyambung…';
}


/* ---------- Account dialog: sign in, sign up, recovery, new password ---------- */

const RESEND_COOLDOWN_SECONDS = 60;
const dialog = () => document.getElementById('auth-dialog');

let sentContext = { email: '', type: 'signup' };
let resendTimer = null;

function redirectUrl() {
    return window.location.origin + window.location.pathname;
}

function displayName(user) {
    const metadata = user?.user_metadata ?? {};
    return metadata.full_name || metadata.name || user?.email?.split('@')[0] || '';
}

function initials(name) {
    return name.split(/[\s._-]+/).filter(Boolean).slice(0, 2).map((part) => part[0].toUpperCase()).join('') || '?';
}

function viewPanel(view) {
    return dialog()?.querySelector(`[data-view-panel="${view}"]`);
}

function setAlert(html, tone = 'error') {
    const alert = document.getElementById('auth-alert');
    if (!alert) return;
    alert.hidden = !html;
    alert.dataset.tone = tone;
    alert.innerHTML = html || '';
}

function clearErrors(form) {
    form?.querySelectorAll('[data-error-for]').forEach((el) => { el.textContent = ''; });
    form?.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
}

function fieldError(form, name, message) {
    const input = form.elements[name];
    const slot = form.querySelector(`[data-error-for="${name}"]`);
    if (slot) slot.textContent = message;
    if (input) {
        input.setAttribute('aria-invalid', 'true');
        input.focus();
    }
    return false;
}

function setBusy(form, busy) {
    const button = form.querySelector('.auth-submit');
    if (!button) return;
    button.disabled = busy;
    button.classList.toggle('is-busy', busy);
}

/** Switch the dialog to one of: signin, signup, forgot, sent, reset. */
export function showAuthView(view, { email, keepAlert = false } = {}) {
    const el = dialog();
    if (!el) return;

    const previous = el.dataset.view;
    const carriedEmail = email ?? viewPanel(previous)?.querySelector('input[type=email]')?.value.trim();

    el.dataset.view = view;
    el.querySelectorAll('[data-view-panel]').forEach((panel) => { panel.hidden = panel.dataset.viewPanel !== view; });
    el.querySelectorAll('[data-visual]').forEach((node) => {
        node.hidden = !node.dataset.visual.split(' ').includes(view);
    });
    el.querySelectorAll('[role=tab]').forEach((tab) => {
        const selected = tab.dataset.authView === view;
        tab.setAttribute('aria-selected', String(selected));
        tab.tabIndex = selected ? 0 : -1;
    });
    el.querySelector('.auth-tabs').hidden = !['signin', 'signup'].includes(view);

    if (!keepAlert) setAlert('');
    const panel = viewPanel(view);
    clearErrors(panel);
    const heading = panel?.querySelector('.auth-heading');
    if (heading) el.setAttribute('aria-label', heading.textContent.trim());

    const emailInput = panel?.querySelector('input[type=email]');
    if (emailInput && carriedEmail && !emailInput.value) emailInput.value = carriedEmail;

    requestAnimationFrame(() => {
        const target = panel?.querySelector('input:not([type=hidden])');
        (target && !target.value ? target : panel?.querySelector('input[type=password]') || panel?.querySelector('button'))?.focus();
    });
}

export function openAuthDialog(view = 'signin', reason = '') {
    const el = dialog();
    if (!el) return;
    const note = document.getElementById('auth-reason');
    note.textContent = reason;
    note.hidden = !reason;
    if (!el.open) el.showModal();
    showAuthView(view);
}

/** Kept for existing callers: opens the dialog on "Masuk". */
export function openAuthModal(reason = '') {
    openAuthDialog('signin', reason);
}

export function closeAuthModal() {
    const el = dialog();
    if (el?.open) el.close();
}

function passwordLevel(value) {
    if (!value) return 0;
    let score = 0;
    if (value.length >= 8) score++;
    if (/[a-z]/i.test(value) && /\d/.test(value)) score++;
    if (value.length >= 12 || /[^a-z0-9]/i.test(value)) score++;
    return Math.max(score, 1);
}

const STRENGTH_HINTS = [
    'Minimal 8 karakter, campur huruf dan angka.',
    'Masih lemah. Tambah panjang atau campur huruf dan angka.',
    'Cukup. Tambah simbol atau panjangkan agar lebih kuat.',
    'Sandi kuat.',
];

function bindStrength(input, meter) {
    if (!input || !meter) return;
    input.addEventListener('input', () => {
        const level = input.value ? passwordLevel(input.value) : 0;
        meter.dataset.level = level;
        meter.querySelector('p').textContent = STRENGTH_HINTS[level];
    });
}

function validPassword(form, name) {
    const value = form.elements[name].value;
    if (value.length < 8) return fieldError(form, name, 'Sandi minimal 8 karakter.');
    if (!(/[a-z]/i.test(value) && /\d/.test(value))) return fieldError(form, name, 'Gunakan campuran huruf dan angka.');
    return true;
}

function validEmail(form) {
    const input = form.elements.email;
    if (!input.value.trim()) return fieldError(form, 'email', 'Isi alamat email.');
    if (!input.checkValidity()) return fieldError(form, 'email', 'Format email belum benar, contoh: nama@email.com.');
    return true;
}

function rateLimited(error) {
    return error?.status === 429 || /rate limit|security purposes/i.test(error?.message ?? '');
}

function startResendCooldown() {
    const button = document.getElementById('auth-resend');
    const label = button.querySelector('span');
    let remaining = RESEND_COOLDOWN_SECONDS;
    clearInterval(resendTimer);
    button.disabled = true;
    const tick = () => {
        label.textContent = remaining > 0 ? `Kirim ulang dalam ${remaining} detik` : 'Kirim ulang email';
        if (remaining-- <= 0) {
            clearInterval(resendTimer);
            button.disabled = false;
        }
    };
    tick();
    resendTimer = setInterval(tick, 1000);
}

function showSent(email, type) {
    sentContext = { email, type };
    const copy = type === 'recovery'
        ? 'Jika <strong></strong> terdaftar, tautan untuk membuat sandi baru sudah kami kirim ke sana.'
        : 'Kami mengirim tautan konfirmasi ke <strong></strong>. Klik tautan itu dan kamu langsung masuk di halaman ini.';
    const text = document.getElementById('auth-sent-text');
    text.innerHTML = copy;
    text.querySelector('strong').textContent = email;
    showAuthView('sent');
    startResendCooldown();
}

function renderAccount(session) {
    const signedOut = document.getElementById('account-signed-out');
    const signedIn = document.getElementById('account-signed-in');
    if (!signedOut || !signedIn) return;

    signedOut.classList.toggle('hidden', Boolean(session));
    signedIn.classList.toggle('hidden', !session);
    if (!session) signedIn.open = false;

    const name = displayName(session?.user);
    document.getElementById('account-name').textContent = name;
    document.getElementById('account-email').textContent = session?.user.email || '';
    const initialsEl = document.getElementById('account-initials');
    if (initialsEl) initialsEl.textContent = initials(name);
    const shortName = document.getElementById('account-short-name');
    if (shortName) shortName.textContent = name.split(' ')[0];
}

function setSession(session) {
    currentSession = session;
    renderAccount(session);
    sessionListeners.forEach((listener) => listener(session));
}

function bindDialog() {
    const el = dialog();
    if (!el) return;

    // Open from any trigger on the page (navbar, report form, dialog links).
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-auth-view]');
        if (!trigger) return;
        event.preventDefault();
        if (el.contains(trigger)) {
            showAuthView(trigger.dataset.authView);
        } else {
            openAuthDialog(trigger.dataset.authView);
        }
    });

    el.querySelectorAll('[data-auth-close]').forEach((button) => button.addEventListener('click', closeAuthModal));
    el.addEventListener('click', (event) => {
        if (event.target === el) closeAuthModal();
    });
    el.addEventListener('close', () => {
        el.querySelectorAll('input[type=password]').forEach((input) => { input.value = ''; });
        el.querySelectorAll('.auth-strength').forEach((meter) => {
            meter.dataset.level = 0;
            meter.querySelector('p').textContent = STRENGTH_HINTS[0];
        });
    });

    // Arrow keys move between the Masuk / Daftar tabs.
    el.querySelector('.auth-tabs').addEventListener('keydown', (event) => {
        if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        const next = el.dataset.view === 'signin' ? 'signup' : 'signin';
        showAuthView(next);
        el.querySelector(`[role=tab][data-auth-view="${next}"]`).focus();
    });

    el.querySelectorAll('[data-reveal]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = button.previousElementSibling;
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.textContent = reveal ? 'Sembunyikan' : 'Tampilkan';
            button.setAttribute('aria-pressed', String(reveal));
            button.setAttribute('aria-label', reveal ? 'Sembunyikan sandi' : 'Tampilkan sandi');
            input.focus();
        });
    });

    bindStrength(document.getElementById('signup-password'), document.getElementById('signup-strength'));
    bindStrength(document.getElementById('reset-password'), document.getElementById('reset-strength'));

    // --- Masuk ---
    document.getElementById('auth-view-signin').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        clearErrors(form);
        setAlert('');
        if (!validEmail(form)) return;
        if (!form.elements.password.value) return fieldError(form, 'password', 'Isi sandimu.');

        setBusy(form, true);
        const email = form.elements.email.value.trim();
        const { error } = await supabase.auth.signInWithPassword({ email, password: form.elements.password.value });
        setBusy(form, false);

        if (!error) {
            closeAuthModal();
            toast('Kamu sudah masuk. Sekarang kamu bisa membuat laporan.', 'good', 4000);
            return;
        }

        if (error.code === 'email_not_confirmed' || /not confirmed/i.test(error.message)) {
            setAlert('Email ini belum dikonfirmasi. <button type="button" class="auth-link" data-resend-confirm>Kirim ulang tautan konfirmasi</button>');
            el.querySelector('[data-resend-confirm]').addEventListener('click', async () => {
                const { error: resendError } = await supabase.auth.resend({ type: 'signup', email, options: { emailRedirectTo: redirectUrl() } });
                if (resendError) {
                    setAlert(rateLimited(resendError) ? 'Terlalu banyak permintaan. Coba lagi dalam beberapa menit.' : 'Tautan belum terkirim. Coba lagi nanti.');
                    return;
                }
                showSent(email, 'signup');
            });
        } else if (rateLimited(error)) {
            setAlert('Terlalu banyak percobaan masuk. Tunggu beberapa menit, lalu coba lagi.');
        } else {
            setAlert('Email atau sandi salah. Periksa lagi, atau pilih <button type="button" class="auth-link" data-auth-view="forgot">Lupa sandi</button>.');
            form.elements.password.select();
        }
    });

    // --- Daftar ---
    document.getElementById('auth-view-signup').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        clearErrors(form);
        setAlert('');
        const fullName = form.elements.full_name.value.trim();
        if (fullName.length < 2) return fieldError(form, 'full_name', 'Isi nama lengkapmu.');
        if (!validEmail(form)) return;
        if (!validPassword(form, 'password')) return;

        setBusy(form, true);
        const email = form.elements.email.value.trim();
        const { data, error } = await supabase.auth.signUp({
            email,
            password: form.elements.password.value,
            options: { emailRedirectTo: redirectUrl(), data: { full_name: fullName } },
        });
        setBusy(form, false);

        // Supabase hides existing accounts behind a user without identities.
        const alreadyRegistered = ['user_already_exists', 'email_exists'].includes(error?.code)
            || (data?.user && Array.isArray(data.user.identities) && data.user.identities.length === 0);

        if (alreadyRegistered) {
            showAuthView('signin', { email, keepAlert: true });
            setAlert('Email ini sudah terdaftar. Masuk dengan sandimu, atau pilih <button type="button" class="auth-link" data-auth-view="forgot">Lupa sandi</button>.', 'info');
            return;
        }
        if (error?.code === 'weak_password') {
            fieldError(form, 'password', 'Sandi terlalu lemah. Gunakan sandi yang lebih panjang dan unik.');
            return;
        }
        if (error) {
            setAlert(rateLimited(error) ? 'Terlalu banyak pendaftaran dari jaringan ini. Coba lagi dalam beberapa menit.' : 'Pendaftaran belum berhasil. Coba lagi sebentar lagi.');
            return;
        }

        form.reset();
        if (data.session) {
            closeAuthModal();
            toast(`Selamat datang, ${escapeHtml(fullName.split(' ')[0])}! Akunmu sudah aktif.`, 'good', 5000);
            return;
        }
        showSent(email, 'signup');
    });

    // --- Lupa sandi ---
    document.getElementById('auth-view-forgot').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        clearErrors(form);
        setAlert('');
        if (!validEmail(form)) return;

        setBusy(form, true);
        const email = form.elements.email.value.trim();
        const { error } = await supabase.auth.resetPasswordForEmail(email, { redirectTo: redirectUrl() });
        setBusy(form, false);

        if (error) {
            setAlert(rateLimited(error) ? 'Terlalu banyak permintaan. Tunggu beberapa menit, lalu coba lagi.' : 'Tautan belum terkirim. Coba lagi sebentar lagi.');
            return;
        }
        showSent(email, 'recovery');
    });

    // --- Cek email: kirim ulang / ganti email ---
    document.getElementById('auth-resend').addEventListener('click', async () => {
        const { email, type } = sentContext;
        const { error } = type === 'recovery'
            ? await supabase.auth.resetPasswordForEmail(email, { redirectTo: redirectUrl() })
            : await supabase.auth.resend({ type: 'signup', email, options: { emailRedirectTo: redirectUrl() } });

        if (error) {
            setAlert(rateLimited(error) ? 'Terlalu banyak permintaan. Tunggu sebentar, lalu coba lagi.' : 'Email belum terkirim ulang. Coba lagi nanti.');
            return;
        }
        setAlert('Email sudah dikirim ulang.', 'success');
        startResendCooldown();
    });
    document.getElementById('auth-change-email').addEventListener('click', () => {
        showAuthView(sentContext.type === 'recovery' ? 'forgot' : 'signup', { email: sentContext.email });
    });

    // --- Sandi baru ---
    document.getElementById('auth-view-reset').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        clearErrors(form);
        setAlert('');
        if (!validPassword(form, 'password')) return;
        if (form.elements.confirm.value !== form.elements.password.value) {
            return fieldError(form, 'confirm', 'Sandi yang diulang belum sama.');
        }

        setBusy(form, true);
        const { error } = await supabase.auth.updateUser({ password: form.elements.password.value });
        setBusy(form, false);

        if (error) {
            if (error.code === 'same_password') return fieldError(form, 'password', 'Sandi baru harus berbeda dari sandi lama.');
            setAlert(error.code === 'weak_password' ? 'Sandi terlalu lemah. Gunakan sandi yang lebih panjang dan unik.' : 'Sandi belum tersimpan. Coba lagi.');
            return;
        }
        form.reset();
        closeAuthModal();
        toast('Sandi baru tersimpan.', 'good', 4000);
    });
}

function bindAccountMenu() {
    const menu = document.getElementById('account-signed-in');
    if (!menu) return;

    document.addEventListener('click', (event) => {
        if (!menu.contains(event.target)) menu.open = false;
    });
    menu.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        menu.open = false;
        menu.querySelector('summary').focus();
    });

    document.getElementById('account-password')?.addEventListener('click', () => {
        menu.open = false;
        openAuthDialog('reset');
    });
    document.getElementById('account-signout')?.addEventListener('click', async () => {
        menu.open = false;
        await supabase.auth.signOut();
        toast('Kamu sudah keluar.', 'info', 3000);
    });
}

export async function initAuth() {
    bindDialog();
    bindAccountMenu();

    supabase.auth.onAuthStateChange((event, session) => {
        setSession(session);
        if (event === 'PASSWORD_RECOVERY') {
            openAuthDialog('reset');
        }
        if (event === 'SIGNED_IN' && window.location.hash.includes('access_token')) {
            history.replaceState(null, '', redirectUrl());
            toast(`Email terkonfirmasi. Selamat datang, ${escapeHtml(displayName(session?.user).split(' ')[0])}!`, 'good', 5000);
        }
    });

    const { data } = await supabase.auth.getSession();
    setSession(data.session);
}

/** Run an action only for signed-in users, otherwise ask them to sign in first. */
export function requireUser(reason, action) {
    if (currentUser()) {
        action();
        return;
    }
    openAuthModal(reason);
}
