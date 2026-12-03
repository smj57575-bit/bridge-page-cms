<?php
// 상품·변형·카드·FAQ·후기 — 조회, 저장, 페이지 데이터 조립

// ---------- 조회 ----------
function products_all(): array
{
    return db()->query('SELECT * FROM products ORDER BY sort_order, id')->fetchAll();
}

function product_by_id(int $id): ?array
{
    $s = db()->prepare('SELECT * FROM products WHERE id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

function product_by_slug(string $slug): ?array
{
    $s = db()->prepare('SELECT * FROM products WHERE slug = ?');
    $s->execute([$slug]);
    return $s->fetch() ?: null;
}

function variants_of(int $productId): array
{
    $s = db()->prepare('SELECT * FROM variants WHERE product_id = ? ORDER BY sort_order, id');
    $s->execute([$productId]);
    return $s->fetchAll();
}

function variant_by_id(int $id): ?array
{
    $s = db()->prepare('SELECT * FROM variants WHERE id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

function children(string $table, string $fk, int $id): array
{
    // $table·$fk 는 코드에서만 넘긴다(사용자 입력 아님)
    $s = db()->prepare("SELECT * FROM {$table} WHERE {$fk} = ? ORDER BY sort_order, id");
    $s->execute([$id]);
    return $s->fetchAll();
}

function cards_of(int $variantId): array   { return children('variant_cards', 'variant_id', $variantId); }
function faqs_of(int $variantId): array    { return children('variant_faqs', 'variant_id', $variantId); }
function reviews_of(int $productId): array { return children('product_reviews', 'product_id', $productId); }

// 하위 목록을 통째로 교체(정렬 순서 = 입력 순서)
function replace_children(string $table, string $fk, int $id, array $columns, array $rows): void
{
    db()->prepare("DELETE FROM {$table} WHERE {$fk} = ?")->execute([$id]);
    if (!$rows) return;
    $cols = implode(', ', $columns);
    $qs   = implode(', ', array_fill(0, count($columns), '?'));
    $stmt = db()->prepare("INSERT INTO {$table} ({$fk}, sort_order, {$cols}) VALUES (?, ?, {$qs})");
    foreach (array_values($rows) as $i => $row) {
        $stmt->execute(array_merge([$id, $i], array_map(fn($c) => $row[$c] ?? '', $columns)));
    }
}

// 폼의 반복 입력(name="cards[question][]" 등)을 행 배열로. 첫 번째 열이 비면 그 행은 버린다
function rows_from_post(string $group, array $columns): array
{
    $src  = $_POST[$group] ?? [];
    $rows = [];
    if (!is_array($src)) return $rows;
    $count = is_array($src[$columns[0]] ?? null) ? count($src[$columns[0]]) : 0;
    for ($i = 0; $i < $count; $i++) {
        $row = [];
        foreach ($columns as $c) {
            $v       = $src[$c][$i] ?? '';
            $row[$c] = is_string($v) ? trim($v) : '';
        }
        if ($row[$columns[0]] !== '') $rows[] = $row;
    }
    return $rows;
}

// ---------- 가입 후기(상품 단위 — 상품 설정·페이지 편집 어디서 저장해도 같은 값) ----------
const REVIEW_NOTE_DEFAULT = '※ {상품명} 상품 페이지에 등록된 가입 후기 중 일부이며({기준일} 기준), 작성자가 쓴 원문 그대로 게재했습니다.';
const REVIEW_FIELDS = [
    'body' => ['후기 원문', 'input', 500, '오탈자·띄어쓰기까지 상품 페이지 원문 그대로', 'req'],
    'meta' => ['작성자 정보', 'input', 100, '예: 40대 여성 · 2026.08 (이름은 쓰지 않아요)', 'opt'],
];

function review_note(array $p): string
{
    $tpl = trim($p['reviews_note']) !== '' ? $p['reviews_note'] : REVIEW_NOTE_DEFAULT;
    $out = strtr($tpl, ['{상품명}' => $p['name'], '{기준일}' => $p['reviews_as_of'] ?: '-']);
    return $p['reviews_note_extra'] ? $out . ' ' . $p['reviews_note_extra'] : $out;
}

// POST 에서 후기 설정을 읽어 검증. 반환 [상품 컬럼 값, 후기 행], 오류는 $errors 에
function reviews_from_post(array &$errors): array
{
    $cols = [
        'reviews_enabled'  => param($_POST, 'reviews_enabled') === '1' ? 1 : 0,
        'reviews_title'    => mb_substr(param($_POST, 'reviews_title'), 0, 60) ?: '가입 후기',
        'reviews_as_of'    => mb_substr(param($_POST, 'reviews_as_of'), 0, 20),
        'reviews_note'     => mb_substr(param($_POST, 'reviews_note'), 0, 400),
        'reviews_autoplay' => param($_POST, 'reviews_autoplay') === '1' ? 1 : 0,
        'reviews_speed'    => max(3, min(12, (int)param($_POST, 'reviews_speed', '6'))),
    ];
    if ($cols['reviews_note'] === REVIEW_NOTE_DEFAULT) $cols['reviews_note'] = '';
    $rows = rows_from_post('reviews', array_keys(REVIEW_FIELDS));
    if (count($rows) > 20) $errors[] = '가입 후기는 20개까지 넣을 수 있어요.';
    return [$cols, $rows];
}

function save_reviews(int $productId, array $cols, array $rows): void
{
    db()->prepare('UPDATE products SET ' . implode(', ', array_map(fn($c) => "{$c} = ?", array_keys($cols))) . ' WHERE id = ?')
        ->execute([...array_values($cols), $productId]);
    replace_children('product_reviews', 'product_id', $productId, array_keys(REVIEW_FIELDS), $rows);
}

// ---------- 상품 포인트 컬러 → CSS 변수 ----------
// CTA·주요 버튼은 OO생명 주컬러(#FA6600, bridge.css)로 고정.
// 상품 키컬러는 히어로 배경 색조, 질문 칩, 카드 뒷면, 후기 인용부호 같은 포인트에만 쓴다
function theme_vars(string $hex): array
{
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) return [];
    $rgb = array_map(fn($i) => hexdec(substr($hex, $i, 2)), [1, 3, 5]);
    $mix = fn(int $target, float $k): string => '#' . implode('', array_map(fn($v) => sprintf('%02x', (int)round($v * (1 - $k) + $target * $k)), $rgb));
    return [
        '--accent'         => $hex,
        '--accent-tint-5'  => $mix(255, 0.95),
        '--accent-tint-10' => $mix(255, 0.90),
        '--accent-tint-20' => $mix(255, 0.80),
        '--accent-border'  => $mix(255, 0.72),
        '--accent-text'    => $mix(0, 0.30),   // 흰 배경 위 텍스트용으로 어둡게
    ];
}

// ---------- 공개 페이지용 데이터 조립 ----------
// $includeInactive: 관리자 미리보기면 비공개 상품·변형도 보여준다
function load_page(?string $productSlug, ?string $stageSlug, bool $includeInactive): ?array
{
    $set = settings();
    $slug = ($productSlug !== null && preg_match(SLUG_PATTERN, $productSlug)) ? $productSlug : $set['default_product'];
    $product = $slug !== '' ? product_by_slug($slug) : null;
    if (!$product) {
        // 기본 상품이 없으면 공개된 첫 상품
        foreach (products_all() as $p) if ($includeInactive || $p['is_active']) { $product = $p; break; }
    }
    if (!$product || (!$product['is_active'] && !$includeInactive)) return null;

    $variants = array_values(array_filter(variants_of((int)$product['id']), fn($v) => $includeInactive || $v['is_active']));
    if (!$variants) return null;

    $variant = null;
    if ($stageSlug !== null && preg_match(SLUG_PATTERN, $stageSlug)) {
        foreach ($variants as $v) if ($v['slug'] === $stageSlug) $variant = $v;
    }
    if (!$variant) {
        foreach ($variants as $v) if ((int)$v['id'] === (int)$product['default_variant_id']) $variant = $v;
    }
    $variant ??= $variants[0];

    $noticeSrc = $variant['notice_override'] ? $variant : $product;
    return [
        'settings' => $set,
        'product'  => $product,
        'variant'  => $variant,
        'variants' => $variants,
        'cards'    => array_slice(cards_of((int)$variant['id']), 0, 3),
        'faqs'     => faqs_of((int)$variant['id']),
        'reviews'  => reviews_of((int)$product['id']),
        'show_reviews' => (bool)($product['reviews_enabled'] && $variant['show_reviews']),
        'notice'   => [
            'lines'       => array_merge(lines($noticeSrc['notice_lines']), lines($noticeSrc['notice_conditional']), lines($set['common_notice'])),
            'expandable'  => lines($noticeSrc['notice_expandable']),
            'approval'    => array_values(array_filter([$product['compliance_number'], $product['approval_number']])),
        ],
        'cta' => [
            'top'           => $set['cta_top'],
            'card'          => $set['cta_card'],
            'floating'      => $set['cta_floating'],
            'floating_aria' => $set['cta_floating_aria'],
            'href'          => cta_href($product['calculation_url'], $set['allowed_utm']),
        ],
    ];
}

// CTA 주소: https 만 허용하고, 허용목록의 UTM 만 이어 붙인다
function cta_href(string $base, string $allowedUtm): string
{
    if (!preg_match('#^https://#i', $base) || filter_var($base, FILTER_VALIDATE_URL) === false) return '';
    $parts = parse_url($base);
    parse_str($parts['query'] ?? '', $query);
    foreach (array_filter(array_map('trim', explode(',', $allowedUtm))) as $k) {
        $v = param($_GET, $k);
        if ($v !== '' && !isset($query[$k])) $query[$k] = mb_substr($v, 0, 100);
    }
    $url = strtok($base, '?#');
    return $url . ($query ? '?' . http_build_query($query) : '') . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
}

// 미입력([ ... ]) 항목 수 — 관리자 목록·미리보기 경고용
function count_placeholders(array $page): int
{
    $texts = [$page['variant']['hero_title'], $page['variant']['hero_subtitle'], $page['variant']['key_summary'], $page['variant']['image_alt']];
    foreach ($page['cards'] as $c) array_push($texts, $c['question'], $c['answer'], $c['conditions']);
    foreach ($page['faqs'] as $f) array_push($texts, $f['question'], $f['answer']);
    $texts = array_merge($texts, $page['notice']['lines'], $page['notice']['expandable'], $page['notice']['approval']);
    $n = count(array_filter($texts, 'is_placeholder'));
    if ($page['show_reviews'] && !$page['reviews']) $n++;
    if ($page['cta']['href'] === '') $n++;
    return $n;
}

function public_url(array $product, ?array $variant = null): string
{
    $q = ['product' => $product['slug']];
    if ($variant) $q['stage'] = $variant['slug'];
    return '/?' . http_build_query($q);
}

// ---------- 성과 집계(최근 N일) ----------
function stats_by_variant(int $days = 30): array
{
    $s = db()->prepare("
        SELECT variant_id,
               SUM(event_name = 'page_view') AS views,
               SUM(event_name = 'cta_click') AS clicks,
               SUM(event_name = 'card_open') AS cards,
               SUM(event_name = 'faq_open')  AS faqs
        FROM events WHERE created_at >= (NOW() - INTERVAL ? DAY)
        GROUP BY variant_id");
    $s->execute([$days]);
    $out = [];
    foreach ($s->fetchAll() as $r) $out[(int)$r['variant_id']] = array_map('intval', $r);
    return $out;
}
