<?php

namespace App\Observers;

use App\Models\BookingDetail;

class BookingDetailObserver
{
    /**
     * Handle the BookingDetail "created" event.
     */
    public function created(BookingDetail $bookingDetail): void
    {
        //
    }

    /**
     * Handle the BookingDetail "updated" event.
     */
    public function saved(BookingDetail $detail): void
    {
        $booking = $detail->booking;

        if (! $booking) {
            return;
        }

        // Selalu baca ulang dari DB agar tidak memakai cache relasi lama saat multi-unit diperbarui.
        $statuses = $booking->details()->pluck('status')->map(fn ($s) => (int) $s);

        if ($statuses->isEmpty()) {
            return;
        }

        // Semua canceled → booking canceled
        if ($statuses->every(fn ($s) => $s === 0)) {
            $booking->status = 0;
        }
        // Semua done → booking done
        elseif ($statuses->every(fn ($s) => $s === 3)) {
            $booking->status = 3;
        }
        // Ada yang ongoing, atau campuran unit sudah selesai + masih booked → tetap ongoing
        elseif ($statuses->contains(2) || ($statuses->contains(3) && $statuses->contains(1))) {
            $booking->status = 2;
        }
        // Default: booked
        else {
            $booking->status = 1;
        }

        $booking->saveQuietly(); // pake saveQuietly biar ga trigger event loop
    }

    /**
     * Handle the BookingDetail "deleted" event.
     */
    public function deleted(BookingDetail $bookingDetail): void
    {
        //
    }

    /**
     * Handle the BookingDetail "restored" event.
     */
    public function restored(BookingDetail $bookingDetail): void
    {
        //
    }

    /**
     * Handle the BookingDetail "force deleted" event.
     */
    public function forceDeleted(BookingDetail $bookingDetail): void
    {
        //
    }
}
