<?php
require_once 'google-drive-api.php';

$api = new GoogleDriveAPI();

if (!$api->isAuthenticated()) {
    header('Location: login.php');
    exit;
}

$fileId = isset($_GET['id']) ? $_GET['id'] : null;

if (!$fileId) {
    header('Location: index.php');
    exit;
}

$fileInfo = $api->getFileInfo($fileId);
$streamUrl = $api->getStreamUrl($fileId);

if (!$fileInfo) {
    die('Erro ao carregar informações do arquivo.');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($fileInfo['name']); ?> - Player</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="player-page">
    <div class="player-container">
        <div class="player-header">
            <a href="index.php" class="btn btn-back">← Voltar</a>
            <h1><?php echo htmlspecialchars($fileInfo['name']); ?></h1>
        </div>
        
        <div class="video-wrapper">
            <video controls autoplay class="video-player" id="videoPlayer">
                <source src="<?php echo htmlspecialchars($streamUrl); ?>" type="<?php echo htmlspecialchars($fileInfo['mimeType']); ?>">
                Seu navegador não suporta a reprodução de vídeo.
            </video>
        </div>
        
        <div class="video-info">
            <h2>Informações do Vídeo</h2>
            <ul>
                <li><strong>Nome:</strong> <?php echo htmlspecialchars($fileInfo['name']); ?></li>
                <?php if (isset($fileInfo['size'])): ?>
                    <li><strong>Tamanho:</strong> <?php 
                        $bytes = $fileInfo['size'];
                        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
                        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
                        $pow = min($pow, count($units) - 1);
                        $bytes /= (1 << (10 * $pow));
                        echo round($bytes, 2) . ' ' . $units[$pow];
                    ?></li>
                <?php endif; ?>
                <?php if (isset($fileInfo['modifiedTime'])): ?>
                    <li><strong>Modificado:</strong> <?php echo date('d/m/Y H:i', strtotime($fileInfo['modifiedTime'])); ?></li>
                <?php endif; ?>
            </ul>
        </div>
        
        <div class="player-controls-info">
            <h3>Atalhos do Teclado</h3>
            <ul>
                <li><kbd>Espaço</kbd> - Pausar/Reproduzir</li>
                <li><kbd>F</kbd> - Tela cheia</li>
                <li><kbd>M</kbd> - Mutar/Desmutar</li>
                <li><kbd>← →</kbd> - Retroceder/Avançar 5 segundos</li>
            </ul>
        </div>
    </div>
    
    <script>
        const video = document.getElementById('videoPlayer');
        
        // Atalhos de teclado
        document.addEventListener('keydown', function(e) {
            switch(e.key.toLowerCase()) {
                case ' ':
                    e.preventDefault();
                    if (video.paused) {
                        video.play();
                    } else {
                        video.pause();
                    }
                    break;
                case 'f':
                    if (document.fullscreenElement) {
                        document.exitFullscreen();
                    } else {
                        video.requestFullscreen();
                    }
                    break;
                case 'm':
                    video.muted = !video.muted;
                    break;
                case 'arrowleft':
                    video.currentTime -= 5;
                    break;
                case 'arrowright':
                    video.currentTime += 5;
                    break;
            }
        });
        
        // Salvar posição do vídeo
        const videoId = '<?php echo $fileId; ?>';
        
        // Carregar posição salva
        const savedTime = localStorage.getItem('video_' + videoId);
        if (savedTime) {
            video.currentTime = parseFloat(savedTime);
        }
        
        // Salvar posição a cada 5 segundos
        setInterval(function() {
            if (!video.paused) {
                localStorage.setItem('video_' + videoId, video.currentTime);
            }
        }, 5000);
        
        // Limpar posição quando o vídeo terminar
        video.addEventListener('ended', function() {
            localStorage.removeItem('video_' + videoId);
        });
    </script>
</body>
</html>
