<?php
/**
 * SIAKPSEKDIS — Entry Point
 * Sistem Informasi Monitoring Agenda Kegiatan Pegawai Sekretariat
 * DISPERKIM Kabupaten Purwakarta
 */

declare(strict_types=1);

// ── Bootstrap ─────────────────────────────────────────────────────────────────

session_start();

error_reporting(E_ALL);
ini_set('display_errors', '0'); // matikan di production

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/surat.php';
require_once __DIR__ . '/includes/agenda.php';
require_once __DIR__ . '/views/partials.php';
require_once __DIR__ . '/views/auth.php';
require_once __DIR__ . '/views/pegawai.php';
require_once __DIR__ . '/views/sekretaris.php';
require_once __DIR__ . '/views/kadis.php';

// ── Koneksi & aksi auth ───────────────────────────────────────────────────────

$pdo = get_pdo();

// handle_logout() mengembalikan true jika perlu tampilkan halaman konfirmasi
$show_logout_confirm = handle_logout();

$flash = null;
$flash = handle_register($pdo) ?? handle_login($pdo);

// Simpan flash ke session supaya bertahan setelah redirect (opsional)
// Untuk kemudahan saat ini tetap dipakai langsung dalam request yang sama

['role' => $role, 'username' => $username] = get_auth();

// ── Controller per role ───────────────────────────────────────────────────────

$edit_surat  = null;
$edit_agenda = null;
$filter      = [];
$stats       = [];

if ($role) {
    // Aksi surat
    $surat_flash = handle_surat_actions($pdo);
    if ($surat_flash) $flash = $surat_flash;

    // Aksi agenda
    $agenda_flash = handle_agenda_actions($pdo);
    if ($agenda_flash) $flash = $agenda_flash;

    // Data edit
    $edit_surat  = get_edit_surat($pdo);
    $edit_agenda = get_edit_agenda($pdo);

    // Filter
    $filter = get_surat_filter();

    // Statistik
    $stats = [
        'surat'  => get_surat_stats($pdo),
        'agenda' => get_agenda_stats($pdo),
    ];
}

// ── Render ────────────────────────────────────────────────────────────────────

render_head('SIAKPSEKDIS');

if (!$role):
    // Halaman login / register
    render_auth_page($flash, login_attempts_warning());
elseif ($show_logout_confirm):
    // Halaman konfirmasi logout
    render_logout_page($username, $role);
else:
    // Authenticated layout
?>
<div class="layout">
    <?php render_sidebar($role, $username); ?>

    <div class="main">
        <?php render_topbar($role); ?>

        <div class="content">
            <?php render_alert($flash); ?>
            <?php render_stats($stats['surat'], $stats['agenda']); ?>

            <?php if ($role === 'pegawai'): ?>
                <?php render_pegawai($pdo, $filter, $edit_surat); ?>

            <?php elseif ($role === 'sekretaris'): ?>
                <?php render_sekretaris($pdo, $filter, $edit_agenda); ?>

            <?php elseif ($role === 'kadis'): ?>
                <?php render_kadis($pdo, $filter, $stats); ?>
            <?php endif; ?>
        </div>

        <?php render_footer(); ?>
    </div>
</div>
<?php endif; ?>

<script>
// ── Toggle auth form ──
function showRegister() {
    document.getElementById('loginForm').style.display  = 'none';
    document.getElementById('registerForm').style.display = 'block';
}
function showLogin() {
    document.getElementById('loginForm').style.display  = 'block';
    document.getElementById('registerForm').style.display = 'none';
}

// ── Auto-dismiss alert ──
const alertEl = document.querySelector('.alert');
if (alertEl) {
    setTimeout(() => {
        alertEl.style.transition = 'opacity .5s';
        alertEl.style.opacity    = '0';
    }, 4000);
}
</script>
</body>
</html>
