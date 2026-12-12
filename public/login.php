<?php
/** 登入：password_verify + Session */
require __DIR__ . '/../includes/functions.php';

$error = '';
$studentId = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $studentId = input('student_id');
    $password  = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $user = query('SELECT StudentID, Name, PasswordHash FROM member WHERE StudentID = ?', [$studentId])->fetch();
    if ($user && password_verify($password, $user['PasswordHash'])) {
        session_regenerate_id(true); // 防止 Session Fixation
        $_SESSION['user_id']   = $user['StudentID'];
        $_SESSION['user_name'] = $user['Name'];
        flash('歡迎回來，' . $user['Name']);
        redirect('index.php');
    }
    $error = '學號或密碼錯誤';
}
$pageTitle = '登入';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" class="card stack narrow">
  <h1>登入</h1>
  <?php if ($error): ?><div class="flash error"><?= h($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>學號<input name="student_id" required value="<?= h($studentId) ?>"></label>
  <label>密碼<input type="password" name="password" required></label>
  <button>登入</button>
  <span class="muted">還沒有帳號？<a href="register.php">註冊</a></span>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
