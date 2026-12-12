<?php
require __DIR__ . '/../includes/functions.php';
require_post();

$_SESSION = [];
session_regenerate_id(true);
flash('已登出');
redirect('index.php');
