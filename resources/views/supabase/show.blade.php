@extends('layouts.app')

@section('content')
<section class="relative space-y-5 pt-4 sm:pt-6">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('supabase.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-satwa-forest hover:text-satwa-terracotta">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="m15 18-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Kembali ke papan
        </a>
        @include('supabase.partials.account')
    </div>

    <div id="status-banner" class="hidden"></div>

    <div id="detail-root" class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
        <div class="panel px-5 py-12 text-center text-sm text-satwa-muted lg:col-span-2">Memuat laporan…</div>
    </div>
</section>

@include('supabase.partials.auth-modal')

<script type="module">
    import {
        supabase, initAuth, onSessionChange, currentUser, requireUser, api, toast,
        escapeHtml, timeAgo, formatReward, statusBadge, bindLiveIndicator,
    } from '{{ asset('js/satwatrace-live.js') }}?v={{ filemtime(public_path('js/satwatrace-live.js')) }}';

    const animalId = {{ (int) $animal }};
    const boardUrl = @json(route('supabase.index'));
    const root = document.getElementById('detail-root');
    const banner = document.getElementById('status-banner');
    const pageTitle = document.title;

    let animal = null;
    let sightings = [];
    let unseenSightings = 0;
    const freshIds = new Set();

    const isOwner = () => Boolean(animal?.user_id && currentUser()?.id === animal.user_id);

    function localNow() {
        const now = new Date();
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        return now.toISOString().slice(0, 16);
    }

    function whatsappLink() {
        let phone = String(animal.contact_phone || '').replace(/\D/g, '');
        if (phone.startsWith('0')) phone = '62' + phone.slice(1);
        const text = `Halo ${animal.reporter_name}, saya punya info tentang ${animal.title} dari SatwaTrace.`;
        return `https://wa.me/${phone}?text=${encodeURIComponent(text)}`;
    }

    function animalPanel() {
        const ownerTools = isOwner() ? `
            <div class="mt-5 rounded-xl border border-satwa-line bg-satwa-bg/60 p-4">
                <p class="text-xs font-semibold text-satwa-forest">Laporan milikmu</p>
                <p class="mt-0.5 text-xs text-satwa-muted">Perubahan status langsung terlihat oleh semua warga yang membuka laporan ini.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button id="toggle-status" type="button" class="primary-btn !min-h-[36px] !py-2 !text-xs">
                        ${animal.status === 'found' ? 'Tandai masih dicari' : 'Tandai sudah ditemukan'}
                    </button>
                    <button id="delete-animal" type="button" class="secondary-btn !min-h-[36px] !py-2 !text-xs !text-rose-700">
                        Hapus laporan
                    </button>
                </div>
            </div>` : '';

        return `
            <article class="panel h-fit p-5 shadow-sm sm:p-6">
                <div class="flex items-center gap-2">${statusBadge(animal.status)}
                    <span class="text-[11px] text-satwa-muted">Dilaporkan <span data-time="${escapeHtml(animal.created_at)}">${timeAgo(animal.created_at)}</span></span>
                </div>
                <h1 class="mt-3 font-heading text-2xl font-semibold leading-tight sm:text-3xl">${escapeHtml(animal.title)}</h1>
                <p class="mt-1.5 text-sm text-satwa-muted">Terakhir terlihat di <strong class="text-satwa-forest">${escapeHtml(animal.address_detail)}, ${escapeHtml(animal.city)}</strong></p>

                <dl class="mt-5 grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded-xl bg-satwa-bg/70 p-3">
                        <dt class="text-satwa-muted">Spesies</dt>
                        <dd class="mt-0.5 font-semibold capitalize text-satwa-forest">${escapeHtml(animal.species)}</dd>
                    </div>
                    <div class="rounded-xl bg-satwa-bg/70 p-3">
                        <dt class="text-satwa-muted">Imbalan</dt>
                        <dd class="mt-0.5 font-semibold text-satwa-terracotta">${escapeHtml(formatReward(animal.reward_or_fee))}</dd>
                    </div>
                </dl>

                <h2 class="mt-5 text-xs font-semibold uppercase tracking-wider text-satwa-muted">Ciri-ciri</h2>
                <p class="mt-1.5 text-sm leading-relaxed text-satwa-text">${escapeHtml(animal.description || 'Tidak ada keterangan ciri-ciri.')}</p>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-satwa-line pt-4">
                    <p class="text-xs text-satwa-muted">Pemilik: <strong class="text-satwa-forest">${escapeHtml(animal.reporter_name)}</strong></p>
                    <a href="${whatsappLink()}" target="_blank" rel="noopener" class="secondary-btn !min-h-[36px] !py-2 !text-xs">Hubungi via WhatsApp</a>
                </div>
                ${ownerTools}
            </article>`;
    }

    function sightingForm() {
        if (animal.status === 'found') {
            return `<div class="rounded-xl bg-[#DDEFE2] px-4 py-3 text-sm text-[#1F6B3B]">
                        Hewan ini sudah ditemukan. Terima kasih untuk semua warga yang membantu!
                    </div>`;
        }

        if (!currentUser()) {
            return `<div class="flex flex-col items-start gap-3 rounded-xl border border-dashed border-satwa-line p-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-satwa-muted">Pernah melihat <strong class="text-satwa-forest">${escapeHtml(animal.title)}</strong>? Masuk untuk mengirim penampakan ke pemiliknya.</p>
                        <button type="button" id="sighting-login" class="primary-btn !min-h-[38px] shrink-0 !text-xs">Saya melihatnya</button>
                    </div>`;
        }

        return `
            <form id="sighting-form" class="grid grid-cols-1 gap-3 rounded-xl border border-satwa-line bg-satwa-bg/50 p-4 sm:grid-cols-2">
                <p class="font-heading text-base font-semibold sm:col-span-2">Saya melihat hewan ini</p>
                <div class="sm:col-span-2">
                    <label for="sighting-location" class="field-label">Di mana? *</label>
                    <input id="sighting-location" required maxlength="255" placeholder="Contoh: depan Indomaret Jl. Darmo 45" class="field">
                </div>
                <div>
                    <label for="sighting-time" class="field-label">Kapan? *</label>
                    <input id="sighting-time" type="datetime-local" required max="${localNow()}" value="${localNow()}" class="field">
                </div>
                <div>
                    <label for="sighting-name" class="field-label">Nama kamu *</label>
                    <input id="sighting-name" required maxlength="100" value="${escapeHtml(currentUser().email.split('@')[0])}" class="field">
                </div>
                <div class="sm:col-span-2">
                    <label for="sighting-note" class="field-label">Catatan</label>
                    <textarea id="sighting-note" rows="2" maxlength="500" placeholder="Arah larinya, kondisinya, apakah masih di sana..." class="field !h-auto"></textarea>
                </div>
                <div class="flex flex-wrap items-center gap-3 sm:col-span-2">
                    <button type="submit" class="primary-btn !text-xs">Kirim ke pemilik</button>
                    <p id="sighting-error" class="hidden text-xs font-medium text-rose-700"></p>
                </div>
            </form>`;
    }

    function timelineHtml() {
        if (!sightings.length) {
            return `<p class="py-6 text-center text-sm text-satwa-muted">Belum ada penampakan. Penampakan baru akan muncul di sini secara langsung.</p>`;
        }

        return `<ol class="space-y-3.5">${sightings.map((s) => `
            <li class="timeline-item ${freshIds.has(s.id) ? 'just-arrived' : ''}">
                <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                    <p class="text-sm font-semibold text-satwa-forest">${escapeHtml(s.location)}
                        ${freshIds.has(s.id) ? '<span class="new-tag ml-1 align-middle">Baru</span>' : ''}</p>
                    <span class="text-[11px] text-satwa-muted" data-time="${escapeHtml(s.seen_at)}">${timeAgo(s.seen_at)}</span>
                </div>
                ${s.note ? `<p class="mt-1 text-xs leading-relaxed text-satwa-text">${escapeHtml(s.note)}</p>` : ''}
                <p class="mt-1 text-[11px] text-satwa-muted">Dilaporkan oleh ${escapeHtml(s.reporter_name)} · ${new Date(s.seen_at).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })}</p>
            </li>`).join('')}</ol>`;
    }

    function renderSightings() {
        const list = document.getElementById('sighting-list');
        if (!list) return;
        document.getElementById('sighting-count').textContent = sightings.length;
        list.innerHTML = timelineHtml();
    }

    function render() {
        root.innerHTML = `
            ${animalPanel()}
            <div class="panel p-5 shadow-sm sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-heading text-xl font-semibold">Penampakan dari warga
                            <span id="sighting-count" class="ml-1 rounded-full bg-satwa-sand px-2 py-0.5 align-middle font-body text-xs text-satwa-muted">${sightings.length}</span>
                        </h2>
                        <p class="mt-0.5 text-xs text-satwa-muted">Muncul di sini begitu dikirim, tanpa memuat ulang halaman.</p>
                    </div>
                </div>
                <div class="mt-4">${sightingForm()}</div>
                <div id="sighting-list" class="mt-5">${timelineHtml()}</div>
            </div>`;
        bindActions();
    }

    function bindActions() {
        document.getElementById('sighting-login')?.addEventListener('click', () => {
            requireUser(`Masuk untuk mengirim penampakan ${animal.title} ke pemiliknya.`, render);
        });

        document.getElementById('sighting-form')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const error = document.getElementById('sighting-error');
            error.classList.add('hidden');

            try {
                await api(`/api/animals/${animalId}/sightings`, {
                    method: 'POST',
                    body: {
                        location: document.getElementById('sighting-location').value.trim(),
                        seen_at: new Date(document.getElementById('sighting-time').value).toISOString(),
                        reporter_name: document.getElementById('sighting-name').value.trim(),
                        note: document.getElementById('sighting-note').value.trim() || null,
                    },
                });
                document.getElementById('sighting-location').value = '';
                document.getElementById('sighting-note').value = '';
                toast('Terima kasih! Penampakanmu sudah sampai ke pemilik.', 'good', 4000);
            } catch (e) {
                error.textContent = e.message;
                error.classList.remove('hidden');
            }
        });

        document.getElementById('toggle-status')?.addEventListener('click', async () => {
            const { id, created_at, user_id, sightings: _, ...fields } = animal;
            try {
                await api(`/api/animals/${animalId}`, {
                    method: 'PUT',
                    body: { ...fields, status: animal.status === 'found' ? 'lost' : 'found' },
                });
            } catch (e) {
                toast(escapeHtml(e.message), 'alert');
            }
        });

        document.getElementById('delete-animal')?.addEventListener('click', async () => {
            if (!confirm(`Hapus laporan ${animal.title}? Semua penampakannya ikut terhapus.`)) return;
            try {
                await api(`/api/animals/${animalId}`, { method: 'DELETE' });
                window.location.href = boardUrl;
            } catch (e) {
                toast(escapeHtml(e.message), 'alert');
            }
        });
    }

    function showBanner(html, tone) {
        banner.className = `rounded-2xl px-5 py-4 text-sm font-medium ${tone === 'good' ? 'bg-[#DDEFE2] text-[#1F6B3B]' : 'bg-satwa-sand text-satwa-forest'}`;
        banner.innerHTML = html;
    }

    async function load() {
        try {
            [animal, sightings] = await Promise.all([
                api(`/api/animals/${animalId}`),
                api(`/api/animals/${animalId}/sightings`),
            ]);
            document.title = `${animal.title} · SatwaTrace`;
            render();
        } catch (e) {
            root.innerHTML = `<div class="panel px-5 py-12 text-center text-sm text-satwa-muted lg:col-span-2">
                Laporan ini tidak ditemukan. <a href="${boardUrl}" class="font-semibold text-satwa-forest underline">Kembali ke papan</a></div>`;
        }
    }

    // Show an unread badge in the browser tab while the owner looks elsewhere.
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            unseenSightings = 0;
            document.title = animal ? `${animal.title} · SatwaTrace` : pageTitle;
        }
    });

    // --- Supabase Realtime: sightings and status changes for this animal only ---
    supabase
        .channel(`animal-${animalId}`)
        .on('postgres_changes',
            { event: 'INSERT', schema: 'public', table: 'sightings', filter: `animal_id=eq.${animalId}` },
            ({ new: sighting }) => {
                sightings = [sighting, ...sightings.filter((s) => s.id !== sighting.id)]
                    .sort((a, b) => new Date(b.seen_at) - new Date(a.seen_at));
                freshIds.add(sighting.id);
                setTimeout(() => { freshIds.delete(sighting.id); renderSightings(); }, 10000);
                renderSightings();

                if (sighting.user_id !== currentUser()?.id) {
                    toast(`<strong>Penampakan baru!</strong> ${escapeHtml(animal?.title ?? '')} terlihat di ${escapeHtml(sighting.location)}.`, 'alert', 9000);
                }
                if (document.hidden) {
                    unseenSightings++;
                    document.title = `(${unseenSightings}) Penampakan baru · ${animal?.title ?? 'SatwaTrace'}`;
                }
            })
        .on('postgres_changes',
            { event: 'UPDATE', schema: 'public', table: 'animals', filter: `id=eq.${animalId}` },
            ({ old, new: updated }) => {
                const becameFound = old.status !== 'found' && updated.status === 'found';
                animal = { ...animal, ...updated };
                render();

                if (becameFound) {
                    showBanner(`Kabar baik! ${escapeHtml(animal.title)} sudah ditemukan dan kembali ke pemiliknya.`, 'good');
                    toast(`<strong>${escapeHtml(animal.title)} sudah ditemukan!</strong> Terima kasih sudah membantu.`, 'good', 9000);
                } else {
                    banner.className = 'hidden';
                }
            })
        .on('postgres_changes',
            { event: 'DELETE', schema: 'public', table: 'animals' },
            ({ old }) => {
                if (old.id !== animalId) return;
                showBanner(`Laporan ini baru saja dihapus oleh pemiliknya. <a href="${boardUrl}" class="underline">Kembali ke papan</a>`);
                root.innerHTML = '';
            })
        .subscribe(bindLiveIndicator);

    await initAuth();
    await load();
    // Re-render when the visitor signs in or out: the sighting form and owner tools depend on it.
    onSessionChange(() => animal && render());
</script>
@endsection
