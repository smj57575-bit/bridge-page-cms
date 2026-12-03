<?php
// 개발 서버 라우터 — php -S localhost:8200 -t public public/router.php
// 웹 루트는 public/ 이라 app/·database/·storage/ 는 처음부터 밖에 있다.
// 여기서는 업로드 폴더에서 이미지 외 파일 실행을 막고, 숨김 파일을 404 로 처리한다

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

if (str_contains($path, '/.') || $path === '/router.php') {
    http_response_code(404);
    exit('Not Found');
}
if (str_starts_with($path, '/uploads/') && !preg_match('#^/uploads/[a-z0-9_-]+/[a-z0-9-]+\.(jpg|png|gif|webp)$#', $path)) {
    http_response_code(404);
    exit('Not Found');
}
if ($path === '/admin') { header('Location: /admin/'); exit; }

return false;   // 나머지는 내장 서버가 파일(.php 는 실행)을 그대로 처리
