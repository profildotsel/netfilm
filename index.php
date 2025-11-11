<?php
require_once 'google-drive-api.php';

$api = new GoogleDriveAPI();

// Se não estiver autenticado, redirecionar para login
if (!$api->isAuthenticated()) {
    header('Location: login.php');
    exit;
}

// Obter ID da pasta se fornecido
$folderId = isset($_GET['folder']) ? $_GET['folder'] : null;
$pageToken = isset($_GET['page']) ? $_GET['page'] : null;

// Listar filmes ou pastas compartilhadas
if ($folderId) {
    $result = $api->listMovies($folderId, $pageToken);
} else {
    $folders = $api->listSharedFolders();
    $result = $api->listMovies(null, $pageToken);
}

function formatSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, 2) . ' ' . $units[$pow];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Filmes - Google Drive</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>🎬 Meus Filmes do Google Drive</h1>
            <a href="logout.php" class="btn btn-logout">Sair</a>
        </header>
        
        <?php if (isset($folders) && !empty($folders['files'])): ?>
        <section class="folders-section">
            <h2>📁 Pastas Compartilhadas</h2>
            <div class="folders-grid">
                <?php foreach ($folders['files'] as $folder): ?>
                    <a href="?folder=<?php echo htmlspecialchars($folder['id']); ?>" class="folder-card">
                        <div class="folder-icon">📁</div>
                        <div class="folder-name"><?php echo htmlspecialchars($folder['name']); ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
        
        <section class="movies-section">
            <?php if ($folderId): ?>
                <div class="breadcrumb">
                    <a href="index.php">← Voltar para todas as pastas</a>
                </div>
            <?php endif; ?>
            
            <h2>🎥 Filmes Disponíveis</h2>
            
            <?php if (isset($result['files']) && count($result['files']) > 0): ?>
                <div class="movies-grid">
                    <?php foreach ($result['files'] as $file): ?>
                        <div class="movie-card">
                            <a href="player.php?id=<?php echo htmlspecialchars($file['id']); ?>" class="movie-link">
                                <?php if (isset($file['thumbnailLink'])): ?>
                                    <img src="<?php echo htmlspecialchars($file['thumbnailLink']); ?>" alt="Thumbnail" class="movie-thumbnail">
                                <?php else: ?>
                                    <div class="movie-thumbnail-placeholder">🎬</div>
                                <?php endif; ?>
                                <div class="movie-info">
                                    <h3 class="movie-title"><?php echo htmlspecialchars($file['name']); ?></h3>
                                    <?php if (isset($file['size'])): ?>
                                        <p class="movie-size"><?php echo formatSize($file['size']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (isset($result['nextPageToken'])): ?>
                    <div class="pagination">
                        <a href="?<?php echo $folderId ? 'folder=' . htmlspecialchars($folderId) . '&' : ''; ?>page=<?php echo htmlspecialchars($result['nextPageToken']); ?>" class="btn btn-primary">
                            Carregar Mais
                        </a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>Nenhum filme encontrado.</p>
                    <?php if ($folderId): ?>
                        <a href="index.php" class="btn btn-primary">Voltar</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</body>
</html>
