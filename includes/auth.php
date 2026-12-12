<?php
/** 需要登入的頁面載入本檔；未登入導向 login.php */
require_once __DIR__ . '/functions.php';

if (current_user_id() === null) {
    flash('請先登入', 'error');
    redirect('login.php');
}
