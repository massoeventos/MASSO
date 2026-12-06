<?php

namespace Tests\Unit;

use Masso\CustomerConsent;
use Masso\Services\Consent\ConsentRecorder;
use PHPUnit\Framework\TestCase;

class ConsentRecorderTest extends TestCase
{
    private function sampleTexts(): array
    {
        return [
            CustomerConsent::TYPE_PRIVACY_AND_TERMS => [
                'esp' => 'Texto privacidad ESP',
                'eng' => 'Privacy text ENG',
            ],
            CustomerConsent::TYPE_MARKETING_MASSO => [
                'esp' => 'Texto marketing ESP',
                'eng' => 'Marketing text ENG',
            ],
            CustomerConsent::TYPE_SPONSOR_SHARING => [
                'esp' => 'Texto auspiciadores ESP',
                'eng' => 'Sponsor text ENG',
            ],
        ];
    }

    public function test_build_records_without_sponsor_sharing_creates_two_rows(): void
    {
        $recorder = new ConsentRecorder();
        $termsHtml = '<p>Términos del congreso</p>';

        $records = $recorder->buildRecords(
            42,
            1001,
            7,
            false,
            $termsHtml,
            [
                'accept_terms_privacy' => true,
                'accept_marketing_masso' => false,
                'accept_sponsor_sharing' => true, // debe ignorarse si el evento no lo habilita
            ],
            [
                'lang' => 'esp',
                'source' => CustomerConsent::SOURCE_CHECKOUT,
                'policy_version' => '1.0',
                'consent_texts' => $this->sampleTexts(),
                'ip_address' => '190.10.20.30',
                'user_agent' => 'Mozilla/5.0 TestBrowser',
                'accepted_at' => '2026-12-06 10:00:00',
            ]
        );

        $this->assertCount(2, $records);

        $privacy = $records[0];
        $this->assertSame(42, $privacy['customer_id']);
        $this->assertSame(1001, $privacy['payment_id']);
        $this->assertSame(7, $privacy['event_id']);
        $this->assertSame(CustomerConsent::TYPE_PRIVACY_AND_TERMS, $privacy['consent_type']);
        $this->assertTrue($privacy['accepted']);
        $this->assertSame('1.0', $privacy['policy_version']);
        $this->assertSame(hash('sha256', $termsHtml), $privacy['terms_hash']);
        $this->assertSame('Texto privacidad ESP', $privacy['consent_text']);
        $this->assertSame('190.10.20.30', $privacy['ip_address']);
        $this->assertSame('Mozilla/5.0 TestBrowser', $privacy['user_agent']);
        $this->assertSame('2026-12-06 10:00:00', $privacy['accepted_at']);
        $this->assertSame(CustomerConsent::SOURCE_CHECKOUT, $privacy['source']);

        $marketing = $records[1];
        $this->assertSame(CustomerConsent::TYPE_MARKETING_MASSO, $marketing['consent_type']);
        $this->assertFalse($marketing['accepted']);
        $this->assertNull($marketing['terms_hash']);
        $this->assertSame('Texto marketing ESP', $marketing['consent_text']);
    }

    public function test_build_records_with_sponsor_sharing_and_english_language(): void
    {
        $recorder = new ConsentRecorder();

        $records = $recorder->buildRecords(
            15,
            2002,
            9,
            true,
            '   <p>  </p>  ',
            [
                'accept_terms_privacy' => true,
                'accept_marketing_masso' => true,
                'accept_sponsor_sharing' => true,
            ],
            [
                'lang' => 'eng',
                'source' => CustomerConsent::SOURCE_GROUP_PAYMENT,
                'policy_version' => '1.1',
                'consent_texts' => $this->sampleTexts(),
                'ip_address' => '2001:db8::1',
                'user_agent' => 'Chrome/130.0',
                'accepted_at' => '2026-12-06 11:30:00',
            ]
        );

        $this->assertCount(3, $records);
        $this->assertNull($records[0]['terms_hash']);
        $this->assertSame('eng', $records[0]['lang']);
        $this->assertSame('Privacy text ENG', $records[0]['consent_text']);
        $this->assertSame('Marketing text ENG', $records[1]['consent_text']);
        $this->assertTrue($records[1]['accepted']);

        $sponsor = $records[2];
        $this->assertSame(CustomerConsent::TYPE_SPONSOR_SHARING, $sponsor['consent_type']);
        $this->assertTrue($sponsor['accepted']);
        $this->assertSame('Sponsor text ENG', $sponsor['consent_text']);
        $this->assertSame(CustomerConsent::SOURCE_GROUP_PAYMENT, $sponsor['source']);
        $this->assertSame('2001:db8::1', $sponsor['ip_address']);
    }

    public function test_build_marketing_preference_record_for_profile_revocation(): void
    {
        $recorder = new ConsentRecorder();

        $record = $recorder->buildMarketingPreferenceRecord(
            99,
            false,
            [
                'lang' => 'esp',
                'policy_version' => '1.0',
                'consent_texts' => $this->sampleTexts(),
                'ip_address' => '186.10.1.2',
                'user_agent' => 'Safari/18.0',
                'accepted_at' => '2026-12-06 12:00:00',
            ]
        );

        $this->assertSame(99, $record['customer_id']);
        $this->assertNull($record['payment_id']);
        $this->assertNull($record['event_id']);
        $this->assertSame(CustomerConsent::TYPE_MARKETING_MASSO, $record['consent_type']);
        $this->assertFalse($record['accepted']);
        $this->assertSame('1.0', $record['policy_version']);
        $this->assertSame(CustomerConsent::SOURCE_PROFILE, $record['source']);
        $this->assertSame('Texto marketing ESP', $record['consent_text']);
        $this->assertSame('186.10.1.2', $record['ip_address']);
        $this->assertSame('Safari/18.0', $record['user_agent']);
    }
}
