<?php
require_once 'google-drive-api.php';

if (isset($_GET['code'])) {
    $api = new GoogleDriveAPI();
    
    if ($api->authenticate($_GET['code'])) {
        header('Location: index.php');
        exit;
    } else {
        die('Erro ao autenticar. Verifique suas credenciais.');
    }
} else if (isset($_GET['error'])) {
    die('Erro na autenticação: ' . htmlspecialchars($_GET['error']));
} else {
    header('Location: login.php');
    exit;
}
?>
