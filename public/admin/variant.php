<?php
// 페이지(변형) 편집 — 왼쪽 목차 · 가운데 입력 · 오른쪽 점검/미리보기
//   새 페이지: /admin/variant.php?product_id=1   수정: /admin/variant.php?id=3
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/admin_layout.php';
require_admin();

$id      = (int)param($_GET, 'id');
$variant = $id ? variant_by_id($id) : null;
if ($id && !$variant) { http_response_code(404); exit('페이지를 찾을 수 없습니다.'); }
$product = product_by_id($variant ? (int)$variant['product_id'] : (int)param($_GET, 'product_id'));
if (!$product) { http_response_code(404); exit('상품을 찾을 수 없습니다.'); }
$pid = (int)$product['id'];

$cardFields = [
    'question'   => ['질문 (카드 앞면)', 'input', 200, '방문자가 실제로 궁금해할 말투로. 예: 보험은 처음인데 복잡하진 않을까요?', 'req'],
    'answer'     => ['답변 (카드 뒷면)', 'textarea', 2000, '상품요약서 원문 근거로 2~3문장. 160자 이내면 모바일에서 읽기 편해요.', 'req'],
    'conditions' => ['조건·제한 (작은 글씨)', 'input', 500, '지급제한·조건이 있으면 꼭 적어 주세요. 심의 기준에 맞는 크기로 표시돼요.', 'opt'],
];
$adFields = [
    'title'   => ['광고 제목', 'input', 100, '배너·검색광고에 보이는 제목 그대로. 예: 30대 첫 암보험, 진단금부터 알아보세요', 'req'],
    'desc'    => ['광고 설명', 'input', 200, '광고 본문·설명 문구. 예: 비갱신형이라 보험료 그대로. 1분 만에 계산', 'opt'],
    'channel' => ['매체', 'input', 30, '예: 네이버 검색, 메타 배너, 카카오 비즈보드', 'opt'],
];
$faqFields = [
    'question' => ['질문', 'input', 200, '', 'req'],
    'answer'   => ['답변', 'textarea', 3000, 'AI 검색·답변엔진이 그대로 인용할 수 있게 첫 문장에 핵심 답을 적어 주세요.', 'req'],
];
$textCols = ['slug', 'label', 'life_stage_id', 'hero_title', 'hero_subtitle', 'image_alt', 'image_title', 'key_summary',
             'seo_title', 'seo_description', 'og_title', 'og_description', 'canonical_url', 'schema_keywords'];

$blank = array_fill_keys($textCols, '') + ['ad_copies' => '[]', 'image_path' => '', 'image_mobile_path' => '', 'og_image_path' => '', 'image_decorative' => 0,
          'notice_override' => 0, 'notice_lines' => '', 'notice_conditional' => '', 'notice_expandable' => '', 'is_active' => 0, 'sort_order' => 0,
          'robots_index' => 0, 'faq_schema' => 1, 'show_reviews' => 1, 'schema_speakable' => 1, 'schema_custom' => '', 'schema_blocks' => '[]'];
if (!$variant) {   // 새 페이지: 영문 주소를 미리 채워 둔다(page-2, page-3 …) — 나중에 바꿔도 된다
    $taken = array_column(variants_of($pid), 'slug');
    for ($n = count($taken) + 1; in_array("page-{$n}", $taken, true); $n++);
    $blank['slug'] = "page-{$n}";
}
$data   = $variant ?? $blank;
$cards  = $variant ? cards_of($id) : [['question' => '', 'answer' => '', 'conditions' => '']];
$faqs   = $variant ? faqs_of($id) : [];
$reviews = reviews_of($pid);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = param($_POST, 'action');

    if ($variant && $action === 'delete') {
        foreach (['image_path', 'image_mobile_path', 'og_image_path'] as $k) delete_upload($variant[$k]);
        db()->prepare('DELETE FROM variants WHERE id = ?')->execute([$id]);
        flash("‘" . ($variant['label'] ?: $variant['slug']) . "’ 페이지를 삭제했어요.");
        redirect('/admin/pages.php');
    }

    if ($variant && $action === 'duplicate') {
        $slug = $variant['slug'] . '-copy';
        for ($n = 2; array_filter(variants_of($pid), fn($v) => $v['slug'] === $slug); $n++) $slug = $variant['slug'] . '-copy' . $n;
        $copy = $variant;
        unset($copy['id'], $copy['created_at'], $copy['updated_at']);
        $copy['slug'] = substr($slug, 0, 40);
        $copy['label'] = ($variant['label'] ?: $variant['slug']) . ' (복제)';
        $copy['is_active'] = 0;
        $copy['canonical_url'] = '';
        // 업로드 파일은 공유하지 않는다(한쪽을 지우면 다른 쪽이 깨지지 않게)
        foreach (['image_path', 'image_mobile_path', 'og_image_path'] as $k) if (str_starts_with($copy[$k], 'uploads/')) $copy[$k] = $k === 'image_path' ? 'assets/seed/object-term.svg' : '';
        $pdo = db();
        $pdo->beginTransaction();
        $cols = array_keys($copy);
        $pdo->prepare('INSERT INTO variants (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')->execute(array_values($copy));
        $newId = (int)$pdo->lastInsertId();
        replace_children('variant_cards', 'variant_id', $newId, array_keys($cardFields), cards_of($id));
        replace_children('variant_faqs', 'variant_id', $newId, array_keys($faqFields), faqs_of($id));
        $pdo->commit();
        flash('페이지를 복제했어요. 비공개 상태이고, 올렸던 이미지는 다시 올려 주세요.');
        redirect("/admin/variant.php?id={$newId}");
    }

    $in = [];
    foreach ($textCols as $k) $in[$k] = param($_POST, $k);
    foreach (['notice_lines', 'notice_conditional', 'notice_expandable'] as $k) $in[$k] = implode("\n", lines(param($_POST, $k)));
    // 공개 여부(페이지·상품)는 페이지 관리 목록의 스위치에서만 바꾼다 — 편집 저장이 덮어쓰지 않게 여기서는 다루지 않음
    foreach (['image_decorative', 'notice_override', 'robots_index', 'faq_schema', 'show_reviews'] as $k) $in[$k] = param($_POST, $k) === '1' ? 1 : 0;
    $in['sort_order'] = (int)param($_POST, 'sort_order');
    $in['schema_keywords'] = mb_substr($in['schema_keywords'], 0, 300);
    $in['schema_custom']   = str_replace("\r\n", "\n", param($_POST, 'schema_custom'));
    schema_custom_nodes($in['schema_custom'], $schemaError);
    if ($schemaError) $errors[] = '직접 작성한 JSON-LD: ' . $schemaError;
    $in['schema_blocks']   = json_encode(schema_blocks_from_post($errors), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    // 연결된 광고 문구 (광고 ↔ 랜딩 일치도 점검용, 화면에는 안 나옴)
    $ads = array_slice(rows_from_post('ads', array_keys($adFields)), 0, AD_COPIES_MAX);
    $in['ad_copies'] = json_encode(array_map(fn($a) => ['title' => mb_substr($a['title'], 0, 100), 'desc' => mb_substr($a['desc'], 0, 200), 'channel' => mb_substr($a['channel'], 0, 30)], $ads), JSON_UNESCAPED_UNICODE);
    $cards = rows_from_post('cards', array_keys($cardFields));
    $faqs  = rows_from_post('faqs', array_keys($faqFields));
    [$rvCols, $reviews] = reviews_from_post($errors);
    $prodCols = [
        'name'              => param($_POST, 'product_name'),
        'slug'              => param($_POST, 'product_slug'),
        'theme_color'       => strtoupper(param($_POST, 'theme_color')),
        'calculation_url'   => param($_POST, 'calculation_url'),
        'schema_product'     => param($_POST, 'schema_product') === '1' ? 1 : 0,
        'schema_category'    => mb_substr(param($_POST, 'schema_category'), 0, 60),
        'schema_description' => mb_substr(param($_POST, 'schema_description'), 0, 500),
    ];
    if ($prodCols['name'] === '') $errors[] = '상품명을 입력해 주세요.';
    if (!preg_match(SLUG_PATTERN, $prodCols['slug'])) $errors[] = '상품 영문 주소는 영문·숫자·-·_ 로 40자 이내여야 해요.';
    elseif (($dupP = product_by_slug($prodCols['slug'])) && (int)$dupP['id'] !== $pid) $errors[] = '같은 영문 주소의 상품이 이미 있어요.';
    if (!preg_match('/^#[0-9A-F]{6}$/', $prodCols['theme_color'])) $errors[] = '포인트 컬러는 #RRGGBB 형식이에요.';
    if ($prodCols['calculation_url'] !== '' && (!preg_match('#^https://#i', $prodCols['calculation_url']) || !filter_var($prodCols['calculation_url'], FILTER_VALIDATE_URL))) $errors[] = '계산 페이지 주소는 https:// 로 시작해야 해요.';
    $noticeCols = [
        'notice_lines'       => implode("\n", lines(param($_POST, 'product_notice_lines'))),
        'notice_conditional' => implode("\n", lines(param($_POST, 'product_notice_conditional'))),
        'notice_expandable'  => implode("\n", lines(param($_POST, 'product_notice_expandable'))),
        'compliance_number'  => mb_substr(param($_POST, 'compliance_number'), 0, 200),
        'approval_number'    => mb_substr(param($_POST, 'approval_number'), 0, 200),
    ];

    if (!preg_match(SLUG_PATTERN, $in['slug'])) $errors[] = '페이지 영문 주소는 영문·숫자·-·_ 로 40자 이내여야 해요.';
    elseif (array_filter(variants_of($pid), fn($v) => $v['slug'] === $in['slug'] && (int)$v['id'] !== $id)) $errors[] = '이 상품에 같은 주소 이름의 페이지가 이미 있어요.';
    if (count($cards) > 3) $errors[] = '질문 카드는 3개까지 넣을 수 있어요.';
    foreach ($cards as $i => $c) if ($c['answer'] === '') $errors[] = '질문 카드 ' . ($i + 1) . '의 답변을 입력해 주세요.';
    foreach ($faqs as $i => $f) if ($f['answer'] === '') $errors[] = 'FAQ ' . ($i + 1) . '의 답변을 입력해 주세요.';
    if (count($faqs) > 10) $errors[] = 'FAQ는 10개까지 넣을 수 있어요.';
    if ($in['canonical_url'] !== '' && (!preg_match('#^https://#i', $in['canonical_url']) || !filter_var($in['canonical_url'], FILTER_VALIDATE_URL))) $errors[] = '대표 주소(canonical)는 https:// 로 시작해야 해요.';

    $in['image_path']        = handle_image('image', $data['image_path'], 'hero', $errors, $prodCols['slug'] . '-' . $in['slug']);
    $in['image_mobile_path'] = handle_image('image_mobile', $data['image_mobile_path'], 'hero', $errors, $prodCols['slug'] . '-' . $in['slug'] . '-mobile');
    // 공개 조건(필수 칸) — 저장은 막지 않는다. 단, 지금 게시 중인 페이지는 필수를 비운 채 저장할 수 없다
    $issues = publish_issues($in, $prodCols, count($faqs));
    $isLive = $variant && $variant['is_active'] && $product['is_active'];
    if ($isLive && $issues) $errors[] = '지금 게시 중인 페이지라 필수 칸을 채워야 저장돼요: ' . publish_issues_text($issues) . ' (채우는 동안 저장해 두려면 페이지 관리 목록에서 먼저 비공개로 바꿔 주세요)';

    // 저장 실패 시 이번에 올린 파일은 지운다(남는 파일 방지)
    if ($errors) foreach (['image_path', 'image_mobile_path'] as $k) if ($in[$k] !== $data[$k]) delete_upload($in[$k]);

    if (!$errors) {
        foreach (['image_path', 'image_mobile_path'] as $k) if ($variant && $in[$k] !== $variant[$k]) delete_upload($variant[$k]);
        $pdo = db();
        $pdo->beginTransaction();
        $cols = array_keys($in);
        if ($variant) {
            $pdo->prepare('UPDATE variants SET ' . implode(', ', array_map(fn($c) => "{$c} = ?", $cols)) . ' WHERE id = ?')->execute([...array_values($in), $id]);
        } else {
            // 새 페이지는 비공개로 시작(DB 기본값은 1이라 명시)
            $pdo->prepare('INSERT INTO variants (product_id, is_active, ' . implode(', ', $cols) . ') VALUES (?, 0, ' . implode(', ', array_fill(0, count($cols), '?')) . ')')->execute([$pid, ...array_values($in)]);
            $id = (int)$pdo->lastInsertId();
            if (!$product['default_variant_id']) $pdo->prepare('UPDATE products SET default_variant_id = ? WHERE id = ?')->execute([$id, $pid]);
        }
        replace_children('variant_cards', 'variant_id', $id, array_keys($cardFields), $cards);
        replace_children('variant_faqs', 'variant_id', $id, array_keys($faqFields), $faqs);
        save_reviews($pid, $rvCols, $reviews);
        $allProd = $noticeCols + $prodCols;
        $pdo->prepare('UPDATE products SET ' . implode(', ', array_map(fn($c) => "{$c} = ?", array_keys($allProd))) . ' WHERE id = ?')->execute([...array_values($allProd), $pid]);
        $pdo->commit();
        flash($issues
            ? ($variant ? '저장했어요(비공개). ' : '페이지를 만들었어요(비공개). ') . '공개하려면 필수 칸 ' . count($issues) . '개를 더 채워 주세요.'
            : ($variant ? '저장했어요. 미리보기에 바로 반영됐어요.' : '페이지를 만들었어요. 페이지 관리 목록의 스위치로 공개할 수 있어요.'));
        redirect("/admin/variant.php?id={$id}");
    }
    $data = array_merge($data, $in);
    $product = array_merge($product, $rvCols, $noticeCols, $prodCols);
}

// 점검·미리보기(저장된 내용 기준)
$page   = $variant ? load_page($product['slug'], $variant['slug'], true) : null;
$checks = $page ? page_checks($page) : [];
$meta   = $page ? page_meta($page) : null;
$previewUrl = $variant ? public_url($product, $variant) : '';
$set = settings();
$name = $variant ? ($variant['label'] ?: $variant['slug']) : '새 페이지';

admin_header($name . ' · ' . $product['name'], 'pages');
$actions = $variant
    ? '<a class="btn is-white" href="' . e($previewUrl) . '" target="_blank" rel="noopener">' . icon('external') . '새 창으로 보기</a>'
      . '<button type="button" class="btn is-white" data-copy="' . e(site_origin() . $previewUrl) . '">' . icon('copy') . '<span>주소 복사</span></button>'
      . '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="duplicate"><button class="btn is-white" type="submit">복제</button></form>'
      . '<form method="post" data-confirm="이 페이지를 삭제할까요? 연결된 광고는 상품의 기본 페이지로 보이게 돼요. 되돌릴 수 없어요. (광고가 연결되어 있다면 삭제보다 목록에서 공개를 끄는 걸 권장해요)">' . csrf_field() . '<input type="hidden" name="action" value="delete"><button class="btn is-danger" type="submit">' . icon('trash') . '삭제</button></form>'
    : '';
echo page_head($name, e($product['name']) . ' · ' . ($variant ? status_pill($product['is_active'] && $variant['is_active']) : '아직 저장 전'), $actions, '/admin/pages.php', '페이지 관리');
echo form_errors($errors);
?>
<div class="legend"><span class="lbl" style="font-weight:500;color:inherit;font-size:13px"><em>필수</em>공개하려면 꼭 채워야 해요</span><span class="lbl" style="font-weight:500;color:inherit;font-size:13px"><em class="is-ad">광고 전 필수</em>실제 광고 전에 꼭 넣어요</span><span class="lbl" style="font-weight:500;color:inherit;font-size:13px"><i>선택</i>비워도 돼요</span><span><span class="shared">상품 설정</span>같은 상품의 모든 페이지에 함께 바뀌어요</span><span>모든 상품에 쓰는 값은 <a class="link" href="/admin/settings.php">공통 설정</a>에서</span></div>
<div class="editor">
  <nav class="toc" aria-label="입력 단계 (페이지 위에서 아래 순서)">
    <a href="#sec-basic"><i>1</i>기본 정보</a>
    <a href="#sec-hero"><i>2</i>헤더·첫 화면</a>
    <a href="#sec-cards"><i>3</i>계산 버튼·카드</a>
    <a href="#sec-summary"><i>4</i>핵심 요약</a>
    <a href="#sec-reviews"><i>5</i>가입 후기</a>
    <a href="#sec-faq"><i>6</i>자주 묻는 질문</a>
    <a href="#sec-notice"><i>7</i>유의문구·확인필</a>
    <a href="#sec-seo"><i>8</i><span>검색·공유 문구<small>화면 밖</small></span></a>
    <a href="#sec-schema"><i>9</i><span>AI 검색용 정보<small>화면 밖</small></span></a>
  </nav>

  <form method="post" enctype="multipart/form-data" data-dirty novalidate>
    <?= csrf_field() ?>

    <section class="card" id="sec-basic">
      <div class="card-head"><div><h2><span class="card-num">1</span>기본 정보</h2><p>광고 주소와 관리용 이름을 정해요. 화면에는 보이지 않는 값이에요.</p></div></div>
      <div class="callout"><?= icon('info') ?><div>공개·비공개는 <a class="link" href="/admin/pages.php">페이지 관리</a> 목록의 스위치에서 켜고 꺼요. 지금 상태: <?= $variant ? status_pill((bool)$product['is_active'] && (bool)$variant['is_active'], '게시 중', $variant['is_active'] ? '상품 비공개' : '비공개') : '저장하면 비공개로 만들어져요' ?></div></div>
      <?php $pubIssues = publish_issues($data, $product, count($faqs)); ?>
      <?php if ($pubIssues): ?><div class="callout is-warn pub-issues"><?= icon('info') ?><div><b>공개하려면 필수 칸 <?= count($pubIssues) ?>개를 더 채워 주세요.</b> 지금은 비공개로 저장만 돼요.<ul><?php foreach ($pubIssues as [$msg, $to]): ?><li><a class="link" href="#<?= e($to) ?>"><?= e($msg) ?></a></li><?php endforeach ?></ul></div></div>
      <?php else: ?><div class="callout is-ok"><?= icon('check') ?><div>필수 칸을 모두 채웠어요. 페이지 관리 목록에서 공개할 수 있어요.</div></div><?php endif ?>
      <div style="margin-top:12px">
        <?= field('label', '페이지 이름', $data['label'], ['max' => 100, 'placeholder' => '예: 암보험 · 블라인드 · 입문자', 'help' => '관리자 목록에서만 보이는 이름이에요.']) ?>
      </div>
      <div class="sub-box">
        <b class="sub-title">광고 주소 · /?product=<?= e($product['slug']) ?>&amp;stage=<?= e($data['slug']) ?></b>
        <div class="grid-2">
          <?= field('product_slug', '상품 영문 주소', $product['slug'], ['max' => 40, 'required' => true, 'nocount' => true, 'shared' => true, 'pattern' => '[A-Za-z0-9_\-]+', 'placeholder' => 'e-cancer', 'attrs' => ' readonly data-locked', 'help' => '?product= 값 · 바꾸면 이 상품 모든 페이지 주소가 바뀌어요 <button type="button" class="link-btn" data-unlock="f-product_slug">변경하기</button>']) ?>
          <?= field('slug', '페이지 영문 주소', $data['slug'], ['max' => 40, 'required' => true, 'nocount' => true, 'pattern' => '[A-Za-z0-9_\-]+', 'placeholder' => 'cancer-blind', 'help' => '&amp;stage= 값']) ?>
        </div>
        <div style="margin-top:-10px"><?= help_html('광고 집행 후에는 바꾸지 마세요. 연결된 광고 주소가 끊겨요.') ?></div>
      </div>
      <?php $adRows = ad_copies_decode($data['ad_copies'] ?? '[]'); ?>
      <details class="more" id="sec-ads"<?= $adRows ? ' open' : '' ?>>
        <summary>연결된 광고 문구 <span class="muted" style="font-weight:400">(선택 · 광고와 랜딩이 이어지는지 점수로 보여 줘요)</span></summary>
        <div class="more-body">
          <?= help_html('이 페이지로 들어오는 광고의 제목·설명을 그대로 넣고 저장하면, 바로 아래에 일치도 점수가 나와요(70점 이상 초록). 랜딩 화면에는 보이지 않아요. 최대 ' . AD_COPIES_MAX . '개.') ?>
          <?php if ($page && ($adScores = ad_match($page))): ?>
          <ul class="ad-scores" aria-label="광고 일치도 (저장 기준)">
            <?php foreach ($adScores as $am): $ok = $am['score'] >= 70; ?>
            <li class="<?= $ok ? 'is-ok' : 'is-warn' ?>">
              <b class="ad-score"><?= (int)$am['score'] ?><small>점</small></b>
              <div><span class="ad-name"><?= e(($am['ad']['channel'] !== '' ? $am['ad']['channel'] . ' · ' : '') . ($am['ad']['title'] ?: $am['ad']['desc'])) ?></span>
                <?php if ($am['promise_missing']): ?><small class="ad-bad">광고가 약속했는데 랜딩에 없음: <?= e(implode(', ', $am['promise_missing'])) ?></small><?php endif ?>
                <?php $other = array_diff($am['missing'], $am['promise_missing']); if ($other): ?><small>랜딩에 없음: <?= e(implode(', ', $other)) ?></small><?php endif ?>
                <?php if ($am['below']): ?><small>아래쪽에만 있음: <?= e(implode(', ', $am['below'])) ?></small><?php endif ?>
                <?php if (!$am['missing'] && !$am['below']): ?><small>광고 핵심어가 모두 첫 화면에 있어요</small><?php endif ?>
              </div>
            </li>
            <?php endforeach ?>
          </ul>
          <?php endif ?>
          <div style="margin-top:12px"><?= repeater('ads', $adFields, $adRows, AD_COPIES_MAX, '광고 문구 추가', '광고') ?></div>
        </div>
      </details>
      <details class="more">
        <summary>관리용 설정 <span class="muted" style="font-weight:400">(성과 분석 ID · 목록 순서)</span></summary>
        <div class="more-body grid-2">
          <?= field('life_stage_id', '성과 분석 ID (라이프스테이지)', $data['life_stage_id'], ['max' => 60, 'optional' => true, 'help' => '성과 분석(GTM)에서 타깃을 구분하는 값이에요.']) ?>
          <?= field('sort_order', '목록 순서', (string)$data['sort_order'], ['type' => 'number', 'nocount' => true, 'help' => '페이지 관리 목록에서 작은 숫자가 위에 와요.']) ?>
        </div>
      </details>
    </section>

    <section class="card" id="sec-hero">
      <div class="card-head"><div><h2><span class="card-num">2</span>헤더 · 첫 화면</h2><p>광고를 누르고 처음 보는 영역이에요. 배너 메시지와 이어지게 써 주세요.</p></div></div>
      <div class="grid-2">
        <?= field('product_name', '상품명', $product['name'], ['max' => 100, 'required' => true, 'shared' => true, 'help' => '헤더 오른쪽과 제목 위 라벨에 보여요.']) ?>
        <div class="field">
          <label class="lbl" for="theme_color">포인트 컬러<?= shared_chip() ?></label>
          <div class="color-field"><input type="color" value="<?= e($product['theme_color']) ?>" data-sync="theme_color" aria-label="색 고르기"><input id="theme_color" name="theme_color" value="<?= e($product['theme_color']) ?>" maxlength="7" style="max-width:140px"></div>
          <?= help_html('첫 화면 배경 색조·질문 번호·카드 뒷면에 쓰여요. 계산 버튼은 OO생명 주황 고정.') ?>
        </div>
      </div>
      <?= field('hero_title', 'h1::제목', $data['hero_title'], ['max' => 200, 'rec' => 40, 'min' => 10, 'mark' => true, 'help' => '한 문장 · 40자 이내 · 검색 결과 제목에도 쓰여요']) ?>
      <?= field('hero_subtitle', '부제목', $data['hero_subtitle'], ['max' => 300, 'rec' => 60, 'help' => '제목을 풀어 주는 한 줄']) ?>
      <div>
        <?= image_field('image', '메인 이미지', $data['image_path'], '투명 배경 PNG·WEBP · 2MB 이하 · 영문 파일명 권장(예: cancer-shield.png) · 자동 WebP 변환') ?>
      </div>
      <?= field('image_alt', 'img alt::이미지 설명', $data['image_alt'], ['max' => 200, 'rec' => 80, 'mark' => ($data['image_path'] !== '' || $data['image_mobile_path'] !== ''), 'placeholder' => '예: 방패 안에 체크 표시가 있는 암보험 보장 아이콘', 'help' => '이미지에 보이는 것을 한 문장으로 · 검색엔진과 화면낭독기가 읽어요 · 이미지가 없으면 비워 두세요']) ?>
      <details class="more">
        <summary>모바일 전용 이미지 · 마우스 오버 설명 <span class="muted" style="font-weight:400">(선택)</span></summary>
        <div class="more-body">
          <?= image_field('image_mobile', '모바일 전용 이미지', $data['image_mobile_path'], '비우면 위 이미지를 써요', true) ?>
          <?= field('image_title', 'img title::마우스 오버 설명', $data['image_title'], ['max' => 200, 'optional' => true, 'help' => '보통 비워 둬요']) ?>
        </div>
      </details>
    </section>

    <section class="card" id="sec-cards">
      <div class="card-head"><div><h2><span class="card-num">3</span>계산 버튼 · 질문 카드</h2><p>첫 화면 오른쪽의 계산 버튼과 질문 카드예요. 카드를 누르면 뒷면에 답변과 버튼이 나와요.</p></div></div>
      <?php $set0 = settings(); ?>
      <?= field('calculation_url', '계산 버튼 이동 주소', $product['calculation_url'], ['type' => 'url', 'max' => 500, 'nocount' => true, 'shared' => true, 'ad' => true, 'placeholder' => 'https://direct.example.com/products/...', 'help' => '버튼 4곳이 모두 이 주소로 가요 · 비우면 버튼이 동작하지 않아요 · 버튼 문구는 <a class="link" href="/admin/settings.php#sec-cta">공통 설정</a>에서']) ?>
      <span id="common-cta-link" hidden></span>
      <span class="lbl" style="display:block;margin:8px 0 10px">질문 카드 <span class="muted" style="font-weight:400">최대 3개</span></span>
      <?= repeater('cards', $cardFields, $cards, 3, '질문 카드 추가', '카드') ?>
    </section>

    <section class="card" id="sec-summary">
      <div class="card-head"><div><h2><span class="card-num">4</span>핵심 정보 요약</h2><p>질문 카드 아래 진회색 배너예요. 검색과 AI가 이 상품을 설명할 때 가장 먼저 가져다 쓰는 문장이에요.</p></div></div>
      <?= field('key_summary', '핵심 정보 요약', $data['key_summary'], ['type' => 'textarea', 'rows' => 2, 'max' => 1000, 'rec' => 100, 'mark' => true, 'help' => '“이 상품은 무엇을 보장하나요?”에 대한 답을 한두 문장으로. 상품명을 포함하면 AI가 정확히 인용해요.']) ?>
    </section>

    <?= str_replace('<div id="reviewsBody"', toggle('show_reviews', '이 페이지에 후기 보이기', (bool)$data['show_reviews'], '이 페이지에서만 후기를 숨길 수 있어요.') . '<div id="reviewsBody"', reviews_section($product, $reviews, '5', true)) ?>

    <section class="card" id="sec-faq">
      <div class="card-head"><div><h2><span class="card-num">6</span>자주 묻는 질문 <em class="req">필수</em></h2><p>가입 후기 아래에 펼치는 목록으로 보여요. 최소 1개 · 최대 10개 (3개 이상 권장).</p></div></div>
      <?= repeater('faqs', $faqFields, $faqs, 10, 'FAQ 추가', 'FAQ') ?>
      <div style="margin-top:16px"><?= toggle('faq_schema', 'FAQPage::AI 검색에 FAQ 알려 주기', (bool)$data['faq_schema'], '켜 두면 질문·답변이 AI 답변에 인용되기 쉬워져요.') ?></div>
    </section>

    <section class="card" id="sec-notice">
      <div class="card-head"><div><h2><span class="card-num">7</span>유의문구 · 준법 확인필</h2><p>페이지 맨 아래 ‘필수 유의사항’ 영역이에요. 예금자보호 로고·문구와 모든 상품 공통 문구는 <a class="link" href="/admin/settings.php#sec-notice">공통 설정</a>에서 고쳐요.</p></div></div>
      <div class="grid-2">
        <?= field('compliance_number', '준법감시인 확인필 번호', $product['compliance_number'], ['max' => 200, 'nocount' => true, 'shared' => true, 'ad' => true, 'placeholder' => '예: 준법감시인 확인필 제2026-0000호(2026.11.19~2027.11.18)', 'help' => '페이지 맨 아래에 굵게 표시돼요.']) ?>
        <?= field('approval_number', '협회 심의필 번호', $product['approval_number'], ['max' => 200, 'nocount' => true, 'shared' => true, 'optional' => true, 'help' => '필요한 경우에만 넣어요.']) ?>
      </div>
      <?= field('product_notice_lines', '항상 보이는 문구 (한 줄에 하나)', $product['notice_lines'], ['type' => 'textarea', 'rows' => 3, 'nocount' => true, 'shared' => true, 'placeholder' => '※ 가입 후 91일째부터 보장됩니다.']) ?>
      <?= field('product_notice_conditional', '보장 표현별 추가 문구', $product['notice_conditional'], ['type' => 'textarea', 'rows' => 2, 'nocount' => true, 'shared' => true, 'optional' => true, 'help' => '일반암·유사암 같은 표현을 쓰면 정의 문구를 여기에 넣어요.']) ?>
      <?= field('product_notice_expandable', '‘펼치기’ 안에 접어 둘 설명', $product['notice_expandable'], ['type' => 'textarea', 'rows' => 2, 'nocount' => true, 'shared' => true, 'optional' => true, 'help' => '필수가 아닌 설명만. 비우면 ‘펼치기’ 버튼이 사라져요.']) ?>
      <span id="common-notice-link" hidden></span>
      <details class="more"<?= $data['notice_override'] ? ' open' : '' ?>>
        <summary>이 페이지만 다른 유의문구 쓰기</summary>
        <div class="more-body">
          <?= toggle('notice_override', '이 페이지만 다른 문구 쓰기', (bool)$data['notice_override'], '켜면 위 상품 문구 대신 아래 문구가 이 페이지에만 쓰여요.', ' data-toggle="#noticeOverride"') ?>
          <div id="noticeOverride" style="margin-top:12px">
            <?= field('notice_lines', '항상 보이는 문구 (이 페이지 전용)', $data['notice_lines'] ?: $product['notice_lines'], ['type' => 'textarea', 'rows' => 3, 'nocount' => true]) ?>
            <?= field('notice_conditional', '보장 표현별 추가 문구 (이 페이지 전용)', $data['notice_conditional'] ?: $product['notice_conditional'], ['type' => 'textarea', 'rows' => 2, 'nocount' => true]) ?>
            <?= field('notice_expandable', '‘펼치기’ 안에 접어 둘 설명 (이 페이지 전용)', $data['notice_expandable'] ?: $product['notice_expandable'], ['type' => 'textarea', 'rows' => 2, 'nocount' => true]) ?>
          </div>
        </div>
      </details>
    </section>

    <section class="card" id="sec-seo">
      <div class="card-head"><div><h2><span class="card-num">8</span>검색·공유 문구</h2><p>검색 결과와 카톡 공유에 보이는 문구예요. 페이지 화면에는 안 보여요.</p></div></div>
      <div class="autofill"><button type="button" class="btn is-sm is-autofill" data-autofill data-brand="<?= e($set['brand_name']) ?>">✨ 빈 칸 자동 채우기</button><span class="autofill-msg" data-autofill-msg aria-live="polite">8·9번 빈 칸을 한 번에 채워요 · 2~7번을 먼저 쓰면 더 정확해요</span></div>

      <div class="mgroup">
        <div class="mgroup-head"><b>검색 결과</b><span>구글·네이버에 이렇게 보여요</span></div>
        <div class="serp" data-serp data-auto-title="<?= e($product['name'] . ' | ' . $set['brand_name']) ?>"><div class="serp-site"><i>H</i><div><?= e($set['og_site_name'] ?: $set['brand_name']) ?><small><?= e(preg_replace('#^https?://#', '', site_origin())) ?> › <?= e($product['slug']) ?></small></div></div>
          <div class="serp-title" data-serp-title></div><div class="serp-desc" data-serp-desc></div></div>
        <?= field('seo_title', 'title::제목', $data['seo_title'], ['max' => 80, 'rec' => SEO_TITLE_RANGE[1], 'min' => SEO_TITLE_RANGE[0], 'optional' => true, 'placeholder' => '비우면: 첫 화면 제목 | 상품명 | OO생명', 'help' => SEO_TITLE_RANGE[1] . '자 이내면 잘리지 않아요.']) ?>
        <?= field('seo_description', 'meta description::설명', $data['seo_description'], ['type' => 'textarea', 'rows' => 2, 'max' => SEO_DESC_RANGE[1], 'rec' => SEO_DESC_RANGE[1], 'min' => SEO_DESC_RANGE[0], 'mark' => true, 'placeholder' => '상품명 + 무엇을 보장하는지 + 이 페이지에서 알 수 있는 것', 'help' => SEO_DESC_RANGE[0] . '~' . SEO_DESC_RANGE[1] . '자 · <b>심의 받은 표현만</b>']) ?>
      </div>

      <details class="mgroup is-fold">
        <summary class="mgroup-head"><b>카카오톡·SNS 공유</b><span>비우면 검색 결과 문구를 그대로 써요</span></summary>
        <div class="mgroup-body">
          <?php $ogImg = asset_url($set['og_image_path']); ?>
          <div class="share"><div class="share-img"<?= $ogImg ? ' style="background-image:url(' . e($ogImg) . ')"' : '' ?>><?= $ogImg ? '' : '공유 이미지 없음' ?></div>
            <div class="share-body"><b data-share-title></b><p data-share-desc></p><small><?= e(preg_replace('#^https?://#', '', site_origin())) ?></small></div></div>
          <?= field('og_title', 'og:title::공유 제목', $data['og_title'], ['max' => 80, 'rec' => 40, 'optional' => true, 'placeholder' => '비우면 검색 결과 제목']) ?>
          <?= field('og_description', 'og:description::공유 설명', $data['og_description'], ['type' => 'textarea', 'rows' => 2, 'max' => 200, 'rec' => 80, 'optional' => true, 'placeholder' => '비우면 검색 결과 설명', 'help' => '공유 이미지는 <a class="link" href="/admin/settings.php#sec-seo">공통 설정</a>에서 바꿔요.']) ?>
          <span id="common-og-link" hidden></span>
        </div>
      </details>

      <?php $idxSib = $variant ? array_values(array_filter(variants_of($pid), fn($s) => (int)$s['id'] !== $id && $s['robots_index'])) : []; ?>
      <div class="mgroup">
        <div class="mgroup-head"><b>검색 노출</b><span>광고 전용 페이지는 끄고, 상품마다 대표 페이지 하나만 켜요</span></div>
        <?= toggle('robots_index', 'meta robots::검색엔진·AI에 노출', (bool)$data['robots_index'], '끄면 검색에 안 나와요. 광고로 들어온 사람만 보는 페이지면 꺼 두세요.') ?>
        <?php if ($idxSib): ?><div class="callout is-warn" style="margin:8px 0 0"><?= icon('info') ?><div>같은 상품의 <b><?= e(implode(', ', array_map(fn($s) => $s['label'] ?: $s['slug'], $idxSib))) ?></b>도 켜져 있어요. 대표 페이지 하나만 켜는 걸 권장해요.</div></div><?php endif ?>
        <details class="more is-sub">
          <summary>대표 주소 (canonical) <span class="muted" style="font-weight:400">보통 비워 둬요</span></summary>
          <div class="more-body">
            <?= field('canonical_url', 'canonical::대표 주소', $data['canonical_url'], ['type' => 'url', 'max' => 500, 'optional' => true, 'nocount' => true, 'placeholder' => '비우면: ' . ($variant ? site_origin() . public_url($product, $variant) : site_origin() . '/?product=…&stage=…'), 'help' => '실서버 주소는 <a class="link" href="/admin/settings.php#sec-seo">공통 설정 › 기준 도메인</a>에서 정해요.' . ($set['site_url'] === '' ? ' <b>지금은 localhost로 나가요.</b>' : '')]) ?>
          </div>
        </details>
      </div>
    </section>

    <section class="card" id="sec-schema">
      <div class="card-head"><div><h2><span class="card-num">9</span>AI 검색용 정보</h2><p>AI가 “어느 회사의 어떤 보험”인지 알아듣게 하는 정보예요. 페이지 화면에는 안 보여요.</p></div></div>
      <div class="autofill"><button type="button" class="btn is-sm is-autofill" data-autofill data-brand="<?= e($set['brand_name']) ?>">✨ 빈 칸 자동 채우기</button><span class="autofill-msg" data-autofill-msg aria-live="polite">8·9번 빈 칸을 한 번에 채워요 · 2~7번을 먼저 쓰면 더 정확해요</span></div>
      <?php if (!$data['robots_index']): ?><div class="callout is-warn"><?= icon('info') ?><div>검색 노출이 꺼져 있어서(noindex) 지금은 AI가 수집하지 않아요.</div></div><?php endif ?>

      <div class="mgroup">
        <div class="mgroup-head"><b>이 상품<?= shared_chip() ?></b><span>같은 상품의 모든 페이지에 함께 적용돼요</span></div>
        <div id="schemaProductBox">
          <?= field('schema_category', 'category::보험 종류', $product['schema_category'] ?? '', ['max' => 60, 'mark' => true, 'placeholder' => '예: 암보험, 정기보험, 실손보험']) ?>
          <?= field('schema_description', 'description::상품 설명', $product['schema_description'] ?? '', ['type' => 'textarea', 'rows' => 2, 'max' => 500, 'rec' => 150, 'optional' => true, 'placeholder' => '비우면 핵심 정보 요약을 써요', 'help' => '“무엇을 보장하나요?”에 대한 답을 상품명을 넣어 한두 문장으로']) ?>
        </div>
        <?= toggle('schema_product', 'FinancialProduct::보험 상품 정보 내보내기', (bool)($product['schema_product'] ?? 1), '', ' data-toggle="#schemaProductBox"') ?>
      </div>

      <div class="mgroup">
        <div class="mgroup-head"><b>이 페이지</b></div>
        <?= field('schema_keywords', 'keywords::핵심 키워드', $data['schema_keywords'] ?? '', ['max' => 300, 'mark' => true, 'placeholder' => '예: 암보험, 비갱신형 암보험, 암진단비', 'help' => '쉼표로 3~6개 · 본문에 실제로 나오는 말로']) ?>
      </div>

      <?php
        // 자동으로 나가는 스키마 현황
        $faqN = count(array_filter($faqs, fn($f) => clean($f['question']) !== '' && clean($f['answer']) !== ''));
        $auto = [
            ['WebPage', '이 페이지 기본 정보', true, '항상 · 제목·설명·키워드', '#sec-seo'],
            ['FAQPage', '자주 묻는 질문', $data['faq_schema'] && $faqN, $data['faq_schema'] ? ($faqN ? "질문 {$faqN}개 · 6번에서 추가·수정" : '6번에 질문을 넣으면 자동으로 나가요') : '6번에서 꺼져 있어요', '#sec-faq'],
            ['FinancialProduct', '보험 상품', !empty($product['schema_product']), '위 ‘보험 상품 정보’', '#schemaProductBox'],
            ['Organization', '회사 정보', $set['org_schema'] === '1', '공통 설정 › 메타 태그', '/admin/settings.php#sec-seo'],
            ['WebSite', '사이트 정보', $set['website_schema'] === '1', '공통 설정 › 메타 태그', '/admin/settings.php#sec-seo'],
            ['BreadcrumbList', '이동 경로 (회사 › 상품 › 이 페이지)', $set['breadcrumb_schema'] === '1', '공통 설정 › 메타 태그 · 자동', '/admin/settings.php#sec-seo'],
            ['speakable', 'AI 인용 영역 (핵심 요약·FAQ)', $set['schema_speakable'] === '1', '공통 설정 › 메타 태그', '/admin/settings.php#sec-seo'],
        ];
        $blocks  = schema_blocks_decode($data['schema_blocks'] ?? '[]');
        $pageUrl = $variant ? site_origin() . public_url($product, $variant) : '';
        $tplData = [
            'Article' => ['headline' => clean($data['hero_title']), 'datePublished' => date('Y-m-d')],
        ];
      ?>
      <details class="mgroup is-fold">
        <summary class="mgroup-head"><b>자동으로 나가는 정보</b><span><?= count(array_filter($auto, fn($a) => $a[2])) ?>개 나가는 중 · 회사·사이트·이동 경로는 <a class="link" href="/admin/settings.php#sec-seo">공통 설정</a>에서</span></summary>
        <div class="mgroup-body">
          <ul class="sb-auto">
            <?php foreach ($auto as [$type, $label, $on, $where, $href]): ?>
            <li class="<?= $on ? 'is-on' : 'is-off' ?>"><span class="sb-dot" aria-hidden="true"></span><code class="tagname"><?= e($type) ?></code><b><?= e($label) ?></b><span class="pill <?= $on ? 'is-live' : 'is-off' ?>"><?= $on ? '나가는 중' : '꺼짐' ?></span><a class="link" href="<?= e($href) ?>"<?= $href[0] === '#' ? ' data-jump' : '' ?>><?= e($where) ?></a></li>
            <?php endforeach ?>
          </ul>
          <span id="common-schema-link" hidden></span>
        </div>
      </details>

      <details class="mgroup is-fold"<?= ($blocks || trim($data['schema_custom'] ?? '') !== '') ? ' open' : '' ?>>
        <summary class="mgroup-head"><b>고급 설정</b><span>스키마 추가 · 직접 작성 · 코드 보기 (개발 담당자용)</span></summary>
        <div class="mgroup-body">
      <div class="sb-wrap">
        <span class="lbl" style="display:block;margin:0 0 4px">스키마 추가 <span class="muted" style="font-weight:400">가입 방법·용어 풀이처럼 이 페이지에만 있는 내용 · 최대 <?= SCHEMA_BLOCKS_MAX ?>개</span></span>
        <div class="sb-list" data-sb-list data-max="<?= SCHEMA_BLOCKS_MAX ?>">
          <?php foreach ($blocks as $i => $b) echo schema_block_form($b['type'], $b['data'], 's' . $i); ?>
        </div>
        <p class="sb-empty" data-sb-empty<?= $blocks ? ' hidden' : '' ?>>추가한 스키마가 없어요.</p>
        <div class="sb-add">
          <select data-sb-pick aria-label="추가할 스키마 유형">
            <option value="">+ 스키마 유형 고르기</option>
            <?php foreach (SCHEMA_BLOCK_TYPES as $type => $def): ?><option value="<?= e($type) ?>"><?= e($def['label'] . ' · ' . $type) ?></option><?php endforeach ?>
            <option disabled>자주 묻는 질문 · FAQPage (6번에서 자동)</option>
            <option disabled>이동 경로 · BreadcrumbList (공통 설정에서 자동)</option>
          </select>
          <button type="button" class="btn" data-sb-add disabled><?= icon('plus') ?>추가</button>
        </div>
        <?php foreach (SCHEMA_BLOCK_TYPES as $type => $def): ?><template data-sb-tpl="<?= e($type) ?>"><?= schema_block_form($type, $tplData[$type] ?? [], '__B__') ?></template><?php endforeach ?>
      </div>

      <?php $sample = json_encode(['@context' => 'https://schema.org', '@type' => 'Service', 'name' => $product['name'] . ' 보험금 청구', 'serviceType' => '보험금 청구', 'provider' => ['@type' => 'Organization', 'name' => $set['brand_name']],
          'description' => '[안내 문구 작성] 보험금 청구 방법 안내', 'url' => 'https://'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
      <details class="more is-sub"<?= trim($data['schema_custom'] ?? '') !== '' ? ' open' : '' ?>>
        <summary>JSON-LD 직접 작성하기 <span class="muted" style="font-weight:400">(고급 · 선택)</span></summary>
        <div class="more-body">
          <div style="margin:0 0 12px"><?= help_html('목록에 없는 유형을 schema.org 형식으로. 저장할 때 문법을 검사해요. 후기 별점(Review)은 넣지 마세요.') ?></div>
          <?= field('schema_custom', 'script type="application/ld+json"::직접 작성', $data['schema_custom'] ?? '', ['type' => 'textarea', 'rows' => 10, 'max' => SCHEMA_CUSTOM_MAX, 'nocount' => true, 'optional' => true, 'placeholder' => '{ "@type": "...", ... }', 'attrs' => ' class="code-input" spellcheck="false" data-json="schemaState"']) ?>
          <div class="json-bar"><span id="schemaState" class="json-state" aria-live="polite"></span><button type="button" class="btn is-sm is-white" data-schema-sample="f-schema_custom" data-sample="<?= e($sample) ?>">예시 넣기 (서비스)</button></div>
        </div>
      </details>

      <?php if ($meta): $ld = json_encode($meta['jsonld'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
      <details class="more is-sub">
        <summary>지금 나가는 JSON-LD 보기 <span class="muted" style="font-weight:400">(저장 기준 · <?= e(implode(' · ', array_unique($meta['schema_types']))) ?>)</span></summary>
        <div class="more-body">
          <pre class="code-out"><?= e($ld) ?></pre>
          <div class="json-bar">
            <button type="button" class="btn is-sm is-white" data-copy="<?= e('<script type="application/ld+json">' . $ld . '</script>') ?>"><?= icon('copy') ?><span>코드 복사</span></button>
            <a class="btn is-sm is-white" href="https://search.google.com/test/rich-results" target="_blank" rel="noopener"><?= icon('external') ?>구글 리치 결과 테스트</a>
            <a class="btn is-sm is-white" href="https://validator.schema.org/" target="_blank" rel="noopener"><?= icon('external') ?>Schema.org 검사기</a>
          </div>
        </div>
      </details>
      <?php endif ?>
        </div>
      </details>
    </section>

    <div class="savebar"><span class="savebar-msg"><?= $variant ? '마지막 저장 ' . e(date('n월 j일 H:i', strtotime($variant['updated_at']))) : '아직 저장하지 않았어요' ?></span><button class="btn is-primary" type="submit"><?= $variant ? '저장하기' : '페이지 만들기' ?></button></div>
  </form>

  <aside class="side-panel" aria-label="미리보기와 점검">
    <?php if ($variant): ?>
    <?= live_preview($previewUrl, '<details class="lp-check"><summary>' . checks_panel($checks, true) . '<span class="lp-more">자세히</span></summary><div class="lp-check-body">' . checks_panel($checks) . '<p class="muted">저장한 내용 기준으로 점검해요.</p></div></details>') ?>
    <?php else: ?>
    <div class="card"><div class="empty" style="padding:24px 8px"><b>저장하면 미리보기가 열려요</b>먼저 제목과 영문 주소를 넣고 ‘페이지 만들기’를 눌러 주세요. 그다음부터는 입력하는 대로 옆에서 바로 보여요.</div></div>
    <?php endif ?>
  </aside>
</div>

<style>
.sub-title { display: block; margin-bottom: 8px; font-size: 13px; color: var(--g600); }
.more { margin-top: 4px; border-top: 1px solid var(--g100); }
.more summary { cursor: pointer; list-style: none; padding: 16px 0; font-weight: 700; font-size: 15px; display: flex; align-items: center; gap: 8px; }
.more summary::-webkit-details-marker { display: none; }
.more summary::before { content: ""; width: 8px; height: 8px; border-right: 2px solid var(--g500); border-bottom: 2px solid var(--g500); transform: rotate(-45deg); transition: transform .2s; }
.more[open] summary::before { transform: rotate(45deg); }
.more-body { padding-bottom: 8px; }
.code-input { font: 13px/1.6 ui-monospace, SFMono-Regular, Menlo, monospace; }
.code-out { margin: 0 0 12px; padding: 14px 16px; max-height: 360px; overflow: auto; border-radius: var(--r-l); background: var(--g50); box-shadow: inset 0 0 0 1px var(--g200); font: 12px/1.6 ui-monospace, SFMono-Regular, Menlo, monospace; white-space: pre; }
.json-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: -6px 0 12px; }
.sb-auto { list-style: none; margin: 0 0 16px; padding: 0; display: flex; flex-direction: column; gap: 8px; }
.sb-auto li { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 14px; }
.sb-auto li b { font-weight: 600; }
.sb-auto li .pill { padding: 2px 8px; font-size: 12px; }
.sb-auto li .link { margin-left: auto; font-size: 13px; }
.sb-auto .sb-dot { display: none; }
.sb-wrap { margin-top: 16px; }
.sb-list { display: flex; flex-direction: column; gap: 12px; margin-top: 8px; }
.sb-block { padding: 18px 18px 4px; border-radius: var(--r-l); background: #fff; box-shadow: inset 0 0 0 1px var(--g200); }
.sb-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 4px; }
.sb-head b { font-size: 15px; display: flex; align-items: center; gap: 6px; }
.sb-desc { margin: 0 0 14px; }
.sb-empty { margin: 8px 0 0; padding: 16px; border-radius: var(--r-l); background: var(--g50); color: var(--g600); font-size: 14px; text-align: center; }
.sb-add { display: flex; gap: 8px; margin: 12px 0 20px; }
.sb-add select { flex: 1; min-width: 0; }
.json-state { margin-right: auto; font-size: 13px; font-weight: 600; }
.json-state.is-ok { color: var(--green); }
.json-state.is-error { color: var(--red); }
</style>
<?php admin_footer();
