<?php
// 페이지 관리 — 상품(보종)별 페이지 목록: 게시 상태, 준비도, 성과, 광고 주소
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/admin_layout.php';
require_admin();

// 목록에서 바로 공개/비공개 전환 (페이지 · 상품)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = param($_POST, 'action');
    $on     = param($_POST, 'is_active') === '1' ? 1 : 0;
    if ($action === 'toggle_variant' && ($v = variant_by_id((int)param($_POST, 'id')))) {
        // 공개는 필수 칸을 모두 채운 페이지만
        $issues = $on ? publish_issues($v, product_by_id((int)$v['product_id']) ?? [], count(faqs_of((int)$v['id']))) : [];
        if ($issues) {
            flash("‘" . ($v['label'] ?: $v['slug']) . "’ 페이지는 필수 칸 " . count($issues) . '개가 비어 있어 공개할 수 없어요: ' . publish_issues_text($issues) . '. 편집에서 채운 뒤 다시 켜 주세요.', 'error');
            redirect('/admin/pages.php');
        }
        db()->prepare('UPDATE variants SET is_active = ? WHERE id = ?')->execute([$on, (int)$v['id']]);
        $p = product_by_id((int)$v['product_id']);
        $msg = "‘" . ($v['label'] ?: $v['slug']) . "’ 페이지를 " . ($on ? '공개했어요.' : '비공개로 바꿨어요.');
        if ($on && $p && !$p['is_active']) $msg .= ' 상품이 비공개라 아직 방문자에게는 보이지 않아요.';
        flash($msg);
    } elseif ($action === 'toggle_product' && ($p = product_by_id((int)param($_POST, 'id')))) {
        // 상품을 켜면 공개로 켜 둔 페이지가 바로 보이므로, 그 페이지들도 필수 칸을 확인
        if ($on) {
            $bad = array_filter(variants_of((int)$p['id']), fn($v) => $v['is_active'] && publish_issues($v, $p, count(faqs_of((int)$v['id']))));
            if ($bad) {
                flash("‘{$p['name']}’ 상품을 공개할 수 없어요. 필수 칸이 빈 페이지가 있어요: " . implode(', ', array_map(fn($v) => $v['label'] ?: $v['slug'], $bad)) . '. 편집에서 채우거나 그 페이지를 비공개로 바꿔 주세요.', 'error');
                redirect('/admin/pages.php');
            }
        }
        db()->prepare('UPDATE products SET is_active = ? WHERE id = ?')->execute([$on, (int)$p['id']]);
        flash("‘{$p['name']}’ 상품을 " . ($on ? '공개했어요.' : '비공개로 바꿨어요. 이 상품의 모든 페이지가 방문자에게 보이지 않아요.'));
    }
    redirect('/admin/pages.php');
}

// 목록용 작은 스위치: 바꾸는 즉시 저장
function list_switch(string $action, int $id, bool $on, string $aria, string $offConfirm): string
{
    return '<form method="post" class="list-switch" data-autosubmit data-off-confirm="' . e($offConfirm) . '">' . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="is_active" value="0">'
        . '<label class="switch is-sm"><input type="checkbox" role="switch" name="is_active" value="1" aria-label="' . e($aria) . '"' . ($on ? ' checked' : '') . '><span class="track"><span class="thumb"></span></span></label></form>';
}

$stats    = stats_by_variant(30);
$products = products_all();

admin_header('페이지 관리', 'pages');
echo page_head(
    '페이지 관리',
    '상품(보종)마다 여러 페이지를 만들 수 있어요. 페이지 하나 = 광고 랜딩 주소 하나예요. 내용 수정은 모두 ‘편집’에서 해요.',
    '<a class="btn is-primary" href="/admin/product.php">' . icon('plus') . '상품 추가</a>'
);

if (!$products): ?>
  <section class="card"><div class="empty"><b>아직 상품이 없어요</b>상품을 먼저 추가하면 그 아래에 페이지를 만들 수 있어요.<br><br><a class="btn is-primary" href="/admin/product.php">상품 추가</a></div></section>
<?php endif;

foreach ($products as $p): $variants = variants_of((int)$p['id']); ?>
<section class="card">
  <div class="prod-head" style="margin-bottom:16px">
    <span class="prod-dot" style="background: <?= e($p['theme_color']) ?>"></span>
    <h2><?= e($p['name']) ?></h2>
    <span class="prod-switch"><?= list_switch('toggle_product', (int)$p['id'], (bool)$p['is_active'], $p['name'] . ' 상품 공개', "‘{$p['name']}’ 상품을 비공개로 바꿀까요? 이 상품의 모든 페이지(광고 랜딩)가 방문자에게 보이지 않아요.") ?><?= status_pill((bool)$p['is_active'], '상품 공개', '상품 비공개') ?></span>
    <div class="ph-actions">
      <a class="btn is-sm is-primary" href="/admin/variant.php?product_id=<?= (int)$p['id'] ?>"><?= icon('plus') ?>페이지 추가</a>
      <details class="del">
        <summary class="btn is-sm is-white" aria-label="<?= e($p['name']) ?> 상품 삭제">⋯</summary>
        <form method="post" action="/admin/product.php?id=<?= (int)$p['id'] ?>" class="del-pop" data-confirm="‘<?= e($p['name']) ?>’ 상품과 모든 페이지를 삭제할까요? 되돌릴 수 없어요.">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete">
          <b>상품 삭제</b><p>페이지·카드·FAQ·후기가 모두 삭제돼요. 확인을 위해 <b><?= e($p['slug']) ?></b> 를 입력하세요.</p>
          <div class="field" style="margin:0"><input name="confirm_slug" aria-label="상품 영문 주소 확인" autocomplete="off" placeholder="<?= e($p['slug']) ?>"></div>
          <button class="btn is-sm is-danger" type="submit">삭제</button>
        </form>
      </details>
    </div>
  </div>
  <?php if (!$p['is_active']): ?><div class="callout is-warn"><?= icon('info') ?><div>상품이 비공개라 아래 페이지는 모두 방문자에게 보이지 않아요. 상품 이름 옆 스위치로 ‘상품 공개’를 켜 주세요.</div></div><?php endif ?>

  <?php if (!$variants): ?>
    <div class="empty"><b>페이지가 없어요</b>‘페이지 추가’로 첫 광고 랜딩을 만들어 보세요.</div>
  <?php else: ?>
  <div class="plist" role="table" aria-label="<?= e($p['name']) ?> 페이지 목록">
    <div class="prow is-head" role="row"><span>페이지</span><span>상태</span><span>준비도</span><span class="num">방문</span><span class="num">클릭</span><span class="num">클릭률</span><span></span></div>
    <?php foreach ($variants as $v):
        $page = load_page($p['slug'], $v['slug'], true);
        $sum  = checks_summary(page_checks($page));
        $st   = $stats[(int)$v['id']] ?? ['views' => 0, 'clicks' => 0];
        $live = $p['is_active'] && $v['is_active'];
        $url  = site_origin() . public_url($p, $v);
    ?>
    <div class="prow" role="row">
      <a class="prow-title" href="/admin/variant.php?id=<?= (int)$v['id'] ?>">
        <b><?= e($v['label'] ?: $v['slug']) ?><?php if ((int)$p['default_variant_id'] === (int)$v['id']): ?> <span class="tag">기본</span><?php endif ?></b>
        <small><?= e($v['hero_title']) ?></small>
      </a>
      <span class="prow-status">
        <?= list_switch('toggle_variant', (int)$v['id'], (bool)$v['is_active'], ($v['label'] ?: $v['slug']) . ' 페이지 공개', "‘" . ($v['label'] ?: $v['slug']) . "’ 페이지를 비공개로 바꿀까요? 이 주소로 들어오는 광고 방문자에게는 상품의 기본 페이지가 보여요.") ?>
        <?= status_pill($live, '게시 중', $v['is_active'] ? '상품 비공개' : '비공개') ?>
      </span>
      <span>
        <span class="ready" style="color: var(--<?= ['ok' => 'green', 'warn' => 'amber', 'error' => 'red'][$sum['tone']] ?>)"><?= e($sum['label']) ?></span>
        <span class="bar is-<?= $sum['tone'] ?>"><i style="width: <?= $sum['score'] ?>%"></i></span>
      </span>
      <span class="num"><?= number_format($st['views']) ?></span>
      <span class="num"><?= number_format($st['clicks']) ?></span>
      <span class="num"><?= $st['views'] ? number_format($st['clicks'] / $st['views'] * 100, 1) . '%' : '-' ?></span>
      <span class="prow-actions">
        <button type="button" class="btn is-sm is-white" data-copy="<?= e($url) ?>" title="<?= e($url) ?>"><?= icon('copy') ?><span>주소 복사</span></button>
        <a class="btn is-sm is-white" href="<?= e(public_url($p, $v)) ?>" target="_blank" rel="noopener" aria-label="<?= e(($v['label'] ?: $v['slug']) . ' 새 창으로 보기') ?>"><?= icon('external') ?></a>
        <a class="btn is-sm" href="/admin/variant.php?id=<?= (int)$v['id'] ?>"><?= icon('edit') ?>편집</a>
      </span>
    </div>
    <?php endforeach ?>
  </div>
  <?php endif ?>
</section>
<?php endforeach ?>

<div class="callout"><?= icon('info') ?><div>광고마다 매체를 구분하려면 복사한 주소 뒤에 <b>&amp;utm_source=naver</b> 처럼 붙이세요. 성과 집계와 OO생명 계산 페이지로 그대로 전달돼요.</div></div>
<?php admin_footer();
