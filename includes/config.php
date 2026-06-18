<?php
/**
 * Konfigurasi aplikasi SIAKPSEKDIS
 */

define('DB_HOST',   'localhost');
define('DB_NAME',   'disposisi_monitoring');
define('DB_USER',   'root');
define('DB_PASS',   '');
define('DB_CHARSET','utf8mb4');

define('ROLE_LABELS', [
    'pegawai'    => 'Pegawai',
    'sekretaris' => 'Sekretaris',
    'kadis'      => 'Kepala Dinas',
]);

define('ALLOWED_ROLES', ['pegawai', 'sekretaris', 'kadis']);

define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SECONDS', 300); // 5 menit
