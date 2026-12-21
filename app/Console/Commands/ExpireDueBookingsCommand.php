<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpireDueBookingsCommand extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Expire overdue vehicle bookings and release vehicles back to available stock';

    public function handle(BookingService $bookings): int
    {
        $bookings->expireDueBookings();
        $this->info('Expired due bookings processed successfully.');

        return self::SUCCESS;
    }
}
