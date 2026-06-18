<?php
/**
 * Halaman autentikasi — login & register
 *
 * @param array|null $flash       ['message' => ..., 'type' => ...]
 * @param string|null $warning    Peringatan sisa percobaan login
 */
function render_auth_page(?array $flash, ?string $warning): void
{
    ?>
<div class="auth-page">
    <div class="auth-panel">

        <div class="auth-header">
            <img src="logo_Purwakarta.jpg" alt="Logo Purwakarta">
            <h1>SIAKPSEKDIS</h1>
            <p>
                Sistem Monitoring Agenda Kegiatan Pegawai Sekretariat<br>
                DISPERKIM Kabupaten Purwakarta
            </p>
        </div>

        <?php render_alert($flash); ?>

        <!-- ── Form Login ── -->
        <div id="loginForm">
            <div class="auth-card">
                <h2>Masuk ke Sistem</h2>

                <?php if ($warning): ?>
                <div class="lockout-info"><?= htmlspecialchars($warning) ?></div>
                <?php endif; ?>

                <form method="POST" style="margin-top:16px">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <div class="auth-form-group">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control"
                               placeholder="Masukkan username" required autocomplete="username">
                    </div>
                    <div class="auth-form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control"
                               placeholder="Masukkan password" required autocomplete="current-password">
                    </div>
                    <button type="submit" name="login" class="btn btn-primary btn-full" style="margin-top:8px">
                        Masuk
                    </button>
                </form>

                <div class="auth-toggle">
                    Belum punya akun?
                    <button class="auth-link" onclick="showRegister()">Daftar di sini</button>
                </div>
            </div>
        </div>

        <!-- ── Form Register ── -->
        <div id="registerForm" style="display:none">
            <div class="auth-card">
                <h2>Buat Akun Baru</h2>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <div class="auth-form-group">
                        <label class="form-label">
                            Username <span style="color:var(--text-dim);font-weight:400">(huruf, angka, _)</span>
                        </label>
                        <input type="text" name="username" class="form-control"
                               placeholder="Minimal 3 karakter"
                               required pattern="[a-zA-Z0-9_]+" minlength="3" maxlength="30">
                    </div>
                    <div class="auth-form-group">
                        <label class="form-label">
                            Password <span style="color:var(--text-dim);font-weight:400">(min. 6 karakter)</span>
                        </label>
                        <input type="password" name="password" class="form-control"
                               placeholder="Minimal 6 karakter" required minlength="6">
                    </div>
                    <div class="auth-form-group">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-control" required>
                            <option value="">Pilih Role</option>
                            <option value="pegawai">Pegawai</option>
                            <option value="sekretaris">Sekretaris</option>
                            <option value="kadis">Kepala Dinas</option>
                        </select>
                    </div>
                    <button type="submit" name="register" class="btn btn-primary btn-full" style="margin-top:8px">
                        Buat Akun
                    </button>
                </form>

                <div class="auth-toggle">
                    Sudah punya akun?
                    <button class="auth-link" onclick="showLogin()">Login di sini</button>
                </div>
            </div>
        </div>

    </div>
</div>
    <?php
}


/**
 * Halaman konfirmasi logout
 *
 * @param string $username  Nama pengguna yang sedang login
 * @param string $role      Role pengguna
 */
function render_logout_page(string $username, string $role): void
{
    $label = ROLE_LABELS[$role] ?? $role;
    ?>
<div class="auth-page">
    <div class="auth-panel">

        <div class="auth-header">
            <img src="logo_Purwakarta.jpg" alt="Logo Purwakarta">
            <h1>SIAKPSEKDIS</h1>
            <p>
                Sistem Monitoring Agenda Kegiatan Pegawai Sekretariat<br>
                DISPERKIM Kabupaten Purwakarta
            </p>
        </div>

        <div class="auth-card" style="text-align:center">
            <div style="font-size:3rem;margin-bottom:12px">👋</div>
            <h2 style="margin-bottom:8px">Konfirmasi Keluar</h2>
            <p style="color:var(--text-dim);margin-bottom:4px">
                Anda login sebagai:
            </p>
            <p style="font-weight:600;font-size:1rem;margin-bottom:4px">
                <?= htmlspecialchars($username) ?>
            </p>
            <p style="color:var(--text-dim);font-size:.85rem;margin-bottom:24px">
                <?= htmlspecialchars($label) ?>
            </p>

            <p style="margin-bottom:24px;color:var(--text-main)">
                Apakah Anda yakin ingin keluar dari sistem?
            </p>

            <div style="display:flex;gap:12px;justify-content:center">
                <a href="?logout=confirm"
                   class="btn btn-primary"
                   style="min-width:120px;text-decoration:none;display:inline-block;text-align:center">
                    ↩ Ya, Keluar
                </a>
                <a href="?"
                   class="btn btn-secondary"
                   style="min-width:120px;text-decoration:none;display:inline-block;text-align:center">
                    Batal
                </a>
            </div>
        </div>

    </div>
</div>
    <?php
}
