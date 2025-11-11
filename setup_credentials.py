"""Utility script to create OAuth credentials for the Drive Movie Streamer."""

from __future__ import annotations

import argparse
import json
import sys
from pathlib import Path

from google_auth_oauthlib.flow import InstalledAppFlow

from app.config import settings


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument(
        "--client-secrets",
        default=str(settings.client_secrets_file),
        help="Path to the OAuth client secrets JSON file downloaded from Google Cloud Console.",
    )
    parser.add_argument(
        "--token-file",
        default=str(settings.token_file),
        help="Path where the OAuth token should be stored.",
    )
    parser.add_argument(
        "--port",
        type=int,
        default=8765,
        help="Port to use for the local OAuth callback HTTP server (0 picks a free port).",
    )
    return parser.parse_args()


def main() -> int:
    args = parse_args()
    client_secrets = Path(args.client_secrets)
    token_file = Path(args.token_file)

    if not client_secrets.exists():
        print(
            f"Client secrets file not found at {client_secrets}. \n"
            "Download it from https://console.cloud.google.com/apis/credentials"
            " and place it in the project root or provide --client-secrets.",
            file=sys.stderr,
        )
        return 1

    try:
        flow = InstalledAppFlow.from_client_secrets_file(
            str(client_secrets), scopes=settings.scopes
        )
    except Exception as exc:  # pragma: no cover - configuration safeguard
        print(f"Failed to load client secrets: {exc}", file=sys.stderr)
        return 1

    creds = flow.run_local_server(port=args.port, prompt="consent")
    token_file.write_text(creds.to_json())

    print(f"Saved credentials to {token_file.resolve()}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
