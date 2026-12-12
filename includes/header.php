<?php
/** 共用頁首。頁面在載入前可設定 $pageTitle */
$flashes = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($pageTitle ?? '首頁') ?>｜Campus BookExchange</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="index.php">📚 Campus BookExchange</a>
  <nav>
    <a href="index.php">瀏覽書籍</a>
    <a href="add_book.php">我要賣書</a>
    <a href="manage_books.php">我的刊登</a>
    <a href="my_requests.php">我的請求</a>
    <a href="category_manage.php">學科分類</a>
    <a href="about.php">使用須知</a>
    <?php if (current_user_id() !== null): ?>
      <a href="profile.php">👤 <?= h($_SESSION['user_name']) ?></a>
      <form method="post" action="logout.php" class="inline">
        <?= csrf_field() ?><button class="link">登出</button>
      </form>
    <?php else: ?>
      <a href="login.php">登入</a>
      <a href="register.php">註冊</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php foreach ($flashes as [$type, $message]): ?>
  <div class="flash <?= h($type) ?>"><?= h($message) ?></div>
<?php endforeach; ?>
