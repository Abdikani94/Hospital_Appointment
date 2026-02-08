<?php
require_once '../config/db.php';
// Check if session is set before destroying (good practice for strict environments)
if (isset($_SESSION)) {
    session_destroy();
}
redirect('login.php');
?>