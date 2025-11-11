<?php
require_once 'config.php';

class GoogleDriveAPI {
    private $accessToken;
    
    public function __construct() {
        $this->loadToken();
    }
    
    private function loadToken() {
        if (file_exists(TOKEN_FILE)) {
            $tokenData = json_decode(file_get_contents(TOKEN_FILE), true);
            $this->accessToken = $tokenData['access_token'];
            
            // Verificar se o token expirou
            if (isset($tokenData['expires_at']) && time() > $tokenData['expires_at']) {
                $this->refreshToken($tokenData['refresh_token']);
            }
        }
    }
    
    public function saveToken($tokenData) {
        if (isset($tokenData['expires_in'])) {
            $tokenData['expires_at'] = time() + $tokenData['expires_in'];
        }
        file_put_contents(TOKEN_FILE, json_encode($tokenData));
        $this->accessToken = $tokenData['access_token'];
    }
    
    private function refreshToken($refreshToken) {
        $data = [
            'client_id' => CLIENT_ID,
            'client_secret' => CLIENT_SECRET,
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token'
        ];
        
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        $tokenData = json_decode($response, true);
        if (isset($tokenData['access_token'])) {
            $tokenData['refresh_token'] = $refreshToken;
            $this->saveToken($tokenData);
        }
    }
    
    public function isAuthenticated() {
        return !empty($this->accessToken);
    }
    
    public function getAuthUrl() {
        $params = [
            'client_id' => CLIENT_ID,
            'redirect_uri' => REDIRECT_URI,
            'response_type' => 'code',
            'scope' => SCOPES,
            'access_type' => 'offline',
            'prompt' => 'consent'
        ];
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }
    
    public function authenticate($code) {
        $data = [
            'client_id' => CLIENT_ID,
            'client_secret' => CLIENT_SECRET,
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => REDIRECT_URI
        ];
        
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        $tokenData = json_decode($response, true);
        if (isset($tokenData['access_token'])) {
            $this->saveToken($tokenData);
            return true;
        }
        return false;
    }
    
    public function listMovies($folderId = null, $pageToken = null) {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        $query = "trashed=false and (mimeType='video/mp4' or mimeType='video/x-matroska' or mimeType='video/avi' or mimeType='video/quicktime' or mimeType='video/x-msvideo')";
        
        if ($folderId) {
            $query .= " and '$folderId' in parents";
        }
        
        $params = [
            'q' => $query,
            'fields' => 'nextPageToken, files(id, name, mimeType, size, modifiedTime, thumbnailLink, webContentLink, iconLink)',
            'pageSize' => PAGE_SIZE,
            'orderBy' => 'name'
        ];
        
        if ($pageToken) {
            $params['pageToken'] = $pageToken;
        }
        
        $url = 'https://www.googleapis.com/drive/v3/files?' . http_build_query($params);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->accessToken
        ]);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
    
    public function listSharedFolders() {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        $query = "sharedWithMe=true and mimeType='application/vnd.google-apps.folder' and trashed=false";
        
        $params = [
            'q' => $query,
            'fields' => 'files(id, name, modifiedTime, iconLink)',
            'pageSize' => 100,
            'orderBy' => 'name'
        ];
        
        $url = 'https://www.googleapis.com/drive/v3/files?' . http_build_query($params);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->accessToken
        ]);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
    
    public function getFileInfo($fileId) {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        $params = [
            'fields' => 'id, name, mimeType, size, modifiedTime, thumbnailLink, webContentLink, iconLink'
        ];
        
        $url = 'https://www.googleapis.com/drive/v3/files/' . $fileId . '?' . http_build_query($params);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->accessToken
        ]);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
    
    public function getStreamUrl($fileId) {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        return "https://www.googleapis.com/drive/v3/files/{$fileId}?alt=media&access_token={$this->accessToken}";
    }
}
?>
