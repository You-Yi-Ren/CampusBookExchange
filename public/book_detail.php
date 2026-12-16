<?php
/** 書籍詳細資料；登入的非賣家會員可在此提出購買請求。四表 JOIN */
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/images.php';

$id = (int)input('id', 'get');
// 只取賣家姓名，不取聯絡方式
$book = query(
    'SELECT b.*, c.CategoryName, m.Name AS SellerName, s.BookStatus
     FROM book b
     JOIN category c      ON c.CategoryID = b.CategoryID
     JOIN member m        ON m.StudentID = b.SellerID
     JOIN v_book_status s ON s.BookID = b.BookID
     WHERE b.BookID = ?',
    [$id]
)->fetch();
if (!$book) {
    flash('找不到這本書', 'error');
    redirect('index.php');
}
$me = current_user_id();
$mine = $me === null ? null : query(
    'SELECT State FROM purchase_request WHERE BookID = ? AND BuyerID = ?', [$id, $me]
)->fetchColumn();

$images = book_images($id);

$pageTitle = $book['Title'];
require __DIR__ . '/../includes/header.php';
?>
<div class="detail">
  <?php if ($images): $first = array_key_first($images); ?>
  <div class="gallery">
    <a class="main" href="<?= h($images[$first]) ?>" target="_blank" title="開啟原圖"><img src="<?= h($images[$first]) ?>" alt="<?= IMAGE_SLOTS[$first] ?>"></a>
    <?php if (count($images) > 1): ?>
    <div class="thumbs">
      <?php foreach ($images as $no => $url): ?>
        <a href="<?= h($url) ?>" <?= $no === $first ? 'aria-current' : '' ?>><img src="<?= h($url) ?>" alt="<?= IMAGE_SLOTS[$no] ?>"><span><?= IMAGE_SLOTS[$no] ?></span></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php else: ?>
  <div class="cover"><?= h(mb_substr($book['Title'], 0, 8)) ?></div>
  <?php endif; ?>
  <div class="card">
    <h1><?= h($book['Title']) ?></h1>
    <p>作者：<?= h($book['Author'] ?? '—') ?><br>
       分類：<?= h($book['CategoryName']) ?><br>
       書況：<?= h(CONDITIONS[$book['BookCondition']]) ?><br>
       刊登者：<?= h($book['SellerName']) ?><br>
       刊登時間：<?= h($book['ListedAt']) ?></p>
    <p><strong class="price">NT$ <?= h($book['Price']) ?></strong>
       <span class="badge <?= h($book['BookStatus']) ?>"><?= h(BOOK_STATUS[$book['BookStatus']]) ?></span></p>
    <h3>備註</h3>
    <p><?= nl2br(h($book['Note'] ?? '（無）')) ?></p>
  </div>
</div>

<section class="card">
  <h2>提出購買請求</h2>
  <?php if ($me === null): ?>
    <p><a href="login.php">登入</a>後才能提出購買請求。</p>
  <?php elseif ($me === $book['SellerID']): ?>
    <p>這是你刊登的書。<a href="book_requests.php?id=<?= $id ?>">查看收到的請求</a></p>
  <?php elseif ($book['BookStatus'] === 'sold'): ?>
    <p>此書已售出。</p>
  <?php elseif (in_array($mine, ['pending', 'accepted'], true)): ?>
    <p>你已提出請求，狀態：<strong><?= h(REQUEST_STATE[$mine]) ?></strong>。<a href="my_requests.php">前往我的請求</a></p>
  <?php else: ?>
    <form method="post" action="request_book.php" class="stack">
      <?= csrf_field() ?>
      <input type="hidden" name="book_id" value="<?= $id ?>">
      <label>給賣家的留言（選填，300 字內）<textarea name="message" maxlength="300" rows="3"></textarea></label>
      <button>送出購買請求</button>
      <span class="muted">賣家接受後，雙方才可看到彼此聯絡方式</span>
    </form>
  <?php endif; ?>
</section>
<script src="assets/images.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
