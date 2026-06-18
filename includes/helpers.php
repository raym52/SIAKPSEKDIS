<?php
/**
 * Fungsi-fungsi utilitas umum
 */

// ── Sanitasi ──────────────────────────────────────────────────────────────────

/**
 * Bersihkan string dari tag HTML dan whitespace, lalu escape untuk output.
 */
function clean(string $val): string
{
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

/**
 * Highlight keyword dalam teks untuk hasil pencarian.
 */
function highlight(string $text, string $keyword): string
{
    $safe_text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

    if ($keyword === '') {
        return $safe_text;
    }

    $safe_kw = preg_quote(htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'), '/');
    return preg_replace(
        "/($safe_kw)/i",
        '<mark class="highlight">$1</mark>',
        $safe_text
    );
}

// ── Navigasi ──────────────────────────────────────────────────────────────────

function redirect(string $url): never
{
    header("Location: $url");
    exit;
}

// ── CSRF ──────────────────────────────────────────────────────────────────────

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
}

// ── Badge status ──────────────────────────────────────────────────────────────

function badge_surat(string $status): string
{
    return match ($status) {
        'Menunggu Disposisi' => '<span class="badge badge-waiting">Menunggu</span>',
        'Disposisi ke Kadis' => '<span class="badge badge-disposisi">Ke Kadis</span>',
        'Dikembalikan Kadis' => '<span class="badge badge-kembali">Dikembalikan</span>',
        default              => '<span class="badge badge-done">Selesai</span>',
    };
}

function badge_agenda(string $status): string
{
    return match ($status) {
        'Menunggu Persetujuan' => '<span class="badge badge-waiting">Menunggu</span>',
        'Disetujui Kadis'      => '<span class="badge badge-done">Disetujui</span>',
        default                => '<span class="badge badge-reject">Ditolak</span>',
    };
}

// ── Flash message ─────────────────────────────────────────────────────────────

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type']    = $type;
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash_message'])) {
        return null;
    }

    $flash = [
        'message' => $_SESSION['flash_message'],
        'type'    => $_SESSION['flash_type'] ?? 'success',
    ];

    unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    return $flash;
}
