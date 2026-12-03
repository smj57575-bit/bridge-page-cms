<?php
// 관리자 공통 레이아웃 — 왼쪽 사이드바 + 본문. admin_header('제목', '메뉴키') … admin_footer()
// 화면 부품: 토스트(저장 결과), 스위치, 글자수 카운터, 이미지 칸, 반복 입력, 점검 목록

function icon(string $name): string
{
    $p = [
        'home'     => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'pages'    => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
        'copy'     => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'check'    => '<path d="m5 12 5 5 9-10"/>',
        'alert'    => '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>',
        'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
        'logout'   => '<path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 17l5-5-5-5M15 12H4"/>',
        'chart'    => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'eye'      => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'back'     => '<path d="M15 18l-6-6 6-6"/>',
        'trash'    => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/>',
    ][$name] ?? '';
    return '<svg class="ic" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p . '</svg>';
}

function admin_header(string $title, string $active = '', bool $bare = false): void
{
    $admin = current_admin();
    $flash = flash();
    $menu  = [
        'dashboard' => ['/admin/', '홈', 'home'],
        'pages'     => ['/admin/pages.php', '페이지 관리', 'pages'],
        'settings'  => ['/admin/settings.php', '공통 설정', 'settings'],
        'account'   => ['/admin/account.php', '계정', 'user'],
    ];
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Robots-Tag: noindex');
    ?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · 브릿지페이지 관리자</title>
<link rel="stylesheet" href="/assets/admin.css?v=<?= filemtime(dirname(__DIR__) . '/public/assets/admin.css') ?>">
</head>
<body class="<?= $bare || !$admin ? 'is-bare' : '' ?>">
<a class="skip" href="#main">본문 바로가기</a>
<?php if ($admin && !$bare): ?>
<aside class="sb" aria-label="관리자 메뉴">
  <?php $sbSet = settings(); $sbLogo = asset_url($sbSet['brand_logo_path']); ?>
  <a class="sb-logo" href="/admin/" aria-label="<?= e($sbSet['brand_name']) ?> 브릿지페이지 관리자 홈">
    <?php if ($sbLogo): ?><img class="sb-ci" src="<?= e($sbLogo) ?>" alt="<?= e($sbSet['brand_logo_alt'] ?: $sbSet['brand_name']) ?>"><?php else: ?><span class="sb-mark">B</span><?php endif ?>
    <small>브릿지페이지 · 광고 랜딩 관리</small>
  </a>
  <nav class="sb-nav">
    <?php foreach ($menu as $key => [$href, $label, $ic]): ?>
      <a href="<?= $href ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= $label ?></span></a>
    <?php endforeach ?>
  </nav>
  <div class="sb-foot">
    <div class="sb-user"><span class="sb-avatar"><?= e(mb_substr($admin['display_name'] ?: $admin['username'], 0, 1)) ?></span><span><?= e($admin['display_name'] ?: $admin['username']) ?><small><?= e($admin['username']) ?></small></span></div>
    <form method="post" action="/admin/logout.php"><?= csrf_field() ?><button type="submit" class="sb-logout" title="로그아웃" aria-label="로그아웃"><?= icon('logout') ?></button></form>
  </div>
</aside>
<?php endif ?>
<main class="main" id="main" tabindex="-1">
  <?php if ($flash): ?><div class="toast is-<?= e($flash['type']) ?>" role="status" data-toast><?= icon($flash['type'] === 'error' ? 'alert' : 'check') ?><span><?= e($flash['message']) ?></span></div><?php endif ?>
    <?php
}

function admin_footer(): void
{
    ?>
</main>
<script src="/assets/admin.js?v=<?= filemtime(dirname(__DIR__) . '/public/assets/admin.js') ?>" defer></script>
</body>
</html>
    <?php
}

// 페이지 머리: 뒤로가기 · 제목 · 설명 · 오른쪽 버튼들
function page_head(string $title, string $desc = '', string $actions = '', string $back = '', string $backLabel = ''): string
{
    return '<header class="ph-head">'
        . ($back ? '<a class="ph-back" href="' . e($back) . '">' . icon('back') . e($backLabel) . '</a>' : '')
        . '<div class="ph-row"><div><h1>' . e($title) . '</h1>' . ($desc ? '<p class="ph-desc">' . $desc . '</p>' : '') . '</div>'
        . ($actions ? '<div class="ph-actions">' . $actions . '</div>' : '') . '</div></header>';
}

function form_errors(array $errors): string
{
    if (!$errors) return '';
    return '<div class="callout is-error" role="alert">' . icon('alert') . '<div><b>저장하지 못했어요. 아래 내용을 확인해 주세요.</b><ul>'
        . implode('', array_map(fn($m) => '<li>' . e($m) . '</li>', $errors)) . '</ul></div></div>';
}

// 텍스트 입력칸. $o: type, max, min(권장 최소), rec(권장 최대), help, placeholder, required, mark(필수 표시만·서버 검사), rows, id, ph(미입력 강조)
// 라벨: "태그::설명" 형식이면 태그 이름을 코드 글꼴로 표시
function label_html(string $label): string
{
    if (!str_contains($label, '::')) return e($label);
    [$code, $text] = explode('::', $label, 2);
    // 사람이 읽는 이름을 앞에, 태그 이름은 옅은 작은 글씨로 (기술 용어가 먼저 눈에 띄지 않게)
    return e($text) . ' <code class="tag-hint">' . e($code) . '</code>';
}

function field(string $name, string $label, string $value, array $o = []): string
{
    $id    = $o['id'] ?? 'f-' . $name;
    $type  = $o['type'] ?? 'text';
    $attrs = ' id="' . e($id) . '" name="' . e($name) . '"'
        . (isset($o['max']) ? ' maxlength="' . (int)$o['max'] . '"' : '')
        . (!empty($o['required']) ? ' required' : '')
        . (isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '')
        . (isset($o['pattern']) ? ' pattern="' . e($o['pattern']) . '"' : '')
        . (isset($o['rec']) ? ' data-rec="' . (int)($o['min'] ?? 0) . ',' . (int)$o['rec'] . '"' : (isset($o['max']) && empty($o['nocount']) ? ' data-rec="0,' . (int)$o['max'] . '"' : ''))
        . (isset($o['preview']) ? ' data-preview="' . e($o['preview']) . '"' : '')
        . (!empty($o['help']) ? ' aria-describedby="' . e($id) . '-help"' : '')
        . ($o['attrs'] ?? '');   // 추가 속성(이미 이스케이프된 문자열)
    $input = $type === 'textarea'
        ? '<textarea' . $attrs . ' rows="' . (int)($o['rows'] ?? 3) . '">' . e($value) . '</textarea>'
        : '<input type="' . e($type) . '"' . $attrs . ' value="' . e($value) . '">';
    $req = !empty($o['required']) || !empty($o['mark']);   // 필수가 아니면 모두 '선택'으로 표시 — 구분을 분명하게
    $ad  = !$req && !empty($o['ad']);                       // 저장·공개는 되지만 실제 광고 전에는 꼭 필요한 칸
    $ph  = (is_placeholder($value) ? ' is-ph' : '') . ($req ? ' is-req' : ' is-opt');
    return '<div class="field' . $ph . '"><label class="lbl" for="' . e($id) . '">' . label_html($label) . ($req ? ' <em>필수</em>' : ($ad ? ' <em class="is-ad">광고 전 필수</em>' : ' <i>선택</i>')) . (!empty($o['shared']) ? shared_chip() : '') . '</label>'
        . $input
        . (!empty($o['help']) ? help_html($o['help'], $id . '-help') : '')
        . '</div>';
}

// 설명 문구: 문장마다 한 줄씩 '*' 메모로 — <br> 또는 문장 끝(마침표 뒤 공백)에서 나눈다. $help 는 이미 안전한 HTML
function help_html(string $help, string $id = ''): string
{
    $parts = array_values(array_filter(array_map('trim', preg_split('#<br\s*/?>|(?<=[.!?])\s+(?=[^\s\d])#u', $help)), 'strlen'));
    $idAttr = $id !== '' ? ' id="' . e($id) . '"' : '';
    if (count($parts) <= 1) return '<p class="help"' . $idAttr . '>' . $help . '</p>';
    return '<ul class="help help-list"' . $idAttr . '>' . implode('', array_map(fn($p) => '<li>' . $p . '</li>', $parts)) . '</ul>';
}

// '상품 설정' 표시 — 이 값은 같은 상품의 모든 페이지에 함께 적용된다
function shared_chip(): string
{
    return ' <span class="shared" title="같은 상품의 모든 페이지에 함께 적용돼요">상품 설정</span>';
}

// 켜기/끄기 스위치(체크박스)
function toggle(string $name, string $label, bool $on, string $help = '', string $extra = '', bool $shared = false): string
{
    $id = 'f-' . $name;
    return '<div class="switch-row"><div><label class="lbl" for="' . $id . '">' . label_html($label) . ($shared ? shared_chip() : '') . '</label>' . ($help ? help_html($help) : '') . '</div>'
        . '<label class="switch"><input type="checkbox" role="switch" id="' . $id . '" name="' . e($name) . '" value="1"' . ($on ? ' checked' : '') . $extra . '><span class="track"><span class="thumb"></span></span></label></div>';
}

// 이미지 칸: 미리보기 + 교체 + 비우기
function image_field(string $name, string $label, string $current, string $help = '', bool $optional = false, bool $required = false): string
{
    $url = asset_url($current);
    ob_start(); ?>
    <div class="field" id="f-<?= e($name) ?>">
      <span class="lbl"><?= label_html($label) ?><?= $required ? ' <em>필수</em>' : ' <i>선택</i>' ?></span>
      <div class="img-field">
        <div class="img-thumb"><?php if ($url): ?><img src="<?= e($url) ?>" alt="" data-img-preview="<?= e($name) ?>"><?php else: ?><span data-img-preview="<?= e($name) ?>">이미지 없음</span><?php endif ?></div>
        <div class="img-actions">
          <label class="btn is-sm"><input type="file" name="<?= e($name) ?>" accept="image/jpeg,image/png,image/gif,image/webp" class="sr-only" data-img-input="<?= e($name) ?>"><?= $url ? '이미지 바꾸기' : '이미지 올리기' ?></label>
          <?php if ($url): ?><label class="chk"><input type="checkbox" name="<?= e($name) ?>_remove" value="1"> 비우기</label><?php endif ?>
          <span class="help" data-img-name="<?= e($name) ?>"><?= $help ? e($help) : 'JPG·PNG·WEBP·GIF, 2MB 이하' ?></span>
        </div>
      </div>
    </div>
    <?php return (string)ob_get_clean();
}

function handle_image(string $name, string $current, string $subdir, array &$errors, string $hint = ''): string
{
    if (has_upload($name)) {
        $err = upload_error($name);
        if ($err !== '') { $errors[] = $err; return $current; }
        return save_upload($name, $subdir, $hint);
    }
    return param($_POST, $name . '_remove') === '1' ? '' : $current;
}

// 반복 입력(카드·FAQ·후기): 행 추가·삭제·순서 이동은 admin.js
function repeater(string $group, array $fields, array $rows, int $max, string $addLabel, string $itemLabel): string
{
    $row = function (array $values, int $n) use ($group, $fields, $itemLabel): string {
        $h = '<div class="rp-row"><div class="rp-head"><span class="rp-num">' . e($itemLabel) . ' <b data-rp-index>' . $n . '</b></span><span class="rp-tools">'
            . '<button type="button" class="icon-btn" data-move="-1" aria-label="위로 이동">↑</button>'
            . '<button type="button" class="icon-btn" data-move="1" aria-label="아래로 이동">↓</button>'
            . '<button type="button" class="icon-btn is-danger" data-remove aria-label="삭제">삭제</button></span></div>';
        foreach ($fields as $key => $f) {
            [$label, $type, $len, $help] = $f;
            $need = $f[4] ?? '';   // 'req' 필수 · 'opt' 선택
            $name = e("{$group}[{$key}][]");
            $val  = e($values[$key] ?? '');
            $ph   = is_placeholder($values[$key] ?? '') ? ' is-ph' : '';
            $h   .= '<label class="field' . $ph . ($need === 'req' ? ' is-req' : '') . '"><span class="lbl">' . e($label) . ($need === 'req' ? ' <em>필수</em>' : ($need === 'opt' ? ' <i>선택</i>' : '')) . '</span>'
                  . ($type === 'textarea'
                      ? "<textarea name=\"{$name}\" rows=\"3\" maxlength=\"{$len}\" data-rec=\"0,{$len}\">{$val}</textarea>"
                      : "<input name=\"{$name}\" maxlength=\"{$len}\" value=\"{$val}\" data-rec=\"0,{$len}\">")
                  . ($help ? '<span class="help">' . e($help) . '</span>' : '')
                  . '</label>';
        }
        return $h . '</div>';
    };
    $out = '<div class="rp" data-max="' . $max . '"><div class="rp-rows">';
    foreach (array_values($rows) as $i => $r) $out .= $row($r, $i + 1);
    $out .= '</div><template>' . $row([], 0) . '</template>'
          . '<button type="button" class="add-row" data-add>' . icon('plus') . e($addLabel) . ' <span class="add-row-count" data-rp-count></span></button></div>';
    return $out;
}

// 추가형 스키마 입력 묶음 하나 — $key 는 입력 이름용 고유값(새 묶음 틀은 '__B__', admin.js 가 바꿔 끼움)
function schema_block_form(string $type, array $data, string $key): string
{
    $def  = SCHEMA_BLOCK_TYPES[$type];
    $base = "schema_blocks[{$key}]";
    $h = '<div class="sb-block" data-sb="' . e($def['label']) . '">'
       . '<div class="sb-head"><b><code class="tagname">' . e($type) . '</code>' . e($def['label']) . '</b>'
       . '<button type="button" class="icon-btn is-danger" data-sb-remove aria-label="' . e($def['label']) . ' 스키마 빼기">빼기</button></div>'
       . '<p class="help sb-desc">' . e($def['desc']) . '</p>'
       . '<input type="hidden" name="' . e($base) . '[type]" value="' . e($type) . '">';
    foreach ($def['fields'] as $f => [$kind, $label, $o]) {
        if ($kind === 'list') {
            $h .= '<span class="lbl" style="display:block;margin:8px 0 10px">' . e($label) . ' <span class="muted" style="font-weight:400">최대 ' . (int)$o['max'] . '개</span></span>'
                . repeater("{$base}[{$f}]", $o['fields'], $data[$f] ?? [[]], (int)$o['max'], '추가', '');
            continue;
        }
        $h .= field("{$base}[{$f}]", $label, (string)($data[$f] ?? ''), [
            'id' => "sb-{$key}-{$f}", 'type' => $kind === 'textarea' ? 'textarea' : ($kind === 'text' ? 'text' : $kind),
            'rows' => 2, 'max' => $o['max'] ?? ($kind === 'url' ? 500 : null), 'nocount' => in_array($kind, ['url', 'date'], true),
            'required' => !empty($o['required']), 'optional' => empty($o['required']),
            'placeholder' => $o['placeholder'] ?? null, 'help' => isset($o['help']) ? e($o['help']) : null,
        ]);
    }
    return $h . '</div>';
}

// 점검 목록(관리자 오른쪽 패널·대시보드)
function checks_panel(array $checks, bool $compact = false): string
{
    $sum = checks_summary($checks);
    $ic  = ['ok' => 'check', 'warn' => 'info', 'error' => 'alert'];
    $h = '<div class="ck"><div class="ck-head is-' . $sum['tone'] . '"><div class="ck-score" style="--p:' . $sum['score'] . '"><span>' . $sum['score'] . '</span></div>'
       . '<div><b>' . e($sum['label']) . '</b><small>통과 ' . $sum['ok'] . ' · 권장 ' . $sum['warn'] . ' · 필수 ' . $sum['error'] . '</small></div></div>';
    if ($compact) return $h . '</div>';
    $groups = [];
    foreach ($checks as $c) $groups[$c['group']][] = $c;
    foreach ($groups as $g => $items) {
        $h .= '<div class="ck-group"><span class="ck-gname">' . e($g) . '</span><ul>';
        usort($items, fn($a, $b) => ['error' => 0, 'warn' => 1, 'ok' => 2][$a['level']] <=> ['error' => 0, 'warn' => 1, 'ok' => 2][$b['level']]);
        foreach ($items as $c) {
            $title = e($c['title']);
            if ($c['field'] && $c['level'] !== 'ok') $title = '<a href="#' . e($c['field']) . '" data-jump>' . $title . '</a>';
            $h .= '<li class="is-' . $c['level'] . '">' . icon($ic[$c['level']]) . '<div><span>' . $title . '</span>' . ($c['detail'] ? '<small>' . e($c['detail']) . '</small>' : '') . '</div></li>';
        }
        $h .= '</ul></div>';
    }
    return $h . '</div>';
}

// 가입 후기 입력 묶음 — 상품 설정·페이지 편집이 같이 쓴다(값은 상품 단위로 저장)
function reviews_section(array $p, array $reviews, string $num, bool $inVariant): string
{
    $speed = (int)($p['reviews_speed'] ?? 6);
    ob_start(); ?>
    <section class="card" id="sec-reviews">
      <div class="card-head"><div><h2><span class="card-num"><?= e($num) ?></span>가입 후기</h2>
        <p>상품 페이지에 공개된 후기를 원문 그대로 넣어요. 게재 전 광고 심의·OO생명 사용 허락을 확인하세요.</p></div></div>
      <?= toggle('reviews_enabled', '후기 영역 사용', (bool)($p['reviews_enabled'] ?? 1), '끄면 이 상품의 모든 페이지에서 후기 영역이 사라져요.', ' data-toggle="#reviewsBody"', true) ?>
      <div id="reviewsBody" style="margin-top:12px">
        <details class="more" style="margin-bottom:8px">
          <summary>후기 표시 설정 <span class="muted" style="font-weight:400">(섹션 제목 · 기준일 · 안내문 · 움직임)</span></summary>
          <div class="more-body">
        <div class="grid-2">
          <?= field('reviews_title', '섹션 제목', $p['reviews_title'] ?? '가입 후기', ['max' => 60, 'shared' => true, 'placeholder' => '가입 후기']) ?>
          <?= field('reviews_as_of', '기준일', $p['reviews_as_of'] ?? '', ['max' => 20, 'shared' => true, 'nocount' => true, 'placeholder' => '2026.11.18', 'help' => '안내문의 {기준일} 자리에 들어가요.']) ?>
        </div>
        <?= field('reviews_note', '안내문', ($p['reviews_note'] ?? '') ?: REVIEW_NOTE_DEFAULT, ['type' => 'textarea', 'rows' => 2, 'max' => 400, 'shared' => true,
            'help' => '<b>{상품명}</b>, <b>{기준일}</b>은 자동으로 바뀌어요. 출처·원문 게재 사실은 심의상 남겨 두세요.']) ?>
        <?= toggle('reviews_autoplay', '자동으로 흘러가기', (bool)($p['reviews_autoplay'] ?? 1), '끄면 후기를 위아래로 나열해요. 켜도 방문자가 멈춤 버튼으로 세울 수 있고, ‘동작 줄이기’ 설정을 쓰는 분께는 자동으로 멈춰 보여요(웹 접근성).', ' data-toggle="#speedBox"', true) ?>
        <div class="field" id="speedBox"><span class="lbl">흐르는 속도</span>
          <div class="radio-cards">
            <?php foreach ([9 => ['느리게', '천천히 읽기 좋아요'], 6 => ['보통', '권장'], 4 => ['빠르게', '후기가 많을 때']] as $sec => [$t, $d]): ?>
            <label class="radio-card"><input type="radio" name="reviews_speed" value="<?= $sec ?>" <?= $speed === $sec || (!in_array($speed, [9, 6, 4], true) && $sec === 6) ? 'checked' : '' ?>><b><?= $t ?></b><span><?= $d ?> · 후기 1개당 <?= $sec ?>초</span></label>
            <?php endforeach ?>
          </div>
        </div>
          </div>
        </details>
        <span class="lbl" style="display:block;margin-bottom:10px">후기 목록<?= shared_chip() ?></span>
        <?= repeater('reviews', REVIEW_FIELDS, $reviews, 20, '후기 추가', '후기') ?>
      </div>
    </section>
    <?php return (string)ob_get_clean();
}

// 실시간 미리보기 패널 — 입력칸을 누르면 해당 영역으로 스크롤·강조, 입력 즉시 글자 반영(admin.js 'live preview')
function live_preview(string $url, string $below = ''): string
{
    return '<div class="lp card" data-lp>'
        . '<div class="lp-bar"><b>미리보기</b><span class="lp-seg" role="group" aria-label="화면 크기">'
        . '<button type="button" data-frame="390" aria-pressed="true">모바일</button><button type="button" data-frame="1280" aria-pressed="false">PC</button></span></div>'
        . '<div class="lp-now" data-lp-now aria-live="polite"><span class="lp-dot"></span><span data-lp-label>입력칸을 누르면 바뀌는 위치를 보여 드려요</span></div>'
        . '<div class="lp-frame"><iframe id="previewFrame" src="' . e($url) . '" title="페이지 미리보기 (입력 내용이 바로 반영돼요)"></iframe></div>'
        . '<p class="lp-hint">' . icon('info') . '<span>입력하는 즉시 반영돼요(저장 전). 미리보기에서 영역을 누르면 해당 입력칸으로 이동해요.</span></p>'
        . $below . '</div>';
}

function status_pill(bool $live, string $on = '게시 중', string $off = '비공개'): string
{
    return '<span class="pill ' . ($live ? 'is-live' : 'is-off') . '"><i></i>' . ($live ? $on : $off) . '</span>';
}
