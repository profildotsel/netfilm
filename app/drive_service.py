"""Google Drive service layer for listing and streaming shared media."""

from __future__ import annotations

import asyncio
from threading import Lock
from typing import Any, Dict, Optional

from google.auth.transport.requests import Request as GoogleRequest
from google.oauth2.credentials import Credentials
from googleapiclient.discovery import build

from .config import Settings, settings


class DriveCredentialsError(RuntimeError):
    """Raised when Google Drive credentials are missing or invalid."""


class DriveService:
    """High-level helper around the Google Drive API."""

    def __init__(self, config: Settings = settings) -> None:
        self._config = config
        self._credentials: Optional[Credentials] = None
        self._lock = Lock()

    # ------------------------------------------------------------------
    # Credential handling
    # ------------------------------------------------------------------
    def _load_credentials(self) -> Credentials:
        token_path = self._config.token_file
        if not token_path.exists():
            raise DriveCredentialsError(
                "Token file not found. Run setup_credentials.py to generate one."
            )

        creds = Credentials.from_authorized_user_file(
            str(token_path), scopes=self._config.scopes
        )
        return creds

    def _save_credentials(self, creds: Credentials) -> None:
        token_path = self._config.token_file
        token_path.write_text(creds.to_json())

    def ensure_credentials(self) -> Credentials:
        """Load and refresh OAuth credentials as needed."""
        with self._lock:
            if self._credentials is None:
                self._credentials = self._load_credentials()

            creds = self._credentials
            if not creds.valid:
                if creds.expired and creds.refresh_token:
                    creds.refresh(GoogleRequest())
                    self._save_credentials(creds)
                else:
                    raise DriveCredentialsError(
                        "Stored credentials are invalid or expired. "
                        "Run setup_credentials.py to generate fresh tokens."
                    )
            return creds

    def get_access_token(self) -> str:
        """Return a valid access token, refreshing credentials if needed."""
        creds = self.ensure_credentials()
        return creds.token

    def _build_service(self):
        creds = self.ensure_credentials()
        return build("drive", "v3", credentials=creds, cache_discovery=False)

    # ------------------------------------------------------------------
    # Shared helper to execute Drive API calls in a thread pool
    # ------------------------------------------------------------------
    async def _to_thread(self, func, *args, **kwargs):
        return await asyncio.to_thread(func, *args, **kwargs)

    # ------------------------------------------------------------------
    # Public API for Drive operations
    # ------------------------------------------------------------------
    def list_shared_folders(self, page_token: Optional[str] = None) -> Dict[str, Any]:
        service = self._build_service()
        request = service.files().list(
            q="sharedWithMe and mimeType = 'application/vnd.google-apps.folder' and trashed = false",
            fields="nextPageToken, files(id, name, owners(displayName, emailAddress), "
            "mimeType, modifiedTime, sharedWithMeTime)",
            supportsAllDrives=True,
            includeItemsFromAllDrives=True,
            corpora="allDrives",
            pageSize=self._config.page_size,
            pageToken=page_token,
            orderBy="modifiedTime desc",
        )
        return request.execute()

    async def list_shared_folders_async(
        self, page_token: Optional[str] = None
    ) -> Dict[str, Any]:
        return await self._to_thread(self.list_shared_folders, page_token)

    def list_shared_videos(self, page_token: Optional[str] = None) -> Dict[str, Any]:
        service = self._build_service()
        query = (
            "sharedWithMe and mimeType contains 'video/' and trashed = false"
        )
        request = service.files().list(
            q=query,
            fields="nextPageToken, files(id, name, mimeType, size, modifiedTime, "
            "videoMediaMetadata(durationMillis, height, width))",
            supportsAllDrives=True,
            includeItemsFromAllDrives=True,
            corpora="allDrives",
            pageSize=self._config.page_size,
            pageToken=page_token,
            orderBy="modifiedTime desc",
        )
        return request.execute()

    async def list_shared_videos_async(
        self, page_token: Optional[str] = None
    ) -> Dict[str, Any]:
        return await self._to_thread(self.list_shared_videos, page_token)

    def list_folder_items(
        self,
        folder_id: str,
        page_token: Optional[str] = None,
        include_folders: bool = True,
    ) -> Dict[str, Any]:
        service = self._build_service()
        video_condition = "mimeType contains 'video/'"
        if include_folders:
            condition = (
                f"('{folder_id}' in parents) and trashed = false and ("
                f"{video_condition} or mimeType = 'application/vnd.google-apps.folder')"
            )
        else:
            condition = f"('{folder_id}' in parents) and trashed = false and {video_condition}"

        request = service.files().list(
            q=condition,
            fields="nextPageToken, files(id, name, mimeType, size, modifiedTime, "
            "parents, videoMediaMetadata(durationMillis, height, width))",
            supportsAllDrives=True,
            includeItemsFromAllDrives=True,
            corpora="allDrives",
            pageSize=self._config.page_size,
            pageToken=page_token,
            orderBy="folder, name",
        )
        return request.execute()

    async def list_folder_items_async(
        self,
        folder_id: str,
        page_token: Optional[str] = None,
        include_folders: bool = True,
    ) -> Dict[str, Any]:
        return await self._to_thread(
            self.list_folder_items, folder_id, page_token, include_folders
        )

    def get_file_metadata(self, file_id: str) -> Dict[str, Any]:
        service = self._build_service()
        request = service.files().get(
            fileId=file_id,
            supportsAllDrives=True,
            fields="id, name, mimeType, size, modifiedTime, parents, "
            "videoMediaMetadata(durationMillis, height, width)"
            ", owners(displayName, emailAddress)"
            ", permissions(id, role, type)",
        )
        return request.execute()

    async def get_file_metadata_async(self, file_id: str) -> Dict[str, Any]:
        return await self._to_thread(self.get_file_metadata, file_id)


drive_service = DriveService()
