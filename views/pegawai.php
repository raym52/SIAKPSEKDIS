<?php
/**
 * View dashboard Pegawai
 */
function render_pegawai(PDO $pdo, array $filter, ?array $edit_surat): void
{
    [$where_sql, $params] = build_surat_where($filter);
    $is_edit = $edit_surat !== null;
    ?>

    <!-- ── Form input / edit surat ── -->
    <div class="section-header">
        <div class="section-title"><?= $is_edit ? 'Edit Surat' : 'Input Surat Baru' ?></div>
    </div>

    <div class="form-card">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <?php if ($is_edit): ?>
            <input type="hidden" name="id" value="<?= (int) $edit_surat['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Nomor Surat</label>
                    <input type="text" name="nomor_surat" class="form-control"
                           placeholder="Contoh: 001/DISPERKIM/VI/2025"
                           value="<?= $is_edit ? clean($edit_surat['nomor_surat']) : '' ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Pengirim</label>
                    <input type="text" name="pengirim" class="form-control"
                           placeholder="Nama instansi / pengirim"
                           value="<?= $is_edit ? clean($edit_surat['pengirim']) : '' ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Surat</label>
                    <input type="date" name="tanggal" class="form-control"
                           value="<?= $is_edit ? $edit_surat['tanggal'] : '' ?>" required>
                </div>
                <div class="form-group full">
                    <label class="form-label">Perihal Surat</label>
                    <textarea name="perihal" class="form-control"
                              placeholder="Deskripsi singkat isi surat" required><?=
                        $is_edit ? clean($edit_surat['perihal']) : ''
                    ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <?php if ($is_edit): ?>
                <button type="submit" name="update_surat" class="btn btn-primary">💾 Simpan Perubahan</button>
                <a href="?" class="btn btn-ghost">Batal</a>
                <?php else: ?>
                <button type="submit" name="simpan_surat" class="btn btn-primary">+ Simpan Surat</button>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- ── Daftar surat ── -->
    <div id="daftar-surat" class="section-header">
        <div class="section-title">Daftar Surat Masuk</div>
    </div>

    <?php render_filter_surat($filter); ?>

    <div class="table-card">
        <?php
        $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM surat $where_sql");
        $count_stmt->execute($params);
        $jumlah = (int) $count_stmt->fetchColumn();
        $suffix = is_filter_active($filter) ? ' (filter aktif)' : ' tercatat';
        ?>
        <div class="table-toolbar">
            <span><?= $jumlah ?> surat ditemukan<?= $suffix ?></span>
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
                $stmt = $pdo->prepare("SELECT * FROM surat $where_sql ORDER BY id DESC");
                $stmt->execute($params);
                $rows = $stmt->fetchAll();

                if ($rows):
                    foreach ($rows as $d):
                ?>
                <tr>
                    <td class="td-id"><?= $d['id'] ?></td>
                    <td class="td-num"><?= highlight($d['nomor_surat'], $filter['nomor']) ?></td>
                    <td><?= highlight($d['pengirim'], $filter['pengirim']) ?></td>
                    <td><?= date('d/m/Y', strtotime($d['tanggal'])) ?></td>
                    <td><?= clean($d['perihal']) ?></td>
                    <td><?= badge_surat($d['status']) ?></td>
                    <td>
                        <div class="td-actions">
                            <a href="?edit_surat=<?= $d['id'] ?>" class="btn btn-sm btn-edit">Edit</a>
                            <a href="?hapus_surat=<?= $d['id'] ?>" class="btn btn-sm btn-delete"
                               onclick="return confirm('Hapus surat ini?')">Hapus</a>
                        </div>
                    </td>
                </tr>
                <?php
                    endforeach;
                else:
                ?>
                <tr class="empty-row"><td colspan="7">Tidak ada surat yang cocok dengan pencarian.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ── Agenda kegiatan (read-only) ── -->
    <div id="agenda" class="section-header">
        <div class="section-title">Agenda Kegiatan</div>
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
                        <th>Penanggung Jawab</th><th>Tanggal</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $rows = $pdo->query("SELECT * FROM kegiatan ORDER BY tanggal ASC")->fetchAll();
                if ($rows):
                    foreach ($rows as $ag):
                ?>
                <tr>
                    <td class="td-id"><?= $ag['id'] ?></td>
                    <td class="td-num"><?= clean($ag['nomor_surat'] ?? '-') ?></td>
                    <td><?= clean($ag['nama_kegiatan']) ?></td>
                    <td><?= clean($ag['penanggung_jawab']) ?></td>
                    <td><?= date('d/m/Y', strtotime($ag['tanggal'])) ?></td>
                    <td><?= badge_agenda($ag['status']) ?></td>
                </tr>
                <?php
                    endforeach;
                else:
                ?>
                <tr class="empty-row"><td colspan="6">Belum ada agenda kegiatan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}
