<?php

namespace Tests\Unit;

use Illuminate\Support\Collection;
use Masso\Customer;
use Masso\Event;
use Masso\EventEnroll;
use Masso\EventInput;
use Masso\EventInputValue;
use Masso\EventTicket;
use Masso\Payment;
use Masso\PaymentDetail;
use Masso\Services\GroupPayment\GroupPaymentService;
use PHPUnit\Framework\TestCase;

class GroupPaymentModelResolutionTest extends TestCase
{
    public function test_rut_cleaning_and_validation(): void
    {
        $this->assertTrue(GroupPaymentService::isValidRut('11.111.111-1'));
        $this->assertTrue(GroupPaymentService::isValidRut('12345678-5'));
        $this->assertFalse(GroupPaymentService::isValidRut('11.111.111-9'));
        $this->assertFalse(GroupPaymentService::isValidRut('123'));

        $this->assertSame('111111111', GroupPaymentService::cleanRut('11.111.111-1'));
        $this->assertSame('12345678K', GroupPaymentService::cleanRut('12345678-k'));
        $this->assertNull(GroupPaymentService::cleanRut('---'));
    }

    public function test_payment_group_helpers_and_ticket_lines_exclude_voided_and_deleted(): void
    {
        $payment = new Payment([
            'type' => Payment::TYPE_GROUP,
            'status' => 'pagado',
            'amount' => 150000,
        ]);
        $this->assertTrue($payment->isGroup());

        $principalTicket = new EventTicket(['name' => 'Congreso Médico', 'price' => 100000]);
        $principalTicket->id = 1;
        $compTicket = new EventTicket(['name' => 'Taller Ecografía', 'price' => 50000, 'kind' => EventTicket::KIND_COMPLEMENTARY]);
        $compTicket->id = 2;

        $confirmedPrincipal = new PaymentDetail([
            'ticket_id' => 1,
            'price' => 100000,
            'status' => PaymentDetail::STATUS_CONFIRMED,
            'parent_id' => null,
        ]);
        $confirmedPrincipal->id = 10;
        $confirmedPrincipal->setRelation('ticket', $principalTicket);

        $confirmedComp = new PaymentDetail([
            'ticket_id' => 2,
            'price' => 50000,
            'status' => PaymentDetail::STATUS_CONFIRMED,
            'parent_id' => 10,
        ]);
        $confirmedComp->id = 11;
        $confirmedComp->setRelation('ticket', $compTicket);

        $pendingPrincipal = new PaymentDetail([
            'ticket_id' => 1,
            'price' => 100000,
            'status' => PaymentDetail::STATUS_PENDING_APPROVAL,
            'parent_id' => null,
        ]);
        $pendingPrincipal->id = 12;
        $pendingPrincipal->setRelation('ticket', $principalTicket);

        $voidedPrincipal = new PaymentDetail([
            'ticket_id' => 1,
            'price' => 100000,
            'status' => PaymentDetail::STATUS_VOIDED,
            'parent_id' => null,
        ]);
        $voidedPrincipal->id = 13;
        $voidedPrincipal->setRelation('ticket', $principalTicket);

        $payment->setRelation('details', new Collection([
            $confirmedPrincipal,
            $confirmedComp,
            $pendingPrincipal,
            $voidedPrincipal,
        ]));

        $this->assertSame(250000, $payment->referenceTicketsTotal());
        $this->assertSame(1, $payment->pendingApprovalCount());
        $this->assertSame(1, $payment->confirmedParticipantsCount());

        $lines = $payment->ticketLines();
        $this->assertCount(2, $lines);
        $this->assertSame('Congreso Médico (con Taller Ecografía)', $lines[0]->name);
        $this->assertSame('Congreso Médico', $lines[1]->name);
    }

    public function test_event_enroll_resolves_participant_customer_for_group_and_buyer_for_individual(): void
    {
        $buyer = new Customer([
            'email' => 'rrhh@clinica.cl',
            'name' => 'Encargado',
            'lastname' => 'RRHH',
            'rut' => '761112223',
            'gender' => 'female',
            'nationality_country_id' => 1,
            'country_id' => 2,
            'custom_city' => 'Lima',
        ]);
        $buyer->id = 50;

        $participant = new Customer([
            'email' => 'doctor@clinica.cl',
            'name' => 'Carlos',
            'lastname' => 'Mendoza',
            'rut' => '152223334',
            'passport' => 'AB9988',
            'gender' => 'male',
            'nationality_country_id' => 1,
            'city_id' => 42,
        ]);
        $participant->id = 51;

        $inputInst = new EventInput(['name' => 'Institución', 'type' => 'text']);
        $inputInst->id = 300;

        $buyerVal = new EventInputValue(['event_input_id' => 300, 'customer_id' => null, 'value' => 'Casa Matriz']);
        $buyerVal->setRelation('eventInput', $inputInst);

        $partVal = new EventInputValue(['event_input_id' => 300, 'customer_id' => 51, 'value' => 'Hospital Clínico']);
        $partVal->setRelation('eventInput', $inputInst);

        $payment = new Payment(['customer_id' => 50, 'type' => Payment::TYPE_GROUP]);
        $payment->id = 900;
        $payment->setRelation('customer', $buyer);
        $payment->setRelation('inputValues', new Collection([$buyerVal, $partVal]));

        // Caso grupal: PaymentDetail tiene su propio customer_id
        $groupDetail = new PaymentDetail(['payment_id' => 900, 'customer_id' => 51]);
        $groupDetail->id = 1001;
        $groupDetail->setRelation('payment', $payment);
        $groupDetail->setRelation('customer', $participant);

        $groupEnroll = new EventEnroll(['payment_id' => 900, 'payment_detail_id' => 1001]);
        $groupEnroll->setRelation('payment', $payment);
        $groupEnroll->setRelation('paymentDetail', $groupDetail);

        $this->assertSame('Carlos', $groupEnroll->name);
        $this->assertSame('Mendoza', $groupEnroll->lastname);
        $this->assertSame('doctor@clinica.cl', $groupEnroll->email);
        $this->assertSame('152223334', $groupEnroll->rut);
        $this->assertSame('AB9988', $groupEnroll->passport);
        $this->assertSame('male', $groupEnroll->gender);
        $this->assertSame(42, $groupEnroll->city_id);
        $this->assertSame('customer:51', $groupEnroll->resolvedParticipantKey());
        $this->assertSame(['Institución' => 'Hospital Clínico'], $groupEnroll->processData());

        // Caso compra individual existente: PaymentDetail tiene customer_id = null
        $individualDetail = new PaymentDetail(['payment_id' => 900, 'customer_id' => null]);
        $individualDetail->id = 1002;
        $individualDetail->setRelation('payment', $payment);

        $individualEnroll = new EventEnroll(['payment_id' => 900, 'payment_detail_id' => 1002]);
        $individualEnroll->setRelation('payment', $payment);
        $individualEnroll->setRelation('paymentDetail', $individualDetail);

        $this->assertSame('Encargado', $individualEnroll->name);
        $this->assertSame('RRHH', $individualEnroll->lastname);
        $this->assertSame('rrhh@clinica.cl', $individualEnroll->email);
        $this->assertSame('761112223', $individualEnroll->rut);
        $this->assertSame('female', $individualEnroll->gender);
        $this->assertSame('Lima', $individualEnroll->custom_city);
        $this->assertSame('payment:900', $individualEnroll->resolvedParticipantKey());
        $this->assertSame(['Institución' => 'Casa Matriz'], $individualEnroll->processData());
    }
}
