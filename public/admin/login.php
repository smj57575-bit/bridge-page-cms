<?php
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/admin_layout.php';

if (current_admin()) redirect('/admin/');

// 로그인 후 돌아갈 곳: 같은 사이트의 경로만
$next = param($_GET, 'next', '/admin/');
if (!preg_match('#^/(?!/)#', $next)) $next = '/admin/';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $key = throttle_key('admin_login');
    if (is_throttled($key)) {
        $error = '로그인 시도가 너무 많습니다. 15분 뒤 다시 시도하세요.';
    } else {
        $s = db()->prepare('SELECT * FROM admin_users WHERE username = ?');
        $s->execute([param($_POST, 'username')]);
        $user = $s->fetch();
        if ($user && password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
            clear_failures($key);
            session_regenerate_id(true);
            $_SESSION['admin'] = ['id' => (int)$user['id'], 'username' => $user['username'], 'display_name' => $user['display_name']];
            db()->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
            redirect($next);
        }
        record_failure($key);
        $error = '아이디 또는 비밀번호가 맞지 않습니다.';
    }
}

admin_header('로그인', '', true);
?>
<div class="login">
  <form class="card" method="post">
    <?= csrf_field() ?>
    <?php $lgSet = settings(); $lgLogo = asset_url($lgSet['brand_logo_path']); ?>
    <?php if ($lgLogo): ?><img class="login-ci" src="<?= e($lgLogo) ?>" alt="<?= e($lgSet['brand_logo_alt'] ?: $lgSet['brand_name']) ?>"><?php else: ?><span class="sb-mark" aria-hidden="true">B</span><?php endif ?>
    <h1>브릿지페이지 관리자</h1>
    <p>OO생명 광고 랜딩 페이지를 만들고 관리해요.</p>
    <?php if ($error): ?><div class="callout is-error" role="alert"><?= icon('alert') ?><div><?= e($error) ?></div></div><?php endif ?>
    <div class="field"><label class="lbl" for="u">아이디</label><input id="u" name="username" autocomplete="username" required autofocus value="<?= e(param($_POST, 'username')) ?>"></div>
    <div class="field"><label class="lbl" for="pw">비밀번호</label><input id="pw" type="password" name="password" autocomplete="current-password" required></div>
    <button class="btn is-primary" type="submit">로그인</button>
  </form>
</div>
<?php admin_footer();
