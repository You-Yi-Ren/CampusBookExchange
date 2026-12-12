<?php
/** [POST] 刪除未成交的刊登（刪除 book，請求由 ON DELETE CASCADE 一併刪除） */
require __DIR__ . '/../includes/auth.php';
require_post();

try {
    $n = query('DELETE FROM book WHERE BookID = ? AND SellerID = ?', [(int)input('book_id'), current_user_id()])->rowCount();
    $n ? flash('刊登已刪除') : flash('找不到或無權限', 'error');
} catch (PDOException $e) {
    if (db_error_code($e) !== 1451) { // trade 的 ON DELETE RESTRICT
        throw $e;
    }
    flash('已成交的書不可刪除（保留交易紀錄）', 'error');
}
redirect('manage_books.php');
