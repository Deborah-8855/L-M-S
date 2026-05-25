from __future__ import annotations

import json
import time
from typing import Callable, Optional

import pika
from pika.adapters.blocking_connection import BlockingChannel
from pika.exceptions import AMQPConnectionError


def consume(
    rabbitmq_url: str,
    queue: str,
    handler: Callable[[dict], None],
    *,
    max_connect_attempts: int = 30,
    requeue_on_error: bool = False,
    heartbeat: int = 600,
    blocked_connection_timeout: int = 300,
    prefetch_count: int = 1,
) -> None:
    """
    Consume jobs from RabbitMQ.

    Behavior:
    - ACK only when handler succeeds
    - NACK on handler failure
    - Requeue behavior is configurable
    """

    conn = None

    for attempt in range(1, max_connect_attempts + 1):
        try:
            params = pika.URLParameters(rabbitmq_url)
            params.heartbeat = heartbeat
            params.blocked_connection_timeout = blocked_connection_timeout

            conn = pika.BlockingConnection(params)
            break

        except AMQPConnectionError as e:
            wait = min(2 * attempt, 20)
            print(
                f"[ai_ingestion_worker] RabbitMQ not ready "
                f"(attempt {attempt}/{max_connect_attempts}). "
                f"Retrying in {wait}s... error={type(e).__name__}: {e}"
            )
            time.sleep(wait)

    if conn is None:
        raise RuntimeError("Could not connect to RabbitMQ after multiple retries")

    ch: BlockingChannel = conn.channel()
    ch.queue_declare(queue=queue, durable=True)
    ch.basic_qos(prefetch_count=prefetch_count)

    def callback(ch, method, properties, body: bytes) -> None:
        payload: Optional[dict] = None

        try:
            decoded = body.decode("utf-8")
            payload = json.loads(decoded)

            if not isinstance(payload, dict):
                raise ValueError("Message payload must decode to a JSON object")

            handler(payload)

        except json.JSONDecodeError as e:
            print(f"[ai_ingestion_worker] Invalid JSON message. Dropping. error={e}")
            ch.basic_nack(delivery_tag=method.delivery_tag, requeue=False)
            return

        except Exception as e:
            print(f"[ai_ingestion_worker] Job failed. error={type(e).__name__}: {e}")
            if payload is not None:
                print(f"[ai_ingestion_worker] Failed payload: {payload}")

            ch.basic_nack(
                delivery_tag=method.delivery_tag,
                requeue=requeue_on_error,
            )
            return

        ch.basic_ack(delivery_tag=method.delivery_tag)

    ch.basic_consume(queue=queue, on_message_callback=callback)

    print(
        f"[ai_ingestion_worker] Connected. "
        f"Listening on queue={queue} "
        f"prefetch_count={prefetch_count} "
        f"requeue_on_error={requeue_on_error}"
    )

    try:
        ch.start_consuming()
    except KeyboardInterrupt:
        print("[ai_ingestion_worker] Shutdown requested by user")
        try:
            if ch.is_open:
                ch.stop_consuming()
        except Exception:
            pass
    finally:
        try:
            if conn and conn.is_open:
                conn.close()
        except Exception:
            pass