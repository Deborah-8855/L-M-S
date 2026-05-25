import os
from dataclasses import dataclass


@dataclass(frozen=True)
class Settings:
    database_url: str

    # Embeddings (retrieval)
    embedding_provider: str
    embedding_model: str
    embedding_dims: int
    openai_api_key: str

    # Generation (Sprint 5)
    gen_provider: str
    gen_model: str
    gen_max_output_tokens: int


def get_settings() -> Settings:
    return Settings(
        database_url=os.environ["DATABASE_URL"],

        embedding_provider=os.environ.get("EMBEDDING_PROVIDER", "openai"),
        embedding_model=os.environ.get("EMBEDDING_MODEL", "text-embedding-3-small"),
        embedding_dims=int(os.environ.get("EMBEDDING_DIMS", "1536")),
        openai_api_key=os.environ.get("OPENAI_API_KEY", ""),

        gen_provider=os.environ.get("GEN_PROVIDER", "openai"),
        gen_model=os.environ.get("GEN_MODEL", "gpt-4.1-mini"),
        gen_max_output_tokens=int(os.environ.get("GEN_MAX_OUTPUT_TOKENS", "1200")),
    )