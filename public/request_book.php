<?php
/** [POST] 提出或重新提出購買請求（新增／更新 purchase_request） */
require __DIR__ . '/../includes/auth.php';
require_post();

$bookId  = (int)input('book_id');
$message = input('message');
$me      = current_user_id();

if (mb_strlen($message) > 300) {
    flash('留言最多 300 字', 'error');
    redirect("book_detail.php?id=$bookId");
}
transaction(function () use ($bookId, $message, $me) {
    // 鎖住 book 列，避免與賣家的接受／成交同時發生
    $book = query('SELECT SellerID FROM book WHERE BookID = ? FOR UPDATE', [$bookId])->fetch();
    if (!$book) {
        throw new DomainException('找不到這本書');
    }
    if ($book['SellerID'] === $me) {
        throw new DomainException('不能對自己刊登的書提出請求');
    }
    if (query('SELECT 1 FROM trade WHERE BookID = ?', [$bookId])->fetch()) {
        throw new DomainException('此書已售出');
    }
    $state = query('SELECT State FROM purchase_request WHERE BookID = ? AND BuyerID = ?', [$bookId, $me])->fetchColumn();
    if (in_array($state, ['pending', 'accepted'], true)) {
        throw new DomainException('你已經提出過請求了');
    }
    $msg = $message ?: null;
    query(
        "INSERT INTO purchase_request (BookID, BuyerID, Message) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE State = 'pending', Message = ?, RequestedAt = CURRENT_TIMESTAMP",
        [$bookId, $me, $msg, $msg]
    );
}, '已送出購買請求');
redirect("book_detail.php?id=$bookId");
