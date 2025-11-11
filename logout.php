<?php
require_once 'config.php';

if (file_exists(TOKEN_FILE)) {
    unlink(TOKEN_FILE);
}

header('Location: login.php');
exit;
?>
