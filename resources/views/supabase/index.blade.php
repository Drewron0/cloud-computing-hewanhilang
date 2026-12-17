@extends('layouts.app')

@section('content')
<section class="relative space-y-5 pt-4 sm:pt-6">

    <div class="panel overflow-hidden shadow-sm">
        <div class="flex flex-col gap-5 p-5 sm:p-7 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-[11px] font-semibold uppercase tracking-[.2em] text-satwa-olive">Papan pencarian bersama</p>
                <h1 class="mt-1.5 font-heading text-2xl font-semibold leading-tight sm:text-3xl">
                    Setiap penampakan langsung sampai ke pemiliknya.
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-satwa-muted">
                    Laporan hewan hilang dan kabar "saya melihatnya di sini" dari warga muncul di papan ini saat itu juga, tanpa perlu memuat ulang halaman.
                </p>
            </div>
            @include('supabase.partials.account')
        </div>

        <div class="grid grid-cols-3 divide-x divide-satwa-line border-t border-satwa-line bg-satwa-bg/50 text-center">
            <div class="px-3 py-3.5">
                <p id="stat-lost" class="font-heading text-xl font-semibold text-satwa-terracotta">–</p>
                <p class="text-[11px] text-satwa-muted">masih dicari</p>
            </div>
            <div class="px-3 py-3.5">
                <p id="stat-found" class="font-heading text-xl font-semibold text-[#1F6B3B]">–</p>
                <p class="text-[11px] text-satwa-muted">sudah ditemukan</p>
            </div>
            <div class="px-3 py-3.5">
                <p id="stat-sightings" class="font-heading text-xl font-semibold">–</p>
                <p class="text-[11px] text-satwa-muted">penampakan hari ini</p>
            </div>
        </div>
    </div>

    <div class="panel p-3.5 shadow-sm sm:p-4">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
            <div class="relative min-w-[200px] flex-1">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-satwa-forest">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="m16 16 4 4" stroke-linecap="round"/>
                    </svg>
                </div>
                <input id="filter-title" type="search" placeholder="Cari nama hewan..." class="field !h-11 !pl-10 text-xs sm:text-sm">
            </div>

            <div class="grid grid-cols-3 gap-2.5 sm:flex">
                <select id="filter-species" class="field !h-11 cursor-pointer text-xs sm:w-40 sm:text-sm" aria-label="Filter spesies">
                    <option value="all">Semua spesies</option>
                    <option value="kucing">Kucing</option>
                    <option value="anjing">Anjing</option>
                    <option value="burung">Burung</option>
                    <option value="reptil">Reptil</option>
                    <option value="mamalia">Mamalia kecil</option>
                    <option value="lainnya">Lainnya</option>
                </select>
                <select id="filter-status" class="field !h-11 cursor-pointer text-xs sm:w-40 sm:text-sm" aria-label="Filter status">
                    <option value="lost">Masih dicari</option>
                    <option value="found">Sudah ditemukan</option>
                    <option value="all">Semua status</option>
                </select>
                <select id="filter-order" class="field !h-11 cursor-pointer text-xs sm:w-36 sm:text-sm" aria-label="Urutan">
                    <option value="id.desc">Terbaru</option>
                    <option value="id.asc">Terlama</option>
                    <option value="title.asc">Nama A-Z</option>
                </select>
            </div>

            <button id="open-report" type="button" class="primary-btn !h-11 shrink-0">
                + Laporkan hewan hilang
            </button>
        </div>
    </div>

    <div id="report-panel" class="panel hidden overflow-hidden shadow-sm">
        <div class="flex items-center justify-between border-b border-satwa-line bg-satwa-bg/40 px-5 py-4 sm:px-7">
            <div>
                <h2 class="font-heading text-lg font-semibold">Laporkan hewan hilang</h2>
                <p class="mt-0.5 text-xs text-satwa-muted">Laporanmu langsung tampil di papan semua warga yang sedang membuka halaman ini.</p>
            </div>
            <button id="close-report" type="button" class="icon-btn" aria-label="Tutup form">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </div>

        <form id="report-form" class="grid grid-cols-1 gap-4 px-5 py-6 sm:grid-cols-3 sm:px-7">
            <div class="sm:col-span-2">
                <label for="title" class="field-label">Nama hewan *</label>
                <input id="title" type="text" required maxlength="255" placeholder="Contoh: Mochi (Kucing Persia putih)" class="field">
            </div>
            <div>
                <label for="species" class="field-label">Spesies *</label>
                <select id="species" required class="field cursor-pointer">
                    <option value="kucing">Kucing</option>
                    <option value="anjing">Anjing</option>
                    <option value="burung">Burung</option>
                    <option value="reptil">Reptil</option>
                    <option value="mamalia">Mamalia kecil</option>
                    <option value="lainnya">Lainnya</option>
                </select>
            </div>
            <div>
                <label for="reporter_name" class="field-label">Nama kamu *</label>
                <input id="reporter_name" type="text" required maxlength="255" class="field">
            </div>
            <div>
                <label for="contact_phone" class="field-label">Nomor WhatsApp *</label>
                <input id="contact_phone" type="tel" required maxlength="50" placeholder="08xxxxxxxxxx" class="field">
            </div>
            <div>
                <label for="reward_or_fee" class="field-label">Imbalan (opsional)</label>
                <input id="reward_or_fee" type="text" maxlength="100" placeholder="Rp 500.000" class="field">
            </div>
            <div>
                <label for="city" class="field-label">Kota *</label>
                <input id="city" type="text" required maxlength="100" value="Surabaya" class="field">
            </div>
            <div class="sm:col-span-2">
                <label for="address_detail" class="field-label">Terakhir terlihat di *</label>
                <input id="address_detail" type="text" required maxlength="255" placeholder="Contoh: Taman Bungkul, Darmo" class="field">
            </div>
            <div class="sm:col-span-3">
                <label for="description" class="field-label">Ciri-ciri</label>
                <textarea id="description" rows="2" maxlength="1000" placeholder="Warna bulu, kalung, sifatnya..." class="field !h-auto"></textarea>
            </div>
            <div class="flex flex-wrap items-center gap-3 sm:col-span-3">
                <button id="report-submit" type="submit" class="primary-btn">Terbitkan laporan</button>
                <p id="report-error" class="hidden text-xs font-medium text-rose-700"></p>
            </div>
        </form>
    </div>

    <p id="board-count" class="px-1 text-xs font-medium text-satwa-muted">Memuat laporan…</p>

    <div id="board" class="grid grid-cols-1 items-stretch gap-4 md:grid-cols-2 xl:grid-cols-3">
        <div class="panel col-span-full px-5 py-12 text-center text-xs text-satwa-muted">Memuat laporan…</div>
    </div>
</section>

@include('supabase.partials.auth-modal')

<script type="module">
    import {
        supabase, initAuth, onSessionChange, requireUser, api, toast, escapeHtml,
        timeAgo, formatReward, statusBadge, bindLiveIndicator,
    } from '{{ asset('js/satwatrace-live.js') }}?v={{ filemtime(public_path('js/satwatrace-live.js')) }}';

    const showUrl = @json(route('supabase.show', ['animal' => '__ID__']));
    const board = document.getElementById('board');
    const reportPanel = document.getElementById('report-panel');
    const reportForm = document.getElementById('report-form');
    const reportError = document.getElementById('report-error');

    let animals = [];
    const freshIds = new Set();

    const detailUrl = (id) => showUrl.replace('__ID__', id);

    function filters() {
        const params = new URLSearchParams();
        const title = document.getElementById('filter-title').value.trim();
        if (title) params.set('title', title);
        params.set('species', document.getElementById('filter-species').value);
        params.set('status', document.getElementById('filter-status').value);
        params.set('order', document.getElementById('filter-order').value);
        return params;
    }

    function sightingSummary(animal) {
        const sightings = animal.sightings ?? [];
        if (!sightings.length) {
            return '<span class="text-satwa-muted">Belum ada penampakan. Pernah melihatnya?</span>';
        }
        const latest = sightings[0];
        return `<span class="font-semibold text-satwa-forest">${sightings.length} penampakan</span>
            <span class="text-satwa-muted"> · terakhir di ${escapeHtml(latest.location)},
            <span data-time="${escapeHtml(latest.seen_at)}">${timeAgo(latest.seen_at)}</span></span>`;
    }

    function cardHtml(animal) {
        const isFresh = freshIds.has(animal.id);
        return `
            <a href="${detailUrl(animal.id)}" data-animal-id="${animal.id}"
               class="animal-card panel flex h-full flex-col p-4 shadow-sm ${isFresh ? 'just-arrived' : ''}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            ${statusBadge(animal.status)}
                            ${isFresh ? '<span class="new-tag">Baru</span>' : ''}
                        </div>
                        <h3 class="mt-2 line-clamp-1 font-heading text-lg font-semibold leading-snug">${escapeHtml(animal.title)}</h3>
                        <p class="mt-0.5 line-clamp-1 text-xs text-satwa-muted">
                            ${escapeHtml(animal.address_detail)}, ${escapeHtml(animal.city)}
                        </p>
                    </div>
                    <span class="shrink-0 text-[11px] text-satwa-muted" data-time="${escapeHtml(animal.created_at)}">${timeAgo(animal.created_at)}</span>
                </div>

                <p class="mt-2.5 line-clamp-2 flex-1 text-xs leading-relaxed text-satwa-muted">${escapeHtml(animal.description || 'Tidak ada keterangan ciri-ciri.')}</p>

                <div class="mt-3 flex items-center justify-between gap-3 text-xs">
                    <span class="capitalize text-satwa-muted">${escapeHtml(animal.species)}</span>
                    <span class="font-semibold text-satwa-terracotta">${escapeHtml(formatReward(animal.reward_or_fee))}</span>
                </div>

                <div class="mt-3 flex items-center gap-2 border-t border-satwa-line pt-3 text-xs">
                    <svg class="h-4 w-4 shrink-0 text-satwa-olive" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                    <span class="sighting-summary min-w-0 truncate">${sightingSummary(animal)}</span>
                </div>
            </a>`;
    }

    function renderStats() {
        const today = new Date().toDateString();
        document.getElementById('stat-lost').textContent = animals.filter((a) => a.status === 'lost').length;
        document.getElementById('stat-found').textContent = animals.filter((a) => a.status === 'found').length;
        document.getElementById('stat-sightings').textContent = animals
            .flatMap((a) => a.sightings ?? [])
            .filter((s) => new Date(s.seen_at).toDateString() === today).length;
    }

    function render() {
        document.getElementById('board-count').textContent = animals.length
            ? `${animals.length} laporan ditampilkan`
            : '';
        board.innerHTML = animals.length
            ? animals.map(cardHtml).join('')
            : `<div class="panel col-span-full px-5 py-12 text-center text-sm text-satwa-muted">
                   Tidak ada laporan yang cocok dengan filter ini.
               </div>`;
        renderStats();
    }

    async function loadBoard() {
        try {
            animals = await api(`/api/animals?${filters()}`);
            render();
        } catch (error) {
            board.innerHTML = `<div class="panel col-span-full px-5 py-12 text-center text-sm text-rose-700">${escapeHtml(error.message)}</div>`;
        }
    }

    function markFresh(id) {
        freshIds.add(id);
        setTimeout(() => freshIds.delete(id), 8000);
    }

    // --- Filters ---
    let searchTimer;
    document.getElementById('filter-title').addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadBoard, 300);
    });
    ['filter-species', 'filter-status', 'filter-order'].forEach((id) => {
        document.getElementById(id).addEventListener('change', loadBoard);
    });

    // --- Report a lost animal (Create) ---
    document.getElementById('open-report').addEventListener('click', () => {
        requireUser('Masuk dulu untuk melaporkan hewan hilang.', () => {
            reportPanel.classList.remove('hidden');
            document.getElementById('title').focus();
        });
    });
    document.getElementById('close-report').addEventListener('click', () => reportPanel.classList.add('hidden'));

    reportForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        reportError.classList.add('hidden');
        const value = (id) => document.getElementById(id).value.trim();

        try {
            await api('/api/animals', {
                method: 'POST',
                body: {
                    title: value('title'),
                    species: value('species'),
                    status: 'lost',
                    reporter_name: value('reporter_name'),
                    contact_phone: value('contact_phone'),
                    city: value('city'),
                    address_detail: value('address_detail'),
                    reward_or_fee: value('reward_or_fee') || null,
                    description: value('description') || null,
                },
            });
            reportForm.reset();
            reportPanel.classList.add('hidden');
        } catch (error) {
            reportError.textContent = error.message;
            reportError.classList.remove('hidden');
        }
    });

    // --- Supabase Realtime: keep the board current for everyone ---
    supabase
        .channel('board-live')
        .on('postgres_changes', { event: 'INSERT', schema: 'public', table: 'animals' }, ({ new: animal }) => {
            markFresh(animal.id);
            toast(`<strong>Laporan baru:</strong> ${escapeHtml(animal.title)} hilang di ${escapeHtml(animal.address_detail)}.
                <a href="${detailUrl(animal.id)}">Lihat</a>`, 'alert');
            loadBoard();
        })
        .on('postgres_changes', { event: 'UPDATE', schema: 'public', table: 'animals' }, ({ old, new: animal }) => {
            if (old.status !== 'found' && animal.status === 'found') {
                markFresh(animal.id);
                toast(`<strong>Kabar baik!</strong> ${escapeHtml(animal.title)} sudah ditemukan dan kembali ke pemiliknya.`, 'good');
            }
            loadBoard();
        })
        .on('postgres_changes', { event: 'DELETE', schema: 'public', table: 'animals' }, loadBoard)
        .on('postgres_changes', { event: 'INSERT', schema: 'public', table: 'sightings' }, ({ new: sighting }) => {
            const animal = animals.find((a) => a.id === sighting.animal_id);
            if (!animal) return;

            animal.sightings = [sighting, ...(animal.sightings ?? [])];
            markFresh(animal.id);
            toast(`<strong>Penampakan baru</strong> untuk ${escapeHtml(animal.title)} di ${escapeHtml(sighting.location)}.
                <a href="${detailUrl(animal.id)}">Lihat</a>`);
            render();
        })
        .subscribe(bindLiveIndicator);

    await initAuth();
    onSessionChange((session) => {
        const nameField = document.getElementById('reporter_name');
        if (session && !nameField.value) nameField.value = session.user.email.split('@')[0];
    });
    loadBoard();
</script>
@endsection
