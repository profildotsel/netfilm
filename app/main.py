"""FastAPI application to stream movies from Google Drive shared folders."""

from __future__ import annotations

import json
from typing import Optional

import httpx
from fastapi import FastAPI, Header, HTTPException, Query, Request
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse, StreamingResponse
from googleapiclient.errors import HttpError
from starlette.status import HTTP_206_PARTIAL_CONTENT

from .config import settings
from .drive_service import DriveCredentialsError, drive_service


app = FastAPI(
    title="Drive Movie Streamer",
    description="Stream videos directly from Google Drive folders shared with you.",
    version="0.1.0",
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)


# ---------------------------------------------------------------------------
# Helpers
# ---------------------------------------------------------------------------

def _extract_http_error_detail(error: HttpError) -> str:
    try:
        payload = json.loads(error.content.decode("utf-8"))
        return payload.get("error", {}).get("message", str(error))
    except Exception:  # pragma: no cover - defensive
        return str(error)


def _handle_drive_exception(exc: Exception) -> None:
    if isinstance(exc, DriveCredentialsError):
        raise HTTPException(status_code=503, detail=str(exc)) from exc
    if isinstance(exc, HttpError):
        raise HTTPException(status_code=exc.status_code, detail=_extract_http_error_detail(exc)) from exc
    raise exc


# ---------------------------------------------------------------------------
# Routes
# ---------------------------------------------------------------------------


@app.get("/healthz", tags=["system"])
async def healthz() -> dict[str, str]:
    return {"status": "ok"}


@app.get("/api/shared/folders", tags=["browse"])
async def list_shared_folders(page_token: Optional[str] = Query(None, alias="pageToken")) -> JSONResponse:
    try:
        data = await drive_service.list_shared_folders_async(page_token=page_token)
    except Exception as exc:  # pragma: no cover - FastAPI handles runtime
        _handle_drive_exception(exc)
    return JSONResponse(content=data)


@app.get("/api/shared/videos", tags=["browse"])
async def list_shared_videos(page_token: Optional[str] = Query(None, alias="pageToken")) -> JSONResponse:
    try:
        data = await drive_service.list_shared_videos_async(page_token=page_token)
    except Exception as exc:  # pragma: no cover
        _handle_drive_exception(exc)
    return JSONResponse(content=data)


@app.get("/api/folders/{folder_id}/items", tags=["browse"])
async def list_folder_items(
    folder_id: str,
    page_token: Optional[str] = Query(None, alias="pageToken"),
    include_folders: bool = Query(True, alias="includeFolders"),
) -> JSONResponse:
    try:
        data = await drive_service.list_folder_items_async(
            folder_id=folder_id,
            page_token=page_token,
            include_folders=include_folders,
        )
    except Exception as exc:  # pragma: no cover
        _handle_drive_exception(exc)
    return JSONResponse(content=data)


@app.get("/api/files/{file_id}/metadata", tags=["browse"])
async def get_file_metadata(file_id: str) -> JSONResponse:
    try:
        data = await drive_service.get_file_metadata_async(file_id)
    except Exception as exc:  # pragma: no cover
        _handle_drive_exception(exc)
    return JSONResponse(content=data)


@app.get("/stream/{file_id}", tags=["stream"])
async def stream_file(
    file_id: str,
    request: Request,
    range_header: Optional[str] = Header(default=None, convert_underscores=False, alias="Range"),
):
    try:
        access_token = drive_service.get_access_token()
    except Exception as exc:  # pragma: no cover
        _handle_drive_exception(exc)

    headers = {"Authorization": f"Bearer {access_token}"}
    if range_header:
        headers["Range"] = range_header

    params = {"alt": "media", "supportsAllDrives": "true"}

    async with httpx.AsyncClient(timeout=None) as client:
        request_obj = client.build_request(
            "GET",
            f"https://www.googleapis.com/drive/v3/files/{file_id}",
            headers=headers,
            params=params,
        )
        try:
            response = await client.send(request_obj, stream=True)
        except httpx.HTTPError as exc:  # pragma: no cover - network safeguard
            raise HTTPException(status_code=502, detail=f"Google Drive request failed: {exc}") from exc

        if response.status_code not in {200, HTTP_206_PARTIAL_CONTENT}:
            detail_bytes = await response.aread()
            await response.aclose()
            detail_text = detail_bytes.decode("utf-8", errors="ignore").strip()
            detail_message = detail_text or response.reason_phrase or "Google Drive responded with an error"
            raise HTTPException(status_code=response.status_code, detail=detail_message)

        async def iterator():
            try:
                async for chunk in response.aiter_bytes():
                    yield chunk
            finally:
                await response.aclose()

        response_headers = {
            "Content-Type": response.headers.get("content-type", "application/octet-stream"),
        }

        for header_name in ["content-length", "content-range", "accept-ranges", "content-disposition"]:
            header_value = response.headers.get(header_name)
            if header_value:
                response_headers[header_name.title()] = header_value

        return StreamingResponse(
            iterator(),
            status_code=response.status_code,
            headers=response_headers,
        )


@app.get("/api/config/default-folders", tags=["browse"])
async def list_default_folders() -> dict[str, list[str]]:
    """Expose default folder IDs configured via environment variables."""
    return {"folderIds": settings.shared_folder_ids}


__all__ = ["app"]
