<?php
// 계정 — 내 비밀번호 변경, 관리자 추가·삭제
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/admin_layout.php';
$me = require_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = param($_POST, 'action');

    if ($action === 'password') {
        $s = db()->prepare('SELECT password_hash FROM admin_users WHERE id = ?');
        $s->execute([$me['id']]);
        $new = (string)($_POST['new_password'] ?? '');
        if (!password_verify((string)($_POST['current_password'] ?? ''), (string)$s->fetchColumn())) $errors[] = '현재 비밀번호가 맞지 않습니다.';
        elseif (mb_strlen($new) < 10) $errors[] = '새 비밀번호는 10자 이상으로 입력하세요.';
        elseif ($new !== (string)($_POST['new_password2'] ?? '')) $errors[] = '새 비밀번호가 서로 다릅니다.';
        if (!$errors) {
            db()->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            flash('비밀번호를 바꿨어요.');
            redirect('/admin/account.php');
        }
    }

    if ($action === 'add') {
        $username = param($_POST, 'username');
        $pw       = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[a-z0-9_.-]{3,40}$/', $username)) $errors[] = '아이디는 영문 소문자·숫자·_.- 3~40자예요.';
        if (mb_strlen($pw) < 10) $errors[] = '비밀번호는 10자 이상으로 입력하세요.';
        $dup = db()->prepare('SELECT 1 FROM admin_users WHERE username = ?');
        $dup->execute([$username]);
        if ($dup->fetchColumn()) $errors[] = '이미 있는 아이디예요.';
        if (!$errors) {
            db()->prepare('INSERT INTO admin_users (username, display_name, password_hash) VALUES (?, ?, ?)')
                ->execute([$username, mb_substr(param($_POST, 'display_name'), 0, 60), password_hash($pw, PASSWORD_DEFAULT)]);
            flash("관리자 ‘{$username}’ 를 추가했어요.");
            redirect('/admin/account.php');
        }
    }

    if ($action === 'delete') {
        $target = (int)param($_POST, 'user_id');
        if ($target === $me['id']) {
            flash('지금 로그인한 계정은 삭제할 수 없어요.', 'error');
        } else {
            db()->prepare('DELETE FROM admin_users WHERE id = ?')->execute([$target]);
            flash('관리자를 삭제했어요.');
        }
        redirect('/admin/account.php');
    }
}

$users = db()->query('SELECT id, username, display_name, last_login_at, created_at FROM admin_users ORDER BY id')->fetchAll();
$s = db()->prepare('SELECT password_hash FROM admin_users WHERE id = ?');
$s->execute([$me['id']]);
$isDefault = password_verify('admin1234', (string)$s->fetchColumn());

admin_header('계정', 'account');
echo page_head('계정', '내 비밀번호를 바꾸고, 함께 관리할 담당자를 추가해요.');
?>
<?php if ($isDefault): ?><div class="callout is-error" role="alert"><?= icon('alert') ?><div><b>초기 비밀번호(admin1234)를 쓰고 있어요.</b> 운영 전에 꼭 바꿔 주세요.</div></div><?php endif ?>
<?= form_errors($errors) ?>
<div class="grid-2" style="gap:16px;align-items:start">
  <form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <div class="card-head"><div><h2>내 비밀번호 바꾸기</h2><p><?= e($me['username']) ?> 계정</p></div></div>
    <?= field('current_password', '현재 비밀번호', '', ['type' => 'password', 'required' => true, 'nocount' => true]) ?>
    <?= field('new_password', '새 비밀번호', '', ['type' => 'password', 'required' => true, 'nocount' => true, 'help' => '10자 이상']) ?>
    <?= field('new_password2', '새 비밀번호 확인', '', ['type' => 'password', 'required' => true, 'nocount' => true]) ?>
    <button class="btn is-primary" type="submit">비밀번호 바꾸기</button>
  </form>

  <section class="card">
    <div class="card-head"><div><h2>관리자</h2><p>추가한 담당자도 모든 페이지를 고칠 수 있어요.</p></div></div>
    <table class="table">
      <thead><tr><th>아이디</th><th>이름</th><th>마지막 로그인</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><b><?= e($u['username']) ?></b></td><td><?= e($u['display_name']) ?></td><td class="muted"><?= e($u['last_login_at'] ? date('n월 j일 H:i', strtotime($u['last_login_at'])) : '-') ?></td>
          <td style="text-align:right"><?php if ((int)$u['id'] !== $me['id']): ?>
            <form method="post" data-confirm="‘<?= e($u['username']) ?>’ 관리자를 삭제할까요?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="btn is-sm is-danger" type="submit">삭제</button></form>
          <?php else: ?><span class="tag">나</span><?php endif ?></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table>
    <form method="post" style="margin-top:20px;padding-top:20px;border-top:1px solid var(--g100)">
      <?= csrf_field() ?><input type="hidden" name="action" value="add">
      <b style="display:block;margin-bottom:12px">담당자 추가</b>
      <div class="grid-2">
        <?= field('username', '아이디', '', ['required' => true, 'nocount' => true, 'pattern' => '[a-z0-9_.\-]{3,40}', 'help' => '영문 소문자·숫자 3~40자']) ?>
        <?= field('display_name', '이름', '', ['max' => 60, 'nocount' => true]) ?>
      </div>
      <?= field('password', '초기 비밀번호', '', ['type' => 'password', 'required' => true, 'nocount' => true, 'help' => '10자 이상 · 담당자에게 전달 후 바꾸게 해 주세요']) ?>
      <button class="btn" type="submit"><?= icon('plus') ?>추가</button>
    </form>
  </section>
</div>
<?php admin_footer();
