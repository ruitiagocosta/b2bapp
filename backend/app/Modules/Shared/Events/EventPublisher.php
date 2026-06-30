<?php

namespace App\Modules\Shared\Events;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

/**
 * Publishes real-time events to the Socket.io server via Redis pub/sub.
 *
 * The socket server subscribes to the 'socket-events' channel and expects:
 *   { "event": string, "data": object, "rooms": string[] }
 */
class EventPublisher
{
    private const CHANNEL = 'socket-events';

    /**
     * Publish an event to a specific customer's room.
     */
    public function publishToCustomer(int $customerId, string $event, array $data): void
    {
        $this->publish($event, $data, ["customer:{$customerId}"]);
    }

    /**
     * Publish an event to the admin broadcast room.
     */
    public function publishToAdmins(string $event, array $data): void
    {
        $this->publish($event, $data, ['admin:all']);
    }

    /**
     * Publish an event to specific rooms (or broadcast if empty).
     *
     * @param string[] $rooms
     */
    public function publish(string $event, array $data, array $rooms = []): void
    {
        try {
            $payload = json_encode([
                'event' => $event,
                'data'  => $data,
                'rooms' => $rooms,
            ]);

            Redis::connection('default')->publish(self::CHANNEL, $payload);
        } catch (\Exception $e) {
            Log::error('EventPublisher: failed to publish event', [
                'event' => $event,
                'rooms' => $rooms,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
