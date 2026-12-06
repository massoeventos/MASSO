<?php

namespace Tests\Unit;

use Masso\Event;
use Masso\EventEnroll;
use Masso\ParticipantCategory;
use Masso\Payment;
use Masso\Services\Enrollment\ManualEnrollmentService;
use PHPUnit\Framework\TestCase;

class ManualEnrollmentTest extends TestCase
{
    public function test_normalize_document_handles_rut_passport_and_none(): void
    {
        $rutDoc = ManualEnrollmentService::normalizeDocument('rut', '12.345.678-k', 'IGNORED');
        $this->assertSame(['rut' => '12345678K', 'passport' => null], $rutDoc);

        $passportDoc = ManualEnrollmentService::normalizeDocument('passport', '12.345.678-9', '  AB987654  ');
        $this->assertSame(['rut' => null, 'passport' => 'AB987654'], $passportDoc);

        $noneDoc = ManualEnrollmentService::normalizeDocument('none', '12345678-9', 'AB987654');
        $this->assertSame(['rut' => null, 'passport' => null], $noneDoc);
    }

    public function test_build_payment_attributes_respects_send_email_and_manual_defaults(): void
    {
        $event = new Event(['name' => 'Congreso Médico 2026']);
        $event->id = 77;

        $withEmail = ManualEnrollmentService::buildPaymentAttributes($event, 15, true, '  Speaker invitado  ');
        $this->assertSame('Congreso Médico 2026', $withEmail['description']);
        $this->assertSame(0, $withEmail['amount']);
        $this->assertSame('pagado', $withEmail['status']);
        $this->assertSame(Payment::MANAGMENT_MANUAL, $withEmail['managment']);
        $this->assertSame('inscription', $withEmail['type']);
        $this->assertSame(0, $withEmail['notified']);
        $this->assertSame(1, $withEmail['has_inscription']);
        $this->assertSame(77, $withEmail['event_id']);
        $this->assertSame(15, $withEmail['customer_id']);
        $this->assertSame('Speaker invitado', $withEmail['user_observation']);

        $withoutEmail = ManualEnrollmentService::buildPaymentAttributes($event, 15, false, '   ');
        $this->assertSame(1, $withoutEmail['notified']);
        $this->assertNull($withoutEmail['user_observation']);
    }

    public function test_payment_manual_canal_and_dte_eligibility(): void
    {
        $manual = new Payment(['status' => 'pagado', 'amount' => 0, 'managment' => Payment::MANAGMENT_MANUAL, 'dte' => '']);
        $this->assertTrue($manual->isManual());
        $this->assertSame('Inscripción manual', $manual->getCanal());
        $this->assertFalse($manual->canEmitDte());

        $free = new Payment(['status' => 'pagado', 'amount' => 0, 'managment' => Payment::MANAGMENT_FREE, 'dte' => '']);
        $this->assertFalse($free->isManual());
        $this->assertSame('Gratuito', $free->getCanal());
        $this->assertFalse($free->canEmitDte());

        $paidWebpay = new Payment(['status' => 'pagado', 'amount' => 50000, 'managment' => 'webpay', 'dte' => '']);
        $this->assertFalse($paidWebpay->isManual());
        $this->assertSame('WebPay', $paidWebpay->getCanal());
        $this->assertTrue($paidWebpay->canEmitDte());

        $paidWithDte = new Payment(['status' => 'pagado', 'amount' => 50000, 'managment' => 'webpay', 'dte' => 'BE-100']);
        $this->assertFalse($paidWithDte->canEmitDte());

        $pending = new Payment(['status' => 'pending', 'amount' => 50000, 'managment' => 'transfer', 'dte' => '']);
        $this->assertSame('Transferencia', $pending->getCanal());
        $this->assertFalse($pending->canEmitDte());
    }

    public function test_event_enroll_is_manual_and_category_name(): void
    {
        $manualEnroll = new EventEnroll();
        $manualEnroll->setRelation('payment', new Payment(['managment' => Payment::MANAGMENT_MANUAL]));
        $this->assertTrue($manualEnroll->isManual());
        $this->assertSame(ParticipantCategory::DEFAULT_NAME, $manualEnroll->participantCategoryName());

        $speakerCategory = new ParticipantCategory(['name' => 'Expositor / Speaker']);
        $manualEnroll->setRelation('participantCategory', $speakerCategory);
        $this->assertSame('Expositor / Speaker', $manualEnroll->participantCategoryName());

        $webEnroll = new EventEnroll();
        $webEnroll->setRelation('payment', new Payment(['managment' => 'webpay']));
        $this->assertFalse($webEnroll->isManual());

        $legacyManual = new EventEnroll(['data' => '']);
        $legacyManual->syncOriginal();
        $legacyManual->setRelation('payment', null);
        $this->assertTrue($legacyManual->isManual());

        $legacy2019 = new EventEnroll(['data' => 'a:1:{s:4:"name";s:4:"Juan";}']);
        $legacy2019->syncOriginal();
        $legacy2019->setRelation('payment', null);
        $this->assertFalse($legacy2019->isManual());
    }
}
