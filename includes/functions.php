<?php
/** 所有頁面的共用起點：Session、資料庫、CSRF 與輔助函式 */
declare(strict_types=1);

date_default_timezone_set('Asia/Taipei');
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';

const CONDITIONS = ['new' => '全新', 'like_new' => '近全新', 'good' => '良好', 'fair' => '普通', 'marked' => '有筆記'];
const BOOK_STATUS = ['available' => '可購買', 'reserved' => '已保留', 'sold' => '已售出'];
const REQUEST_STATE = ['pending' => '等待回覆', 'accepted' => '已接受', 'rejected' => '已拒絕', 'cancelled' => '已取消'];
const MAX_PRICE = 100000;

/** 輸出到 HTML 前一律跳脫，防止 XSS */
function h(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/** 讀取字串參數（忽略陣列等異常輸入） */
function input(string $key, string $method = 'post'): string
{
    $src = $method === 'get' ? $_GET : $_POST;
    return isset($src[$key]) && is_string($src[$key]) ? trim($src[$key]) : '';
}

/** 解析 0～100,000 的整數價格，不合法回傳 null */
function parse_price(string $v): ?int
{
    return (preg_match('/^\d{1,6}$/', $v) && (int)$v <= MAX_PRICE) ? (int)$v : null;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function current_user_id(): ?string
{
    return $_SESSION['user_id'] ?? null;
}

/** 只處理資料的頁面：限 POST 且需通過 CSRF 檢查 */
function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('只接受 POST 請求');
    }
    csrf_verify();
}

/** 資料庫錯誤碼，例如 1062 = 重複鍵值、1451 = 外鍵限制 */
function db_error_code(PDOException $e): int
{
    return (int)($e->errorInfo[1] ?? 0);
}

/**
 * 在交易中執行 $work。丟出 DomainException 代表違反商業規則（訊息直接顯示給使用者）；
 * 任何例外都會 ROLLBACK。
 */
function transaction(callable $work, string $successMessage): void
{
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $work();
        $pdo->commit();
        flash($successMessage);
    } catch (DomainException $e) {
        $pdo->rollBack();
        flash($e->getMessage(), 'error');
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log($e->getMessage());
        flash('操作失敗，資料未變更，請重新整理後再試。', 'error');
    }
}
