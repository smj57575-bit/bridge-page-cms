<?php
// 측정 이벤트 수신 — bridge.js 가 sendBeacon 으로 보낸다
// 존재하는 상품·변형, 허용된 이벤트 이름만 저장. 개인 식별 정보(IP·쿠키)는 저장하지 않는다

define('NO_SESSION', true);
require __DIR__ . '/../app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$event = param($_POST, 'event');
if (!in_array($event, ['page_view', 'cta_click', 'card_open', 'faq_open'], true)) { http_response_code(204); exit; }

$productId = (int)param($_POST, 'product_id');
$variantId = (int)param($_POST, 'variant_id');
$check = db()->prepare('SELECT 1 FROM variants v JOIN products p ON p.id = v.product_id WHERE v.id = ? AND p.id = ? AND v.is_active = 1 AND p.is_active = 1');
$check->execute([$variantId, $productId]);
if (!$check->fetchColumn()) { http_response_code(204); exit; }

$cut = fn(string $k, int $n = 100) => mb_substr(param($_POST, $k), 0, $n);
$placement = preg_match('/^[a-z0-9_]{0,40}$/', param($_POST, 'placement')) ? param($_POST, 'placement') : '';

db()->prepare('INSERT INTO events (product_id, variant_id, event_name, placement, utm_source, utm_medium, utm_campaign, utm_content) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([$productId, $variantId, $event, $placement, $cut('utm_source'), $cut('utm_medium'), $cut('utm_campaign'), $cut('utm_content')]);

http_response_code(204);
