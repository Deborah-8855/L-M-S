from typing import List
import requests


def embed_query_openai(api_key: str, model: str, text: str) -> List[float]:
    if not api_key:
        raise RuntimeError("OPENAI_API_KEY missing in orchestrator (required for semantic search)")

    url = "https://api.openai.com/v1/embeddings"
    headers = {"Authorization": f"Bearer {api_key}", "Content-Type": "application/json"}
    payload = {"model": model, "input": text}

    r = requests.post(url, headers=headers, json=payload, timeout=60)
    if r.status_code >= 300:
        raise RuntimeError(f"OpenAI embeddings failed ({r.status_code}): {r.text}")

    data = r.json()
    return data["data"][0]["embedding"]


def embed_query(provider: str, openai_api_key: str, model: str, text: str) -> List[float]:
    provider = (provider or "openai").lower()
    if provider == "openai":
        return embed_query_openai(openai_api_key, model, text)
    raise RuntimeError(f"Query embedding provider not implemented: {provider}")


def to_vector_literal(vec: List[float]) -> str:
    return "[" + ",".join(str(float(x)) for x in vec) + "]"