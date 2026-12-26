<?php

namespace App\Mail;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InvoiceMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $booking;
    public $pembayaran;
    private ?string $pdf;

    public function __construct($booking, $pembayaran, ?string $pdf = null)
    {
        $this->booking = $booking;
        $this->pembayaran = $pembayaran;
        $this->pdf = $pdf;
    }

    public function build()
    {
        $this->booking->loadMissing(['user', 'details.mobil.masterMobil']);

        $pdf = $this->pdf ?? Pdf::loadView('invoices.pdf', [
            'booking'    => $this->booking,
            'pembayaran' => $this->pembayaran,
        ])->output();

        return $this->subject('Invoice Pembayaran #' . $this->pembayaran->id . ' - Harkat Rent Car')
            ->view('emails.invoice')
            ->attachData($pdf, 'invoice_' . $this->pembayaran->id . '.pdf', [
                'mime' => 'application/pdf',
            ]);
    }
}
