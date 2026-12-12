<?php
/** [POST] 登錄成交（新增 trade＋更新其他請求），實作限制 C3 */
require __DIR__ . '/../includes/auth.php';
require_post();

$bookId  = (int)input('book_id');
$buyerId = input('buyer_id');
$price   = parse_price(input('final_price'));
if ($price === null) {
    flash('成交價須為 0～100,000 的整數', 'error');
    redirect("book_requests.php?id=$bookId");
}
transaction(function () use ($bookId, $buyerId, $price) {
    if (!query('SELECT BookID FROM book WHERE BookID = ? AND SellerID = ? FOR UPDATE', [$bookId, current_user_id()])->fetch()) {
        throw new DomainException('找不到或無權限');
    }
    // 觸發器檢查 accepted；主鍵保證不重複成交；外鍵保證有這筆請求
    query('INSERT INTO trade (BookID, BuyerID, FinalPrice) VALUES (?, ?, ?)', [$bookId, $buyerId, $price]);
    query("UPDATE purchase_request SET State = 'rejected' WHERE BookID = ? AND State = 'pending'", [$bookId]);
}, '成交紀錄已登錄');
redirect("book_requests.php?id=$bookId");
