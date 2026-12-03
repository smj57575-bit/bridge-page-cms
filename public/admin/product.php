<?php
// 상품 추가 · 삭제 전용
//   상품 값(상품명·색·계산 주소·버튼 문구·후기·유의문구)은 모두 '페이지 편집'에서 고친다 — 수정 위치를 한 곳으로
//   /admin/product.php            새 상품 만들기 → 바로 첫 페이지 편집으로
//   /admin/product.php?id=1       (예전 주소) 그 상품의 기본 페이지 편집으로 이동
//   POST action=delete            상품 삭제(페이지 관리 목록에서 호출)
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/admin_layout.php';
require_admin();

$id      = (int)param($_GET, 'id');
$product = $id ? product_by_id($id) : null;
if ($id && !$product) { http_response_code(404); exit('상품을 찾을 수 없습니다.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $product && param($_POST, 'action') === 'delete') {
    require_csrf();
    if (param($_POST, 'confirm_slug') !== $product['slug']) {
        flash('삭제하려면 상품 영문 주소(' . $product['slug'] . ')를 정확히 입력해 주세요.', 'error');
        redirect('/admin/pages.php');
    }
    foreach (variants_of($id) as $v) foreach (['image_path', 'image_mobile_path', 'og_image_path'] as $k) delete_upload($v[$k]);
    db()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
    flash("‘{$product['name']}’ 상품과 페이지를 모두 삭제했어요.");
    redirect('/admin/pages.php');
}

// 예전 '상품 설정' 주소 → 그 상품의 페이지 편집으로
if ($product) {
    $vs = variants_of($id);
    $target = null;
    foreach ($vs as $v) if ((int)$v['id'] === (int)$product['default_variant_id']) $target = $v;
    $target ??= $vs[0] ?? null;
    redirect($target ? "/admin/variant.php?id={$target['id']}" : "/admin/variant.php?product_id={$id}");
}

$data   = ['name' => '', 'slug' => '', 'theme_color' => '#FA6600', 'calculation_url' => ''];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    // 상품 추가는 이름·주소만 받는다(색·계산 주소 등은 다음 화면 '페이지 편집'에서 — 같은 칸을 두 번 묻지 않게)
    foreach (['name', 'slug'] as $k) $data[$k] = param($_POST, $k);
    if ($data['name'] === '') $errors[] = '상품명을 입력해 주세요.';
    if (!preg_match(SLUG_PATTERN, $data['slug'])) $errors[] = '영문 주소는 영문·숫자·-·_ 로 40자 이내여야 해요.';
    elseif (product_by_slug($data['slug'])) $errors[] = '같은 영문 주소의 상품이 이미 있어요.';
    if (!preg_match('/^#[0-9A-F]{6}$/', $data['theme_color'])) $errors[] = '포인트 컬러는 #RRGGBB 형식이에요.';
    if ($data['calculation_url'] !== '' && (!preg_match('#^https://#i', $data['calculation_url']) || !filter_var($data['calculation_url'], FILTER_VALIDATE_URL))) $errors[] = '계산 페이지 주소는 https:// 로 시작해야 해요.';
    if (!$errors) {
        $sort = (int)db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM products')->fetchColumn();
        db()->prepare("INSERT INTO products (slug, name, theme_color, calculation_url, notice_lines, notice_conditional, notice_expandable, sort_order, is_active) VALUES (?, ?, ?, ?, '', '', '', ?, 0)")
            ->execute([$data['slug'], $data['name'], $data['theme_color'], $data['calculation_url'], $sort]);
        flash('상품을 만들었어요. 이제 첫 페이지 내용을 채워 주세요. 상품 값도 이 화면에서 함께 고칠 수 있어요.');
        redirect('/admin/variant.php?product_id=' . (int)db()->lastInsertId());
    }
}

admin_header('상품 추가', 'pages');
echo page_head('상품 추가', '보종(예: e암보험)의 이름과 영문 주소만 정하면 돼요. 색·버튼 주소·내용은 다음 화면(페이지 편집)에서 한 번에 채워요.', '', '/admin/pages.php', '페이지 관리');
echo form_errors($errors);
?>
<form method="post" class="card" style="max-width:720px" novalidate>
  <?= csrf_field() ?>
  <?= field('name', '상품명', $data['name'], ['max' => 100, 'required' => true, 'placeholder' => 'e암보험(비갱신형) 무배당', 'help' => '페이지 헤더 오른쪽에 보여요.']) ?>
  <?= field('slug', '상품 영문 주소', $data['slug'], ['max' => 40, 'required' => true, 'nocount' => true, 'pattern' => '[A-Za-z0-9_\-]+', 'placeholder' => 'e-cancer', 'help' => '광고 주소에 들어가는 영문 이름이에요: /?product=<b>이 값</b><br>영문 소문자·숫자·하이픈(-)으로 써 주세요.']) ?>
  <div class="callout"><?= icon('info') ?><div>만든 상품은 <b>비공개</b>로 시작해요. 다음 화면에서 내용을 채운 뒤, 페이지 관리 목록에서 상품·페이지 스위치를 켜면 광고에 연결할 수 있어요.</div></div>
  <button class="btn is-primary" type="submit">상품 만들고 첫 페이지 채우기</button>
</form>
<?php admin_footer();
