<?php
// 홈 — 한눈에 보기: 핵심 숫자, 지금 확인할 일, 처음 사용 안내
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/admin_layout.php';
$me = require_admin();

$stats = stats_by_variant(30);
$rows  = [];
foreach (products_all() as $p) {
    foreach (variants_of((int)$p['id']) as $v) {
        $page = load_page($p['slug'], $v['slug'], true);
        if (!$page) continue;
        $sum  = checks_summary(page_checks($page));
        $st   = $stats[(int)$v['id']] ?? ['views' => 0, 'clicks' => 0];
        $rows[] = ['p' => $p, 'v' => $v, 'sum' => $sum, 'st' => $st, 'live' => $p['is_active'] && $v['is_active']];
    }
}
$live   = array_filter($rows, fn($r) => $r['live']);
$views  = array_sum(array_map(fn($r) => $r['st']['views'], $rows));
$clicks = array_sum(array_map(fn($r) => $r['st']['clicks'], $rows));
$todo   = array_filter($rows, fn($r) => $r['sum']['error'] || $r['sum']['warn']);
usort($todo, fn($a, $b) => [$b['live'], $b['sum']['error']] <=> [$a['live'], $a['sum']['error']]);

admin_header('홈', 'dashboard');
echo page_head(
    '안녕하세요, ' . ($me['display_name'] ?: $me['username']) . '님',
    '광고 랜딩 페이지 현황이에요. 숫자는 최근 30일 기준이에요.',
    '<a class="btn is-primary" href="/admin/pages.php">' . icon('pages') . '페이지 관리</a>'
);
?>
<div class="stats">
  <div class="stat"><span>게시 중인 페이지</span><b><?= count($live) ?><small> / <?= count($rows) ?>개</small></b></div>
  <div class="stat"><span>방문</span><b><?= number_format($views) ?></b><small>광고로 들어온 횟수</small></div>
  <div class="stat"><span>계산 버튼 클릭</span><b><?= number_format($clicks) ?></b><small>OO생명 계산 페이지로 이동</small></div>
  <div class="stat is-accent"><span>클릭률</span><b><?= $views ? number_format($clicks / $views * 100, 1) . '%' : '-' ?></b><small>방문 중 버튼을 누른 비율</small></div>
</div>

<div class="grid-2" style="gap:16px;align-items:start">
  <section class="card">
    <div class="card-head"><div><h2>지금 확인할 일</h2><p>게시 전에 채우거나 고치면 좋은 페이지예요.</p></div></div>
    <?php if (!$todo): ?>
      <div class="empty"><b>모두 준비됐어요</b>확인이 필요한 페이지가 없어요.</div>
    <?php else: ?>
    <div class="todo">
      <?php foreach (array_slice($todo, 0, 6) as $r): $tone = $r['sum']['tone']; ?>
      <a href="/admin/variant.php?id=<?= (int)$r['v']['id'] ?>">
        <span class="todo-ic is-<?= $tone ?>"><?= icon($tone === 'error' ? 'alert' : 'info') ?></span>
        <span><b><?= e($r['p']['name']) ?> · <?= e($r['v']['label'] ?: $r['v']['slug']) ?></b>
          <small><?= $r['sum']['error'] ? '필수 ' . $r['sum']['error'] . '개' : '' ?><?= $r['sum']['error'] && $r['sum']['warn'] ? ' · ' : '' ?><?= $r['sum']['warn'] ? '권장 ' . $r['sum']['warn'] . '개' : '' ?> · <?= $r['live'] ? '게시 중' : '비공개' ?></small></span>
        <span class="go"><?= icon('back') ?></span>
      </a>
      <?php endforeach ?>
    </div>
    <?php endif ?>
  </section>

  <section class="card">
    <div class="card-head"><div><h2>이렇게 쓰면 돼요</h2><p>배너 광고 하나에 페이지 하나를 연결해요.</p></div></div>
    <ol class="guide">
      <li><b>상품 만들기</b><span>보종(예: e암보험) 이름과 주소만 정하면 바로 페이지 편집으로 넘어가요.</span></li>
      <li><b>페이지 편집에서 모두 수정</b><span>카피·카드·FAQ·후기·유의문구·상품 값까지 한 화면에서 고쳐요. 오른쪽에서 바로 미리 볼 수 있어요.</span></li>
      <li><b>점검 통과하기</b><span>빈 칸·검색 설정·접근성을 자동으로 확인해요. 빨간 항목만 해결하면 돼요.</span></li>
      <li><b>광고에 연결하기</b><span>페이지 관리에서 주소를 복사해 배너 랜딩 URL로 넣어요.</span></li>
    </ol>
  </section>
</div>
<style>
.guide { list-style: none; counter-reset: g; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 16px; }
.guide li { counter-increment: g; display: grid; grid-template-columns: 32px 1fr; column-gap: 12px; }
.guide li::before { content: counter(g); grid-row: span 2; width: 28px; height: 28px; border-radius: 50%; background: var(--primary-50); color: var(--primary-dark); display: grid; place-items: center; font-weight: 700; font-size: 14px; }
.guide b { font-size: 15px; }
.guide span { color: var(--g600); font-size: 14px; }
</style>
<?php admin_footer();
