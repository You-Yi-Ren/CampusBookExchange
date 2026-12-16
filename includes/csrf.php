<?php
/** CSRF 防護：每個 Session 一組隨機 token，所有 POST 都要帶上 */
function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_verify(): void
{
    // 上傳總量超過 post_max_size 時，PHP 會清空整個表單
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        http_response_code(413);
        exit('圖片總大小超過上限，請回上一頁換成較小的圖片。');
    }
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('表單已失效（CSRF 驗證失敗），請回上一頁重新整理後再送出。');
    }
}
