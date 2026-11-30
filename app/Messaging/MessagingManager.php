<?php

namespace App\Messaging;

use InvalidArgumentException;

class MessagingManager
{
    /** @var array<string, class-string<MessagingChannel>> */
    protected array $channels = [
        'whatsapp' => WhatsAppCloudChannel::class,
    ];

    public function channel(string $name = 'whatsapp'): MessagingChannel
    {
        $class = $this->channels[$name] ?? throw new InvalidArgumentException("Canal [{$name}] no registrado.");

        return app($class);
    }

    /** @param  class-string<MessagingChannel>  $class */
    public function extend(string $name, string $class): void
    {
        $this->channels[$name] = $class;
    }
}
