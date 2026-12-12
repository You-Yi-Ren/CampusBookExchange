<?php
/** [POST] 接受／拒絕／取消保留。實作限制 C2：同一本書最多一筆 accepted */
require __DIR__ . '/../includes/auth.php';
require_post();

$bookId  = (int)input('book_id');
$buyerId = input('buyer_id');
$action  = input('action');
$rules = [ // 動作 => [原狀態, 新狀態, 成功訊息]
    'accept'  => ['pending',  'accepted', '已接受請求，書籍已保留'],
    'reject'  => ['pending',  'rejected', '已拒絕請求'],
    'release' => ['accepted', 'rejected', '已取消保留'],
];
if (!isset($rules[$action])) {
    http_response_code(400);
    exit('不支援的操作');
}
[$from, $to, $message] = $rules[$action];

transaction(function () use ($bookId, $buyerId, $action, $from, $to) {
    // FOR UPDATE 鎖住 book 列，使同一本書的操作依序執行
    if (!query('SELECT BookID FROM book WHERE BookID = ? AND SellerID = ? FOR UPDATE', [$bookId, current_user_id()])->fetch()) {
        throw new DomainException('找不到或無權限');
    }
    if (query('SELECT 1 FROM trade WHERE BookID = ?', [$bookId])->fetch()) {
        throw new DomainException('此書已成交，請求不可再變更');
    }
    if ($action === 'accept'
        && query("SELECT 1 FROM purchase_request WHERE BookID = ? AND State = 'accepted'", [$bookId])->fetch()) {
        throw new DomainException('這本書已保留給其他人');
    }
    $n = query(
        'UPDATE purchase_request SET State = ? WHERE BookID = ? AND BuyerID = ? AND State = ?',
        [$to, $bookId, $buyerId, $from]
    )->rowCount();
    if ($n !== 1) {
        throw new DomainException('請求狀態已改變，請重新整理');
    }
}, $message);
redirect("book_requests.php?id=$bookId");
