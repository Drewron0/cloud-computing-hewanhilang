{{-- One account dialog for sign in, sign up, password recovery and new password. --}}
<dialog id="auth-dialog" class="auth-dialog" aria-labelledby="auth-heading" data-view="signin">
    <div class="auth-shell">

        <aside class="auth-visual" aria-hidden="true">
            <img src="https://images.unsplash.com/photo-1548199973-03cce0bbc87b?auto=format&fit=crop&w=900&q=80"
                 alt="" class="auth-visual-img" loading="lazy"
                 onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1548767797-d8c844163c4c?auto=format&fit=crop&w=900&q=80';">
            <div class="auth-visual-copy">
                <a href="{{ route('animals.index') }}" class="auth-brand" tabindex="-1">
                    <img src="{{ asset('images/logo.png') }}" alt="" width="28" height="28">
                    SatwaTrace
                </a>
                <div>
                    <p class="auth-visual-title" data-visual="signin">Senang melihatmu lagi.</p>
                    <p class="auth-visual-title" data-visual="signup">Satu akun untuk setiap laporanmu.</p>
                    <p class="auth-visual-title" data-visual="forgot sent reset">Akunmu tetap aman bersama kami.</p>
                    <ul class="auth-visual-list" data-visual="signup">
                        <li>Terbitkan laporan hewan hilang ke seluruh warga</li>
                        <li>Warga yang menemukan bisa langsung menghubungimu</li>
                        <li>Laporanmu langsung tampil di Jelajah Satwa saat itu juga</li>
                    </ul>
                    <p class="auth-visual-text" data-visual="signin">Masuk untuk menerbitkan laporan dan memantau kabar hewan peliharaanmu.</p>
                    <p class="auth-visual-text" data-visual="forgot sent reset">Tautan pemulihan hanya dikirim ke email yang terdaftar dan berlaku sekali pakai.</p>
                </div>
            </div>
        </aside>

        <section class="auth-panel">
            <button type="button" class="auth-close" data-auth-close aria-label="Tutup">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>

            <div class="auth-tabs" role="tablist" aria-label="Akun SatwaTrace" data-views="signin signup">
                <button type="button" role="tab" id="auth-tab-signin" data-auth-view="signin" aria-controls="auth-view-signin">Masuk</button>
                <button type="button" role="tab" id="auth-tab-signup" data-auth-view="signup" aria-controls="auth-view-signup">Daftar</button>
                <span class="auth-tabs-indicator" aria-hidden="true"></span>
            </div>

            <p id="auth-reason" class="auth-reason" hidden></p>
            <div id="auth-alert" class="auth-alert" role="alert" hidden></div>

            {{-- Sign in --}}
            <form id="auth-view-signin" class="auth-view" data-view-panel="signin" role="tabpanel" aria-labelledby="auth-tab-signin" novalidate>
                <h2 class="auth-heading" id="auth-heading">Masuk ke akunmu</h2>

                <div class="auth-field">
                    <label for="signin-email">Email</label>
                    <input id="signin-email" name="email" type="email" required autocomplete="email" inputmode="email" placeholder="nama@email.com" class="field">
                    <p class="auth-field-error" data-error-for="email"></p>
                </div>

                <div class="auth-field">
                    <div class="auth-label-row">
                        <label for="signin-password">Sandi</label>
                        <button type="button" class="auth-link" data-auth-view="forgot">Lupa sandi?</button>
                    </div>
                    <div class="auth-password">
                        <input id="signin-password" name="password" type="password" required autocomplete="current-password" class="field">
                        <button type="button" class="auth-reveal" data-reveal aria-label="Tampilkan sandi" aria-pressed="false">Tampilkan</button>
                    </div>
                    <p class="auth-field-error" data-error-for="password"></p>
                </div>

                <button type="submit" class="auth-submit"><span>Masuk</span></button>
                <p class="auth-switch">Belum punya akun? <button type="button" class="auth-link" data-auth-view="signup">Daftar gratis</button></p>
            </form>

            {{-- Sign up --}}
            <form id="auth-view-signup" class="auth-view" data-view-panel="signup" role="tabpanel" aria-labelledby="auth-tab-signup" novalidate>
                <h2 class="auth-heading">Buat akun SatwaTrace</h2>

                <div class="auth-field">
                    <label for="signup-name">Nama lengkap</label>
                    <input id="signup-name" name="full_name" type="text" required maxlength="80" autocomplete="name" placeholder="Nama yang dilihat warga" class="field">
                    <p class="auth-field-error" data-error-for="full_name"></p>
                </div>

                <div class="auth-field">
                    <label for="signup-email">Email</label>
                    <input id="signup-email" name="email" type="email" required autocomplete="email" inputmode="email" placeholder="nama@email.com" class="field">
                    <p class="auth-field-error" data-error-for="email"></p>
                </div>

                <div class="auth-field">
                    <label for="signup-password">Sandi</label>
                    <div class="auth-password">
                        <input id="signup-password" name="password" type="password" required minlength="8" autocomplete="new-password" aria-describedby="signup-strength" class="field">
                        <button type="button" class="auth-reveal" data-reveal aria-label="Tampilkan sandi" aria-pressed="false">Tampilkan</button>
                    </div>
                    <div id="signup-strength" class="auth-strength" data-level="0">
                        <span></span><span></span><span></span>
                        <p>Minimal 8 karakter, campur huruf dan angka.</p>
                    </div>
                    <p class="auth-field-error" data-error-for="password"></p>
                </div>

                <button type="submit" class="auth-submit"><span>Buat akun</span></button>
                <p class="auth-fineprint">Setelah mendaftar, kami mengirim tautan konfirmasi ke emailmu.</p>
            </form>

            {{-- Forgot password --}}
            <form id="auth-view-forgot" class="auth-view" data-view-panel="forgot" novalidate>
                <button type="button" class="auth-back" data-auth-view="signin">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Kembali ke Masuk
                </button>
                <h2 class="auth-heading">Atur ulang sandi</h2>
                <p class="auth-lede">Masukkan email akunmu. Kami kirim tautan untuk membuat sandi baru.</p>

                <div class="auth-field">
                    <label for="forgot-email">Email</label>
                    <input id="forgot-email" name="email" type="email" required autocomplete="email" inputmode="email" placeholder="nama@email.com" class="field">
                    <p class="auth-field-error" data-error-for="email"></p>
                </div>

                <button type="submit" class="auth-submit"><span>Kirim tautan atur ulang</span></button>
            </form>

            {{-- Check your email --}}
            <div id="auth-view-sent" class="auth-view auth-sent" data-view-panel="sent">
                <div class="auth-sent-icon" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2">
                        <rect x="6" y="11" width="36" height="26" rx="4"/>
                        <path d="m7 13 17 13 17-13" stroke-linejoin="round"/>
                    </svg>
                </div>
                <h2 class="auth-heading">Cek emailmu</h2>
                <p class="auth-lede" id="auth-sent-text"></p>
                <p class="auth-fineprint">Tidak ada di kotak masuk? Periksa folder Spam atau Promosi.</p>

                <button type="button" id="auth-resend" class="auth-submit auth-submit-quiet"><span>Kirim ulang email</span></button>
                <div class="auth-sent-links">
                    <button type="button" class="auth-link" data-auth-view="signin">Sudah konfirmasi? Masuk</button>
                    <button type="button" class="auth-link" id="auth-change-email">Ganti email</button>
                </div>
            </div>

            {{-- New password, opened by the recovery link from "Lupa sandi" --}}
            <form id="auth-view-reset" class="auth-view" data-view-panel="reset" novalidate>
                <h2 class="auth-heading">Buat sandi baru</h2>
                <p class="auth-lede">Gunakan sandi yang belum pernah kamu pakai di situs lain.</p>

                <div class="auth-field">
                    <label for="reset-password">Sandi baru</label>
                    <div class="auth-password">
                        <input id="reset-password" name="password" type="password" required minlength="8" autocomplete="new-password" aria-describedby="reset-strength" class="field">
                        <button type="button" class="auth-reveal" data-reveal aria-label="Tampilkan sandi" aria-pressed="false">Tampilkan</button>
                    </div>
                    <div id="reset-strength" class="auth-strength" data-level="0">
                        <span></span><span></span><span></span>
                        <p>Minimal 8 karakter, campur huruf dan angka.</p>
                    </div>
                    <p class="auth-field-error" data-error-for="password"></p>
                </div>

                <div class="auth-field">
                    <label for="reset-confirm">Ulangi sandi baru</label>
                    <input id="reset-confirm" name="confirm" type="password" required autocomplete="new-password" class="field">
                    <p class="auth-field-error" data-error-for="confirm"></p>
                </div>

                <button type="submit" class="auth-submit"><span>Simpan sandi baru</span></button>
            </form>
        </section>
    </div>
</dialog>

<div id="toast-stack" class="toast-stack" aria-live="polite"></div>

<script>
    window.SATWA_SUPABASE = {
        url: @json(config('services.supabase.url')),
        key: @json(config('services.supabase.key')),
    };
</script>
<script type="importmap">
    {"imports": {"satwatrace-live": "{{ asset('js/satwatrace-live.js') }}?v={{ filemtime(public_path('js/satwatrace-live.js')) }}"}}
</script>
