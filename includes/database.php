<?php
/**
 * Koneksi PDO — panggil get_pdo() untuk mendapatkan instance tunggal.
 */

function get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        try {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST, DB_NAME, DB_CHARSET
            );
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // Jangan tampilkan detail error ke pengguna
            error_log('DB connection failed: ' . $e->getMessage());
            die('Koneksi database gagal. Hubungi administrator.');
        }
    }

    return $pdo;
}
