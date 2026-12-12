<?php
/** 某本書收到的請求列表；依限制 C2、C3 啟用或停用按鈕 */
require __DIR__ . '/../includes/auth.php';

$id = (int)input('id', 'get');
$book = query(
    'SELECT b.BookID, b.Title, b.Price, s.BookStatus
     FROM book b JOIN v_book_status s ON s.BookID = b.BookID
     WHERE b.BookID = ? AND b.SellerID = ?',
    [$id, current_user_id()]
)->fetch();
if (!$book) {
    flash('找不到或無權限', 'error');
    redirect('manage_books.php');
}
// 只有 accepted 的請求者才取出聯絡方式
$rows = query(
    "SELECT r.BuyerID, r.Message, r.State, r.RequestedAt, m.Name,
            CASE WHEN r.State = 'accepted' THEN m.Email  END AS Email,
            CASE WHEN r.State = 'accepted' THEN m.LineID END AS LineID
     FROM purchase_request r
     JOIN member m ON m.StudentID = r.BuyerID
     WHERE r.BookID = ?
     ORDER BY FIELD(r.State, 'accepted', 'pending', 'rejected', 'cancelled'), r.RequestedAt",
    [$id]
)->fetchAll();
$status = $book['BookStatus'];

/** 產生 respond_request.php 的按鈕 */
function action_button(int $bookId, string $buyer, string $action, string $label, string $class = '', bool $disabled = false): string
{
    return '<form method="post" action="respond_request.php" class="inline">' . csrf_field()
        . '<input type="hidden" name="book_id" value="' . $bookId . '">'
        . '<input type="hidden" name="buyer_id" value="' . h($buyer) . '">'
        . '<button name="action" value="' . $action . '" class="' . $class . '"' . ($disabled ? ' disabled' : '') . '>' . $label . '</button></form> ';
}

$pageTitle = '購買請求';
require __DIR__ . '/../includes/header.php';
?>
<h1>「<?= h($book['Title']) ?>」的購買請求（<?= count($rows) ?> 筆）
  <span class="badge <?= h($status) ?>"><?= h(BOOK_STATUS[$status]) ?></span></h1>
<?php if (!$rows): ?><p class="card">目前還沒有人提出請求。</p><?php else: ?>
<div class="table-wrap"><table>
  <tr><th>買家</th><th>留言</th><th>請求時間</th><th>狀態</th><th>操作</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= h($r['Name']) ?>
      <?php if ($r['Email']): ?><br><span class="muted"><?= h($r['Email']) ?><br>LINE：<?= h($r['LineID'] ?? '—') ?></span><?php endif; ?></td>
    <td><?= h($r['Message'] ?? '—') ?></td>
    <td><?= h($r['RequestedAt']) ?></td>
    <td><span class="badge <?= h($r['State']) ?>"><?= h(REQUEST_STATE[$r['State']]) ?></span></td>
    <td>
      <?php if ($status === 'sold'): ?>—
      <?php elseif ($r['State'] === 'pending'): ?>
        <?= action_button($id, $r['BuyerID'], 'accept', '接受', '', $status === 'reserved') ?>
        <?= action_button($id, $r['BuyerID'], 'reject', '拒絕', 'danger') ?>
      <?php elseif ($r['State'] === 'accepted'): ?>
        <form method="post" action="complete_trade.php" class="inline" onsubmit="return confirm('登錄成交後無法修改，確定嗎？')">
          <?= csrf_field() ?>
          <input type="hidden" name="book_id" value="<?= $id ?>">
          <input type="hidden" name="buyer_id" value="<?= h($r['BuyerID']) ?>">
          成交價 NT$ <input type="number" name="final_price" required min="0" max="<?= MAX_PRICE ?>" value="<?= h($book['Price']) ?>" class="short">
          <button>登錄成交</button>
        </form>
        <?= action_button($id, $r['BuyerID'], 'release', '取消保留', 'secondary') ?>
      <?php else: ?>—<?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
<p><a href="manage_books.php">← 回我的刊登</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
