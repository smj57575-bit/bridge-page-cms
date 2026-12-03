<?php
// 설정 — 환경변수가 있으면 우선, 없으면 로컬 개발용 기본값
// DB 비밀번호는 코드에 적지 않고 웹 루트(public/) 밖 storage/.db_password 에 한 줄로 둔다

$storage  = dirname(__DIR__) . '/storage';
$password = getenv('BRIDGE_DB_PASS');
if ($password === false || $password === '') {
    $file     = $storage . '/.db_password';
    $password = is_readable($file) ? trim((string)file_get_contents($file)) : '';
}

return [
    'db' => [
        'host' => getenv('BRIDGE_DB_HOST') ?: '127.0.0.1',
        'port' => (int)(getenv('BRIDGE_DB_PORT') ?: 3306),
        'name' => getenv('BRIDGE_DB_NAME') ?: 'bridge',
        'user' => getenv('BRIDGE_DB_USER') ?: 'bridge',   // 프로그램용 계정: 데이터 읽기·쓰기만
        'pass' => $password,
    ],
    // 업로드 이미지 저장 위치(웹 루트 안) — DB 에는 public/ 기준 상대경로를 넣는다
    'upload_dir' => dirname(__DIR__) . '/public/uploads',
];
