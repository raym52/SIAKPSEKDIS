<?php
/**
 * Aksi-aksi CRUD surat dan alur disposisi
 */

function handle_surat_actions(PDO $pdo): ?array
{
    // ── Simpan surat baru ──
    if (isset($_POST['simpan_surat'])) {
        verify_csrf();
        ['nomor' => $no, 'pengirim' => $pg, 'tanggal' => $tgl, 'perihal' => $ph] = surat_fields_from_post();

        if (!$no || !$pg || !$tgl || !$ph) {
            return ['message' => 'Semua field wajib diisi.', 'type' => 'error'];
        }

        $pdo->prepare(
            "INSERT INTO surat (nomor_surat, pengirim, tanggal, perihal, status)
             VALUES (?, ?, ?, ?, 'Menunggu Disposisi')"
        )->execute([$no, $pg, $tgl, $ph]);

        return ['message' => 'Surat berhasil disimpan.', 'type' => 'success'];
    }

    // ── Update surat ──
    if (isset($_POST['update_surat'])) {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        ['nomor' => $no, 'pengirim' => $pg, 'tanggal' => $tgl, 'perihal' => $ph] = surat_fields_from_post();

        $pdo->prepare(
            'UPDATE surat SET nomor_surat=?, pengirim=?, tanggal=?, perihal=? WHERE id=?'
        )->execute([$no, $pg, $tgl, $ph, $id]);

        redirect('?');
    }

    // ── Hapus surat ──
    if (isset($_GET['hapus_surat'])) {
        $pdo->prepare('DELETE FROM surat WHERE id=?')
            ->execute([(int) $_GET['hapus_surat']]);
        redirect('?');
    }

    // ── Disposisi ke Kadis ──
    if (isset($_GET['disposisi_kadis'])) {
        update_surat_status($pdo, (int) $_GET['disposisi_kadis'], 'Disposisi ke Kadis');
        return ['message' => 'Surat berhasil didisposisi ke Kepala Dinas.', 'type' => 'success'];
    }

    // ── Selesaikan (approve) surat ──
    if (isset($_GET['approve_surat'])) {
        update_surat_status($pdo, (int) $_GET['approve_surat'], 'Selesai');
        redirect('?');
    }

    // ── Kembalikan (tolak) surat ──
    if (isset($_GET['tolak_surat'])) {
        update_surat_status($pdo, (int) $_GET['tolak_surat'], 'Dikembalikan Kadis');
        redirect('?');
    }

    return null;
}

function get_edit_surat(PDO $pdo): ?array
{
    if (!isset($_GET['edit_surat'])) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM surat WHERE id=?');
    $stmt->execute([(int) $_GET['edit_surat']]);
    return $stmt->fetch() ?: null;
}

// ── Filter / pencarian surat ──────────────────────────────────────────────────

function get_surat_filter(): array
{
    return [
        'nomor'    => clean($_GET['filter_nomor']    ?? ''),
        'pengirim' => clean($_GET['filter_pengirim'] ?? ''),
        'status'   => clean($_GET['filter_status']   ?? ''),
        'dari'     => clean($_GET['filter_dari']     ?? ''),
        'sampai'   => clean($_GET['filter_sampai']   ?? ''),
    ];
}

function build_surat_where(array $filter): array
{
    $where  = [];
    $params = [];

    if ($filter['nomor'])    { $where[] = 'nomor_surat LIKE ?'; $params[] = "%{$filter['nomor']}%"; }
    if ($filter['pengirim']) { $where[] = 'pengirim LIKE ?';    $params[] = "%{$filter['pengirim']}%"; }
    if ($filter['status'])   { $where[] = 'status = ?';         $params[] = $filter['status']; }
    if ($filter['dari'])     { $where[] = 'tanggal >= ?';        $params[] = $filter['dari']; }
    if ($filter['sampai'])   { $where[] = 'tanggal <= ?';        $params[] = $filter['sampai']; }

    $sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    return [$sql, $params];
}

function is_filter_active(array $filter): bool
{
    return array_filter($filter) !== [];
}

// ── Statistik surat ───────────────────────────────────────────────────────────

function get_surat_stats(PDO $pdo): array
{
    return [
        'total'     => (int) $pdo->query("SELECT COUNT(*) FROM surat")->fetchColumn(),
        'selesai'   => (int) $pdo->query("SELECT COUNT(*) FROM surat WHERE status='Selesai'")->fetchColumn(),
        'tunggu'    => (int) $pdo->query("SELECT COUNT(*) FROM surat WHERE status='Menunggu Disposisi'")->fetchColumn(),
        'disposisi' => (int) $pdo->query("SELECT COUNT(*) FROM surat WHERE status='Disposisi ke Kadis'")->fetchColumn(),
    ];
}

// ── Helpers internal ──────────────────────────────────────────────────────────

function surat_fields_from_post(): array
{
    return [
        'nomor'    => clean($_POST['nomor_surat'] ?? ''),
        'pengirim' => clean($_POST['pengirim']    ?? ''),
        'tanggal'  => clean($_POST['tanggal']     ?? ''),
        'perihal'  => clean($_POST['perihal']     ?? ''),
    ];
}

function update_surat_status(PDO $pdo, int $id, string $status): void
{
    $pdo->prepare('UPDATE surat SET status=? WHERE id=?')
        ->execute([$status, $id]);
}
