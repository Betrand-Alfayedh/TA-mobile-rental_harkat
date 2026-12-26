<?php

namespace App\Notifications;

use App\Models\Pengembalian;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DendaKeterlambatanNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Pengembalian $pengembalian,
        public int $potonganDeposit = 0,
        public int $sisaTagihanDenda = 0,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->pengembalian->loadMissing(['bookingDetail.mobil.masterMobil', 'bookingDetail.booking.user']);
        $detail  = $this->pengembalian->bookingDetail;
        $booking = $detail->booking;

        return (new MailMessage)
            ->subject('Pemberitahuan Denda Keterlambatan #' . $booking->id . ' - Harkat Rent Car')
            ->view('emails.denda', [
                'pengembalian'     => $this->pengembalian,
                'detail'           => $detail,
                'booking'          => $booking,
                'potonganDeposit'  => $this->potonganDeposit,
                'sisaTagihanDenda' => $this->sisaTagihanDenda,
            ]);
    }
}
