<?php

namespace Masso\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Masso\Customer;
use Masso\Payment;

class GroupParticipantConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public Payment $payment;
    public Customer $participant;
    public Collection $details;

    public function __construct(Payment $payment, Customer $participant, Collection $details)
    {
        $this->payment = $payment;
        $this->participant = $participant;
        $this->details = $details;
    }

    public function build()
    {
        $this->payment->loadMissing('event');
        $this->details->loadMissing('ticket', 'participantCategory', 'parent.ticket');

        return $this->subject('Confirmación de Inscripción — ' . $this->payment->description . ' | Masso Eventos')
            ->view('emails.group-participant-confirmation');
    }
}
