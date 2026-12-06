<?php

namespace Masso\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Masso\Payment;

class ManualEnrollmentConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public $payment;

    public function __construct(Payment $payment)
    {
        $this->payment = $payment;
    }

    public function build()
    {
        $this->payment->loadMissing('event', 'details.ticket', 'enrolls.participantCategory', 'customer');

        return $this->subject('Confirmación de Inscripción — ' . $this->payment->description . ' | Masso Eventos')
            ->view('emails.manual-enrollment');
    }
}
