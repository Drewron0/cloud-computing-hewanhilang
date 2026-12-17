<div id="auth-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-satwa-forest/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="auth-title">
    <div class="panel fade-in w-full max-w-sm p-6 shadow-xl">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="auth-title" class="font-heading text-xl font-semibold">Masuk ke SatwaTrace</h2>
                <p class="mt-1 text-xs text-satwa-muted">Akun dibutuhkan agar laporan dan penampakan bisa dipercaya pemilik hewan.</p>
            </div>
            <button type="button" data-close-auth class="icon-btn shrink-0" aria-label="Tutup">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </div>

        <p id="auth-reason" class="hidden mt-4 rounded-lg bg-satwa-softgreen px-3 py-2 text-xs font-medium text-satwa-forest"></p>

        <form id="auth-form" class="mt-5 space-y-3.5">
            <div>
                <label for="auth-email" class="field-label">Email</label>
                <input id="auth-email" type="email" required autocomplete="email" placeholder="nama@email.com" class="field">
            </div>
            <div>
                <label for="auth-password" class="field-label">Password</label>
                <input id="auth-password" type="password" required minlength="6" autocomplete="current-password" placeholder="Minimal 6 karakter" class="field">
            </div>

            <p id="auth-message" role="status" class="hidden"></p>

            <div class="flex flex-col gap-2 pt-1">
                <button type="submit" class="primary-btn w-full">Masuk</button>
                <button id="forgot-password" type="button" class="text-sm text-satwa-olive underline">Lupa sandi?</button>
                <button data-open-signup type="button" class="secondary-btn w-full">Belum punya akun? Daftar</button>
                <button id="auth-resend" type="button" class="hidden text-xs font-semibold text-satwa-olive underline underline-offset-2">
                    Kirim ulang email konfirmasi
                </button>
            </div>
        </form>
    </div>
</div>

<dialog id="signup-modal" aria-labelledby="signup-title" class="panel m-auto w-full max-w-sm p-6 shadow-xl backdrop:bg-satwa-forest/50">
    <h2 id="signup-title" class="font-heading text-xl">Daftar di SatwaTrace</h2>
    <form id="signup-form" class="mt-5 space-y-3">
        <label class="field-label">Email<input name="email" required type="email" autocomplete="email" class="field"></label>
        <label class="field-label">Buat sandi<input name="password" required minlength="6" type="password" autocomplete="new-password" class="field"></label>
        <p id="signup-message" role="status" class="text-sm"></p>
        <button class="primary-btn">Daftar</button>
        <button id="signup-to-login" type="button" class="secondary-btn">Sudah punya akun? Masuk</button>
        <button type="button" data-cancel-dialog class="secondary-btn">Tutup</button>
    </form>
</dialog>

<dialog id="password-modal" aria-labelledby="password-title" class="panel m-auto w-full max-w-sm p-6 backdrop:bg-satwa-forest/50">
    <h2 id="password-title" class="font-heading text-xl">Atur sandi akun</h2>
    <form id="password-form" class="mt-5 space-y-3">
        <label class="field-label">Sandi baru<input name="password" type="password" autocomplete="new-password" required minlength="6" class="field"></label>
        <p role="status" class="text-sm"></p>
        <button class="primary-btn">Simpan sandi</button>
        <button type="button" data-cancel-dialog class="secondary-btn">Tutup</button>
    </form>
</dialog>

<div id="toast-stack" class="toast-stack" aria-live="polite"></div>

<script>
    window.SATWA_SUPABASE = {
        url: @json(config('services.supabase.url')),
        key: @json(config('services.supabase.key')),
    };
</script>
