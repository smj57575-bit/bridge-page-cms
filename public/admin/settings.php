<?php
// 공통 설정 — 모든 페이지에 함께 쓰는 값: 브랜드, CTA 기본 문구, 공통 유의문구, 검색·공유, 측정
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/admin_layout.php';
require_admin();

$set    = settings();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $new = [];
    foreach (['brand_name', 'brand_logo_alt', 'cta_top', 'cta_floating', 'cta_floating_aria', 'allowed_utm', 'default_product', 'gtm_id', 'deposit_logo_alt', 'site_url', 'og_site_name', 'org_url', 'org_legal_name', 'org_phone'] as $k) $new[$k] = param($_POST, $k);
    $new['cta_card']      = str_replace("\r\n", "\n", param($_POST, 'cta_card'));
    $new['deposit_text']  = param($_POST, 'deposit_text');
    $new['common_notice'] = implode("\n", lines(param($_POST, 'common_notice')));
    $new['header_layout'] = param($_POST, 'header_layout') === 'inline' ? 'inline' : 'split';
    $new['org_schema']    = param($_POST, 'org_schema') === '1' ? '1' : '0';
    $new['website_schema'] = param($_POST, 'website_schema') === '1' ? '1' : '0';
    $new['breadcrumb_schema'] = param($_POST, 'breadcrumb_schema') === '1' ? '1' : '0';
    $new['schema_speakable']  = param($_POST, 'schema_speakable') === '1' ? '1' : '0';
    $sameAs = lines(param($_POST, 'org_same_as'));
    foreach ($sameAs as $u) if (!preg_match('#^https?://#i', $u) || !filter_var($u, FILTER_VALIDATE_URL)) $errors[] = "공식 채널 주소를 확인해 주세요: {$u}";
    $new['org_same_as'] = implode("\n", $sameAs);
    $new['site_url']      = rtrim($new['site_url'], '/');

    if ($new['brand_name'] === '') $errors[] = '브랜드명을 입력해 주세요.';
    if ($new['org_schema'] === '1' && ($new['org_legal_name'] === '' || $new['org_url'] === '')) $errors[] = '회사 정보(Organization)를 켰다면 법인명과 회사 대표 사이트를 입력해 주세요.';
    if ($new['cta_top'] === '' || $new['cta_card'] === '' || $new['cta_floating'] === '') $errors[] = '계산 버튼 기본 문구 3곳을 모두 입력해 주세요.';
    if ($new['gtm_id'] !== '' && !preg_match('/^GTM-[A-Z0-9]{4,12}$/', $new['gtm_id'])) $errors[] = 'GTM ID는 GTM-XXXXXXX 형식이에요.';
    if ($new['default_product'] !== '' && !product_by_slug($new['default_product'])) $errors[] = '기본 상품을 다시 골라 주세요.';
    if ($new['site_url'] !== '' && !preg_match('#^https?://[^/\s]+$#i', $new['site_url'])) $errors[] = '사이트 주소는 https://도메인 형식으로, 뒤에 경로 없이 입력해 주세요.';
    if ($new['org_url'] !== '' && !filter_var($new['org_url'], FILTER_VALIDATE_URL)) $errors[] = '회사 대표 사이트 주소를 확인해 주세요.';
    $new['allowed_utm'] = implode(',', array_filter(array_map('trim', explode(',', $new['allowed_utm'])), fn($k) => preg_match('/^[a-z0-9_]{1,40}$/', $k)));

    $new['brand_logo_path']   = handle_image('brand_logo', $set['brand_logo_path'], 'brand', $errors, 'brand-logo');
    $new['deposit_logo_path'] = handle_image('deposit_logo', $set['deposit_logo_path'], 'brand', $errors, 'deposit-protection');
    $new['og_image_path']     = handle_image('og_image', $set['og_image_path'], 'og', $errors, 'og-share');

    // 이미지가 있으면 대체텍스트 필수, 없으면 필요 없음
    if ($new['brand_logo_path'] !== '' && $new['brand_logo_alt'] === '') $errors[] = '헤더 CI의 대체텍스트(img alt)를 입력해 주세요. (CI 이미지를 비우면 필요 없어요)';
    if ($new['deposit_logo_path'] !== '' && $new['deposit_logo_alt'] === '') $errors[] = '예금자보호 로고의 대체텍스트(img alt)를 입력해 주세요. (로고를 비우면 필요 없어요)';
    if ($new['og_image_path'] === '') $errors[] = '기본 공유 이미지(og:image)를 올려 주세요. 카카오톡·SNS 공유와 검색 점수에 필요해요.';

    if ($errors) foreach (['brand_logo_path', 'deposit_logo_path', 'og_image_path'] as $k) if ($new[$k] !== $set[$k]) delete_upload($new[$k]);

    if (!$errors) {
        foreach (['brand_logo_path', 'deposit_logo_path', 'og_image_path'] as $k) if ($new[$k] !== $set[$k]) delete_upload($set[$k]);
        save_settings($new);
        flash('공통 설정을 저장했어요. 모든 페이지에 바로 반영됐어요.');
        redirect('/admin/settings.php');
    }
    $set = array_merge($set, $new);
}

admin_header('공통 설정', 'settings');
echo page_head('공통 설정', '모든 상품·페이지에 함께 적용돼요. 여기 있는 값은 이 화면에서만 바꿀 수 있어요.');
echo form_errors($errors);
?>
<div class="editor">
  <nav class="toc" aria-label="설정 목록">
    <a href="#sec-brand"><i>1</i>브랜드</a>
    <a href="#sec-cta"><i>2</i>계산 버튼</a>
    <a href="#sec-notice"><i>3</i>공통 유의문구</a>
    <a href="#sec-seo"><i>4</i>메타 태그</a>
    <a href="#sec-track"><i>5</i>연결·측정</a>
  </nav>
  <form method="post" enctype="multipart/form-data" data-dirty novalidate>
    <?= csrf_field() ?>

    <section class="card" id="sec-brand">
      <div class="card-head"><div><h2><span class="card-num">1</span>브랜드</h2><p>페이지 맨 위 헤더에 쓰여요.</p></div></div>
      <?= image_field('brand_logo', '헤더 CI', $set['brand_logo_path'], '제공받은 원본 그대로(변형 금지) · 투명 PNG') ?>
      <div class="grid-2">
        <?= field('brand_name', '브랜드명', $set['brand_name'], ['max' => 40, 'required' => true, 'help' => '로고가 없을 때 글자로 보이고, 페이지 제목에도 쓰여요.']) ?>
        <?= field('brand_logo_alt', 'img alt::CI 대체텍스트', $set['brand_logo_alt'], ['max' => 80, 'mark' => true, 'help' => '화면낭독기가 로고 대신 읽는 이름']) ?>
      </div>
      <div class="field"><span class="lbl">헤더 배치</span>
        <div class="radio-cards">
          <label class="radio-card"><input type="radio" name="header_layout" value="split" <?= $set['header_layout'] !== 'inline' ? 'checked' : '' ?>><b>CI · 상품명 좌우로 나누기</b><span>심의 의견 반영 · 권장</span></label>
          <label class="radio-card"><input type="radio" name="header_layout" value="inline" <?= $set['header_layout'] === 'inline' ? 'checked' : '' ?>><b>OO생명 | 상품명</b><span>붙여 쓰기(와이어프레임 원안)</span></label>
        </div>
      </div>
    </section>

    <section class="card" id="sec-cta">
      <div class="card-head"><div><h2><span class="card-num">2</span>계산 버튼 기본 문구</h2><p>① 상단 큰 버튼 ②③ 카드 뒷면 ④ 오른쪽 아래 동그란 버튼. ‘1분’ 같은 표현은 근거·심의 확인이 필요해요.</p></div></div>
      <div class="grid-2">
        <?= field('cta_top', '① 상단 큰 버튼', $set['cta_top'], ['max' => 60, 'required' => true]) ?>
        <?= field('cta_card', '②③ 카드 뒷면 버튼 (줄바꿈 가능)', $set['cta_card'], ['type' => 'textarea', 'rows' => 2, 'max' => 60, 'required' => true]) ?>
        <?= field('cta_floating', '④ 동그란 버튼 (아주 짧게)', $set['cta_floating'], ['max' => 20, 'required' => true]) ?>
        <?= field('cta_floating_aria', 'aria-label::④ 동그란 버튼 화면낭독기용 이름', $set['cta_floating_aria'], ['max' => 60, 'help' => '짧은 문구 대신 읽어 줄 전체 이름']) ?>
      </div>
    </section>

    <section class="card" id="sec-notice">
      <div class="card-head"><div><h2><span class="card-num">3</span>공통 유의문구</h2><p>모든 페이지 맨 아래에 항상 보여요. 13px·짙은 회색으로 고정돼요.</p></div></div>
      <?= image_field('deposit_logo', '예금자보호 로고', $set['deposit_logo_path'], '필수 항목 · 원본 비율 그대로') ?>
      <?= field('deposit_logo_alt', 'img alt::예금자보호 로고 대체텍스트', $set['deposit_logo_alt'], ['max' => 100, 'mark' => true, 'help' => '로고를 비우면 입력하지 않아도 돼요.']) ?>
      <?= field('deposit_text', '예금자보호 문구', $set['deposit_text'], ['type' => 'textarea', 'rows' => 4, 'nocount' => true]) ?>
      <?= field('common_notice', '모든 상품 공통 문구 (한 줄에 하나)', $set['common_notice'], ['type' => 'textarea', 'rows' => 4, 'nocount' => true, 'help' => '상품별 유의문구 아래에 이어서 표시돼요.']) ?>
    </section>

    <section class="card" id="sec-seo">
      <div class="card-head"><div><h2><span class="card-num">4</span>메타 태그 기본값 (SEO·GEO·AEO)</h2><p>검색엔진과 AI 답변엔진이 페이지를 정확히 이해하도록 돕는 기본값이에요.</p></div></div>
      <div class="grid-2">
        <?= field('site_url', 'canonical · og:url::기준 도메인', $set['site_url'], ['type' => 'url', 'max' => 200, 'nocount' => true, 'placeholder' => 'https://bridge.example.com', 'help' => '대표 주소(canonical)와 공유 링크의 기준. 비우면 지금 접속한 주소를 써요. 실서버 도메인을 꼭 넣어 주세요.']) ?>
        <?= field('og_site_name', 'og:site_name::사이트 이름', $set['og_site_name'], ['max' => 40]) ?>
      </div>
      <?= image_field('og_image', 'og:image::기본 공유 이미지', $set['og_image_path'], '1200×630 · 모든 페이지의 공유 이미지로 쓰여요', false, true) ?>
      <?= toggle('org_schema', 'JSON-LD Organization::회사 정보 구조화 데이터', $set['org_schema'] === '1', '구조화 데이터(Organization)로 회사 이름·로고·대표 사이트를 함께 내보내요. AI 답변이 출처를 OO생명으로 정확히 표시하는 데 도움돼요.', ' data-toggle="#orgBox"') ?>
      <div id="orgBox">
        <div class="grid-2">
          <?= field('org_url', 'Organization url::회사 대표 사이트', $set['org_url'], ['type' => 'url', 'max' => 200, 'nocount' => true, 'mark' => true]) ?>
          <?= field('org_legal_name', 'legalName::법인명', $set['org_legal_name'], ['max' => 100, 'mark' => true, 'help' => '등기상 정식 회사 이름. AI가 “OO생명 = OO생명보험주식회사”로 연결해요.']) ?>
        </div>
        <?= field('org_same_as', 'sameAs::공식 채널 주소 (한 줄에 하나)', $set['org_same_as'], ['type' => 'textarea', 'rows' => 4, 'nocount' => true, 'optional' => true, 'placeholder' => "https://blog.naver.com/...\nhttps://www.youtube.com/@...\nhttps://www.instagram.com/...\nhttps://ko.wikipedia.org/wiki/OO생명", 'help' => '공식 블로그·유튜브·인스타그램·위키백과 등. 검색엔진과 AI가 “이 채널들이 모두 같은 회사”라고 이해해요. 네이버 서치어드바이저의 ‘연관 채널’도 이 값을 읽어요.']) ?>
        <?= field('org_phone', 'contactPoint::고객센터 번호', $set['org_phone'], ['max' => 30, 'nocount' => true, 'optional' => true, 'placeholder' => '예: 1588-6363', 'help' => '“OO생명 고객센터 번호”를 물으면 AI가 이 번호를 답할 수 있어요.']) ?>
      </div>
      <?= toggle('website_schema', 'JSON-LD WebSite::사이트 정보 구조화 데이터', $set['website_schema'] === '1', '사이트 이름·주소를 내보내 모든 페이지를 한 사이트로 묶어요. 검색 결과에 사이트 이름이 정확히 표시되는 데 도움돼요.') ?>
      <?= toggle('breadcrumb_schema', 'JSON-LD BreadcrumbList::이동 경로 자동 만들기', $set['breadcrumb_schema'] === '1', '모든 페이지에 ‘회사 › 상품 › 페이지 제목’ 이동 경로를 자동으로 내보내요. 검색 결과에 주소 대신 경로가 보이고, AI가 페이지의 위치를 이해해요. 페이지마다 따로 입력하지 않아요.') ?>
      <?= toggle('schema_speakable', 'speakable::핵심 요약·FAQ를 AI 인용 영역으로 지정', $set['schema_speakable'] === '1', '모든 페이지의 ‘핵심 정보 요약’과 ‘자주 묻는 질문’을 AI 음성·답변이 우선 읽을 부분으로 표시해요.') ?>
    </section>

    <section class="card" id="sec-track">
      <div class="card-head"><div><h2><span class="card-num">5</span>연결·측정</h2></div></div>
      <div class="grid-2">
        <div class="field"><label class="lbl" for="f-dp">기본 상품</label>
          <select id="f-dp" name="default_product"><option value="">(공개된 첫 상품)</option>
            <?php foreach (products_all() as $p): ?><option value="<?= e($p['slug']) ?>" <?= $set['default_product'] === $p['slug'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach ?>
          </select><p class="help">주소에 상품이 없거나 잘못됐을 때 보여줄 상품</p></div>
        <?= field('gtm_id', 'Google 태그 관리자 ID', $set['gtm_id'], ['max' => 20, 'nocount' => true, 'optional' => true, 'placeholder' => 'GTM-XXXXXXX', 'help' => '넣으면 페이지뷰·버튼 클릭 이벤트를 GTM·GA4로 받을 수 있어요.']) ?>
      </div>
      <?= field('allowed_utm', '계산 페이지로 넘길 utm 값 (쉼표로 구분)', $set['allowed_utm'], ['max' => 300, 'nocount' => true]) ?>
    </section>

    <div class="savebar"><span class="savebar-msg">변경하면 모든 페이지에 바로 반영돼요</span><button class="btn is-primary" type="submit">저장하기</button></div>
  </form>

  <aside class="side-panel" aria-label="미리보기">
    <?php $pv = load_page($set['default_product'] ?: null, null, true); ?>
    <?php if ($pv): ?>
      <?= live_preview(public_url($pv['product'], $pv['variant']), '<p class="muted">미리보기: ' . e($pv['product']['name'] . ' · ' . ($pv['variant']['label'] ?: $pv['variant']['slug'])) . ' — 공통 설정은 모든 페이지에 똑같이 적용돼요.</p>') ?>
    <?php else: ?>
      <div class="card"><div class="empty"><b>미리볼 페이지가 없어요</b>상품과 페이지를 만들면 공통 설정이 어디에 쓰이는지 여기서 보여 드려요.</div></div>
    <?php endif ?>
  </aside>
</div>
<?php admin_footer();
