<?php
/** [POST] 修改等待中請求的留言（更新 purchase_request） */
require __DIR__ . '/../includes/auth.php';
require_post();

$message = input('message');
if (mb_strlen($message) > 300) {
    flash('留言最多 300 字', 'error');
} else {
    $n = query(
        "UPDATE purchase_request SET Message = ? WHERE BookID = ? AND BuyerID = ? AND State = 'pending'",
        [$message ?: null, (int)input('book_id'), current_user_id()]
    )->rowCount();
    $n ? flash('留言已更新') : flash('找不到可修改的請求', 'error');
}
redirect('my_requests.php');
