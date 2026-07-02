<?php
/**
 * CPS Admin — Logout
 * public_html/cps-admin/logout.php
 */
require_once __DIR__ . '/auth.php';

session_destroy();
header('Location: index.php?loggedout=1');
exit;
