<?php

namespace Masso\Services\Consent;

use Illuminate\Http\Request;
use Masso\Customer;
use Masso\CustomerConsent;
use Masso\Event;
use Masso\Payment;

class ConsentRecorder
{
    /**
     * Construye de forma pura los registros de consentimiento a persistir
     * para una compra (checkout o pago grupal).
     *
     * @param  array<string, mixed>  $flags
     * @param  array<string, mixed>  $context
     * @return array<int, array<string, mixed>>
     */
    public function buildRecords(
        int $customerId,
        ?int $paymentId,
        ?int $eventId,
        bool $allowSponsorSharing,
        ?string $termsHtml,
        array $flags,
        array $context = []
    ): array {
        $lang = ($context['lang'] ?? 'esp') === 'eng' ? 'eng' : 'esp';
        $policyVersion = (string) ($context['policy_version'] ?? '1.0');
        $source = (string) ($context['source'] ?? CustomerConsent::SOURCE_CHECKOUT);
        $ipAddress = $context['ip_address'] ?? null;
        $userAgent = $context['user_agent'] ?? null;
        $acceptedAt = $context['accepted_at'] ?? date('Y-m-d H:i:s');
        $consentTexts = $context['consent_texts'] ?? [];

        $trimmedTerms = trim((string) $termsHtml);
        $hasTerms = $trimmedTerms !== '' && trim(strip_tags($trimmedTerms)) !== '';
        $termsHash = $hasTerms ? hash('sha256', $trimmedTerms) : null;

        $base = [
            'customer_id' => $customerId,
            'payment_id' => $paymentId,
            'event_id' => $eventId,
            'policy_version' => $policyVersion,
            'lang' => $lang,
            'source' => $source,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'accepted_at' => $acceptedAt,
        ];

        $records = [
            array_merge($base, [
                'consent_type' => CustomerConsent::TYPE_PRIVACY_AND_TERMS,
                'accepted' => !empty($flags['accept_terms_privacy']),
                'terms_hash' => $termsHash,
                'consent_text' => $this->resolveText($consentTexts, CustomerConsent::TYPE_PRIVACY_AND_TERMS, $lang),
            ]),
            array_merge($base, [
                'consent_type' => CustomerConsent::TYPE_MARKETING_MASSO,
                'accepted' => !empty($flags['accept_marketing_masso']),
                'terms_hash' => null,
                'consent_text' => $this->resolveText($consentTexts, CustomerConsent::TYPE_MARKETING_MASSO, $lang),
            ]),
        ];

        if ($allowSponsorSharing) {
            $records[] = array_merge($base, [
                'consent_type' => CustomerConsent::TYPE_SPONSOR_SHARING,
                'accepted' => !empty($flags['accept_sponsor_sharing']),
                'terms_hash' => null,
                'consent_text' => $this->resolveText($consentTexts, CustomerConsent::TYPE_SPONSOR_SHARING, $lang),
            ]);
        }

        return $records;
    }

    /**
     * Construye de forma pura un registro de cambio de preferencia de
     * marketing propio desde el perfil del cliente.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function buildMarketingPreferenceRecord(int $customerId, bool $accepted, array $context = []): array
    {
        $lang = ($context['lang'] ?? 'esp') === 'eng' ? 'eng' : 'esp';
        $consentTexts = $context['consent_texts'] ?? [];

        return [
            'customer_id' => $customerId,
            'payment_id' => null,
            'event_id' => null,
            'consent_type' => CustomerConsent::TYPE_MARKETING_MASSO,
            'accepted' => $accepted,
            'policy_version' => (string) ($context['policy_version'] ?? '1.0'),
            'terms_hash' => null,
            'consent_text' => $this->resolveText($consentTexts, CustomerConsent::TYPE_MARKETING_MASSO, $lang),
            'lang' => $lang,
            'source' => (string) ($context['source'] ?? CustomerConsent::SOURCE_PROFILE),
            'ip_address' => $context['ip_address'] ?? null,
            'user_agent' => $context['user_agent'] ?? null,
            'accepted_at' => $context['accepted_at'] ?? date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Persiste los consentimientos asociados a una compra.
     *
     * @param  array<string, mixed>  $flags
     * @return array<int, CustomerConsent>
     */
    public function recordForPayment(
        Customer $customer,
        Payment $payment,
        Event $event,
        Request $request,
        array $flags,
        string $lang = 'esp',
        string $source = CustomerConsent::SOURCE_CHECKOUT
    ): array {
        $normalizedLang = $lang === 'eng' ? 'eng' : 'esp';
        $termsHtml = $normalizedLang === 'eng'
            ? $event->terms_and_conditions_eng
            : $event->terms_and_conditions;

        $records = $this->buildRecords(
            (int) $customer->id,
            (int) $payment->id,
            (int) $event->id,
            (bool) $event->allow_sponsor_data_sharing,
            $termsHtml,
            $flags,
            [
                'lang' => $normalizedLang,
                'source' => $source,
                'policy_version' => config('legal.privacy_policy.version', '1.0'),
                'consent_texts' => config('legal.consents', []),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'accepted_at' => now(),
            ]
        );

        $created = [];
        foreach ($records as $record) {
            $created[] = CustomerConsent::create($record);
        }

        return $created;
    }

    /**
     * Persiste una actualización o revocación de preferencia de marketing
     * propio desde el perfil del cliente.
     */
    public function recordMarketingPreference(
        Customer $customer,
        bool $accepted,
        Request $request,
        string $source = CustomerConsent::SOURCE_PROFILE,
        string $lang = 'esp'
    ): CustomerConsent {
        $record = $this->buildMarketingPreferenceRecord(
            (int) $customer->id,
            $accepted,
            [
                'lang' => $lang,
                'source' => $source,
                'policy_version' => config('legal.privacy_policy.version', '1.0'),
                'consent_texts' => config('legal.consents', []),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'accepted_at' => now(),
            ]
        );

        return CustomerConsent::create($record);
    }

    private function resolveText(array $consentTexts, string $type, string $lang): ?string
    {
        if (isset($consentTexts[$type][$lang])) {
            return (string) $consentTexts[$type][$lang];
        }

        return null;
    }
}
