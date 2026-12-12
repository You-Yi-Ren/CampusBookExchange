<?php
// 資料庫連線預設值。請勿直接把密碼寫在這裡（本檔會上傳 GitHub）。
// 個人設定請複製 config.local.example.php 為 config.local.php（已列入 .gitignore）。
$config = [
    'host'     => getenv('DB_HOST') ?: '127.0.0.1',
    'port'     => getenv('DB_PORT') ?: '3306',
    'name'     => getenv('DB_NAME') ?: 'campus_book_exchange',
    'user'     => getenv('DB_USER') ?: 'root',
    'password' => getenv('DB_PASSWORD') ?: '',
];
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_merge($config, require __DIR__ . '/config.local.php');
}
return $config;
