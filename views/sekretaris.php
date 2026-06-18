<?php
/**
 * View dashboard Sekretaris
 */
function render_sekretaris(PDO $pdo, array $filter, ?array $edit_agenda): void
{
    [$where_sql, $params] = build_surat_where($filter);
    $is_edit = $edit_agenda !== null;
    ?>

    <!-- ── Alur disposisi ── -->
    <div class="alur-banner">
        <span>📋 Alur Disposisi Surat:</span>
        <span class="alur-step">📥 Masuk</span>
        <span class="alur-arrow">→</span>
        <span class="alur-step" style="color:var(--purple)">
            📤 Disposisi ke Kadis <em style="font-weight:400">(klik manual)</em>
        </span>
        <span class="alur-arrow">→</span>
        <span class="alur-step" style="color:#065F46">
            ✅ Selesai <em style="font-weight:400">(diputuskan Kadis)</em>
        </span>
    </div>

    <div class="section-header">
        <div class="section-title">Surat Masuk — Kelola Disposisi</div>
    </div>

    <?php render_filter_surat($filter); ?>

    <!-- ── Menunggu disposisi ── -->
    <?php if (!$filter['status'] || $filter['status'] === 'Menunggu Disposisi'): ?>
    <?php
    $tunggu = (int) $pdo->query("SELECT COUNT(*) FROM surat WHERE status='Menunggu Disposisi'")->fetchColumn();
    ?>
    <div style="font-size:13px;font-weight:700;color:var(--amber);margin-bottom:8px;display:flex;align-items:center;gap:6px;">
        ⏳ Surat Menunggu Disposisi
        <span style="background:var(--accent-pale);border:1px solid #FCD34D;color:#92400E;border-radius:50px;padding:2px 10px;font-size:11px;">
            <?= $tunggu ?> surat
        </span>
    </div>

    <div class="table-card" style="margin-bottom:18px">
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
                $extra = [];
                $ep    = ["status='Menunggu Disposisi'"];
                if ($filter['nomor'])    { $ep[] = 'nomor_surat LIKE ?'; $extra[] = "%{$filter['nomor']}%"; }
                if ($filter['pengirim']) { $ep[] = 'pengirim LIKE ?';    $extra[] = "%{$filter['pengirim']}%"; }
                if ($filter['dari'])     { $ep[] = 'tanggal >= ?';        $extra[] = $filter['dari']; }
                if ($filter['sampai'])   { $ep[] = 'tanggal <= ?';        $extra[] = $filter['sampai']; }

                $stmt = $pdo->prepare("SELECT * FROM surat WHERE " . implode(' AND ', $ep) . " ORDER BY id DESC");
                $stmt->execute($extra);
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
                    <td><span class="badge badge-waiting">Menunggu</span></td>
                    <td>
                        <div class="td-actions">
                            <a href="?disposisi_kadis=<?= $s['id'] ?>" class="btn btn-sm btn-disposisi"
                               onclick="return confirm('Kirim surat ini ke Kepala Dinas?')">
                               📤 Disposisi ke Kadis
                            </a>
                        </div>
                    </td>
                </tr>
                <?php
                    endforeach;
                else:
                ?>
                <tr class="empty-row"><td colspan="7">Tidak ada surat yang menunggu disposisi.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── Dikembalikan Kadis ── -->
    <?php
    $jml_kembali = (int) $pdo->query("SELECT COUNT(*) FROM surat WHERE status='Dikembalikan Kadis'")->fetchColumn();
    if ($jml_kembali > 0 && (!$filter['status'] || $filter['status'] === 'Dikembalikan Kadis')):
    ?>
    <div style="font-size:13px;font-weight:700;color:#C2410C;margin-bottom:8px;display:flex;align-items:center;gap:6px;">
        🔄 Dikembalikan oleh Kepala Dinas
        <span style="background:#FFF7ED;border:1px solid #FED7AA;color:#C2410C;border-radius:50px;padding:2px 10px;font-size:11px;">
            <?= $jml_kembali ?> surat
        </span>
    </div>

    <div class="table-card" style="margin-bottom:18px">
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
                $rows = $pdo->query("SELECT * FROM surat WHERE status='Dikembalikan Kadis' ORDER BY id DESC")->fetchAll();
                foreach ($rows as $s):
                ?>
                <tr>
                    <td class="td-id"><?= $s['id'] ?></td>
                    <td class="td-num"><?= clean($s['nomor_surat']) ?></td>
                    <td><?= clean($s['pengirim']) ?></td>
                    <td><?= date('d/m/Y', strtotime($s['tanggal'])) ?></td>
                    <td><?= clean($s['perihal']) ?></td>
                    <td><span class="badge badge-kembali">Dikembalikan</span></td>
                    <td>
                        <div class="td-actions">
                            <a href="?disposisi_kadis=<?= $s['id'] ?>" class="btn btn-sm btn-disposisi"
                               onclick="return confirm('Kirim ulang surat ini ke Kepala Dinas?')">
                               📤 Kirim Ulang ke Kadis
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── Rekap semua surat ── -->
    <div style="font-size:13px;font-weight:700;color:var(--text-muted);margin-bottom:8px">📂 Rekap Semua Surat</div>
    <div class="table-card">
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

    <!-- ── Form agenda ── -->
    <div id="agenda" class="section-header">
        <div class="section-title"><?= $is_edit ? 'Edit Agenda' : 'Input Agenda Kegiatan' ?></div>
    </div>

    <div class="form-card">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <?php if ($is_edit): ?>
            <input type="hidden" name="id" value="<?= (int) $edit_agenda['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Nomor Surat Terkait</label>
                    <input type="text" name="nomor_surat_agenda" class="form-control"
                           placeholder="Contoh: 001/DISPERKIM/VI/2025"
                           value="<?= $is_edit ? clean($edit_agenda['nomor_surat'] ?? '') : '' ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Kegiatan</label>
                    <input type="text" name="nama_kegiatan" class="form-control"
                           placeholder="Contoh: Rapat Koordinasi"
                           value="<?= $is_edit ? clean($edit_agenda['nama_kegiatan']) : '' ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Penanggung Jawab</label>
                    <input type="text" name="penanggung_jawab" class="form-control"
                           placeholder="Nama / jabatan"
                           value="<?= $is_edit ? clean($edit_agenda['penanggung_jawab']) : '' ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Kegiatan</label>
                    <input type="date" name="tanggal" class="form-control"
                           value="<?= $is_edit ? $edit_agenda['tanggal'] : '' ?>" required>
                </div>
            </div>

            <div class="form-actions">
                <?php if ($is_edit): ?>
                <button type="submit" name="update_agenda" class="btn btn-primary">💾 Simpan Perubahan</button>
                <a href="?" class="btn btn-ghost">Batal</a>
                <?php else: ?>
                <button type="submit" name="simpan_agenda" class="btn btn-primary">+ Tambah Agenda</button>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- ── Tabel agenda ── -->
    <div class="section-header">
        <div class="section-title">Daftar Agenda Kegiatan</div>
    </div>

    <div class="table-card">
        <div class="table-toolbar">
            <span><?= (int) $pdo->query("SELECT COUNT(*) FROM kegiatan")->fetchColumn() ?> agenda terdaftar</span>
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
                        <div class="td-actions">
                            <a href="?edit_agenda=<?= $d['id'] ?>" class="btn btn-sm btn-edit">Edit</a>
                            <a href="?hapus_agenda=<?= $d['id'] ?>" class="btn btn-sm btn-delete"
                               onclick="return confirm('Hapus agenda ini?')">Hapus</a>
                        </div>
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
