<?php
// 이미지 업로드 — 확장자가 아니라 파일 내용(MIME)으로 판별, 2MB 제한
// 파일명: 의미 있는 이름(원본 영문 파일명 또는 상품·페이지 주소) + 짧은 난수 — 이미지 SEO
// PNG·JPG 는 WebP 로 자동 변환(PNG 는 무손실). 공유 이미지(og)는 메신저 호환을 위해 원본 형식 유지
// SVG 는 스크립트를 품을 수 있어 업로드를 받지 않는다(기본 샘플 SVG 는 assets/seed 의 고정 파일)

const UPLOAD_MAX   = 2 * 1024 * 1024;
const UPLOAD_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];

function has_upload(string $field): bool
{
    return isset($_FILES[$field]['error']) && $_FILES[$field]['error'] !== UPLOAD_ERR_NO_FILE;
}

function upload_error(string $field): string
{
    $f = $_FILES[$field] ?? null;
    if (!is_array($f) || !is_int($f['error'] ?? null)) return '잘못된 파일입니다.';
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > UPLOAD_MAX) return '이미지는 2MB 이하만 올릴 수 있습니다.';
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return '이미지 업로드에 실패했습니다. 다시 시도하세요.';
    $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(UPLOAD_TYPES[$mime]) || @getimagesize($f['tmp_name']) === false) return 'JPG, PNG, GIF, WEBP 이미지만 올릴 수 있습니다.';
    return '';
}

// upload_error() 를 먼저 통과시킨 뒤 호출. public/ 기준 경로를 돌려준다
// $hint: 원본 파일명이 한글 등이라 쓸 수 없을 때 대신 쓸 이름(예: e-cancer-cancer-1-hero)
function save_upload(string $field, string $subdir, string $hint = ''): string
{
    $tmp  = $_FILES[$field]['tmp_name'];
    $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $ext  = UPLOAD_TYPES[$mime];
    $dir  = config()['upload_dir'] . '/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $base = upload_basename((string)($_FILES[$field]['name'] ?? ''), $hint ?: $subdir);

    $webp = $subdir !== 'og' ? to_webp($tmp, $mime, $subdir === 'hero') : null;
    if ($webp !== null) {
        $name = "{$base}.webp";
        if (!rename($webp, "{$dir}/{$name}")) throw new RuntimeException("업로드 저장 실패: {$dir}/{$name}");
        @chmod("{$dir}/{$name}", 0644);
    } else {
        $name = "{$base}.{$ext}";
        if (!move_uploaded_file($tmp, "{$dir}/{$name}")) throw new RuntimeException("업로드 저장 실패: {$dir}/{$name}");
    }
    return "uploads/{$subdir}/{$name}";
}

// 검색엔진이 읽을 수 있는 파일명: 영문 소문자·숫자·하이픈 + 난수 8자리(덮어쓰기 방지)
function upload_basename(string $original, string $fallback): string
{
    $slug = fn(string $s) => trim(preg_replace('/-+/', '-', preg_replace('/[^a-z0-9]+/', '-', strtolower($s))), '-');
    $name = $slug(pathinfo($original, PATHINFO_FILENAME));
    if (preg_match_all('/[a-z]/', $name) < 3 || preg_match('/^(img|image|dsc|screenshot|untitled)?-?[0-9-]*$/', $name)) $name = $slug($fallback);
    return substr($name ?: 'image', 0, 60) . '-' . bin2hex(random_bytes(4));
}

// PNG(무손실)·JPG(품질 85, 히어로만) → WebP 임시 파일. 변환하지 않으면 null
function to_webp(string $tmp, string $mime, bool $allowLossy): ?string
{
    if (!function_exists('imagewebp')) return null;
    if ($mime === 'image/png') { $im = @imagecreatefrompng($tmp); $q = defined('IMG_WEBP_LOSSLESS') ? IMG_WEBP_LOSSLESS : 100; }
    elseif ($mime === 'image/jpeg' && $allowLossy) { $im = @imagecreatefromjpeg($tmp); $q = 85; }
    else return null;
    if (!$im) return null;
    imagepalettetotruecolor($im);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    $out = tempnam(sys_get_temp_dir(), 'webp');
    $ok  = imagewebp($im, $out, $q);
    if (!$ok || !filesize($out)) { @unlink($out); return null; }
    return $out;
}

// 업로드했던 파일만 지운다(assets/seed 등 고정 파일은 건드리지 않음)
function delete_upload(?string $path): void
{
    if (!$path || !preg_match('#^uploads/[a-z0-9_-]+/[a-z0-9-]+\.[a-z]+$#', $path)) return;
    $full = dirname(config()['upload_dir']) . '/' . $path;
    if (is_file($full)) unlink($full);
}

// 화면에 쓸 이미지 주소. 허용된 폴더의 상대경로만 통과
function asset_url(?string $path): string
{
    return ($path && preg_match('#^(uploads|assets)/[A-Za-z0-9_./-]+$#', $path) && !str_contains($path, '..')) ? '/' . $path : '';
}

// <img> 크기 속성(width·height) — 레이아웃 흔들림(CLS) 방지. SVG 는 viewBox 로 계산
function img_dims(?string $path): string
{
    $url = asset_url($path);
    if ($url === '') return '';
    $file = dirname(config()['upload_dir']) . $url;
    if (!is_file($file)) return '';
    if (str_ends_with($file, '.svg')) {
        if (!preg_match('/viewBox="[\d.\s-]*?\s([\d.]+)\s+([\d.]+)"/', (string)file_get_contents($file, false, null, 0, 2000), $m)) return '';
        [$w, $h] = [(int)round((float)$m[1]), (int)round((float)$m[2])];
    } else {
        $sz = @getimagesize($file);
        if (!$sz) return '';
        [$w, $h] = $sz;
    }
    return $w && $h ? ' width="' . $w . '" height="' . $h . '"' : '';
}
