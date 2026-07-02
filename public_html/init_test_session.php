<?php
// Initialize B2B Agent session
session_start();
$_SESSION['agent_id'] = 1;
$_SESSION['b2b_agent_id'] = 1;
$_SESSION['agent_name'] = "Test Agent";
$_SESSION['agency_name'] = "Test Agency";
$_SESSION['login_at'] = time();
$_SESSION['last_activity'] = time();
echo "B2B Agent Session Initialized.<br>";

// Initialize CPS Admin session
session_write_close();
session_name('CPSADMINSESSID');
session_start();
$_SESSION['cps_admin_id'] = 1;
$_SESSION['cps_username'] = "admin";
$_SESSION['cps_last_activity'] = time();
echo "CPS Admin Session Initialized.<br>";
