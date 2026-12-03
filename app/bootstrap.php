<?php
// 공통 부트스트랩 — 모든 PHP 화면이 가장 먼저 require
// 보안 헤더, 오류 처리, 세션, DB, 출력 이스케이프, CSRF, 관리자 인증, 로그인 시도 제한

declare(strict_types=1);
date_default_timezone_set('Asia/Seoul');

function config(): array
{
    static $config = null;
    return $config ??= require __DIR__ . '/config.php';
}

// ---------- 보안 헤더 ----------
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');   // 관리자 미리보기 iframe 은 같은 출처만 허용

// ---------- 예상하지 못한 오류: 상세는 서버 로그에만 ----------
set_exception_handler(function (Throwable $e): void {
    error_log((string)$e);
    if (!headers_sent()) http_response_code(500);
    echo '일시적인 오류가 발생했습니다. 잠시 후 다시 시도하세요.';
});

// ---------- 세션 ----------
if (!defined('NO_SESSION')) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_name('HWBRIDGE');
    session_start();
}

// ---------- DB ----------
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $c   = config()['db'];
    $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}

// ---------- 출력·입력 ----------
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// 요청 값은 문자열로만 받는다(배열 주입 차단)
function param(array $src, string $key, string $default = ''): string
{
    $v = $src[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

// 줄바꿈 구분 텍스트 ↔ 배열 (빈 줄 제외)
function lines(?string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)$text)), fn($l) => $l !== ''));
}

// [ ... ] 전체가 대괄호면 '미입력'
function is_placeholder(?string $s): bool
{
    return (bool)preg_match('/^\[[^\]]*\]$/u', trim((string)$s));
}

const SLUG_PATTERN = '/^[A-Za-z0-9_-]{1,40}$/';

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

// 다음 화면에 한 번 보여줄 안내 메시지
function flash(?string $message = null, string $type = 'success'): ?array
{
    if ($message !== null) { $_SESSION['flash'] = ['message' => $message, 'type' => $type]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function require_csrf(): void
{
    if (!hash_equals(csrf_token(), param($_POST, 'csrf'))) {
        http_response_code(403);
        exit('요청이 만료되었습니다. 화면을 새로고침한 뒤 다시 시도하세요.');
    }
}

// ---------- 관리자 인증 ----------
function current_admin(): ?array
{
    return $_SESSION['admin'] ?? null;
}

function require_admin(): array
{
    $a = current_admin();
    if (!$a) redirect('/admin/login.php?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/admin/'));
    return $a;
}

// ---------- 로그인 시도 제한: 같은 IP 15분 5회 ----------
const THROTTLE_MAX = 5;
const THROTTLE_WINDOW = 900;

function throttle_key(string $target): string
{
    return $target . ':' . ($_SERVER['REMOTE_ADDR'] ?? '');
}

function is_throttled(string $key): bool
{
    $s = db()->prepare('SELECT fails, first_at FROM login_attempts WHERE attempt_key = ?');
    $s->execute([$key]);
    $r = $s->fetch();
    return $r && time() - (int)$r['first_at'] < THROTTLE_WINDOW && (int)$r['fails'] >= THROTTLE_MAX;
}

function record_failure(string $key): void
{
    $now = time();
    $s   = db()->prepare('SELECT first_at FROM login_attempts WHERE attempt_key = ?');
    $s->execute([$key]);
    $first = $s->fetchColumn();
    if ($first === false || $now - (int)$first >= THROTTLE_WINDOW) {
        db()->prepare('REPLACE INTO login_attempts (attempt_key, fails, first_at) VALUES (?, 1, ?)')->execute([$key, $now]);
    } else {
        db()->prepare('UPDATE login_attempts SET fails = fails + 1 WHERE attempt_key = ?')->execute([$key]);
    }
}

function clear_failures(string $key): void
{
    db()->prepare('DELETE FROM login_attempts WHERE attempt_key = ?')->execute([$key]);
}

require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/schema_types.php';
require_once __DIR__ . '/seo.php';
