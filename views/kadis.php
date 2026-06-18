<?php
/**
 * View dashboard Kepala Dinas
 */
function render_kadis(PDO $pdo, array $filter, array $stats): void
{
    [$where_sql, $params] = build_surat_where($filter);
    ?>

    <!-- ── Alur keputusan ── -->
    <div class="alur-banner">
        <span>📋 Surat yang perlu diputuskan:</span>
        <span class="alur-step" style="color:var(--purple)">📤 Disposisi dari Sekretaris</span>
        <span class="alur-arrow">→</span>
        <span class="alur-step" style="color:#065F46">✅ Selesaikan</span>
        <span style="color:var(--text-dim)">atau</span>
        <span class="alur-step" style="color:#C2410C">🔄 Kembalikan ke Sekretaris</span>
    </div>

    <?php render_filter_surat($filter); ?>

    <!-- ── Tabel disposisi menunggu keputusan ── -->
    <div class="section-header">
        <div class="section-title">Surat Disposisi — Menunggu Keputusan Anda</div>
    </div>

    <div class="table-card">
        <div class="table-toolbar">
            <span><?= $stats['surat']['disposisi'] ?> surat menunggu keputusan Anda</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>Nomor Surat</th><th>Pengirim</th>
                        <th>Tanggal</th><th>Perihal</th><th>Status</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $extra = ["status='Disposisi ke Kadis'"];
                $ep    = [];
                if ($filter['nomor'])    { $extra[] = 'nomor_surat LIKE ?'; $ep[] = "%{$filter['nomor']}%"; }
                if ($filter['pengirim']) { $extra[] = 'pengirim LIKE ?';    $ep[] = "%{$filter['pengirim']}%"; }
                if ($filter['dari'])     { $extra[] = 'tanggal >= ?';        $ep[] = $filter['dari']; }
                if ($filter['sampai'])   { $extra[] = 'tanggal <= ?';        $ep[] = $filter['sampai']; }

                $stmt = $pdo->prepare("SELECT * FROM surat WHERE " . implode(' AND ', $extra) . " ORDER BY id DESC");
                $stmt->execute($ep);
                $rows = $stmt->fetchAll();

                if ($rows):
                    foreach ($rows as $s):
                ?>
                <tr>
                    <td class="td-id"><?= $s['id'] ?></td>
                    <td class="td-num"><?= highlight($s['nomor_surat'], $filter['nomor']) ?></td>
                    <td><?= highlight($s['pengirim'], $filter['pengirim']) ?></td>
                    <td><?= date('d/m/Y', strtotime($s['tanggal'])) ?></td>
                    <td><?= clean($s['perihal']) ?></td>
                    <td><span class="badge badge-disposisi">Disposisi</span></td>
                    <td>
                        <div class="td-actions">
                            <a href="?approve_surat=<?= $s['id'] ?>" class="btn btn-sm btn-selesai"
                               onclick="return confirm('Selesaikan surat ini?')">✓ Selesaikan</a>
                            <a href="?tolak_surat=<?= $s['id'] ?>" class="btn btn-sm btn-kembalikan"
                               onclick="return confirm('Kembalikan ke Sekretaris?')">↩ Kembalikan</a>
                        </div>
                    </td>
                </tr>
                <?php
                    endforeach;
                else:
                ?>
                <tr class="empty-row"><td colspan="7">Tidak ada surat yang perlu diputuskan saat ini.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ── Rekap semua surat ── -->
    <div style="font-size:13px;font-weight:700;color:var(--text-muted);margin-bottom:8px">📂 Rekap Semua Surat</div>
    <div class="table-card" style="margin-bottom:32px">
        <?php
        $c = $pdo->prepare("SELECT COUNT(*) FROM surat $where_sql");
        $c->execute($params);
        ?>
        <div class="table-toolbar"><span><?= (int) $c->fetchColumn() ?> surat ditemukan</span></div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>Nomor Surat</th><th>Pengirim</th>
                        <th>Tanggal</th><th>Perihal</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $stmt = $pdo->prepare("SELECT * FROM surat $where_sql ORDER BY id DESC");
                $stmt->execute($params);
                $rows = $stmt->fetchAll();

                if ($rows):
                    foreach ($rows as $s):
                ?>
                <tr>
                    <td class="td-id"><?= $s['id'] ?></td>
                    <td class="td-num"><?= highlight($s['nomor_surat'], $filter['nomor']) ?></td>
                    <td><?= highlight($s['pengirim'], $filter['pengirim']) ?></td>
                    <td><?= date('d/m/Y', strtotime($s['tanggal'])) ?></td>
                    <td><?= clean($s['perihal']) ?></td>
                    <td><?= badge_surat($s['status']) ?></td>
                </tr>
                <?php
                    endforeach;
                else:
                ?>
                <tr class="empty-row"><td colspan="6">Tidak ada surat yang cocok.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <hr class="divider">

    <!-- ── Persetujuan agenda ── -->
    <div id="agenda-kadis" class="section-header">
        <div class="section-title">Persetujuan Agenda Kegiatan</div>
    </div>

    <div class="table-card">
        <div class="table-toolbar">
            <span><?= $stats['agenda']['tunggu'] ?> agenda menunggu persetujuan Anda</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>Nomor Surat</th><th>Nama Kegiatan</th>
                        <th>Penanggung Jawab</th><th>Tanggal</th><th>Status</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $rows = $pdo->query("SELECT * FROM kegiatan ORDER BY id DESC")->fetchAll();
                if ($rows):
                    foreach ($rows as $d):
                ?>
                <tr>
                    <td class="td-id"><?= $d['id'] ?></td>
                    <td class="td-num"><?= clean($d['nomor_surat'] ?? '-') ?></td>
                    <td><?= clean($d['nama_kegiatan']) ?></td>
                    <td><?= clean($d['penanggung_jawab']) ?></td>
                    <td><?= date('d/m/Y', strtotime($d['tanggal'])) ?></td>
                    <td><?= badge_agenda($d['status']) ?></td>
                    <td>
                        <?php if ($d['status'] === 'Menunggu Persetujuan'): ?>
                        <div class="td-actions">
                            <a href="?setujui_agenda=<?= $d['id'] ?>" class="btn btn-sm btn-approve"
                               onclick="return confirm('Setujui agenda ini?')">✓ Setujui</a>
                            <a href="?tolak_agenda=<?= $d['id'] ?>" class="btn btn-sm btn-reject"
                               onclick="return confirm('Tolak agenda ini?')">✗ Tolak</a>
                        </div>
                        <?php else: ?>
                        <span style="color:var(--text-dim);font-size:12px">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php
                    endforeach;
                else:
                ?>
                <tr class="empty-row"><td colspan="7">Belum ada agenda kegiatan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}
