<?php

namespace Masso;

use Illuminate\Database\Eloquent\Model;

/**
 * Bitácora auditable e inmutable (append-only) de consentimientos
 * otorgados o revocados por cada Customer.
 */
class CustomerConsent extends Model
{
    public const TYPE_PRIVACY_AND_TERMS = 'privacy_and_terms';
    public const TYPE_MARKETING_MASSO = 'marketing_masso';
    public const TYPE_SPONSOR_SHARING = 'sponsor_sharing';

    public const SOURCE_CHECKOUT = 'checkout';
    public const SOURCE_GROUP_PAYMENT = 'group_payment';
    public const SOURCE_PROFILE = 'profile';

    protected $table = 'customer_consents';
    protected $primaryKey = 'id';

    protected $fillable = [
        'customer_id',
        'payment_id',
        'event_id',
        'consent_type',
        'accepted',
        'policy_version',
        'terms_hash',
        'consent_text',
        'lang',
        'source',
        'ip_address',
        'user_agent',
        'accepted_at',
    ];

    protected $casts = [
        'accepted' => 'boolean',
        'accepted_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id')->withTrashed();
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id', 'id')->withTrashed();
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id', 'id')->withTrashed();
    }

    public function typeLabel(): string
    {
        return match ($this->consent_type) {
            self::TYPE_PRIVACY_AND_TERMS => 'Privacidad y Términos',
            self::TYPE_MARKETING_MASSO => 'Marketing Masso Eventos',
            self::TYPE_SPONSOR_SHARING => 'Cesión a Auspiciadores',
            default => (string) $this->consent_type,
        };
    }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            self::SOURCE_CHECKOUT => 'Checkout evento',
            self::SOURCE_GROUP_PAYMENT => 'Pago grupal',
            self::SOURCE_PROFILE => 'Mi Perfil',
            default => (string) $this->source,
        };
    }
}
