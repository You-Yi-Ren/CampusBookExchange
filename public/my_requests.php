<?php
/** 我的請求與購買紀錄；被接受後顯示賣家聯絡方式 */
require __DIR__ . '/../includes/auth.php';

$me = current_user_id();
// 聯絡方式只在 accepted 時由 SQL 取出
$rows = query(
    "SELECT r.BookID, r.Message, r.State, r.RequestedAt, b.Title, b.Price, m.Name AS SellerName,
            CASE WHEN r.State = 'accepted' THEN m.Email  END AS SellerEmail,
            CASE WHEN r.State = 'accepted' THEN m.LineID END AS SellerLine,
            t.FinalPrice, t.TradedAt
     FROM purchase_request r
     JOIN book b   ON b.BookID = r.BookID
     JOIN member m ON m.StudentID = b.SellerID
     LEFT JOIN trade t ON t.BookID = r.BookID AND t.BuyerID = r.BuyerID
     WHERE r.BuyerID = ?
     ORDER BY r.RequestedAt DESC",
    [$me]
)->fetchAll();
$summary = query(
    'SELECT COUNT(*) AS Bought, COALESCE(SUM(FinalPrice), 0) AS Spent FROM trade WHERE BuyerID = ?', [$me]
)->fetch();

$pageTitle = '我的請求';
require __DIR__ . '/../includes/header.php';
?>
<h1>我的請求與購買紀錄</h1>
<p class="muted">已購買 <?= h($summary['Bought']) ?> 本，累計花費 NT$ <?= h($summary['Spent']) ?></p>
<?php if (!$rows): ?><p class="card">你還沒有提出任何購買請求。</p><?php else: ?>
<div class="table-wrap"><table>
  <tr><th>書名</th><th>賣家</th><th>留言</th><th>請求時間</th><th>狀態</th><th>操作</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><a href="book_detail.php?id=<?= h($r['BookID']) ?>"><?= h($r['Title']) ?></a><br><span class="muted">NT$ <?= h($r['Price']) ?></span></td>
    <td><?= h($r['SellerName']) ?>
      <?php if ($r['SellerEmail']): ?><br><span class="muted"><?= h($r['SellerEmail']) ?><br>LINE：<?= h($r['SellerLine'] ?? '—') ?></span><?php endif; ?></td>
    <td>
      <?php if ($r['State'] === 'pending'): ?>
        <form method="post" action="update_request.php" class="inline">
          <?= csrf_field() ?><input type="hidden" name="book_id" value="<?= h($r['BookID']) ?>">
          <input name="message" maxlength="300" value="<?= h($r['Message']) ?>" aria-label="留言">
          <button class="secondary">修改留言</button>
        </form>
      <?php else: ?><?= h($r['Message'] ?? '—') ?><?php endif; ?>
    </td>
    <td><?= h($r['RequestedAt']) ?></td>
    <td>
      <?php if ($r['TradedAt']): ?>
        <span class="badge sold">已成交</span><br><span class="muted">NT$ <?= h($r['FinalPrice']) ?><br><?= h($r['TradedAt']) ?></span>
      <?php else: ?><span class="badge <?= h($r['State']) ?>"><?= h(REQUEST_STATE[$r['State']]) ?></span><?php endif; ?>
    </td>
    <td>
      <?php if (!$r['TradedAt'] && in_array($r['State'], ['pending', 'accepted'], true)): ?>
        <form method="post" action="cancel_request.php" class="inline" onsubmit="return confirm('確定取消這筆請求？')">
          <?= csrf_field() ?><input type="hidden" name="book_id" value="<?= h($r['BookID']) ?>">
          <button class="danger">取消請求</button>
        </form>
      <?php elseif (in_array($r['State'], ['rejected', 'cancelled'], true)): ?>
        <form method="post" action="delete_request.php" class="inline" onsubmit="return confirm('確定刪除這筆紀錄？')">
          <?= csrf_field() ?><input type="hidden" name="book_id" value="<?= h($r['BookID']) ?>">
          <button class="danger">刪除紀錄</button>
        </form>
      <?php else: ?>—<?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
