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

    <details id="account-signed-in" class="relative hidden text-sm">
        <summary class="secondary-btn !min-h-[34px] cursor-pointer gap-2 !py-1.5 !text-xs">Akun <span aria-hidden="true">&#9662;</span></summary>
        <div class="panel absolute right-0 z-50 mt-2 w-64 max-w-[90vw] overflow-hidden shadow-lg">
            <div class="border-b border-satwa-line px-4 py-3">
                <strong id="account-name" class="block text-satwa-forest"></strong>
                <span id="account-email" class="block break-all text-xs text-satwa-muted"></span>
            </div>
            <button id="account-password" type="button" class="block w-full px-4 py-3 text-left hover:bg-satwa-sand">Atur sandi</button>
            <button id="account-signout" type="button" class="block w-full px-4 py-3 text-left text-rose-700 hover:bg-satwa-sand">Keluar</button>
        </div>
    </details>
</div>
