import { bindLiveIndicator, initAuth, openAuthModal, supabase } from './satwatrace-live.js?v=auth-recovery';

const form = document.getElementById('report-animal-form');
const submit = document.getElementById('report-submit-btn');
const cards = document.getElementById('cards-container');
const notice = document.createElement('p');
notice.setAttribute('role', 'alert');
notice.className = 'text-sm text-rose-800';
submit.before(notice);

let refreshTimer;
let generation = 0;
function refreshReports(delay = 0) {
    clearTimeout(refreshTimer);
    const requestId = ++generation;
    refreshTimer = setTimeout(async () => {
        try {
            const response = await fetch('/animals/cards', { cache: 'no-store' });
            if (!response.ok) throw new Error();
            const html = await response.text();
            if (requestId !== generation) return;
            const empty = document.getElementById('empty-state');
            cards.replaceChildren(empty);
            empty.insertAdjacentHTML('beforebegin', html);
            window.applyFilters();
        } catch {
            if (requestId === generation) refreshReports(3000);
        }
    }, delay);
}

await initAuth();
supabase.channel('jelajah-satwa')
    .on('postgres_changes', { event: 'INSERT', schema: 'public', table: 'animals' }, () => refreshReports(450))
    .subscribe(status => {
        bindLiveIndicator(status);
        if (status === 'SUBSCRIBED') refreshReports();
    });

form.addEventListener('submit', async event => {
    event.preventDefault();
    if (submit.disabled) return;
    submit.disabled = true;
    notice.textContent = '';
    try {
        const { data: { session } } = await supabase.auth.getSession();
        if (!session) {
            openAuthModal('Masuk untuk menerbitkan laporan ini di Jelajah Satwa.');
            return;
        }
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { Accept: 'application/json', Authorization: 'Bearer ' + session.access_token },
            body: new FormData(form),
        });
        if (!response.ok) {
            const error = await response.json().catch(() => ({}));
            notice.textContent = Object.values(error.errors || {}).flat().join(' ') || error.message || 'Laporan belum terkirim.';
            return;
        }
        form.reset();
        window.location.assign('/');
    } catch {
        notice.textContent = 'Koneksi terputus. Periksa Jelajah Satwa sebelum mencoba lagi.';
    } finally {
        submit.disabled = false;
    }
});
