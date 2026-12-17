<div class="flex flex-wrap items-center gap-2.5">
    <span id="live-pill" class="live-pill" title="Halaman ini diperbarui otomatis lewat Supabase Realtime">
        <span class="live-dot"></span>
        <span id="live-label">Menyambung…</span>
    </span>

    <div id="account-signed-out">
        <button type="button" data-open-auth class="secondary-btn !min-h-[34px] !py-1.5 !px-3.5 !text-xs">
            Masuk
        </button>
        <button type="button" data-open-signup class="primary-btn !min-h-[34px] !py-1.5 !px-3.5 !text-xs">Daftar</button>
    </div>

    <div id="account-signed-in" class="hidden items-center gap-2 text-xs">
        <span class="hidden sm:inline text-satwa-muted">Masuk sebagai</span>
        <strong id="account-email" class="max-w-[180px] truncate text-satwa-forest"></strong>
        <button id="account-password" type="button" class="secondary-btn">Atur sandi</button>
        <button id="account-signout" type="button" class="secondary-btn !min-h-[34px] !py-1.5 !px-3 !text-xs">
            Keluar
        </button>
    </div>
</div>
