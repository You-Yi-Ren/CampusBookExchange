<?php
/** 修改售價、書況、備註（更新 book）；已成交不可修改 */
require __DIR__ . '/../includes/auth.php';

$me = current_user_id();
$id = (int)input('id', 'get');
// 擁有權檢查：SellerID 一律取自 Session
$book = query(
    'SELECT b.BookID, b.Title, b.Price, b.BookCondition, b.Note FROM book b
     WHERE b.BookID = ? AND b.SellerID = ?
       AND NOT EXISTS (SELECT 1 FROM trade t WHERE t.BookID = b.BookID)',
    [$id, $me]
)->fetch();
if (!$book) {
    flash('找不到或無權限（已成交的書不可修改）', 'error');
    redirect('manage_books.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $price     = parse_price(input('price'));
    $condition = input('condition');
    $note      = input('note');
    if ($price === null || !isset(CONDITIONS[$condition]) || mb_strlen($note) > 500) {
        flash('輸入資料不正確', 'error');
        redirect("edit_book.php?id=$id");
    }
    $n = query(
        'UPDATE book SET Price = ?, BookCondition = ?, Note = ?
         WHERE BookID = ? AND SellerID = ? AND NOT EXISTS (SELECT 1 FROM trade WHERE BookID = ?)',
        [$price, $condition, $note ?: null, $id, $me, $id]
    )->rowCount();
    $n ? flash('已更新') : flash('找不到或無權限', 'error');
    redirect('manage_books.php');
}
$pageTitle = '修改刊登';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" class="card stack narrow">
  <h1>修改刊登</h1>
  <p><strong><?= h($book['Title']) ?></strong></p>
  <?= csrf_field() ?>
  <label>售價（NT$）*<input type="number" name="price" required min="0" max="<?= MAX_PRICE ?>" value="<?= h($book['Price']) ?>"></label>
  <label>書況等級 *
    <select name="condition" required>
      <?php foreach (CONDITIONS as $value => $label): ?>
        <option value="<?= $value ?>" <?= $book['BookCondition'] === $value ? 'selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select></label>
  <label>備註（500 字內）<textarea name="note" maxlength="500" rows="4"><?= h($book['Note']) ?></textarea></label>
  <button>儲存</button>
  <a href="manage_books.php">取消</a>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
