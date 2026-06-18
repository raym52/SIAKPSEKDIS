<?php
/**
 * Aksi-aksi CRUD agenda kegiatan dan alur persetujuan
 */

function handle_agenda_actions(PDO $pdo): ?array
{
    // ── Simpan agenda baru ──
    if (isset($_POST['simpan_agenda'])) {
        verify_csrf();
        ['nomor_surat' => $ns, 'nama' => $nk, 'pj' => $pj, 'tanggal' => $tgl] = agenda_fields_from_post();

        if (!$nk || !$pj || !$tgl) {
            return ['message' => 'Field wajib belum terisi.', 'type' => 'error'];
        }

        $pdo->prepare(
            "INSERT INTO kegiatan (nomor_surat, nama_kegiatan, penanggung_jawab, tanggal, status)
             VALUES (?, ?, ?, ?, 'Menunggu Persetujuan')"
        )->execute([$ns, $nk, $pj, $tgl]);

        return ['message' => 'Agenda berhasil disimpan.', 'type' => 'success'];
    }

    // ── Update agenda ──
    if (isset($_POST['update_agenda'])) {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        ['nomor_surat' => $ns, 'nama' => $nk, 'pj' => $pj, 'tanggal' => $tgl] = agenda_fields_from_post();

        $pdo->prepare(
            'UPDATE kegiatan SET nomor_surat=?, nama_kegiatan=?, penanggung_jawab=?, tanggal=? WHERE id=?'
        )->execute([$ns, $nk, $pj, $tgl, $id]);

        redirect('?');
    }

    // ── Hapus agenda ──
    if (isset($_GET['hapus_agenda'])) {
        $pdo->prepare('DELETE FROM kegiatan WHERE id=?')
            ->execute([(int) $_GET['hapus_agenda']]);
        redirect('?');
    }

    // ── Setujui agenda ──
    if (isset($_GET['setujui_agenda'])) {
        update_agenda_status($pdo, (int) $_GET['setujui_agenda'], 'Disetujui Kadis');
        redirect('?');
    }

    // ── Tolak agenda ──
    if (isset($_GET['tolak_agenda'])) {
        update_agenda_status($pdo, (int) $_GET['tolak_agenda'], 'Ditolak Kadis');
        redirect('?');
    }

    return null;
}

function get_edit_agenda(PDO $pdo): ?array
{
    if (!isset($_GET['edit_agenda'])) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM kegiatan WHERE id=?');
    $stmt->execute([(int) $_GET['edit_agenda']]);
    return $stmt->fetch() ?: null;
}

function get_agenda_stats(PDO $pdo): array
{
    return [
        'total'     => (int) $pdo->query("SELECT COUNT(*) FROM kegiatan")->fetchColumn(),
        'disetujui' => (int) $pdo->query("SELECT COUNT(*) FROM kegiatan WHERE status='Disetujui Kadis'")->fetchColumn(),
        'tunggu'    => (int) $pdo->query("SELECT COUNT(*) FROM kegiatan WHERE status='Menunggu Persetujuan'")->fetchColumn(),
    ];
}

// ── Helpers internal ──────────────────────────────────────────────────────────

function agenda_fields_from_post(): array
{
    return [
        'nomor_surat' => clean($_POST['nomor_surat_agenda'] ?? ''),
        'nama'        => clean($_POST['nama_kegiatan']      ?? ''),
        'pj'          => clean($_POST['penanggung_jawab']   ?? ''),
        'tanggal'     => clean($_POST['tanggal']            ?? ''),
    ];
}

function update_agenda_status(PDO $pdo, int $id, string $status): void
{
    $pdo->prepare('UPDATE kegiatan SET status=? WHERE id=?')
        ->execute([$status, $id]);
}
