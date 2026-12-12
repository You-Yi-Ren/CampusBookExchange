<?php
/** 註冊（新增 member） */
require __DIR__ . '/../includes/functions.php';

$error = '';
$f = ['student_id' => '', 'name' => '', 'email' => '', 'line_id' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($f as $key => $_) {
        $f[$key] = input($key);
    }
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!preg_match('/^[A-Za-z0-9]{4,20}$/', $f['student_id'])) {
        $error = '學號須為 4～20 碼英數字';
    } elseif ($f['name'] === '' || mb_strlen($f['name']) > 50) {
        $error = '請填寫姓名（50 字內）';
    } elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 100) {
        $error = 'Email 格式不正確';
    } elseif (mb_strlen($f['line_id']) > 50) {
        $error = 'LINE ID 最多 50 字';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = '密碼須為 8～72 字元';
    } else {
        try {
            query(
                'INSERT INTO member (StudentID, Name, Email, LineID, PasswordHash) VALUES (?, ?, ?, ?, ?)',
                [$f['student_id'], $f['name'], $f['email'], $f['line_id'] ?: null, password_hash($password, PASSWORD_DEFAULT)]
            );
            flash('註冊成功，請登入');
            redirect('login.php');
        } catch (PDOException $e) {
            if (db_error_code($e) !== 1062) {
                throw $e;
            }
            $error = '學號或 Email 已被註冊';
        }
    }
}
$pageTitle = '註冊';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" class="card stack narrow">
  <h1>註冊會員</h1>
  <?php if ($error): ?><div class="flash error"><?= h($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>學號 *<input name="student_id" required pattern="[A-Za-z0-9]{4,20}" value="<?= h($f['student_id']) ?>"></label>
  <label>姓名 *<input name="name" required maxlength="50" value="<?= h($f['name']) ?>"></label>
  <label>Email *<input type="email" name="email" required maxlength="100" value="<?= h($f['email']) ?>"></label>
  <label>LINE ID<input name="line_id" maxlength="50" value="<?= h($f['line_id']) ?>"></label>
  <label>密碼 *（至少 8 碼）<input type="password" name="password" required minlength="8" maxlength="72"></label>
  <button>註冊</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
