<?php
/** 刊登新書（新增 book、book_image）。售價於前端、後端、資料庫 CHECK 三層檢查 */
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/images.php';

$error = '';
$f = ['title' => '', 'author' => '', 'category' => '', 'price' => '', 'condition' => '', 'note' => ''];
$categories = query('SELECT CategoryID, CategoryName FROM category ORDER BY CategoryID')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($f as $key => $_) {
        $f[$key] = input($key);
    }
    $price = parse_price($f['price']);
    if ($f['title'] === '' || mb_strlen($f['title']) > 255) {
        $error = '請填寫書名（255 字內）';
    } elseif (mb_strlen($f['author']) > 100) {
        $error = '作者最多 100 字';
    } elseif (!in_array($f['category'], array_map('strval', array_column($categories, 'CategoryID')), true)) {
        $error = '請選擇學科分類';
    } elseif ($price === null) {
        $error = '售價須為 0～100,000 的整數';
    } elseif (!isset(CONDITIONS[$f['condition']])) {
        $error = '請選擇書況';
    } elseif (mb_strlen($f['note']) > 500) {
        $error = '備註最多 500 字';
    } else {
        try {
            $images = uploaded_images();
        } catch (DomainException $e) {
            $error = $e->getMessage();
        }
    }
    if ($error === '') {
        // 書籍與圖片要一起成功，否則都不寫入
        transaction(function () use ($f, $price, $images) {
            query(
                'INSERT INTO book (Title, Author, Price, BookCondition, Note, SellerID, CategoryID) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$f['title'], $f['author'] ?: null, $price, $f['condition'], $f['note'] ?: null, current_user_id(), (int)$f['category']]
            );
            save_images((int)db()->lastInsertId(), $images);
        }, '刊登成功');
        redirect('manage_books.php');
    }
}
$pageTitle = '刊登二手書';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" enctype="multipart/form-data" class="card stack narrow">
  <h1>刊登二手書</h1>
  <?php if ($error): ?><div class="flash error"><?= h($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>書名 *<input name="title" required maxlength="255" value="<?= h($f['title']) ?>"></label>
  <label>作者<input name="author" maxlength="100" value="<?= h($f['author']) ?>"></label>
  <label>學科分類 *
    <select name="category" required>
      <option value="">請選擇</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= h($c['CategoryID']) ?>" <?= $f['category'] === (string)$c['CategoryID'] ? 'selected' : '' ?>><?= h($c['CategoryName']) ?></option>
      <?php endforeach; ?>
    </select></label>
  <label>售價（NT$，0～100,000）*<input type="number" name="price" required min="0" max="<?= MAX_PRICE ?>" value="<?= h($f['price']) ?>"></label>
  <label>書況等級 *
    <select name="condition" required>
      <option value="">請選擇</option>
      <?php foreach (CONDITIONS as $value => $label): ?>
        <option value="<?= $value ?>" <?= $f['condition'] === $value ? 'selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select></label>
  <label>備註（500 字內）<textarea name="note" maxlength="500" rows="4"><?= h($f['note']) ?></textarea></label>
  <?php image_fields(); ?>
  <p class="muted">刊登者自動取自登入帳號</p>
  <button>確認刊登</button>
  <a href="manage_books.php">取消</a>
</form>
<script src="assets/images.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
