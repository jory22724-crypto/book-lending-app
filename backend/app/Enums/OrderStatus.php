<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Preparing = 'preparing';
    case Sent = 'sent';
    case Received = 'received';

    public function next(): ?self
    {
        return match ($this) {
            self::Preparing => self::Sent,
            self::Sent => self::Received,
            self::Received => null,
        };
    }
}
