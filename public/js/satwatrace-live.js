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

/* ---------- Account & sign-in modal ---------- */

const modal = () => document.getElementById('auth-modal');

export function openAuthModal(reason = '') {
    const el = modal();
    if (!el) return;
    document.getElementById('auth-reason').textContent = reason;
    document.getElementById('auth-reason').classList.toggle('hidden', !reason);
    hideAuthMessage();
    el.classList.remove('hidden');
    el.classList.add('flex');
    document.getElementById('auth-email').focus();
}

export function closeAuthModal() {
    const el = modal();
    if (!el) return;
    el.classList.add('hidden');
    el.classList.remove('flex');
}

function showAuthMessage(text, isError = false) {
    const el = document.getElementById('auth-message');
    el.textContent = text;
    el.className = `rounded-lg px-3 py-2 text-xs ${isError ? 'bg-rose-50 text-rose-800' : 'bg-emerald-50 text-emerald-800'}`;
}

function hideAuthMessage() {
    document.getElementById('auth-message')?.classList.add('hidden');
    document.getElementById('auth-resend')?.classList.add('hidden');
}

function renderAccount(session) {
    const signedOut = document.getElementById('account-signed-out');
    const signedIn = document.getElementById('account-signed-in');
    if (!signedOut || !signedIn) return;

    signedOut.classList.toggle('hidden', Boolean(session));
    signedIn.classList.toggle('hidden', !session);
    if (!session) signedIn.open = false;
    document.getElementById('account-email').textContent = session?.user.email || '';
    const metadata = session?.user.user_metadata;
    document.getElementById('account-name').textContent = metadata?.full_name || metadata?.name || '';

}

function redirectUrl() {
    return window.location.origin + window.location.pathname;
}

function credentials() {
    return {
        email: document.getElementById('auth-email').value.trim(),
        password: document.getElementById('auth-password').value,
    };
}

function setSession(session) {
    currentSession = session;
    renderAccount(session);
    sessionListeners.forEach((listener) => listener(session));
}

export async function initAuth() {
    document.querySelectorAll('[data-open-auth]').forEach((button) => {
        button.addEventListener('click', () => openAuthModal());
    });
    document.querySelectorAll('[data-close-auth]').forEach((button) => {
        button.addEventListener('click', closeAuthModal);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeAuthModal();
    });

    document.getElementById('auth-form')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const { error } = await supabase.auth.signInWithPassword(credentials());

        if (error) {
            const notConfirmed = /not confirmed/i.test(error.message);
            showAuthMessage(
                notConfirmed
                    ? 'Email kamu belum dikonfirmasi. Buka link di email dari Supabase (cek juga folder spam), atau kirim ulang.'
                    : 'Email atau password salah.',
                true,
            );
            document.getElementById('auth-resend').classList.toggle('hidden', !notConfirmed);
            return;
        }

        closeAuthModal();
        toast('Berhasil masuk. Kamu sekarang bisa membuat laporan.', 'good', 4000);
    });

    const signupDialog = document.getElementById('signup-modal');
    document.querySelectorAll('[data-open-signup]').forEach(button => {
        button.addEventListener('click', () => {
            closeAuthModal();
            signupDialog.showModal();
        });
    });
    document.querySelectorAll('[data-cancel-dialog]').forEach(button => {
        button.addEventListener('click', () => button.closest('dialog').close());
    });
    document.getElementById('signup-form').addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.currentTarget;
        const submit = form.querySelector('.primary-btn');
        submit.disabled = true;
        const email = form.elements.email.value.trim();
        const message = document.getElementById('signup-message');
        try {
            const { data, error } = await supabase.auth.signUp({
                email, password: form.elements.password.value,
                options: { emailRedirectTo: redirectUrl() },
            });
            if (error && !['user_already_exists', 'email_exists'].includes(error.code)) throw error;
            form.reset();
            if (data?.session) {
                signupDialog.close();
            } else {
                signupDialog.close();
                openAuthModal();
                document.getElementById('auth-email').value = email;
                showAuthMessage('Sudah punya akun? Masuk dengan sandi yang sudah dibuat, atau pilih Lupa sandi. Untuk akun baru, periksa kotak masuk dan spam untuk tautan konfirmasi.');
            }
            message.textContent = '';
        } catch (error) {
            message.textContent = error.message;
        } finally {
            submit.disabled = false;
        }
    });

    document.getElementById('signup-to-login').addEventListener('click', () => {
        const email = document.getElementById('signup-form').elements.email.value.trim();
        signupDialog.close();
        openAuthModal();
        document.getElementById('auth-email').value = email;
    });

    document.getElementById('forgot-password').addEventListener('click', async event => {
        const button = event.currentTarget;
        const input = document.getElementById('auth-email');
        if (!input.reportValidity()) return;
        button.disabled = true;
        try {
            const { error } = await supabase.auth.resetPasswordForEmail(input.value.trim(), { redirectTo: redirectUrl() });
            if (error) throw error;
            showAuthMessage('Jika email ini terdaftar, cek kotak masuk dan spam untuk tautan atur ulang sandi.');
        } catch (error) {
            showAuthMessage(error.status === 429 ? 'Terlalu banyak permintaan. Tunggu sebentar sebelum mencoba lagi.' : 'Permintaan pemulihan gagal. Coba lagi nanti.', true);
        } finally {
            button.disabled = false;
        }
    });

    const accountMenu = document.getElementById('account-signed-in');
    document.addEventListener('click', event => {
        if (!accountMenu.contains(event.target)) accountMenu.open = false;
    });
    accountMenu.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        accountMenu.open = false;
        accountMenu.querySelector('summary').focus();
    });

    const passwordDialog = document.getElementById('password-modal');
    document.getElementById('account-password').addEventListener('click', () => {
        accountMenu.open = false;
        passwordDialog.showModal();
    });
    document.getElementById('password-form').addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.currentTarget;
        const { error } = await supabase.auth.updateUser({ password: form.elements.password.value });
        form.querySelector('[role=status]').textContent = error?.message || '';
        if (!error) {
            form.reset();
            passwordDialog.close();
            toast('Sandi tersimpan.', 'good', 4000);
        }
    });

    document.getElementById('auth-resend')?.addEventListener('click', async () => {
        const { email } = credentials();
        if (!email) {
            showAuthMessage('Isi email kamu dulu.', true);
            return;
        }

        const { error } = await supabase.auth.resend({
            type: 'signup',
            email,
            options: { emailRedirectTo: redirectUrl() },
        });

        showAuthMessage(
            error ? `Gagal mengirim ulang: ${error.message}` : `Jika akun ini masih menunggu konfirmasi, cek kotak masuk dan spam.`,
            Boolean(error),
        );
    });

    document.getElementById('account-signout')?.addEventListener('click', async () => {
        await supabase.auth.signOut();
        toast('Kamu sudah keluar.', 'info', 3000);
    });

    supabase.auth.onAuthStateChange((event, session) => {
        setSession(session);
        if (event === 'PASSWORD_RECOVERY') {
            closeAuthModal();
            if (!passwordDialog.open) passwordDialog.showModal();
        }
        if (event === 'SIGNED_IN' && window.location.hash.includes('access_token')) {
            history.replaceState(null, '', redirectUrl());
            toast('Email terkonfirmasi. Selamat datang di SatwaTrace!', 'good', 5000);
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
