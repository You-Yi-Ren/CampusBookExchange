<?php
/** 首頁：搜尋列＋未售出書籍列表（篩選、分頁）。JOIN + COUNT */
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/images.php';

$keyword  = input('q', 'get');
$category = input('category', 'get');
$min      = input('min', 'get');
$max      = input('max', 'get');
$perPage  = 20;

$where  = ["s.BookStatus <> 'sold'"];
$params = [];
if ($keyword !== '') {
    // ngram 全文索引僅 MySQL 有；單一字元或含符號時改用 LIKE
    $hasFulltext = (bool)query(
        "SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'book' AND INDEX_NAME = 'ft_book_title_author'"
    )->fetchColumn();
    if ($hasFulltext && preg_match('/^[\p{L}\p{N}]{2,}$/u', $keyword)) {
        $where[]  = 'MATCH(b.Title, b.Author) AGAINST (? IN BOOLEAN MODE)';
        $params[] = '"' . $keyword . '"';
    } else {
        $like     = '%' . addcslashes($keyword, '%_\\') . '%';
        $where[]  = '(b.Title LIKE ? OR b.Author LIKE ?)';
        array_push($params, $like, $like);
    }
}
if (ctype_digit($category)) {
    $where[]  = 'b.CategoryID = ?';
    $params[] = (int)$category;
}
if (parse_price($min) !== null) {
    $where[]  = 'b.Price >= ?';
    $params[] = parse_price($min);
}
if (parse_price($max) !== null) {
    $where[]  = 'b.Price <= ?';
    $params[] = parse_price($max);
}

$from = 'FROM book b
         JOIN category c      ON c.CategoryID = b.CategoryID
         JOIN v_book_status s ON s.BookID = b.BookID
         WHERE ' . implode(' AND ', $where);

$total = (int)query("SELECT COUNT(*) $from", $params)->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page  = min($pages, max(1, (int)input('page', 'get')));
$offset = ($page - 1) * $perPage;

// LIMIT/OFFSET 為程式計算出的整數，不含使用者原始字串
$books = query(
    "SELECT b.BookID, b.Title, b.Author, b.Price, b.BookCondition, c.CategoryName, s.BookStatus,
            (SELECT i.UploadedAt FROM book_image i WHERE i.BookID = b.BookID AND i.ImageNo = 1) AS CoverAt
     $from ORDER BY b.ListedAt DESC, b.BookID DESC LIMIT $perPage OFFSET $offset",
    $params
)->fetchAll();
$categories = query('SELECT CategoryID, CategoryName FROM category ORDER BY CategoryID')->fetchAll();

/** 換頁時保留篩選條件 */
function page_url(int $p): string
{
    $q = array_filter($_GET, 'is_string');
    $q['page'] = $p;
    return 'index.php?' . http_build_query($q);
}

require __DIR__ . '/../includes/header.php';
?>
<h1>找二手教科書</h1>
<form method="get" class="search card">
  <input type="search" name="q" value="<?= h($keyword) ?>" placeholder="輸入書名或作者關鍵字…">
  <select name="category">
    <option value="">學科分類（全部）</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= h($c['CategoryID']) ?>" <?= $category === (string)$c['CategoryID'] ? 'selected' : '' ?>><?= h($c['CategoryName']) ?></option>
    <?php endforeach; ?>
  </select>
  <input type="number" name="min" min="0" max="<?= MAX_PRICE ?>" value="<?= h($min) ?>" placeholder="最低價">
  <input type="number" name="max" min="0" max="<?= MAX_PRICE ?>" value="<?= h($max) ?>" placeholder="最高價">
  <button>搜尋</button>
  <a href="index.php">清除</a>
</form>
<p class="muted">搜尋結果（共 <?= $total ?> 筆，不含已售出）</p>

<?php if (!$books): ?>
  <p class="card">沒有符合條件的書籍，換個關鍵字試試。</p>
<?php endif; ?>
<div class="grid">
<?php foreach ($books as $b): ?>
  <article class="card book">
    <a href="book_detail.php?id=<?= h($b['BookID']) ?>" tabindex="-1">
      <?php if ($b['CoverAt']): ?><img src="<?= h(image_url($b['BookID'], 1, $b['CoverAt'])) ?>" alt="<?= h($b['Title']) ?>的封面" loading="lazy">
      <?php else: ?><span class="no-cover"><?= h(mb_substr($b['Title'], 0, 8)) ?></span><?php endif; ?>
    </a>
    <div>
    <h3><?= h($b['Title']) ?></h3>
    <p class="muted">作者：<?= h($b['Author'] ?? '—') ?><br>分類：<?= h($b['CategoryName']) ?>｜<?= h(CONDITIONS[$b['BookCondition']]) ?></p>
    <p><strong class="price">NT$ <?= h($b['Price']) ?></strong>
      <?php if ($b['BookStatus'] === 'reserved'): ?><span class="badge reserved">已保留</span><?php endif; ?></p>
    <a class="button" href="book_detail.php?id=<?= h($b['BookID']) ?>">查看詳情</a>
    </div>
  </article>
<?php endforeach; ?>
</div>

<?php if ($pages > 1): ?>
<div class="pager">
  <?php if ($page > 1): ?><a href="<?= h(page_url($page - 1)) ?>">‹ 上一頁</a><?php endif; ?>
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a class="<?= $i === $page ? 'current' : '' ?>" href="<?= h(page_url($i)) ?>"><?= $i ?></a>
  <?php endfor; ?>
  <?php if ($page < $pages): ?><a href="<?= h(page_url($page + 1)) ?>">下一頁 ›</a><?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
