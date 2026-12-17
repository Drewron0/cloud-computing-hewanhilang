<div class="flex items-center gap-2.5">
    <span id="live-pill" class="live-pill hidden sm:inline-flex" title="Daftar laporan diperbarui otomatis tanpa memuat ulang halaman">
        <span class="live-dot"></span>
        <span id="live-label">Menyambung…</span>
    </span>

    <div id="account-signed-out" class="flex items-center gap-1.5">
        <button type="button" data-auth-view="signin" class="account-signin">Masuk</button>
        <button type="button" data-auth-view="signup" class="primary-btn !min-h-[36px] !py-2 !px-4 !text-xs">Daftar</button>
    </div>

    <details id="account-signed-in" class="account-menu hidden">
        <summary aria-label="Menu akun">
            <span id="account-initials" class="account-avatar" aria-hidden="true"></span>
            <span id="account-short-name" class="hidden max-w-[120px] truncate text-xs font-semibold text-satwa-forest lg:inline"></span>
            <svg class="h-3.5 w-3.5 text-satwa-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </summary>
        <div class="account-menu-panel">
            <div class="account-menu-identity">
                <strong id="account-name"></strong>
                <span id="account-email"></span>
            </div>
            <button id="account-password" type="button">Ganti sandi</button>
            <button id="account-signout" type="button" class="is-danger">Keluar</button>
        </div>
    </details>
</div>
