<?php
// 브릿지페이지 — 광고 클릭이 도착하는 공개 화면
//   /?product={상품}&stage={변형}&utm_source=...   (관리자에서 입력한 내용을 서버가 HTML 로 그린다)
// 관리자로 로그인한 상태면 비공개 상품·변형도 미리보기로 보이고, 상단에 미리보기 바가 붙는다

require __DIR__ . '/../app/bootstrap.php';

$isPreview = current_admin() !== null;
$page = load_page(
    isset($_GET['product']) ? param($_GET, 'product') : null,
    isset($_GET['stage']) ? param($_GET, 'stage') : null,
    $isPreview
);

if (!$page) {
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>페이지를 찾을 수 없습니다</title>'
       . '<p style="font-family:sans-serif;padding:40px;text-align:center">요청하신 페이지가 없거나 게시가 종료되었습니다.</p>';
    exit;
}

['settings' => $set, 'product' => $p, 'variant' => $v, 'cards' => $cards, 'faqs' => $faqs, 'reviews' => $reviews, 'notice' => $notice, 'cta' => $cta] = $page;

// 미입력([ ... ])이면 class="ph" — 미리보기에서만 노랗게 보인다
function t(?string $s): string
{
    return e($s);
}
function ph(?string $s): string
{
    return is_placeholder($s) ? ' ph' : '';
}

// CTA 공통 속성: 주소가 없으면 데모 상태(클릭 시 안내)
function cta_attrs(string $href): string
{
    return $href !== '' ? 'href="' . e($href) . '"' : 'role="link" tabindex="0" aria-disabled="true"';
}
$ctaDemo = $cta['href'] === '' ? ' is-demo' : '';

$theme   = theme_vars($p['theme_color']);
$style   = implode('', array_map(fn($k, $val) => "{$k}:{$val};", array_keys($theme), $theme));
$hero    = asset_url($v['image_path']);
$heroMob = asset_url($v['image_mobile_path']);
$heroAlt = ($v['image_alt'] !== '' && !is_placeholder($v['image_alt'])) ? $v['image_alt'] : '';
$logo    = asset_url($set['brand_logo_path']);
$dpLogo  = asset_url($set['deposit_logo_path']);
$heroTitleAttr = clean($v['image_title']);
$meta    = page_meta($page);
$pBase   = trim(preg_replace('/\s+/', ' ', preg_replace('/\(.*?\)|무배당|유배당/u', '', $p['name'])));
$gtm     = preg_match('/^GTM-[A-Z0-9]{4,12}$/', $set['gtm_id']) ? $set['gtm_id'] : '';

// 측정·스크립트에 넘길 값(HTML 속성으로만 전달 — 스크립트 안에 값을 끼워 넣지 않는다)
$utmKeys = array_values(array_filter(array_map('trim', explode(',', $set['allowed_utm']))));

header('Content-Type: text/html; charset=UTF-8');
if ($isPreview) header('X-Robots-Tag: noindex');
?>
<!DOCTYPE html>
<html lang="ko" style="<?= e($style) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="<?= e($isPreview ? 'noindex, nofollow' : $meta['robots']) ?>">
<title><?= e($meta['title']) ?></title>
<?php if ($meta['description']): ?><meta name="description" content="<?= e($meta['description']) ?>"><?php endif ?>
<link rel="canonical" href="<?= e($meta['canonical']) ?>">
<meta name="theme-color" content="#FA6600">
<!-- 공유(카카오톡·페이스북·X 등) -->
<meta property="og:type" content="website">
<meta property="og:locale" content="ko_KR">
<meta property="og:site_name" content="<?= e($meta['site_name']) ?>">
<meta property="og:title" content="<?= e($meta['og_title']) ?>">
<?php if ($meta['og_desc']): ?><meta property="og:description" content="<?= e($meta['og_desc']) ?>"><?php endif ?>
<meta property="og:url" content="<?= e($meta['canonical']) ?>">
<?php if ($meta['og_image']): ?><meta property="og:image" content="<?= e($meta['og_image']) ?>"><meta name="twitter:card" content="summary_large_image"><?php else: ?><meta name="twitter:card" content="summary"><?php endif ?>

  <!-- 구조화 데이터(검색·AI 답변엔진용): WebPage + Organization + FAQPage -->
<script type="application/ld+json"><?= json_encode($meta['jsonld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<link rel="stylesheet" href="/assets/bridge.css?v=<?= filemtime(__DIR__ . '/assets/bridge.css') ?>">
<?php if ($gtm && !$isPreview): ?>
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?= e($gtm) ?>');</script>
<?php endif ?>
</head>
<body class="<?= $isPreview ? 'is-preview' : '' ?>"
      data-product="<?= e($p['slug']) ?>" data-product-id="<?= (int)$p['id'] ?>"
      data-variant="<?= e($v['slug']) ?>" data-variant-id="<?= (int)$v['id'] ?>"
      data-life-stage="<?= e($v['life_stage_id']) ?>"
      data-utm-keys="<?= e(implode(',', $utmKeys)) ?>"
      data-track="<?= $isPreview ? '0' : '1' ?>">

<?php if ($isPreview): $missing = count_placeholders($page); ?>
<div class="devbar" role="region" aria-label="관리자 미리보기">
  <strong>미리보기</strong>
  <?php if (!$p['is_active'] || !$v['is_active']): ?><span class="dev-warn">비공개 상태(일반 방문자에게는 404)</span><?php endif ?>
  <label>변형
    <select onchange="location.href=this.value" aria-label="변형 선택">
      <?php foreach ($page['variants'] as $opt): ?>
        <option value="<?= e(public_url($p, $opt)) ?>" <?= $opt['id'] === $v['id'] ? 'selected' : '' ?>><?= e($opt['label'] ?: $opt['slug']) ?><?= $opt['is_active'] ? '' : ' (비공개)' ?></option>
      <?php endforeach ?>
    </select>
  </label>
  <span class="dev-status">미입력 <?= $missing ?>개 · CTA URL <?= $cta['href'] ? '설정됨' : '미설정(데모)' ?> · 미리보기 방문은 집계하지 않음</span>
  <a href="/admin/variant.php?id=<?= (int)$v['id'] ?>">이 변형 수정</a>
  <a href="/admin/product.php?id=<?= (int)$p['id'] ?>">상품 설정</a>
</div>
<?php endif ?>

<header class="site-header<?= $set['header_layout'] === 'inline' ? ' is-inline' : '' ?>">
  <div class="wrap header-in">
    <span class="brand">
      <?php if ($logo): ?>
        <img class="brand-logo" src="<?= e($logo) ?>" alt="<?= e($set['brand_logo_alt'] ?: $set['brand_name']) ?>"<?= img_dims($set['brand_logo_path']) ?> decoding="async">
      <?php else: ?><?= e($set['brand_name']) ?><?php endif ?>
    </span>
    <span class="product-name"><?= e($p['name']) ?></span>
  </div>
</header>

<main>
  <!-- 1. 히어로 띠: PC 좌 카피·오브제 / 우 CTA·관심 질문 카드, 모바일 1단 -->
  <section class="hero-band" aria-labelledby="heroTitle">
    <div class="wrap top-grid">
      <div class="hero">
        <div class="hero-text">
          <span class="eyebrow"><?= e($p['name']) ?></span>
          <h1 id="heroTitle" class="<?= ph($v['hero_title']) ?>"><?= t($v['hero_title']) ?></h1>
          <p class="hero-sub<?= ph($v['hero_subtitle']) ?>"><?= t($v['hero_subtitle']) ?></p>
        </div>
        <figure class="hero-visual">
          <?php if ($hero): ?>
            <?php if ($heroMob): ?><picture><source media="(max-width: 767px)" srcset="<?= e($heroMob) ?>"><?php endif ?>
            <img src="<?= e($hero) ?>" alt="<?= e($heroAlt) ?>"<?= $heroTitleAttr ? ' title="' . e($heroTitleAttr) . '"' : '' ?><?= img_dims($v['image_path']) ?> fetchpriority="high" decoding="async">
            <?php if ($heroMob): ?></picture><?php endif ?>
          <?php else: ?>
            <div class="hero-ph" role="img" aria-label="맞춤 비주얼 이미지 자리"><span>맞춤 비주얼 이미지</span><span class="ph">[추후 제공: 이미지 파일]</span></div>
          <?php endif ?>
        </figure>
      </div>

      <div class="side">
        <a class="cta cta-top<?= $ctaDemo ?>" data-cta="top" data-cta-no="1" <?= cta_attrs($cta['href']) ?>>
          <span><?= e($cta['top']) ?></span>
          <svg class="cta-arrow" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false"><path d="M7 4l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
        <h2 class="side-title"><?= e($pBase) ?> 궁금한 점</h2>
        <p class="side-hint">눌러서 답변을 확인하세요</p>
        <div class="cards">
          <?php foreach ($cards as $i => $c): $id = 'card_0' . ($i + 1); ?>
          <article class="flip-card" data-card-id="<?= $id ?>">
            <div class="flip-inner">
              <div class="face front" id="<?= $id ?>-front">
                <span class="q-chip" aria-hidden="true">Q<?= $i + 1 ?></span>
                <h3 class="flip-h"><button class="flip-btn" type="button" aria-expanded="false" aria-controls="<?= $id ?>-back"><span class="flip-q<?= ph($c['question']) ?>"><?= t($c['question']) ?></span></button></h3>
                <span class="flip-hint" aria-hidden="true">답변 확인 <svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true" focusable="false"><path d="M16 10a6 6 0 1 1-2-4.5M16 3v3.5h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
              </div>
              <div class="face back" id="<?= $id ?>-back" role="group" aria-label="답변" tabindex="-1" inert aria-hidden="true">
                <div class="back-text">
                  <p class="back-a<?= ph($c['answer']) ?>"><?= t($c['answer']) ?></p>
                  <?php if ($c['conditions'] !== ''): ?><p class="back-cond<?= ph($c['conditions']) ?>"><?= t($c['conditions']) ?></p><?php endif ?>
                  <button class="back-btn" type="button" aria-label="앞으로 돌아가기" title="앞으로 돌아가기"><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M16 10a6 6 0 1 1-2-4.5M16 3v3.5h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                </div>
                <a class="cta cta-card<?= $ctaDemo ?>" data-cta="<?= $id ?>" data-cta-no="<?= $i + 2 ?>" <?= cta_attrs($cta['href']) ?>><?= e($cta['card']) ?></a>
              </div>
            </div>
          </article>
          <?php endforeach ?>
        </div>
      </div>
    </div>
  </section>

  <!-- 2. 핵심 정보 요약: 배너형 카드 -->
  <section class="band band-summary" aria-labelledby="summaryTitle">
    <div class="wrap">
      <div class="summary">
        <h2 id="summaryTitle" class="summary-label"><?= e($pBase) ?> 핵심 정보</h2>
        <p id="keySummary" class="<?= ph($v['key_summary']) ?>"><?= nl2br(t($v['key_summary'])) ?></p>
      </div>
    </div>
  </section>

  <!-- 3. 가입 후기: 회색 띠 + 가운데 제목 (관리자: 상품 설정·페이지 편집 > 가입 후기) -->
  <?php if ($page['show_reviews']): $rvAuto = $p['reviews_autoplay'] && count($reviews) > 1; ?>
  <section class="band band-gray reviews" aria-labelledby="reviewsTitle">
    <div class="wrap">
      <div class="sec-head">
        <h2 id="reviewsTitle"><?= e($p['reviews_title'] ?: '가입 후기') ?></h2>
        <?php if ($reviews): ?><p class="reviews-note"><?= e(review_note($p)) ?></p><?php endif ?>
      </div>
      <div class="reviews-stage">
        <?php if ($rvAuto): ?>
        <button type="button" class="rv-toggle" id="rvToggle" title="움직임 멈춤" aria-pressed="false" aria-controls="rvTrack">
          <svg class="ic-pause" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M8 5v14M16 5v14" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" fill="none"/></svg>
          <svg class="ic-play" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M8 5l11 7-11 7z" fill="currentColor"/></svg>
          <span class="rv-toggle-label sr-only">움직임 멈춤</span>
        </button>
        <?php endif ?>
        <div class="rv-viewport" id="rvViewport">
          <div class="rv-track<?= $rvAuto ? '' : ' is-static' ?>" id="rvTrack" style="--rv-duration: <?= max(12, count($reviews) * (int)$p['reviews_speed']) ?>s">
            <?php if ($reviews): foreach ($rvAuto ? [false, true] : [false] as $clone): ?>
            <ul class="rv-list<?= $clone ? ' rv-clone' : '' ?>"<?= $clone ? ' aria-hidden="true" inert' : '' ?>>
              <?php foreach ($reviews as $r): ?>
              <li class="rv-item"><span class="rv-quote" aria-hidden="true">“</span><blockquote class="rv-bq"><p class="rv-text"><?= e($r['body']) ?></p></blockquote><p class="rv-meta"><?= e($r['meta']) ?></p></li>
              <?php endforeach ?>
            </ul>
            <?php endforeach; else: ?>
            <p class="rv-empty"><span class="ph">[추후 제공: 가입 후기(상품 페이지 공개 후기 중 선별)]</span></p>
            <?php endif ?>
          </div>
        </div>
      </div>
    </div>
  </section>
  <?php endif ?>

  <!-- 4. FAQ -->
  <?php if ($faqs): ?>
  <section class="band faq" aria-labelledby="faqTitle">
    <div class="wrap narrow">
      <div class="sec-head"><h2 id="faqTitle"><?= e($pBase) ?> 자주 묻는 질문</h2></div>
      <div id="faqList">
        <?php foreach ($faqs as $i => $f): ?>
        <details class="faq-item" data-faq-id="faq_0<?= $i + 1 ?>">
          <summary><span class="faq-q-mark" aria-hidden="true">Q</span><h3 class="faq-q<?= ph($f['question']) ?>"><?= t($f['question']) ?></h3></summary>
          <div class="faq-a<?= ph($f['answer']) ?>"><?= nl2br(t($f['answer'])) ?></div>
        </details>
        <?php endforeach ?>
      </div>
    </div>
  </section>
  <?php endif ?>

</main>

  <!-- 5. 필수 유의사항: 페이지 하단 정보(footer) — 필수 문구는 항상 노출, 펼치기는 보조 설명 전용 -->
  <footer class="band band-gray notice-band" aria-labelledby="noticeTitle">
    <div class="wrap">
      <div class="notice">
        <div class="notice-head">
          <h2 id="noticeTitle">필수 유의사항</h2>
          <?php if ($notice['expandable']): ?>
          <button class="notice-toggle" id="noticeToggle" type="button" aria-expanded="false" aria-controls="noticeMore">
            <span class="notice-toggle-label">펼치기</span>
            <svg class="chev" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M5 7.5l5 5 5-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </button>
          <?php endif ?>
        </div>
        <div class="notice-always">
          <div class="notice-dp">
            <?php if ($dpLogo): ?><img class="dp-img" src="<?= e($dpLogo) ?>" alt="<?= e($set['deposit_logo_alt']) ?>"<?= img_dims($set['deposit_logo_path']) ?> loading="lazy" decoding="async"><?php else: ?><span class="dp-logo ph">[예금자보호 로고]</span><?php endif ?>
            <p><?= e($set['deposit_text']) ?></p>
          </div>
          <?php foreach ($notice['lines'] as $line): ?><p class="<?= ph($line) ?>"><?= t($line) ?></p><?php endforeach ?>
        </div>
        <?php if ($notice['expandable']): ?>
        <div class="notice-more" id="noticeMore" hidden>
          <?php foreach ($notice['expandable'] as $line): ?><p class="<?= ph($line) ?>"><?= t($line) ?></p><?php endforeach ?>
        </div>
        <?php endif ?>
        <p class="notice-approval">
          <?php foreach ($notice['approval'] as $line): ?><span class="<?= ph($line) ?>"><?= t($line) ?></span><?php endforeach ?>
        </p>
      </div>
    </div>
  </footer>


<a class="float-cta<?= $ctaDemo ?>" data-cta="floating" data-cta-no="<?= count($cards) + 2 ?>" aria-label="<?= e($cta['floating_aria']) ?>" <?= cta_attrs($cta['href']) ?>>
  <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" focusable="false">
    <rect x="5" y="3" width="14" height="18" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/>
    <rect x="8" y="6" width="8" height="3.2" rx=".8" fill="currentColor"/>
    <circle cx="9" cy="13" r="1.1" fill="currentColor"/><circle cx="12" cy="13" r="1.1" fill="currentColor"/><circle cx="15" cy="13" r="1.1" fill="currentColor"/>
    <circle cx="9" cy="17" r="1.1" fill="currentColor"/><circle cx="12" cy="17" r="1.1" fill="currentColor"/><circle cx="15" cy="17" r="1.1" fill="currentColor"/>
  </svg>
  <span class="float-label"><?= e($cta['floating']) ?></span>
</a>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script src="/assets/bridge.js?v=<?= filemtime(__DIR__ . '/assets/bridge.js') ?>" defer></script>
</body>
</html>
