<?php
/** [POST] 取消尚未成交的請求（更新 purchase_request） */
require __DIR__ . '/../includes/auth.php';
require_post();

$bookId = (int)input('book_id');
transaction(function () use ($bookId) {
    query('SELECT BookID FROM book WHERE BookID = ? FOR UPDATE', [$bookId]);
    $n = query(
        "UPDATE purchase_request SET State = 'cancelled'
         WHERE BookID = ? AND BuyerID = ? AND State IN ('pending','accepted')
           AND NOT EXISTS (SELECT 1 FROM trade WHERE BookID = ?)",
        [$bookId, current_user_id(), $bookId]
    )->rowCount();
    if ($n !== 1) {
        throw new DomainException('找不到可取消的請求');
    }
}, '已取消請求');
redirect('my_requests.php');
