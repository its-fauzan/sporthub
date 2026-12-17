<?php
namespace App\Console\Commands;
use App\Models\Booking;
use App\Services\MidtransService;
use Illuminate\Console\Command;
use Throwable;

class SyncMidtransPayments extends Command
{
    protected $signature='sporthub:sync-payments';
    protected $description='Synchronize pending Midtrans payments';
    public function handle(MidtransService $midtrans): int
    {
        $failures=0;
        Booking::where('source','online')->where('status','pending')->chunkById(50,function ($bookings) use ($midtrans,&$failures) {
            foreach ($bookings as $booking) {
                try { $midtrans->sync($booking); }
                catch(Throwable $e) { report($e); $failures++; $this->warn('Could not sync '.$booking->booking_code); }
            }
        });
        return $failures?self::FAILURE:self::SUCCESS;
    }
}
