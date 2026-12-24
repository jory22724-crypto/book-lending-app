<?php

namespace App\Notifications;

use App\Models\OrderItem;
use Illuminate\Notifications\Notification;

class ReturnReminderNotification extends Notification
{
    public function __construct(public OrderItem $item, public int $daysLeft) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'return_reminder',
            'order_id' => $this->item->order_id,
            'order_item_id' => $this->item->id,
            'book_title' => $this->item->book->title,
            'return_date' => $this->item->return_date->toDateString(),
            'days_left' => $this->daysLeft,
            'message' => 'Return "' . $this->item->book->title . '" in ' . $this->daysLeft . ' day(s)',
        ];
    }
}
