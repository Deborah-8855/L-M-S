from __future__ import annotations

from typing import List, Optional
import requests


OPENAI_EMBEDDINGS_URL = "https://api.openai.com/v1/embeddings"


def _normalize_embedding_text(text: Optional[str]) -> str:
    """
    Clean text before embedding.
    We keep this light so we do not accidentally destroy educational meaning.
    """
    if text is None:
        return ""

    text = str(text).replace("\x00", " ")
    text = "\n".join(line.rstrip() for line in text.splitlines())
    text = text.strip()
    return text


def _validate_texts(texts: List[str]) -> List[str]:
    cleaned = [_normalize_embedding_text(t) for t in texts]

    # Keep list length/order stable because caller expects 1:1 alignment.
    # Replace truly empty texts with a minimal placeholder so API shape stays stable.
    # This is safer than dropping rows silently.
    return [t if t else "[empty]" for t in cleaned]


def _chunk_list(items: List[str], batch_size: int) -> List[List[str]]:
    if batch_size <= 0:
        raise ValueError("batch_size must be > 0")
    return [items[i:i + batch_size] for i in range(0, len(items), batch_size)]


def embed_texts_openai(
    api_key: str,
    model: str,
    texts: List[str],
    timeout: int = 60,
    batch_size: int = 128,
) -> List[List[float]]:
    """
    Embed texts using OpenAI embeddings API.

    Returns:
        list of embedding vectors in the same order as input texts
    """
    if not api_key:
        raise RuntimeError("OPENAI_API_KEY is missing (required for embeddings)")

    if not model:
        raise RuntimeError("Embedding model is required")

    if not texts:
        return []

    cleaned_texts = _validate_texts(texts)
    all_vectors: List[List[float]] = []

    headers = {
        "Authorization": f"Bearer {api_key}",
        "Content-Type": "application/json",
    }

    for batch in _chunk_list(cleaned_texts, batch_size):
        payload = {
            "model": model,
            "input": batch,
        }

        try:
            response = requests.post(
                OPENAI_EMBEDDINGS_URL,
                headers=headers,
                json=payload,
                timeout=timeout,
            )
        except requests.RequestException as e:
            raise RuntimeError(f"OpenAI embeddings request failed: {e}") from e

        if response.status_code >= 300:
            raise RuntimeError(
                f"OpenAI embeddings failed ({response.status_code}): {response.text}"
            )

        try:
            data = response.json()
        except ValueError as e:
            raise RuntimeError("OpenAI embeddings returned invalid JSON") from e

        if "data" not in data or not isinstance(data["data"], list):
            raise RuntimeError(f"Unexpected OpenAI embeddings response: {data}")

        batch_vectors = [
            item["embedding"]
            for item in sorted(data["data"], key=lambda x: x["index"])
        ]

        if len(batch_vectors) != len(batch):
            raise RuntimeError(
                f"Embedding count mismatch: expected {len(batch)}, got {len(batch_vectors)}"
            )

        all_vectors.extend(batch_vectors)

    if len(all_vectors) != len(cleaned_texts):
        raise RuntimeError(
            f"Embedding count mismatch: expected {len(cleaned_texts)}, got {len(all_vectors)}"
        )

    return all_vectors


def embed_texts(
    provider: str,
    openai_api_key: str,
    model: str,
    texts: List[str],
    *,
    timeout: int = 60,
    batch_size: int = 128,
) -> List[List[float]]:
    """
    Provider dispatcher.

    Supported providers:
    - openai
    """
    provider = (provider or "openai").lower().strip()

    if not texts:
        return []

    if provider == "openai":
        return embed_texts_openai(
            api_key=openai_api_key,
            model=model,
            texts=texts,
            timeout=timeout,
            batch_size=batch_size,
        )

    raise RuntimeError(f"Embedding provider not implemented: {provider}")