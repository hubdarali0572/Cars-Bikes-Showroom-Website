<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('source_type', 30);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->dateTime('changed_at');
            $table->timestamps();

            $table->index(['vehicle_id', 'changed_at', 'id']);
        });

        $now = Carbon::now('UTC');
        $bookings = DB::table('bookings')->orderBy('vehicle_id')->orderBy('booked_at')->get()->groupBy('vehicle_id');
        $sales = DB::table('sales')->orderBy('vehicle_id')->orderBy('sold_at')->get()->groupBy('vehicle_id');

        foreach (DB::table('vehicles')->orderBy('id')->get(['id', 'status', 'created_at']) as $vehicle) {
            $events = [];

            foreach ($bookings->get($vehicle->id, collect()) as $booking) {
                $events[] = [
                    'at' => $booking->booked_at,
                    'status' => 'booked',
                    'source_type' => 'booking',
                    'source_id' => $booking->id,
                    'priority' => 10,
                ];

                if ($booking->status === 'cancelled' && $booking->cancelled_at) {
                    $events[] = [
                        'at' => $booking->cancelled_at,
                        'status' => 'available',
                        'source_type' => 'booking',
                        'source_id' => $booking->id,
                        'priority' => 30,
                    ];
                } elseif (
                    $booking->status === 'expired'
                    || ($booking->status === 'active' && Carbon::parse($booking->expires_at, 'UTC')->lte($now))
                ) {
                    $events[] = [
                        'at' => $booking->expires_at,
                        'status' => 'available',
                        'source_type' => 'booking',
                        'source_id' => $booking->id,
                        'priority' => 30,
                    ];
                }
            }

            foreach ($sales->get($vehicle->id, collect()) as $sale) {
                $events[] = [
                    'at' => $sale->sold_at,
                    'status' => 'sold',
                    'source_type' => 'sale',
                    'source_id' => $sale->id,
                    'priority' => 20,
                ];

                if ($sale->status === 'cancelled' && $sale->cancelled_at) {
                    $events[] = [
                        'at' => $sale->cancelled_at,
                        'status' => 'available',
                        'source_type' => 'sale',
                        'source_id' => $sale->id,
                        'priority' => 30,
                    ];
                }
            }

            usort($events, function (array $first, array $second): int {
                $dateOrder = strcmp($first['at'], $second['at']);
                if ($dateOrder !== 0) {
                    return $dateOrder;
                }

                $priorityOrder = $first['priority'] <=> $second['priority'];

                return $priorityOrder !== 0
                    ? $priorityOrder
                    : (($first['source_id'] ?? 0) <=> ($second['source_id'] ?? 0));
            });

            $status = 'available';
            $hasPastEvent = false;

            foreach ($events as $event) {
                if (Carbon::parse($event['at'], 'UTC')->gt($now)) {
                    continue;
                }

                $hasPastEvent = true;
                if ($status === $event['status']) {
                    continue;
                }

                $this->insertStatus(
                    $vehicle->id,
                    $status,
                    $event['status'],
                    $event['source_type'],
                    $event['source_id'],
                    $event['at'],
                    $event['at'],
                );
                $status = $event['status'];
            }

            if (! $hasPastEvent) {
                $this->insertStatus($vehicle->id, null, $vehicle->status, 'legacy_snapshot', null, $now, $now);
            }
            $status = $vehicle->status;

            foreach ($events as $event) {
                if (Carbon::parse($event['at'], 'UTC')->lte($now) || $status === $event['status']) {
                    continue;
                }

                $this->insertStatus(
                    $vehicle->id,
                    $status,
                    $event['status'],
                    $event['source_type'],
                    $event['source_id'],
                    $event['at'],
                    $event['at'],
                );
                $status = $event['status'];
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_status_histories');
    }

    private function insertStatus(
        int $vehicleId,
        ?string $fromStatus,
        string $toStatus,
        string $sourceType,
        ?int $sourceId,
        string|Carbon $changedAt,
        string|Carbon $createdAt
    ): void {
        DB::table('vehicle_status_histories')->insert([
            'vehicle_id' => $vehicleId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'changed_at' => $changedAt instanceof Carbon ? $changedAt->toDateTimeString() : $changedAt,
            'created_at' => $createdAt instanceof Carbon ? $createdAt->toDateTimeString() : $createdAt,
            'updated_at' => $createdAt instanceof Carbon ? $createdAt->toDateTimeString() : $createdAt,
        ]);
    }
};
