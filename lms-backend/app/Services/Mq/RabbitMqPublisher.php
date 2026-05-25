<?php

namespace App\Services\Mq;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class RabbitMqPublisher
{
    public function publish(string $queue, array $payload): void
    {
        $host  = env('RABBITMQ_HOST', 'rabbitmq');
        $port  = (int) env('RABBITMQ_PORT', 5672);
        $user  = env('RABBITMQ_USER', 'lms');
        $pass  = env('RABBITMQ_PASSWORD', 'lmssecret');
        $vhost = env('RABBITMQ_VHOST', '/');

        // Fail fast so requests don't hang
        $connectionTimeout = 3.0;
        $readWriteTimeout  = 3.0;

        $connection = new AMQPStreamConnection(
            $host,
            $port,
            $user,
            $pass,
            $vhost,
            false,
            'AMQPLAIN',
            null,
            'en_US',
            $connectionTimeout,
            $readWriteTimeout,
            null,
            false,
            $readWriteTimeout
        );

        $channel = $connection->channel();

        // Durable queue
        $channel->queue_declare($queue, false, true, false, false);

        $msg = new AMQPMessage(
            json_encode($payload, JSON_UNESCAPED_SLASHES),
            [
                'content_type'  => 'application/json',
                // ✅ Use numeric 2 for persistent delivery mode (compatible with all versions)
                'delivery_mode' => 2,
            ]
        );

        $channel->basic_publish($msg, '', $queue);

        $channel->close();
        $connection->close();
    }
}