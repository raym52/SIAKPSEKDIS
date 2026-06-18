<?php
/**
 * Partial views — fungsi render komponen layout berulang
 */

// ── <head> HTML ───────────────────────────────────────────────────────────────

function render_head(string $title = 'SIAKPSEKDIS'): void
{
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title) ?> — DISPERKIM Purwakarta</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
    <?php
}

// ── Alert flash ───────────────────────────────────────────────────────────────

function render_alert(?array $flash): void
{
    if (!$flash) return;
    $icon = $flash['type'] === 'success' ? '✓' : '⚠';
    ?>
    <div class="alert alert-<?= $flash['type'] ?>">
        <span class="alert-icon"><?= $icon ?></span>
        <?= htmlspecialchars($flash['message']) ?>
    </div>
    <?php
}

// ── Sidebar ───────────────────────────────────────────────────────────────────

function render_sidebar(string $role, string $username): void
{
    $label = ROLE_LABELS[$role] ?? $role;
    ?>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <img src="logo_Purwakarta.jpg" alt="Logo Purwakarta">
            <div>
                <div class="brand-abbr">SIAKPSEKDIS</div>
                <div class="brand-full">DISPERKIM Purwakarta</div>
            </div>
        </div>

        <div class="sidebar-user">
            <div class="sidebar-user-role"><?= htmlspecialchars($label) ?></div>
            <div class="sidebar-user-name"><?= clean($username) ?></div>
        </div>

        <nav class="sidebar-nav">
            <?php if ($role === 'pegawai'): ?>
                <div class="nav-label">Pegawai</div>
                <a class="nav-item active" href="?"><span class="nav-icon">📋</span> Input Surat</a>
                <a class="nav-item" href="#daftar-surat"><span class="nav-icon">📂</span> Daftar Surat</a>
                <a class="nav-item" href="#agenda"><span class="nav-icon">📅</span> Agenda Kegiatan</a>

            <?php elseif ($role === 'sekretaris'): ?>
                <div class="nav-label">Sekretaris</div>
                <a class="nav-item active" href="?"><span class="nav-icon">📥</span> Surat Masuk</a>
                <a class="nav-item" href="#agenda"><span class="nav-icon">📅</span> Kelola Agenda</a>

            <?php elseif ($role === 'kadis'): ?>
                <div class="nav-label">Kepala Dinas</div>
                <a class="nav-item active" href="?"><span class="nav-icon">📨</span> Disposisi Surat</a>
                <a class="nav-item" href="#agenda-kadis"><span class="nav-icon">✅</span> Persetujuan Agenda</a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <a href="?logout=1" class="btn-logout">
                ↩ Keluar dari Sistem
            </a>
        </div>
    </aside>
    <?php
}

// ── Topbar ────────────────────────────────────────────────────────────────────

function render_topbar(string $role): void
{
    $titles = [
        'pegawai'    => 'Dashboard Pegawai',
        'sekretaris' => 'Dashboard Sekretaris',
        'kadis'      => 'Dashboard Kepala Dinas',
    ];
    ?>
    <div class="topbar">
        <div>
            <div class="topbar-title"><?= htmlspecialchars($titles[$role] ?? '') ?></div>
            <div class="topbar-sub">Dinas Perumahan dan Kawasan Permukiman — Kab. Purwakarta</div>
        </div>
        <div class="topbar-date">📅 <?= date('d F Y') ?></div>
    </div>
    <?php
}

// ── Stats grid ────────────────────────────────────────────────────────────────

function render_stats(array $surat, array $agenda): void
{
    ?>
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Surat</div>
            <div class="stat-value" style="color:var(--primary)"><?= $surat['total'] ?></div>
            <div class="stat-sub">Surat masuk tercatat</div>
            <span class="stat-icon">📨</span>
        </div>
        <div class="stat-card">
            <div class="stat-label">Menunggu Disposisi</div>
            <div class="stat-value" style="color:var(--amber)"><?= $surat['tunggu'] ?></div>
            <div class="stat-sub">Belum didisposisi</div>
            <span class="stat-icon">⏳</span>
        </div>
        <div class="stat-card stat-purple">
            <div class="stat-label">Disposisi ke Kadis</div>
            <div class="stat-value" style="color:var(--purple)"><?= $surat['disposisi'] ?></div>
            <div class="stat-sub">Menunggu keputusan Kadis</div>
            <span class="stat-icon">📤</span>
        </div>
        <div class="stat-card">
            <div class="stat-label">Surat Selesai</div>
            <div class="stat-value" style="color:var(--green)"><?= $surat['selesai'] ?></div>
            <div class="stat-sub">Disposisi tuntas</div>
            <span class="stat-icon">✅</span>
        </div>
        <div class="stat-card">
            <div class="stat-label">Agenda Kegiatan</div>
            <div class="stat-value" style="color:var(--primary)"><?= $agenda['total'] ?></div>
            <div class="stat-sub"><?= $agenda['tunggu'] ?> menunggu persetujuan</div>
            <span class="stat-icon">📅</span>
        </div>
    </div>
    <?php
}

// ── Filter form surat (shared across roles) ───────────────────────────────────

function render_filter_surat(array $f): void
{
    $statuses = [
        'Menunggu Disposisi',
        'Disposisi ke Kadis',
        'Dikembalikan Kadis',
        'Selesai',
    ];
    ?>
    <div class="filter-card">
        <div class="filter-title">🔍 Pencarian &amp; Filter Surat</div>
        <form method="GET" action="?">
            <div class="filter-grid">
                <div class="form-group">
                    <label class="form-label">Nomor Surat</label>
                    <input type="text" name="filter_nomor" class="form-control"
                           placeholder="Cari nomor surat..." value="<?= clean($f['nomor']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Pengirim</label>
                    <input type="text" name="filter_pengirim" class="form-control"
                           placeholder="Cari pengirim..." value="<?= clean($f['pengirim']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="filter_status" class="form-control">
                        <option value="">Semua Status</option>
                        <?php foreach ($statuses as $s): ?>
                        <option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>>
                            <?= $s ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Dari</label>
                    <input type="date" name="filter_dari" class="form-control" value="<?= clean($f['dari']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Sampai</label>
                    <input type="date" name="filter_sampai" class="form-control" value="<?= clean($f['sampai']) ?>">
                </div>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-filter btn-sm">🔍 Cari</button>
                <a href="?" class="btn btn-reset btn-sm">✕ Reset</a>
                <?php if (is_filter_active($f)): ?>
                <div class="active-filters">
                    <?php
                    $labels = ['nomor' => 'Nomor', 'pengirim' => 'Pengirim', 'status' => 'Status',
                               'dari'  => 'Dari',  'sampai'   => 's/d'];
                    foreach ($labels as $key => $label):
                        if ($f[$key]):
                    ?>
                    <span class="filter-badge"><?= $label ?>: <?= clean($f[$key]) ?></span>
                    <?php endif; endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <?php
}

// ── Page footer ───────────────────────────────────────────────────────────────

function render_footer(): void
{
    ?>
    <div class="page-footer">
        © <?= date('Y') ?>
        <span class="primary-text">DISPERKIM Kabupaten Purwakarta</span>
        — Sistem Informasi Monitoring Agenda Kegiatan Pegawai Sekretariat DISPERKIM
    </div>
    <?php
}
