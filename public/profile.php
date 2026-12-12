<?php
/** 修改自己的 Email 與 LINE ID（更新 member） */
require __DIR__ . '/../includes/auth.php';

$me = current_user_id();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = input('email');
    $line  = input('line_id');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100 || mb_strlen($line) > 50) {
        flash('Email 或 LINE ID 格式不正確', 'error');
    } else {
        try {
            query('UPDATE member SET Email = ?, LineID = ? WHERE StudentID = ?', [$email, $line ?: null, $me]);
            flash('資料已更新');
        } catch (PDOException $e) {
            if (db_error_code($e) !== 1062) {
                throw $e;
            }
            flash('這個 Email 已被其他人使用', 'error');
        }
    }
    redirect('profile.php');
}
$user = query('SELECT StudentID, Name, Email, LineID, CreatedAt FROM member WHERE StudentID = ?', [$me])->fetch();
$pageTitle = '個人資料';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" class="card stack narrow">
  <h1>個人資料</h1>
  <p>學號：<?= h($user['StudentID']) ?><br>姓名：<?= h($user['Name']) ?><br>註冊時間：<?= h($user['CreatedAt']) ?></p>
  <?= csrf_field() ?>
  <label>Email *<input type="email" name="email" required maxlength="100" value="<?= h($user['Email']) ?>"></label>
  <label>LINE ID<input name="line_id" maxlength="50" value="<?= h($user['LineID']) ?>"></label>
  <button>儲存</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
