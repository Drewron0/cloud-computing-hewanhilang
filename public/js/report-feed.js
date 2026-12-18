import { initAuth, openAuthModal, supabase } from 'satwatrace-live';

const form = document.getElementById('report-animal-form');
const submit = document.getElementById('report-submit-btn');
const cards = document.getElementById('cards-container');
const notice = document.createElement('p');
notice.setAttribute('role', 'alert');
notice.className = 'text-sm text-rose-800';
submit.before(notice);

const receipt = document.getElementById('receipt-status');
async function updateReceiptStatus() {
    if (!receipt?.isConnected) return;
    try {
        const response = await fetch(receipt.dataset.url, { cache: 'no-store' });
        if (response.ok) {
            const {status} = await response.json();
            if (status === 'sent' || status === 'failed') {
                receipt.textContent = status === 'sent' ? 'Email tanda terima sudah dikirim.'
                    : 'Email tanda terima gagal dikirim. Anda tidak perlu mengirim laporan lagi.';
                return;
            }
            if (!status) return;
        }
    } catch {
        // A temporary network issue does not affect the saved report.
    }
    setTimeout(updateReceiptStatus, 5000);
}
updateReceiptStatus();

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

form.addEventListener('submit', async event => {
    event.preventDefault();
    if (submit.disabled) return;
    const initialLabel = submit.textContent;
    const progress = document.getElementById('report-progress');
    let navigating = false;
    submit.disabled = true;
    submit.setAttribute('aria-busy', 'true');
    submit.textContent = 'Mengirim laporan...';
    progress.textContent = 'Memeriksa sesi pelapor...';
    notice.textContent = '';
    try {
        const { data: { session } } = await supabase.auth.getSession();
        if (!session) {
            openAuthModal('Masuk untuk menerbitkan laporan ini di Jelajah Satwa.');
            return;
        }
        progress.textContent = 'Mengirim data laporan. Tunggu sampai konfirmasi muncul.';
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
        navigating = true;
        progress.textContent = 'Laporan tersimpan. Membuka Jelajah Satwa...';
        form.reset();
        window.location.assign('/');
    } catch {
        notice.textContent = 'Koneksi terputus. Periksa Jelajah Satwa sebelum mencoba lagi.';
    } finally {
        if (!navigating) {
            submit.disabled = false;
            submit.removeAttribute('aria-busy');
            submit.textContent = initialLabel;
            progress.textContent = '';
        }
    }
});

await initAuth();
supabase.channel('jelajah-satwa')
    .on('postgres_changes', { event: 'INSERT', schema: 'public', table: 'animals' }, () => refreshReports(450))
    .subscribe(status => {
        if (status === 'SUBSCRIBED') refreshReports();
    });
