<?php
/** [POST] 刪除自己已取消或被拒絕的請求紀錄（刪除 purchase_request） */
require __DIR__ . '/../includes/auth.php';
require_post();

$n = query(
    "DELETE FROM purchase_request WHERE BookID = ? AND BuyerID = ? AND State IN ('rejected','cancelled')",
    [(int)input('book_id'), current_user_id()]
)->rowCount();
$n ? flash('紀錄已刪除') : flash('找不到可刪除的紀錄', 'error');
redirect('my_requests.php');
