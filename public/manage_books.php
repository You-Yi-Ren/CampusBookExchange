<?php
/** 我的刊登：JOIN 多表＋COUNT / SUM / AVG */
require __DIR__ . '/../includes/auth.php';

$me = current_user_id();
$books = query(
    "SELECT b.BookID, b.Title, b.Price, c.CategoryName, s.BookStatus, t.FinalPrice,
            COUNT(r.BuyerID) AS RequestCount,
            COALESCE(SUM(r.State = 'pending'), 0) AS PendingCount
     FROM book b
     JOIN category c      ON c.CategoryID = b.CategoryID
     JOIN v_book_status s ON s.BookID = b.BookID
     LEFT JOIN purchase_request r ON r.BookID = b.BookID
     LEFT JOIN trade t            ON t.BookID = b.BookID
     WHERE b.SellerID = ?
     GROUP BY b.BookID, b.Title, b.Price, b.ListedAt, c.CategoryName, s.BookStatus, t.FinalPrice
     ORDER BY b.ListedAt DESC, b.BookID DESC",
    [$me]
)->fetchAll();
$stats = query(
    'SELECT COUNT(*) AS Listed, COUNT(t.BookID) AS Sold,
            COALESCE(SUM(t.FinalPrice), 0) AS Revenue, ROUND(AVG(t.FinalPrice)) AS AvgPrice
     FROM book b LEFT JOIN trade t ON t.BookID = b.BookID
     WHERE b.SellerID = ?',
    [$me]
)->fetch();

$pageTitle = '我的刊登';
require __DIR__ . '/../includes/header.php';
?>
<h1>我的刊登</h1>
<div class="stats">
  <div class="card"><span>刊登數</span><strong><?= h($stats['Listed']) ?></strong></div>
  <div class="card"><span>已售出</span><strong><?= h($stats['Sold']) ?></strong></div>
  <div class="card"><span>成交總額</span><strong>NT$ <?= h($stats['Revenue']) ?></strong></div>
  <div class="card"><span>平均成交價</span><strong><?= $stats['AvgPrice'] === null ? '—' : 'NT$ ' . h($stats['AvgPrice']) ?></strong></div>
</div>
<p><a class="button" href="add_book.php">＋ 刊登新書</a></p>
<?php if (!$books): ?><p class="card">你還沒有刊登任何書。</p><?php else: ?>
<div class="table-wrap"><table>
  <tr><th>書名</th><th>分類</th><th>刊登價</th><th>狀態</th><th>請求數（待回覆）</th><th>操作</th></tr>
  <?php foreach ($books as $b): ?>
  <tr>
    <td><a href="book_detail.php?id=<?= h($b['BookID']) ?>"><?= h($b['Title']) ?></a></td>
    <td><?= h($b['CategoryName']) ?></td>
    <td>NT$ <?= h($b['Price']) ?></td>
    <td><span class="badge <?= h($b['BookStatus']) ?>"><?= h(BOOK_STATUS[$b['BookStatus']]) ?></span>
      <?php if ($b['FinalPrice'] !== null): ?><br><span class="muted">成交 NT$ <?= h($b['FinalPrice']) ?></span><?php endif; ?></td>
    <td><?= h($b['RequestCount']) ?>（<?= h($b['PendingCount']) ?>）</td>
    <td>
      <a class="button secondary" href="book_requests.php?id=<?= h($b['BookID']) ?>">查看請求</a>
      <?php if ($b['BookStatus'] !== 'sold'): ?>
        <a class="button secondary" href="edit_book.php?id=<?= h($b['BookID']) ?>">修改</a>
        <form method="post" action="delete_book.php" class="inline" onsubmit="return confirm('刪除刊登會一併刪除它的購買請求，確定嗎？')">
          <?= csrf_field() ?><input type="hidden" name="book_id" value="<?= h($b['BookID']) ?>">
          <button class="danger">刪除</button>
        </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
