<?php
/** 分類列表（公開，含統計）／新增、修改、刪除分類（需登入） */
require __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/../includes/auth.php';
    csrf_verify();
    $action = input('action');
    $id     = (int)input('category_id');
    $name   = input('name');
    $desc   = input('description');

    if ($action !== 'delete' && ($name === '' || mb_strlen($name) > 50 || mb_strlen($desc) > 255)) {
        flash('分類名稱必填（50 字內），說明 255 字內', 'error');
        redirect('category_manage.php');
    }
    try {
        if ($action === 'create') {
            query('INSERT INTO category (CategoryName, Description) VALUES (?, ?)', [$name, $desc ?: null]);
            flash('分類已新增');
        } elseif ($action === 'update') {
            // 只能修改尚無書籍的分類，避免影響他人的刊登
            $n = query(
                'UPDATE category SET CategoryName = ?, Description = ?
                 WHERE CategoryID = ? AND NOT EXISTS (SELECT 1 FROM book WHERE book.CategoryID = ?)',
                [$name, $desc ?: null, $id, $id]
            )->rowCount();
            $n ? flash('分類已修改') : flash('找不到分類，或已有書籍使用而不可修改', 'error');
        } elseif ($action === 'delete') {
            $n = query('DELETE FROM category WHERE CategoryID = ?', [$id])->rowCount();
            $n ? flash('分類已刪除') : flash('找不到分類', 'error');
        }
    } catch (PDOException $e) {
        match (db_error_code($e)) {
            1062    => flash('分類名稱已存在', 'error'),
            1451    => flash('分類底下仍有書籍，不可刪除', 'error'), // ON DELETE RESTRICT
            default => throw $e,
        };
    }
    redirect('category_manage.php');
}

// 三表 LEFT JOIN＋GROUP BY＋COUNT / MIN / MAX / AVG
$categories = query(
    'SELECT c.CategoryID, c.CategoryName, c.Description,
            COUNT(b.BookID) AS BookCount, COUNT(t.BookID) AS SoldCount,
            MIN(b.Price) AS MinPrice, MAX(b.Price) AS MaxPrice, ROUND(AVG(b.Price)) AS AvgPrice
     FROM category c
     LEFT JOIN book b  ON b.CategoryID = c.CategoryID
     LEFT JOIN trade t ON t.BookID = b.BookID
     GROUP BY c.CategoryID, c.CategoryName, c.Description
     ORDER BY c.CategoryID'
)->fetchAll();

$pageTitle = '學科分類';
require __DIR__ . '/../includes/header.php';
?>
<h1>學科分類</h1>
<div class="table-wrap"><table>
  <tr><th>分類</th><th>說明</th><th>刊登數</th><th>已售出</th><th>價格範圍</th><th>平均刊登價</th><?php if (current_user_id()): ?><th>管理</th><?php endif; ?></tr>
  <?php foreach ($categories as $c): ?>
  <tr>
    <td><a href="index.php?category=<?= h($c['CategoryID']) ?>"><?= h($c['CategoryName']) ?></a></td>
    <td><?= h($c['Description'] ?? '—') ?></td>
    <td><?= h($c['BookCount']) ?></td>
    <td><?= h($c['SoldCount']) ?></td>
    <td><?= $c['BookCount'] ? 'NT$ ' . h($c['MinPrice']) . '～' . h($c['MaxPrice']) : '—' ?></td>
    <td><?= $c['BookCount'] ? 'NT$ ' . h($c['AvgPrice']) : '—' ?></td>
    <?php if (current_user_id()): ?>
    <td>
      <?php if (!$c['BookCount']): ?>
        <form method="post" class="inline">
          <?= csrf_field() ?><input type="hidden" name="category_id" value="<?= h($c['CategoryID']) ?>">
          <input name="name" required maxlength="50" value="<?= h($c['CategoryName']) ?>" aria-label="分類名稱">
          <input name="description" maxlength="255" value="<?= h($c['Description']) ?>" aria-label="說明">
          <button name="action" value="update" class="secondary">修改</button>
          <button name="action" value="delete" class="danger" onclick="return confirm('確定刪除此分類？')">刪除</button>
        </form>
      <?php else: ?><span class="muted">使用中</span><?php endif; ?>
    </td>
    <?php endif; ?>
  </tr>
  <?php endforeach; ?>
</table></div>

<?php if (current_user_id()): ?>
<form method="post" class="card stack narrow">
  <h2>新增分類</h2>
  <?= csrf_field() ?>
  <label>分類名稱 *<input name="name" required maxlength="50"></label>
  <label>說明<input name="description" maxlength="255"></label>
  <button name="action" value="create">新增</button>
</form>
<?php else: ?><p><a href="login.php">登入</a>後可新增分類。</p><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
