"""Application configuration utilities for the Google Drive streaming service."""

from __future__ import annotations

import os
from dataclasses import dataclass, field
from pathlib import Path
from typing import List

from dotenv import load_dotenv

load_dotenv()


DEFAULT_SCOPES = [
    "https://www.googleapis.com/auth/drive.readonly",
]


def _split_env_list(value: str | None) -> List[str]:
    if not value:
        return []
    return [item.strip() for item in value.split(",") if item.strip()]


@dataclass(slots=True)
class Settings:
    """Runtime settings derived from environment variables."""

    client_secrets_file: Path = field(
        default_factory=lambda: Path(
            os.getenv("GOOGLE_CLIENT_SECRETS_FILE", "credentials.json")
        )
    )
    token_file: Path = field(
        default_factory=lambda: Path(os.getenv("GOOGLE_TOKEN_FILE", "token.json"))
    )
    scopes: List[str] = field(
        default_factory=lambda: _split_env_list(os.getenv("GOOGLE_SCOPES")) or DEFAULT_SCOPES
    )
    shared_folder_ids: List[str] = field(
        default_factory=lambda: _split_env_list(
            os.getenv("GOOGLE_SHARED_FOLDER_IDS")
        )
    )
    page_size: int = int(os.getenv("GOOGLE_LIST_PAGE_SIZE", "25"))

    def ensure_paths(self) -> None:
        """Make sure filesystem locations exist where appropriate."""
        token_parent = self.token_file.parent
        if not token_parent.exists():
            token_parent.mkdir(parents=True, exist_ok=True)


settings = Settings()
settings.ensure_paths()
