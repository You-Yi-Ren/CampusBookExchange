<?php
/** 輸出書籍圖片。不啟動 Session，讓同一頁的多張圖可以同時載入 */
require __DIR__ . '/../includes/db.php';

$data = query(
    'SELECT ImageData FROM book_image WHERE BookID = ? AND ImageNo = ?',
    [(int)($_GET['id'] ?? 0), (int)($_GET['no'] ?? 0)]
)->fetchColumn();
if ($data === false) {
    http_response_code(404);
    exit('找不到圖片');
}
header('Content-Type: image/jpeg');
header('Content-Length: ' . strlen($data));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
echo $data;
