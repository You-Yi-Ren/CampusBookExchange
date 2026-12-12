<?php
/** 取得共用的 PDO 連線。全站一律使用 Prepared Statement。 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = require __DIR__ . '/config.php';
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, $c['user'], $c['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                // rowCount() 回傳「符合條件」的列數，資料沒變時才不會誤判為失敗
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            exit('無法連線到資料庫。請確認 MySQL 已啟動、已匯入 database/schema.sql，並檢查 includes/config.local.php。');
        }
    }
    return $pdo;
}

/** 執行一句 Prepared Statement 並回傳 statement */
function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
