<?php

namespace Masso\Services\Enrollment;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Masso\Behaviors\FileBehavior;
use Masso\Country;
use Masso\Customer;
use Masso\Event;
use Masso\EventEnroll;
use Masso\EventTicket;
use Masso\Payment;
use Masso\PaymentDetail;

class ManualEnrollmentService
{
    /**
     * Normaliza el documento según el tipo seleccionado en el formulario manual.
     */
    public static function normalizeDocument(?string $documentType, ?string $rut, ?string $passport): array
    {
        if ($documentType === 'rut') {
            $cleanRut = strtoupper(preg_replace('/[^0-9Kk]/', '', (string) $rut));
            return [
                'rut' => $cleanRut !== '' ? $cleanRut : null,
                'passport' => null,
            ];
        }

        if ($documentType === 'passport') {
            $cleanPassport = trim((string) $passport);
            return [
                'rut' => null,
                'passport' => $cleanPassport !== '' ? $cleanPassport : null,
            ];
        }

        return [
            'rut' => null,
            'passport' => null,
        ];
    }

    /**
     * Construye los atributos del registro Payment asociado a una inscripción manual ($0).
     */
    public static function buildPaymentAttributes(
        Event $event,
        int $customerId,
        bool $sendEmail,
        ?string $observation = null
    ): array {
        $cleanObservation = $observation !== null ? trim($observation) : '';

        return [
            'description' => $event->name,
            'amount' => 0,
            'status' => 'pagado',
            'dte' => '',
            'document' => '',
            'managment' => Payment::MANAGMENT_MANUAL,
            'type' => 'inscription',
            'notified' => $sendEmail ? 0 : 1,
            'event_id' => $event->id,
            'has_inscription' => 1,
            'billing_method' => Payment::$BILLING_METHOD_RECEIPT,
            'customer_id' => $customerId,
            'user_observation' => $cleanObservation !== '' ? $cleanObservation : null,
        ];
    }

    /**
     * Encuentra o crea el Customer por email y completa únicamente campos vacíos.
     * Nunca sobreescribe datos existentes de un cliente previo.
     */
    public function resolveCustomer(array $data): Customer
    {
        $email = mb_strtolower(trim((string) $data['email']));
        $customer = Customer::firstOrCreate(['email' => $email]);

        $dirty = false;
        foreach (['name', 'lastname', 'rut', 'passport'] as $field) {
            $value = isset($data[$field]) ? trim((string) $data[$field]) : '';
            if (empty($customer->$field) && $value !== '') {
                $customer->$field = $value;
                $dirty = true;
            }
        }

        if (!empty($data['rut']) && empty($customer->nationality_country_id)) {
            $chile = Country::where('name', Country::$CHILE_NAME)->first();
            if ($chile) {
                $customer->nationality_country_id = $chile->id;
                $dirty = true;
            }
        }

        if ($dirty) {
            $customer->save();
        }

        return $customer;
    }

    /**
     * Crea una inscripción manual integrada al flujo estándar:
     * Customer -> Payment ($0, managment='manual') -> PaymentDetail(s) -> EventEnroll(s).
     */
    public function create(Event $event, array $payload, ?Request $request = null): array
    {
        $doc = self::normalizeDocument(
            $payload['document_type'] ?? 'none',
            $payload['rut'] ?? null,
            $payload['passport'] ?? null
        );

        $customerData = [
            'email' => $payload['email'],
            'name' => $payload['name'],
            'lastname' => $payload['lastname'],
            'rut' => $doc['rut'],
            'passport' => $doc['passport'],
        ];

        $ticketIds = array_values(array_unique(array_filter(
            array_map('intval', (array) ($payload['ticket_ids'] ?? [])),
            fn ($id) => $id > 0
        )));

        $validTicketIds = EventTicket::where('event_id', $event->id)
            ->whereIn('id', $ticketIds)
            ->pluck('id')
            ->all();

        if (empty($validTicketIds)) {
            throw new \InvalidArgumentException('Debe seleccionar al menos un ticket válido del evento.');
        }

        $consumesCapacity = !empty($payload['consumes_capacity']);
        $sendEmail = !empty($payload['send_email']);
        $categoryId = !empty($payload['participant_category_id']) ? (int) $payload['participant_category_id'] : null;
        $observation = $payload['user_observation'] ?? null;

        return DB::transaction(function () use (
            $event,
            $customerData,
            $payload,
            $request,
            $validTicketIds,
            $consumesCapacity,
            $sendEmail,
            $categoryId,
            $observation
        ) {
            $customer = $this->resolveCustomer($customerData);

            $payment = Payment::create(
                self::buildPaymentAttributes($event, $customer->id, $sendEmail, $observation)
            );

            $this->storeOptionalEventInputValues($event, $payment, $payload, $request);

            $enrolls = [];
            foreach ($validTicketIds as $ticketId) {
                $detail = PaymentDetail::create([
                    'type' => 1,
                    'payment_id' => $payment->id,
                    'ticket_id' => $ticketId,
                    'price' => 0,
                    'status' => PaymentDetail::STATUS_CONFIRMED,
                    'consumes_capacity' => $consumesCapacity,
                ]);

                $enroll = new EventEnroll();
                $enroll->event_id = $event->id;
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
                $enroll->ticket_id = $ticketId;
                $enroll->payment_id = $payment->id;
                $enroll->payment_detail_id = $detail->id;
                $enroll->participant_category_id = $categoryId;
                $enroll->save();

                $enrolls[] = $enroll;
            }

            if ($consumesCapacity) {
                $payment->load('details');
                $payment->updateTicketStock();
            }

            return [
                'customer' => $customer,
                'payment' => $payment,
                'enrolls' => $enrolls,
            ];
        });
    }

    /**
     * Actualiza la categoría de participante de un inscrito y sus hermanos del mismo pago.
     * En pagos grupales actualiza únicamente los tickets de ese asistente dentro del pago.
     */
    public function updateCategory(EventEnroll $enroll, ?int $categoryId): void
    {
        $payment = $enroll->payment;
        $detail = $enroll->paymentDetail;

        if ($payment && $payment->isGroup() && $detail && $detail->customer_id) {
            $detailIds = PaymentDetail::where('payment_id', $payment->id)
                ->where('customer_id', $detail->customer_id)
                ->pluck('id');

            PaymentDetail::whereIn('id', $detailIds)
                ->update(['participant_category_id' => $categoryId]);

            EventEnroll::where('payment_id', $payment->id)
                ->whereIn('payment_detail_id', $detailIds)
                ->update(['participant_category_id' => $categoryId]);
            return;
        }

        if ((int) $enroll->payment_id > 0) {
            EventEnroll::where('payment_id', $enroll->payment_id)
                ->update(['participant_category_id' => $categoryId]);
            return;
        }

        $enroll->participant_category_id = $categoryId;
        $enroll->save();
    }

    /**
     * Elimina un inscrito manual limpiando su PaymentDetail (y el Payment si queda vacío)
     * y reponiendo el stock si descontaba cupo.
     */
    public function deleteEnrollment(EventEnroll $enroll): void
    {
        DB::transaction(function () use ($enroll) {
            $payment = $enroll->payment;
            $detail = $enroll->paymentDetail;

            if ($payment && $payment->isGroup() && $detail) {
                app(\Masso\Services\GroupPayment\GroupPaymentService::class)->removeParticipantDetail($payment, $detail);
                return;
            }

            if ($payment && $payment->isManual()) {
                if ($detail) {
                    if ($detail->consumes_capacity && $detail->status === PaymentDetail::STATUS_CONFIRMED) {
                        $detail->ticket()->increment('stock');
                    }
                    $detail->status = PaymentDetail::STATUS_VOIDED;
                    $detail->save();
                    $detail->delete();
                }

                $enroll->delete();

                $hasConfirmedDetails = $payment->details()
                    ->whereNull('deleted_at')
                    ->where('status', PaymentDetail::STATUS_CONFIRMED)
                    ->exists();

                if (!$hasConfirmedDetails) {
                    $payment->delete();
                }

                return;
            }

            $enroll->delete();
        });
    }

    private function storeOptionalEventInputValues(Event $event, Payment $payment, array $payload, ?Request $request): void
    {
        try {
            $rows = [];
            $now = now();

            foreach ($event->inputs as $input) {
                $key = str_replace(' ', '_', $input->name);
                $value = null;

                if ($input->type === 'file') {
                    if ($request && $request->hasFile($key)) {
                        $value = FileBehavior::upload($key, 'files/events/', $request);
                    }
                } elseif (array_key_exists($key, $payload)) {
                    $value = $payload[$key];
                    if (is_array($value)) {
                        $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                    }
                }

                if ($value === null || $value === '') {
                    continue;
                }

                $rows[] = [
                    'payment_id' => $payment->id,
                    'event_input_id' => $input->id,
                    'value' => $value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (!empty($rows)) {
                DB::table('event_input_values')->insertOrIgnore($rows);
            }
        } catch (\Throwable $e) {
            Log::error('No se pudieron guardar event_input_values para inscripción manual ' . $payment->id . ': ' . $e->getMessage());
        }
    }
}
