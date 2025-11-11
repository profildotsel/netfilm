<?php
// Configuração do Google Drive API
// COPIE este arquivo para config.php e preencha com suas credenciais

define('CLIENT_ID', 'SEU_CLIENT_ID_AQUI.apps.googleusercontent.com');
define('CLIENT_SECRET', 'SEU_CLIENT_SECRET_AQUI');
define('REDIRECT_URI', 'http://localhost:8000/callback.php');

// Escopo necessário para acessar o Google Drive
define('SCOPES', 'https://www.googleapis.com/auth/drive.readonly');

// Arquivo para armazenar o token de acesso
define('TOKEN_FILE', 'token.json');

// Extensões de vídeo suportadas
define('VIDEO_EXTENSIONS', ['mp4', 'mkv', 'avi', 'mov', 'wmv', 'flv', 'webm', 'm4v']);

// Tamanho da página (número de arquivos por página)
define('PAGE_SIZE', 50);
?>
