<?php

namespace App\Console\Commands;

use App\Models\OrderItem;
use App\Notifications\ReturnReminderNotification;
use Illuminate\Console\Command;

class SendReturnReminders extends Command
{
    protected $signature = 'reminders:send-return';
    protected $description = 'Remind borrowers about books due within 2 days';

    public function handle(): int
    {
        $items = OrderItem::with(['book', 'order.user'])
            ->whereNull('returned_at')
            ->whereHas('order', fn($q) => $q->whereIn('status', ['sent', 'received']))
            ->whereDate('return_date', '<=', now()->addDays(2)->toDateString())
            ->get();

        foreach ($items as $item) {
            $daysLeft = (int) now()->startOfDay()->diffInDays($item->return_date, false);
            $item->order->user->notify(new ReturnReminderNotification($item, $daysLeft));
        }

        $this->info('Reminders sent: ' . $items->count());

        return self::SUCCESS;
    }
}
