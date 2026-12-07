<?php

namespace Masso\Services\GroupPayment;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Masso\Customer;
use Masso\Event;
use Masso\EventEnroll;
use Masso\EventInputValue;
use Masso\Mail\GroupParticipantConfirmation;
use Masso\Payment;
use Masso\PaymentDetail;

class GroupPaymentService
{
    public static function cleanRut(?string $value): ?string
    {
        $clean = strtoupper(preg_replace('/[^0-9Kk]/', '', (string) $value));
        return $clean !== '' ? $clean : null;
    }

    public static function isValidRut(?string $value): bool
    {
        $rut = self::cleanRut($value);
        if ($rut === null || strlen($rut) < 8 || strlen($rut) > 10) {
            return false;
        }

        $body = substr($rut, 0, -1);
        $dv = substr($rut, -1);
        if (!ctype_digit($body)) {
            return false;
        }

        $sum = 0;
        $multiplier = 2;
        for ($i = strlen($body) - 1; $i >= 0; $i--) {
            $sum += ((int) $body[$i]) * $multiplier;
            $multiplier = $multiplier === 7 ? 2 : $multiplier + 1;
        }

        $rest = $sum % 11;
        $checkDigit = 11 - $rest;
        if ($checkDigit === 11) {
            $checkDigit = '0';
        } elseif ($checkDigit === 10) {
            $checkDigit = 'K';
        } else {
            $checkDigit = (string) $checkDigit;
        }

        return $dv === $checkDigit;
    }

    /**
     * Encuentra o crea el Customer por email y completa únicamente los
     * campos que todavía estén vacíos, sin sobreescribir datos existentes.
     */
    public function resolveCustomer(array $data, bool $preferSession = false): Customer
    {
        $email = mb_strtolower(trim((string) $data['email']));
        $customer = null;

        if ($preferSession) {
            $authCustomer = Auth::guard('customer')->user();
            if ($authCustomer && mb_strtolower(trim($authCustomer->email)) === $email) {
                $customer = $authCustomer;
            }
        }

        if (!$customer) {
            $customer = Customer::firstOrCreate(['email' => $email]);
        }

        $profileFields = [
            'name' => $data['name'] ?? null,
            'lastname' => $data['lastname'] ?? null,
            'rut' => $data['rut'] ?? null,
            'passport' => $data['passport'] ?? null,
            'gender' => $data['gender'] ?? null,
            'nationality_country_id' => $data['nationality_country_id'] ?? null,
        ];

        $dirty = false;
        foreach ($profileFields as $field => $value) {
            if (empty($customer->$field) && !empty($value)) {
                $customer->$field = $value;
                $dirty = true;
            }
        }

        $hasNoSavedLocation = empty($customer->city_id) && empty($customer->country_id);
        if ($hasNoSavedLocation) {
            if (!empty($data['city_id'] ?? null)) {
                $customer->city_id = $data['city_id'];
                $dirty = true;
            } elseif (!empty($data['custom_city'] ?? null)) {
                $customer->country_id = $data['country_id'] ?? null;
                $customer->custom_city = $data['custom_city'];
                $dirty = true;
            }
        }

        if ($dirty) {
            $customer->save();
        }

        return $customer;
    }

    /**
     * Crea una venta grupal integrada al modelo estándar:
     * Buyer Customer -> Payment (type='group') -> PaymentDetail(s) -> (opcional) EventEnroll(s).
     */
    public function createGroupPayment(
        Event $event,
        array $buyerData,
        array $paymentAttrs,
        array $parsedRows = [],
        bool $consumesCapacity = true,
        bool $approveNow = false,
        bool $sendParticipantEmails = false,
        bool $preferSessionBuyer = false
    ): Payment {
        return DB::transaction(function () use (
            $event,
            $buyerData,
            $paymentAttrs,
            $parsedRows,
            $consumesCapacity,
            $approveNow,
            $sendParticipantEmails,
            $preferSessionBuyer
        ) {
            $buyer = $this->resolveCustomer($buyerData, $preferSessionBuyer);

            $billingMethod = $paymentAttrs['billing_method'] ?? Payment::$BILLING_METHOD_RECEIPT;
            $status = $paymentAttrs['status'] ?? 'pending';
            $poType = $paymentAttrs['purchase_order_type'] ?? Payment::PO_TYPE_NONE;

            $attributes = [
                'customer_id' => $buyer->id,
                'description' => $event->name,
                'amount' => (int) ($paymentAttrs['amount'] ?? 0),
                'status' => $status,
                'dte' => '',
                'document' => '',
                'managment' => $paymentAttrs['managment'] ?? 'transfer',
                'type' => Payment::TYPE_GROUP,
                'notified' => array_key_exists('notified', $paymentAttrs) ? (int) $paymentAttrs['notified'] : 0,
                'event_id' => $event->id,
                'has_inscription' => 0,
                'billing_method' => $billingMethod,
                'invoice_data' => $billingMethod === Payment::$BILLING_METHOD_INVOICE
                    ? ($paymentAttrs['invoice_data'] ?? null)
                    : null,
                'purchase_order_type' => $poType,
                'purchase_order_number' => $poType === 'number' ? ($paymentAttrs['purchase_order_number'] ?? null) : null,
                'purchase_order_file' => $poType === 'file' ? ($paymentAttrs['purchase_order_file'] ?? null) : null,
                'user_observation' => !empty(trim((string) ($paymentAttrs['user_observation'] ?? '')))
                    ? trim((string) $paymentAttrs['user_observation'])
                    : null,
                'participants_excel_file' => $paymentAttrs['participants_excel_file'] ?? null,
                'participants_count' => 0,
            ];

            $payment = Payment::create($attributes);

            if (!empty($parsedRows)) {
                $this->attachParticipants(
                    $payment,
                    $parsedRows,
                    'append',
                    $consumesCapacity,
                    $approveNow,
                    $sendParticipantEmails
                );
            }

            return $payment->fresh();
        });
    }

    /**
     * Adjunta participantes (desde Excel o formulario individual) a un pago grupal.
     */
    public function attachParticipants(
        Payment $payment,
        array $rows,
        string $mode = 'append',
        bool $consumesCapacity = true,
        bool $approveNow = false,
        bool $sendParticipantEmails = false
    ): array {
        if (empty($rows)) {
            return ['added' => 0, 'approved' => 0];
        }

        $approvedCount = 0;

        DB::transaction(function () use (
            $payment,
            $rows,
            $mode,
            $consumesCapacity,
            $approveNow,
            $sendParticipantEmails,
            &$approvedCount
        ) {
            if ($mode === 'replace') {
                $pendingDetails = PaymentDetail::where('payment_id', $payment->id)
                    ->where('status', PaymentDetail::STATUS_PENDING_APPROVAL)
                    ->whereNull('deleted_at')
                    ->get();

                $removedCustomerIds = $pendingDetails->pluck('customer_id')->filter()->unique()->values();

                foreach ($pendingDetails as $pending) {
                    $pending->status = PaymentDetail::STATUS_VOIDED;
                    $pending->save();
                    $pending->delete();
                }

                foreach ($removedCustomerIds as $custId) {
                    $stillHasActive = PaymentDetail::where('payment_id', $payment->id)
                        ->where('customer_id', $custId)
                        ->whereNull('deleted_at')
                        ->whereNotIn('status', [PaymentDetail::STATUS_VOIDED, PaymentDetail::STATUS_REPLACED])
                        ->exists();

                    if (!$stillHasActive) {
                        EventInputValue::where('payment_id', $payment->id)
                            ->where('customer_id', $custId)
                            ->delete();
                    }
                }
            }

            // Evitar duplicar un asistente que ya tiene una entrada principal activa en este pago
            $existingEmails = PaymentDetail::with('customer')
                ->where('payment_id', $payment->id)
                ->whereNull('parent_id')
                ->whereNull('deleted_at')
                ->whereIn('status', [PaymentDetail::STATUS_PENDING_APPROVAL, PaymentDetail::STATUS_CONFIRMED])
                ->get()
                ->mapWithKeys(function ($detail) {
                    $email = $detail->customer ? mb_strtolower(trim($detail->customer->email)) : '';
                    return $email !== '' ? [$email => true] : [];
                })
                ->all();

            $now = now();
            foreach ($rows as $row) {
                $email = mb_strtolower(trim((string) $row['email']));
                if (isset($existingEmails[$email])) {
                    throw new \InvalidArgumentException("El correo {$email} ya tiene un ticket asignado en este pago grupal.");
                }
                $existingEmails[$email] = true;

                $participant = $this->resolveCustomer($row);
                $categoryId = !empty($row['participant_category_id']) ? (int) $row['participant_category_id'] : null;

                $principalDetail = PaymentDetail::create([
                    'type' => 1,
                    'payment_id' => $payment->id,
                    'customer_id' => $participant->id,
                    'participant_category_id' => $categoryId,
                    'ticket_id' => (int) $row['principal_ticket_id'],
                    'price' => (int) ($row['principal_price'] ?? 0),
                    'status' => PaymentDetail::STATUS_PENDING_APPROVAL,
                    'consumes_capacity' => $consumesCapacity,
                    'required_document_file' => $row['required_document_file'] ?? null,
                ]);

                $compRows = [];
                foreach ((array) ($row['complementary_items'] ?? []) as $compTicketId => $qty) {
                    $qty = (int) $qty;
                    $unitPrice = (int) ($row['complementary_prices'][$compTicketId] ?? 0);
                    for ($i = 0; $i < $qty; $i++) {
                        $compRows[] = [
                            'type' => 1,
                            'payment_id' => $payment->id,
                            'customer_id' => $participant->id,
                            'participant_category_id' => $categoryId,
                            'ticket_id' => (int) $compTicketId,
                            'parent_id' => $principalDetail->id,
                            'price' => $unitPrice,
                            'status' => PaymentDetail::STATUS_PENDING_APPROVAL,
                            'consumes_capacity' => $consumesCapacity,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
                if (!empty($compRows)) {
                    DB::table('payments_detail')->insert($compRows);
                }

                foreach ((array) ($row['input_values'] ?? []) as $eventInputId => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }
                    $entry = EventInputValue::withTrashed()->firstOrNew([
                        'payment_id' => $payment->id,
                        'event_input_id' => (int) $eventInputId,
                        'customer_id' => $participant->id,
                    ]);
                    $entry->value = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
                    $entry->deleted_at = null;
                    $entry->save();
                }
            }

            $this->syncPaymentCounters($payment);

            if ($approveNow && $payment->status === 'pagado') {
                $approvedCount = $this->approvePendingParticipants($payment, $sendParticipantEmails);
            }
        });

        return [
            'added' => count($rows),
            'approved' => $approvedCount,
        ];
    }

    /**
     * Aprueba los tickets pendientes de aprobación del pago grupal:
     * pasa a 'confirmado', descuenta stock según corresponda y genera EventEnroll.
     */
    public function approvePendingParticipants(Payment $payment, bool $sendEmails = false): int
    {
        if ($payment->status !== 'pagado') {
            throw new \InvalidArgumentException('El pago debe estar confirmado (pagado) antes de aprobar e inscribir a los asistentes.');
        }

        $approvedPrincipals = 0;

        DB::transaction(function () use ($payment, &$approvedPrincipals) {
            $pendingDetails = PaymentDetail::where('payment_id', $payment->id)
                ->where('status', PaymentDetail::STATUS_PENDING_APPROVAL)
                ->whereNull('deleted_at')
                ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
                ->orderBy('id')
                ->get();

            foreach ($pendingDetails as $detail) {
                $detail->status = PaymentDetail::STATUS_CONFIRMED;
                $detail->save();

                if ($detail->consumes_capacity) {
                    $detail->ticket()->decrement('stock');
                }

                if (!EventEnroll::where('payment_detail_id', $detail->id)->exists()) {
                    $enroll = new EventEnroll();
                    $enroll->event_id = $payment->event_id;
                    $enroll->name = '';
                    $enroll->lastname = '';
                    $enroll->passport = '';
                    $enroll->email = '';
                    $enroll->phone = '';
                    $enroll->profession = '';
                    $enroll->speciality = '';
                    $enroll->workplace = '';
                    $enroll->city = '';
                    $enroll->country = '';
                    $enroll->data = '';
                    $enroll->ticket_id = $detail->ticket_id;
                    $enroll->payment_id = $payment->id;
                    $enroll->payment_detail_id = $detail->id;
                    $enroll->participant_category_id = $detail->participant_category_id;
                    $enroll->save();
                }

                if ($detail->parent_id === null) {
                    $approvedPrincipals++;
                }
            }

            $this->syncPaymentCounters($payment);
        });

        if ($sendEmails && $approvedPrincipals > 0) {
            $this->sendParticipantConfirmations($payment);
        }

        return $approvedPrincipals;
    }

    /**
     * Envía confirmación individual (sin montos) a los asistentes confirmados
     * que aún no han sido notificados, o a un customer_id específico.
     */
    public function sendParticipantConfirmations(Payment $payment, ?int $onlyCustomerId = null): int
    {
        $query = PaymentDetail::with(['ticket', 'customer', 'participantCategory'])
            ->where('payment_id', $payment->id)
            ->where('status', PaymentDetail::STATUS_CONFIRMED)
            ->whereNull('deleted_at')
            ->orderBy('id');

        if ($onlyCustomerId !== null) {
            $query->where('customer_id', $onlyCustomerId);
        } else {
            $query->whereNull('notified_at');
        }

        $details = $query->get();
        if ($details->isEmpty()) {
            return 0;
        }

        $sent = 0;
        $now = now();

        foreach ($details->groupBy('customer_id') as $customerId => $participantDetails) {
            if (empty($customerId)) {
                continue;
            }
            $participant = $participantDetails->first()->customer;
            if (!$participant || !filter_var($participant->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            Mail::to($participant->email)->send(new GroupParticipantConfirmation($payment, $participant, $participantDetails));

            PaymentDetail::whereIn('id', $participantDetails->pluck('id')->all())
                ->update(['notified_at' => $now]);

            $sent++;
        }

        return $sent;
    }

    /**
     * Elimina un ticket (y sus complementarios hijos si es principal) de un pago grupal,
     * borrando su EventEnroll y reponiendo stock si ya estaba confirmado.
     */
    public function removeParticipantDetail(Payment $payment, PaymentDetail $detail): void
    {
        if ((int) $detail->payment_id !== (int) $payment->id) {
            throw new \InvalidArgumentException('El ticket no pertenece al pago indicado.');
        }

        DB::transaction(function () use ($payment, $detail) {
            $items = collect([$detail]);
            if ($detail->parent_id === null) {
                $children = $detail->children()->whereNull('deleted_at')->get();
                $items = $items->merge($children);
            }

            $customerId = $detail->customer_id;

            foreach ($items as $item) {
                if ($item->status === PaymentDetail::STATUS_CONFIRMED && $item->consumes_capacity) {
                    $item->ticket()->increment('stock');
                }

                EventEnroll::where('payment_detail_id', $item->id)->delete();

                $item->status = PaymentDetail::STATUS_VOIDED;
                $item->save();
                $item->delete();
            }

            if ($customerId) {
                $stillHasActive = PaymentDetail::where('payment_id', $payment->id)
                    ->where('customer_id', $customerId)
                    ->whereNull('deleted_at')
                    ->whereNotIn('status', [PaymentDetail::STATUS_VOIDED, PaymentDetail::STATUS_REPLACED])
                    ->exists();

                if (!$stillHasActive) {
                    EventInputValue::where('payment_id', $payment->id)
                        ->where('customer_id', $customerId)
                        ->delete();
                }
            }

            $this->syncPaymentCounters($payment);
        });
    }

    public function syncPaymentCounters(Payment $payment): void
    {
        $principalsCount = PaymentDetail::where('payment_id', $payment->id)
            ->whereNull('parent_id')
            ->whereNull('deleted_at')
            ->whereNotIn('status', [PaymentDetail::STATUS_VOIDED, PaymentDetail::STATUS_REPLACED])
            ->count();

        $hasInscription = EventEnroll::where('payment_id', $payment->id)->exists() ? 1 : 0;

        $payment->participants_count = $principalsCount;
        $payment->has_inscription = $hasInscription;
        $payment->save();
    }
}
