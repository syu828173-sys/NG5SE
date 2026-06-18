<?php
if (!defined('_GNUBOARD_')) exit;

$sub_menu = '100615';
require_once __DIR__.'/_common.php';
require_once __DIR__.'/_layout.php';
admin_require_login();

if ($is_admin !== 'super') {
    header('Location: '.G5_ADMIN_URL, true, 302);
    exit;
}

header('Location: '.G5_ADMIN_URL.'/seo_form#anc_analytics', true, 302);
exit;
