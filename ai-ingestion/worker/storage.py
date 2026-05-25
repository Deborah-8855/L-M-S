from __future__ import annotations

import mimetypes
import os
from typing import Optional

import boto3
from botocore.config import Config

from worker.config import Settings


def s3_client(settings: Settings):
    cfg = Config(
        s3={"addressing_style": "path"} if settings.s3_use_path_style else {}
    )

    return boto3.client(
        "s3",
        endpoint_url=settings.s3_endpoint,
        aws_access_key_id=settings.s3_access_key,
        aws_secret_access_key=settings.s3_secret_key,
        config=cfg,
        region_name="us-east-1",
    )


def download_source_file(settings: Settings, bucket: str, key: str, out_path: str) -> str:
    os.makedirs(os.path.dirname(out_path), exist_ok=True)
    client = s3_client(settings)
    client.download_file(bucket, key, out_path)
    return out_path


def download_pdf(settings: Settings, bucket: str, key: str, out_path: str) -> str:
    # Backward-compatible alias for older code paths.
    return download_source_file(settings, bucket, key, out_path)


def _guess_content_type(path: str) -> str:
    content_type, _ = mimetypes.guess_type(path)
    return content_type or "application/octet-stream"


def upload_file(
    settings: Settings,
    *,
    bucket: str,
    key: str,
    local_path: str,
    content_type: Optional[str] = None,
) -> str:
    """
    Upload a local file to S3/MinIO and return the object key.
    """
    if not os.path.exists(local_path):
        raise FileNotFoundError(f"Local file does not exist: {local_path}")

    client = s3_client(settings)

    extra_args = {
        "ContentType": content_type or _guess_content_type(local_path),
    }

    client.upload_file(local_path, bucket, key, ExtraArgs=extra_args)
    return key


def object_exists(settings: Settings, *, bucket: str, key: str) -> bool:
    client = s3_client(settings)

    try:
        client.head_object(Bucket=bucket, Key=key)
        return True
    except Exception:
        return False