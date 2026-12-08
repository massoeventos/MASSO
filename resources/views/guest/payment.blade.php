@extends('layouts.public')

@section('content')

    <div id="page-banner-area" class="page-banner-area little-area" style="background-image:url(/images/shap/subscribe_pattern.png)">
        <div class="page-banner-title">
        <div class="text-center">
        <h2>Pagos grupales</h2>
        </div>
        </div>
    </div>

    <section id="ts-speakers-standard" class="ts-speakers-standard ts-speakers speaker-classic section-bg">
        <div class="container">
            <div class="row">
                <div class="col-lg-9 mx-auto mb-3">
                    <div class="alert alert-dark">
                        En esta sección puedes registrar compras grupales o convenios multi-ticket. Quien completa este formulario figura como <strong>Responsable del Pago</strong>; los asistentes del grupo pueden cargarse desde la plantilla Excel del evento o gestionarse luego con administración. Si buscas una inscripción individual, revisa <a href="/">acá</a> los eventos disponibles.
                    </div>
                </div>
            </div>

            <div class="row">
                @if(Session::has('error_alert'))
                    <div class="col-lg-9 mx-auto"><div class="alert alert-danger flash-alert">{!! Session::get('error_alert') !!}</div></div>
                @endif

                @if ($errors->any())
                    <div class="col-lg-9 mx-auto">
                        <div class="alert alert-danger flash-alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                @php
                    $autofill = (isset($autofill) && is_array($autofill)) ? $autofill : [];
                    $sessionIdentified = !empty($sessionIdentified);
                    $oldEmail = old('email');
                    $sameSessionEmail = $sessionIdentified
                        && !empty($autofill['email'])
                        && (empty($oldEmail) || mb_strtolower(trim($oldEmail)) === mb_strtolower(trim($autofill['email'])));
                    $initialAutofill = $sameSessionEmail ? $autofill : [];

                    $initialEmail = old('email', $initialAutofill['email'] ?? '');
                    $initialName = old('name', $initialAutofill['name'] ?? '');
                    $initialLastname = old('lastname', $initialAutofill['lastname'] ?? '');
                    $initialGender = old('gender', $initialAutofill['gender'] ?? '');
                    $initialNationalityId = old('nationality_country_id', $initialAutofill['nationality_country_id'] ?? null);
                    $initialRut = old('rut', $initialAutofill['rut'] ?? '');
                    $initialPassport = old('passport', $initialAutofill['passport'] ?? '');
                    $initialIsChile = isset($chile) && (string) $initialNationalityId === (string) $chile->id;

                    $initialEventId = old('event_id');
                    $initialBillingMethod = old('billing_method', 'receipt');
                    $initialPoMode = old('po_input_mode', 'none');
                @endphp

                <div class="newsletter-form col-lg-9 mx-auto">
                    <form method="POST" action="{{ route('public.payment2') }}" class="media align-items-end row" id="group-payment-form" enctype="multipart/form-data">
                        @csrf

                        <input type="hidden" name="payment" id="payment-method-input" value="">

                        <div class="col-md-12 mt-2 mb-2">
                            <h4>Datos del Responsable del Pago</h4>
                            <small class="text-muted">Corresponde a la persona o encargado que gestiona el pago y recibe los comprobantes.</small>
                        </div>

                        <div class="col-md-12 form-group">
                            <label>Email *</label>
                            <div class="input-group">
                                <input
                                    type="email"
                                    name="email"
                                    id="buyer-email-input"
                                    value="{{ $initialEmail }}"
                                    class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }} {{ ($sameSessionEmail && !empty($initialAutofill['email'])) ? 'locked-field' : '' }}"
                                    placeholder="Indica tu correo electrónico."
                                    autocomplete="off"
                                    {{ ($sameSessionEmail && !empty($initialAutofill['email'])) ? 'readonly' : '' }}
                                    required
                                >
                            </div>
                            <small id="identity-status-msg" class="d-block mt-1 text-success {{ $sameSessionEmail ? '' : 'd-none' }}">
                                {{ $sameSessionEmail ? 'Sesión activa: tus datos guardados se completaron automáticamente.' : '' }}
                            </small>
                            <small id="locked-profile-banner" class="d-block mt-1 {{ ($sameSessionEmail && (!empty($initialAutofill['name']) || !empty($initialAutofill['rut']))) ? '' : 'd-none' }}">
                                Tus datos personales provienen de tu perfil. Si necesitas modificarlos, puedes hacerlo en
                                <a href="{{ route('customer.profile') }}" target="_blank" class="group-consent-link">Mi Perfil</a>.
                            </small>
                            <a href="#" id="use-another-email-link" class="small group-consent-link d-inline-block mt-1 {{ $sameSessionEmail ? '' : 'd-none' }}">
                                Usar otro correo
                            </a>
                        </div>

                        <div class="col-md-6 form-group">
                            <label>Nombres *</label>
                            <input
                                type="text"
                                name="name"
                                id="buyer-name-input"
                                value="{{ $initialName }}"
                                class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }} {{ ($sameSessionEmail && !empty($initialAutofill['name'])) ? 'locked-field' : '' }}"
                                placeholder="Indica tus nombres acá."
                                autocomplete="off"
                                {{ ($sameSessionEmail && !empty($initialAutofill['name'])) ? 'readonly' : '' }}
                                required
                            >
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Apellidos *</label>
                            <input
                                type="text"
                                name="lastname"
                                id="buyer-lastname-input"
                                value="{{ $initialLastname }}"
                                class="form-control {{ $errors->has('lastname') ? 'is-invalid' : '' }} {{ ($sameSessionEmail && !empty($initialAutofill['lastname'])) ? 'locked-field' : '' }}"
                                placeholder="Indica tus apellidos acá."
                                autocomplete="off"
                                {{ ($sameSessionEmail && !empty($initialAutofill['lastname'])) ? 'readonly' : '' }}
                                required
                            >
                        </div>

                        <div class="col-md-12 form-group">
                            <label>Género *</label>
                            @php $genderLocked = $sameSessionEmail && !empty($initialAutofill['gender']); @endphp
                            <select
                                name="gender"
                                id="buyer-gender-select"
                                class="form-control {{ $errors->has('gender') ? 'is-invalid' : '' }} {{ $genderLocked ? 'locked-field' : '' }}"
                                {{ $genderLocked ? 'disabled' : '' }}
                                required
                            >
                                <option value="">Seleccione una opción</option>
                                <option value="female" {{ $initialGender === 'female' ? 'selected' : '' }}>Femenino</option>
                                <option value="male" {{ $initialGender === 'male' ? 'selected' : '' }}>Masculino</option>
                                <option value="non_binary" {{ $initialGender === 'non_binary' ? 'selected' : '' }}>No binario</option>
                                <option value="other" {{ $initialGender === 'other' ? 'selected' : '' }}>Otro / Prefiere no responder</option>
                            </select>
                            <input type="hidden" name="gender" id="buyer-gender-hidden" value="{{ $initialGender }}" {{ $genderLocked ? '' : 'disabled' }}>
                        </div>

                        <div class="col-md-6 form-group">
                            <label>Nacionalidad *</label>
                            @php $natLocked = $sameSessionEmail && !empty($initialAutofill['nationality_country_id']); @endphp
                            <select
                                name="nationality_country_id"
                                id="nationality-select"
                                class="form-control {{ $errors->has('nationality_country_id') ? 'is-invalid' : '' }} {{ $natLocked ? 'locked-field' : '' }}"
                                autocomplete="off"
                                {{ $natLocked ? 'disabled' : '' }}
                                required
                            >
                                <option value="">Seleccione un país</option>
                                @foreach($countries as $id => $country)
                                    <option value="{{ $id }}" {{ (string) $initialNationalityId === (string) $id ? 'selected' : '' }}>{{ $country }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="nationality_country_id" id="buyer-nationality-hidden" value="{{ $initialNationalityId }}" {{ $natLocked ? '' : 'disabled' }}>
                        </div>

                        <div class="col-md-6 form-group {{ $initialIsChile ? '' : 'd-none' }}" id="rut-group">
                            <label>RUT *</label>
                            @php $rutLocked = $sameSessionEmail && !empty($initialAutofill['rut']); @endphp
                            <input
                                type="text"
                                name="rut"
                                id="rut-input"
                                value="{{ $initialRut }}"
                                class="form-control {{ $errors->has('rut') ? 'is-invalid' : '' }} {{ $rutLocked ? 'locked-field' : '' }}"
                                placeholder="Ej: 12345678-9"
                                maxlength="11"
                                autocomplete="off"
                                {{ $rutLocked ? 'readonly' : '' }}
                                {{ $initialIsChile ? 'required' : 'disabled' }}
                            >
                        </div>
                        <div class="col-md-6 form-group {{ $initialIsChile ? 'd-none' : '' }}" id="passport-group">
                            <label>DNI / Pasaporte *</label>
                            @php $passportLocked = $sameSessionEmail && !empty($initialAutofill['passport']); @endphp
                            <input
                                type="text"
                                name="passport"
                                id="passport-input"
                                value="{{ $initialPassport }}"
                                class="form-control {{ $errors->has('passport') ? 'is-invalid' : '' }} {{ $passportLocked ? 'locked-field' : '' }}"
                                placeholder="Indica tu DNI o pasaporte."
                                maxlength="50"
                                autocomplete="off"
                                {{ $passportLocked ? 'readonly' : '' }}
                                {{ $initialIsChile ? 'disabled' : 'required' }}
                            >
                        </div>

                        <div class="col-md-12 mt-3 mb-2">
                            <hr>
                            <h4>Evento, Monto y Facturación</h4>
                        </div>

                        <div class="col-md-12 form-group">
                            <label>Evento *</label>
                            <select name="event_id" id="event-select" class="form-control {{ $errors->has('event_id') ? 'is-invalid' : '' }}" autocomplete="off" required>
                                <option value="">Selecciona un evento</option>
                                @foreach($events as $event)
                                    <option
                                        value="{{ $event->id }}"
                                        data-allow-transfer="{{ $event->allow_bank_transfer ? '1' : '0' }}"
                                        data-allow-sponsor-sharing="{{ $event->allow_sponsor_data_sharing ? '1' : '0' }}"
                                        data-has-terms="{{ trim(strip_tags((string) $event->terms_and_conditions)) !== '' ? '1' : '0' }}"
                                        {{ (string) $initialEventId === (string) $event->id ? 'selected' : '' }}
                                    >{{ $event->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 form-group">
                            <label>Monto a Pagar *</label>
                            <input type="text" name="amount" value="{{ old('amount') }}" class="form-control currency {{ $errors->has('amount') ? 'is-invalid' : '' }}" placeholder="$0" autocomplete="off" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Observación (Opcional)</label>
                            <input type="text" name="user_observation" value="{{ old('user_observation') }}" class="form-control" placeholder="Agrega alguna nota de referencia" autocomplete="off">
                        </div>

                        <div class="col-md-12 form-group">
                            <label class="d-block">Método de facturación *</label>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="billing_method" id="billing_receipt" value="receipt" {{ $initialBillingMethod !== 'invoice' ? 'checked' : '' }} required>
                                <label class="form-check-label" for="billing_receipt">Boleta</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="billing_method" id="billing_invoice" value="invoice" {{ $initialBillingMethod === 'invoice' ? 'checked' : '' }} required>
                                <label class="form-check-label" for="billing_invoice">Factura</label>
                            </div>
                        </div>

                        <div id="invoice-fields-wrapper" class="col-md-12 {{ $initialBillingMethod === 'invoice' ? '' : 'd-none' }}">
                            <div class="row p-3 mb-3" style="background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 6px;">
                                <div class="col-md-6 form-group">
                                    <label>Razón Social *</label>
                                    <input type="text" name="invoice_data[business_name]" value="{{ old('invoice_data.business_name') }}" class="form-control invoice-required-field" maxlength="100">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>RUT Empresa *</label>
                                    <input type="text" name="invoice_data[rut]" id="invoice-rut-input" value="{{ old('invoice_data.rut') }}" class="form-control invoice-required-field" placeholder="Ej: 76123456-7" maxlength="11">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>Giro *</label>
                                    <input type="text" name="invoice_data[business_activity]" value="{{ old('invoice_data.business_activity') }}" class="form-control invoice-required-field" maxlength="100">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>Dirección *</label>
                                    <input type="text" name="invoice_data[address]" value="{{ old('invoice_data.address') }}" class="form-control invoice-required-field" maxlength="200">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>Ciudad de facturación *</label>
                                    <input type="text" name="invoice_data[city]" value="{{ old('invoice_data.city') }}" class="form-control invoice-required-field" maxlength="100">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>Teléfono *</label>
                                    <input type="text" name="invoice_data[phone]" value="{{ old('invoice_data.phone') }}" class="form-control invoice-required-field" maxlength="20">
                                </div>
                                <div class="col-md-12 form-group mb-0">
                                    <label>Observación de facturación (Opcional)</label>
                                    <textarea name="invoice_data[note]" class="form-control invoice-optional-field" rows="2" maxlength="400">{{ old('invoice_data.note') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12 form-group">
                            <label class="d-block">Orden de compra / documento asociado (Opcional)</label>
                            <div class="btn-group btn-group-toggle mb-2" data-toggle="buttons">
                                <label class="btn btn-outline-primary {{ $initialPoMode === 'none' ? 'active' : '' }}" id="po-option-none">
                                    <input type="radio" name="po_input_mode" value="none" autocomplete="off" {{ $initialPoMode === 'none' ? 'checked' : '' }}> No aplica
                                </label>
                                <label class="btn btn-outline-primary {{ $initialPoMode === 'number' ? 'active' : '' }}" id="po-option-number">
                                    <input type="radio" name="po_input_mode" value="number" autocomplete="off" {{ $initialPoMode === 'number' ? 'checked' : '' }}> Número
                                </label>
                                <label class="btn btn-outline-primary {{ $initialPoMode === 'file' ? 'active' : '' }}" id="po-option-file">
                                    <input type="radio" name="po_input_mode" value="file" autocomplete="off" {{ $initialPoMode === 'file' ? 'checked' : '' }}> Documento
                                </label>
                            </div>
                            <div id="po-number-wrapper" class="mt-1 {{ $initialPoMode === 'number' ? '' : 'd-none' }}">
                                <input type="text" name="purchase_order_number" value="{{ old('purchase_order_number') }}" class="form-control" placeholder="Ingresa el número de la orden de compra">
                            </div>
                            <div id="po-file-wrapper" class="mt-2 {{ $initialPoMode === 'file' ? '' : 'd-none' }}">
                                <input type="file" name="purchase_order_file" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png">
                                <small class="form-text text-muted">PDF o imagen de la orden.</small>
                            </div>
                        </div>

                        <div class="col-md-12 form-group">
                            <div class="p-3 rounded" style="background: #f8f9fa; border: 1px solid #dee2e6;">
                                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                                    <label class="mb-0"><strong>Nómina de Participantes (Excel opcional)</strong></label>
                                    <a
                                        href="#"
                                        id="download-template-btn"
                                        class="btn btn-sm btn-outline-secondary"
                                        title="Selecciona primero un evento arriba"
                                    >
                                        <i class="fa fa-file-excel-o mr-1"></i> Descargar plantilla Excel del evento
                                    </a>
                                </div>
                                <input type="file" name="participants_excel" class="form-control-file" accept=".xlsx,.xls,.csv">
                                <small class="form-text text-muted mt-1">
                                    Selecciona primero el evento para descargar su plantilla dinámica con los tipos de tickets y campos requeridos. También puedes registrar primero el pago y enviar o coordinar la nómina de asistentes después con administración.
                                </small>
                            </div>
                        </div>

                        <div class="col-md-12 form-group">
                            <div class="group-consent-box {{ $errors->has('accept_terms_privacy') ? 'has-error' : '' }}">
                                <label class="group-consent-item" for="group_check_terminos_privacidad">
                                    <input
                                        type="checkbox"
                                        id="group_check_terminos_privacidad"
                                        name="accept_terms_privacy"
                                        value="1"
                                        class="group-consent-checkbox"
                                        {{ old('accept_terms_privacy') ? 'checked' : '' }}
                                        required
                                    >
                                    <span class="group-consent-text">
                                        He leído y acepto los
                                        <a href="#" id="group-terms-link" class="group-consent-link d-none" data-toggle="modal" data-target="#groupEventTermsModal">Términos y Condiciones</a><span id="group-terms-plain">Términos y Condiciones</span>
                                        y la
                                        <a href="{{ route('public.privacy') }}" target="_blank" rel="noopener noreferrer" class="group-consent-link">Política de Privacidad</a>
                                        de Masso Eventos (necesario para gestionar tu inscripción, acreditar tu acceso y emitir tus certificados).
                                        <span class="text-danger font-weight-bold small">(Obligatorio)</span>
                                        @if($errors->has('accept_terms_privacy'))
                                            <small class="text-danger d-block mt-1">{{ $errors->first('accept_terms_privacy') }}</small>
                                        @endif
                                    </span>
                                </label>

                                <label class="group-consent-item" for="group_check_marketing_masso">
                                    <input
                                        type="checkbox"
                                        id="group_check_marketing_masso"
                                        name="accept_marketing_masso"
                                        value="1"
                                        class="group-consent-checkbox"
                                        {{ old('accept_marketing_masso') ? 'checked' : '' }}
                                    >
                                    <span class="group-consent-text">
                                        Deseo recibir información, programas y fechas de futuros congresos, cursos y seminarios organizados por Masso Eventos.
                                        <span class="text-muted small">(Opcional)</span>
                                    </span>
                                </label>

                                <label class="group-consent-item d-none" id="group-sponsor-consent-wrapper" for="group_check_marketing_auspiciadores">
                                    <input
                                        type="checkbox"
                                        id="group_check_marketing_auspiciadores"
                                        name="accept_sponsor_sharing"
                                        value="1"
                                        class="group-consent-checkbox"
                                        {{ old('accept_sponsor_sharing') ? 'checked' : '' }}
                                    >
                                    <span class="group-consent-text">
                                        Autorizo compartir mis datos de contacto (nombre, correo e institución) con los laboratorios y auspiciadores oficiales de este congreso para recibir información científica o comercial.
                                        <span class="text-muted small">(Opcional)</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div class="col-md-12 text-center mt-3">
                            <div class="row text-center">
                                <div class="col btn-not-free">
                                    <button value="transfer" type="button" name="payment" class="btn submit-form payment-trigger">
                                        {{ ($lang == 'esp') ? "Pagar con Transferencia (CLP o USD)"  : "Pay Bank Transfer (CLP or USD)" }}
                                    </button>
                                    <small style="display: block">{{ $lang == 'esp' ? 'Los detalles para la tranferencia serán enviados a su correo.' : 'Details for the transfer will be sent to your mail.' }}</small>
                                </div>
                                <div class="col btn-not-free">
                                    <button value="webpay" type="button" name="payment" class="btn submit-form payment-trigger">
                                        {{ $lang == 'esp' ? 'Pagar con Tarjetas' : 'Pay OnLine' }}
                                    </button>
                                    <small style="display: block">{{ $lang == 'esp' ? 'Será dirigido a la página de pago.' : 'It will be directed to the payment page.' }}</small>
                                    <img style="width: 200px" src="/images/visamaster.png">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="speaker-shap">
            <img class="shap1" src="images/shap/home_speaker_memphis1.png" alt="">
            <img class="shap2" src="images/shap/home_speaker_memphis1.png" alt="">
        </div>

    </section>

    @include('guest.common.payment_confirmation_modal')

    <div class="modal fade" id="groupEventTermsModal" tabindex="-1" role="dialog" aria-labelledby="groupEventTermsTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="groupEventTermsTitle">Políticas de devolución, certificación y pago</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="group-event-terms-body"></div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="groupOtpModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Verifica tu correo</h5>
                </div>
                <div class="modal-body">
                    <p>Encontramos datos guardados para <strong id="otp-email-label"></strong>. Ingresa el código de 6 dígitos que enviamos a tu correo para autocompletar tu ficha.</p>
                    <div class="form-group">
                        <label>Código de verificación</label>
                        <input type="text" id="otp-code-input" class="form-control text-center" maxlength="6" placeholder="000000" autocomplete="one-time-code">
                        <small id="otp-feedback" class="d-block mt-2"></small>
                    </div>
                    <button type="button" id="otp-verify-btn" class="btn btn-primary btn-block" style="background-color: #e7015e; border-color: #e7015e;">Verificar y completar</button>
                    <div class="mt-3 d-flex justify-content-between flex-wrap">
                        <a href="#" id="otp-resend-email" class="small group-consent-link">Reenviar código por correo</a>
                        <a href="#" id="otp-resend-sms" class="small group-consent-link d-none">Enviar código por SMS</a>
                        <a href="#" id="otp-use-other-email" class="small text-muted">Usar otro correo</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .locked-field {
            background-color: #f3f4f6 !important;
            color: #495057;
            cursor: not-allowed;
        }
        .group-consent-box {
            padding: 16px 18px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
        }
        .group-consent-box.has-error {
            border-color: #dc3545;
            background: #fff8f8;
        }
        .group-consent-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 12px;
            cursor: pointer;
            font-weight: normal;
        }
        .group-consent-item:last-child {
            margin-bottom: 0;
        }
        .group-consent-checkbox {
            margin-top: 3px;
            width: 17px;
            height: 17px;
            min-width: 17px;
            accent-color: #e7015e;
            cursor: pointer;
        }
        .group-consent-text {
            font-size: 13.5px;
            line-height: 1.45;
            color: #343a40;
        }
        .group-consent-link {
            color: #e7015e;
            font-weight: 600;
            text-decoration: underline;
        }
        .group-consent-link:hover {
            color: #c50150;
        }
        .btn-group-toggle .btn {
            color: inherit;
            background: inherit;
            height: 30px;
            line-height: 30px;
            box-shadow: none !important;
            text-transform: none;
        }
        .btn-group-toggle .btn-outline-primary {
            border-color: #3b1d82;
        }
        .btn-outline-primary:not([disabled]):not(.disabled).active,
        .btn-outline-primary:not([disabled]):not(.disabled):active,
        .show>.btn-outline-primary.dropdown-toggle {
            color: #fff;
            background-color: #3b1d82;
            border-color: #3b1d82;
        }
        #group-payment-form .form-check-inline {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-right: 18px;
            padding-left: 0;
        }
        #group-payment-form .form-check-inline .form-check-input {
            position: static !important;
            margin: 0 !important;
            width: 16px !important;
            height: 16px !important;
            flex-shrink: 0;
        }
        #group-payment-form .form-check-inline .form-check-label {
            margin-bottom: 0;
            cursor: pointer;
        }
        #download-template-btn {
            height: auto;
            line-height: 1.4;
            padding: 6px 12px;
            text-transform: none;
            letter-spacing: normal;
        }
    </style>

    <script>
        const form = document.getElementById('group-payment-form');
        const csrfInput = form ? form.querySelector('input[name="_token"]') : null;
        const emailInput = document.getElementById('buyer-email-input');
        const nameInput = document.getElementById('buyer-name-input');
        const lastnameInput = document.getElementById('buyer-lastname-input');
        const genderSelect = document.getElementById('buyer-gender-select');
        const genderHidden = document.getElementById('buyer-gender-hidden');
        const nationalitySelect = document.getElementById('nationality-select');
        const nationalityHidden = document.getElementById('buyer-nationality-hidden');
        const rutGroup = document.getElementById('rut-group');
        const rutInput = document.getElementById('rut-input');
        const passportGroup = document.getElementById('passport-group');
        const passportInput = document.getElementById('passport-input');

        const identityStatusMsg = document.getElementById('identity-status-msg');
        const lockedProfileBanner = document.getElementById('locked-profile-banner');
        const useAnotherEmailLink = document.getElementById('use-another-email-link');

        const eventSelect = document.getElementById('event-select');
        const downloadTemplateBtn = document.getElementById('download-template-btn');
        const transferBtn = document.querySelector('button[name="payment"][value="transfer"]');
        const paymentMethodInput = document.getElementById('payment-method-input');
        const amountInput = document.querySelector('input[name="amount"]');
        const CHILE_ID = '{{ $chile->id }}';
        const templateUrlBase = '/pagos/plantilla';
        const identifyUrl = '{{ route('public.payment.identifyCustomer', [], false) }}';
        const verifyUrl = '{{ route('public.payment.verifyCustomerCode', [], false) }}';
        const resendUrl = '{{ route('public.payment.resendCustomerCode', [], false) }}';
        const eventTermsMap = @json($events->mapWithKeys(fn ($ev) => [$ev->id => html_entity_decode((string) $ev->terms_and_conditions)]));

        let lastCheckedEmail = @json($sameSessionEmail ? mb_strtolower(trim($initialEmail)) : '');

        function getCsrfToken() {
            return csrfInput ? csrfInput.value : '';
        }

        function setCsrfToken(token) {
            if (token && csrfInput) {
                csrfInput.value = token;
            }
        }

        function removeInvalidRutCharacters(input) {
            input.value = input.value.replace(/[^0-9Kk-]/g, '').slice(0, 11);
        }

        function validarRUT(rut) {
            rut = String(rut || '').replace(/\s|-/g, '');
            if (!/^\d{7,9}[0-9Kk]$/.test(rut)) {
                return false;
            }
            const cuerpo = rut.slice(0, -1);
            const dv = rut.slice(-1).toUpperCase();
            let suma = 0;
            let multiplo = 2;
            for (let i = cuerpo.length - 1; i >= 0; i--) {
                suma += parseInt(cuerpo.charAt(i), 10) * multiplo;
                multiplo = multiplo === 7 ? 2 : multiplo + 1;
            }
            let dvEsperado = 11 - (suma % 11);
            dvEsperado = dvEsperado === 11 ? '0' : dvEsperado === 10 ? 'K' : dvEsperado.toString();
            return dv === dvEsperado;
        }

        function validateRutField(inputEl) {
            if (!inputEl || inputEl.disabled) return;
            const isValid = inputEl.value ? validarRUT(inputEl.value) : true;
            if (isValid) {
                inputEl.classList.remove('is-invalid');
                inputEl.setCustomValidity('');
            } else {
                inputEl.classList.add('is-invalid');
                inputEl.setCustomValidity('El RUT es inválido');
            }
        }

        function toggleRutPassportFields(nationalityCountryId, clearInactive) {
            const isChile = String(nationalityCountryId) === String(CHILE_ID);

            if (rutGroup && passportGroup) {
                rutGroup.classList.toggle('d-none', !isChile);
                passportGroup.classList.toggle('d-none', isChile);
            }

            if (rutInput) {
                rutInput.disabled = !isChile;
                rutInput.required = isChile;
                if (!isChile) {
                    rutInput.classList.remove('is-invalid');
                    rutInput.setCustomValidity('');
                    if (clearInactive && !rutInput.readOnly) rutInput.value = '';
                } else {
                    validateRutField(rutInput);
                }
            }

            if (passportInput) {
                passportInput.disabled = isChile;
                passportInput.required = !isChile;
                if (isChile) {
                    passportInput.classList.remove('is-invalid');
                    passportInput.setCustomValidity('');
                    if (clearInactive && !passportInput.readOnly) passportInput.value = '';
                }
            }
        }

        if (rutInput) {
            rutInput.addEventListener('input', function () {
                removeInvalidRutCharacters(rutInput);
                validateRutField(rutInput);
            });
        }

        if (passportInput) {
            passportInput.addEventListener('input', function () {
                passportInput.classList.remove('is-invalid');
            });
        }

        if (nationalitySelect) {
            nationalitySelect.addEventListener('change', function () {
                nationalitySelect.classList.remove('is-invalid');
                if (nationalityHidden) nationalityHidden.value = this.value;
                toggleRutPassportFields(this.value, true);
            });
            toggleRutPassportFields(nationalitySelect.value, false);
        }

        if (genderSelect && genderHidden) {
            genderSelect.addEventListener('change', function () {
                genderHidden.value = this.value;
            });
        }

        // Facturación (Boleta / Factura)
        const invoiceWrapper = document.getElementById('invoice-fields-wrapper');
        const invoiceRequiredFields = document.querySelectorAll('.invoice-required-field');
        const invoiceOptionalFields = document.querySelectorAll('.invoice-optional-field');
        const invoiceRutInput = document.getElementById('invoice-rut-input');

        function syncBillingMethod() {
            const selected = document.querySelector('input[name="billing_method"]:checked');
            const isInvoice = selected && selected.value === 'invoice';
            if (invoiceWrapper) {
                invoiceWrapper.classList.toggle('d-none', !isInvoice);
            }
            invoiceRequiredFields.forEach(el => {
                el.disabled = !isInvoice;
                el.required = isInvoice;
            });
            invoiceOptionalFields.forEach(el => {
                el.disabled = !isInvoice;
            });
            if (isInvoice && invoiceRutInput) {
                validateRutField(invoiceRutInput);
            } else if (invoiceRutInput) {
                invoiceRutInput.setCustomValidity('');
            }
        }

        document.querySelectorAll('input[name="billing_method"]').forEach(radio => {
            radio.addEventListener('change', syncBillingMethod);
        });
        if (invoiceRutInput) {
            invoiceRutInput.addEventListener('input', function () {
                removeInvalidRutCharacters(invoiceRutInput);
                validateRutField(invoiceRutInput);
            });
        }
        syncBillingMethod();

        // Identificación OTP del comprador
        function lockInput(el, value) {
            if (!el || !value) return;
            el.value = value;
            el.readOnly = true;
            el.classList.add('locked-field');
        }

        function lockSelect(selectEl, hiddenEl, value) {
            if (!selectEl || !value) return;
            selectEl.value = String(value);
            selectEl.disabled = true;
            selectEl.classList.add('locked-field');
            if (hiddenEl) {
                hiddenEl.value = String(value);
                hiddenEl.disabled = false;
            }
        }

        function unlockBuyerFields(clearValues) {
            [emailInput, nameInput, lastnameInput, rutInput, passportInput].forEach(el => {
                if (!el) return;
                el.readOnly = false;
                el.classList.remove('locked-field');
                if (clearValues) el.value = '';
            });
            if (genderSelect) {
                genderSelect.disabled = false;
                genderSelect.classList.remove('locked-field');
                if (clearValues) genderSelect.value = '';
            }
            if (genderHidden) {
                genderHidden.disabled = true;
                if (clearValues) genderHidden.value = '';
            }
            if (nationalitySelect) {
                nationalitySelect.disabled = false;
                nationalitySelect.classList.remove('locked-field');
                if (clearValues) nationalitySelect.value = '';
            }
            if (nationalityHidden) {
                nationalityHidden.disabled = true;
                if (clearValues) nationalityHidden.value = '';
            }
            if (clearValues) {
                toggleRutPassportFields('', true);
            }
            if (identityStatusMsg) identityStatusMsg.classList.add('d-none');
            if (lockedProfileBanner) lockedProfileBanner.classList.add('d-none');
            if (useAnotherEmailLink) useAnotherEmailLink.classList.add('d-none');
            lastCheckedEmail = '';
        }

        function applyCustomerAutofill(email, autofill) {
            lockInput(emailInput, email);
            lockInput(nameInput, autofill.name);
            lockInput(lastnameInput, autofill.lastname);
            lockSelect(genderSelect, genderHidden, autofill.gender);
            lockSelect(nationalitySelect, nationalityHidden, autofill.nationality_country_id);
            toggleRutPassportFields(nationalitySelect ? nationalitySelect.value : '', false);

            if (autofill.rut) {
                lockInput(rutInput, autofill.rut);
            } else if (autofill.passport) {
                lockInput(passportInput, autofill.passport);
            }

            if (identityStatusMsg) {
                identityStatusMsg.textContent = 'Identidad verificada: completamos tus datos guardados.';
                identityStatusMsg.classList.remove('d-none');
            }
            if (lockedProfileBanner && (autofill.name || autofill.lastname || autofill.rut || autofill.passport)) {
                lockedProfileBanner.classList.remove('d-none');
            }
            if (useAnotherEmailLink) {
                useAnotherEmailLink.classList.remove('d-none');
            }
        }

        const otpEmailLabel = document.getElementById('otp-email-label');
        const otpCodeInput = document.getElementById('otp-code-input');
        const otpFeedback = document.getElementById('otp-feedback');
        const otpVerifyBtn = document.getElementById('otp-verify-btn');
        const otpResendEmail = document.getElementById('otp-resend-email');
        const otpResendSms = document.getElementById('otp-resend-sms');
        const otpUseOtherEmail = document.getElementById('otp-use-other-email');
        let pendingOtpEmail = '';

        async function postJson(url, payload) {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(payload),
            });
            const body = await res.json().catch(() => ({}));
            return { status: res.status, body };
        }

        if (emailInput) {
            emailInput.addEventListener('blur', async function () {
                if (emailInput.readOnly) return;
                const email = emailInput.value.trim().toLowerCase();
                if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || email === lastCheckedEmail) {
                    return;
                }
                lastCheckedEmail = email;
                try {
                    const { body } = await postJson(identifyUrl, { email });
                    if (body && body.status === 'existing') {
                        pendingOtpEmail = email;
                        if (otpEmailLabel) otpEmailLabel.textContent = email;
                        if (otpCodeInput) otpCodeInput.value = '';
                        if (otpFeedback) {
                            otpFeedback.textContent = '';
                            otpFeedback.className = 'd-block mt-2';
                        }
                        if (otpResendSms) {
                            otpResendSms.classList.toggle('d-none', !body.can_sms);
                        }
                        if (window.jQuery && window.jQuery('#groupOtpModal').modal) {
                            window.jQuery('#groupOtpModal').modal('show');
                        }
                    }
                } catch (err) {
                    // Silencioso: no bloquea si falla red
                }
            });
        }

        if (otpVerifyBtn) {
            otpVerifyBtn.addEventListener('click', async function () {
                const code = otpCodeInput ? otpCodeInput.value.trim() : '';
                if (!code) {
                    otpFeedback.textContent = 'Ingresa el código de 6 dígitos.';
                    otpFeedback.className = 'd-block mt-2 text-danger';
                    return;
                }
                otpVerifyBtn.disabled = true;
                try {
                    const { body } = await postJson(verifyUrl, { email: pendingOtpEmail, code });
                    if (body && body.verified) {
                        if (body.csrf_token) setCsrfToken(body.csrf_token);
                        applyCustomerAutofill(pendingOtpEmail, body.autofill || {});
                        if (window.jQuery && window.jQuery('#groupOtpModal').modal) {
                            window.jQuery('#groupOtpModal').modal('hide');
                        }
                    } else {
                        otpFeedback.textContent = (body && body.message) || 'Código inválido o vencido.';
                        otpFeedback.className = 'd-block mt-2 text-danger';
                    }
                } catch (err) {
                    otpFeedback.textContent = 'Error verificando código, intenta nuevamente.';
                    otpFeedback.className = 'd-block mt-2 text-danger';
                } finally {
                    otpVerifyBtn.disabled = false;
                }
            });
        }

        async function handleResendOtp(channel) {
            try {
                const { body } = await postJson(resendUrl, { email: pendingOtpEmail, channel });
                otpFeedback.textContent = (body && body.message) || '';
                otpFeedback.className = 'd-block mt-2 ' + (body && body.sent ? 'text-success' : 'text-danger');
            } catch (err) {
                otpFeedback.textContent = 'No pudimos reenviar el código.';
                otpFeedback.className = 'd-block mt-2 text-danger';
            }
        }

        if (otpResendEmail) {
            otpResendEmail.addEventListener('click', function (e) {
                e.preventDefault();
                handleResendOtp('email');
            });
        }
        if (otpResendSms) {
            otpResendSms.addEventListener('click', function (e) {
                e.preventDefault();
                handleResendOtp('sms');
            });
        }
        if (otpUseOtherEmail) {
            otpUseOtherEmail.addEventListener('click', function (e) {
                e.preventDefault();
                if (window.jQuery && window.jQuery('#groupOtpModal').modal) {
                    window.jQuery('#groupOtpModal').modal('hide');
                }
                unlockBuyerFields(true);
                if (emailInput) emailInput.focus();
            });
        }
        if (useAnotherEmailLink) {
            useAnotherEmailLink.addEventListener('click', function (e) {
                e.preventDefault();
                unlockBuyerFields(true);
                if (emailInput) emailInput.focus();
            });
        }

        // Evento, plantilla y consentimientos
        const sponsorConsentWrapper = document.getElementById('group-sponsor-consent-wrapper');
        const sponsorConsentInput = document.getElementById('group_check_marketing_auspiciadores');
        const groupTermsLink = document.getElementById('group-terms-link');
        const groupTermsPlain = document.getElementById('group-terms-plain');
        const groupTermsBody = document.getElementById('group-event-terms-body');

        function syncEventConsentOptions(option) {
            const eventId = option ? option.value : '';
            const allowSponsor = option && option.getAttribute('data-allow-sponsor-sharing') === '1';
            const hasTerms = option && option.getAttribute('data-has-terms') === '1';

            if (sponsorConsentWrapper) {
                sponsorConsentWrapper.classList.toggle('d-none', !allowSponsor);
                if (!allowSponsor && sponsorConsentInput) {
                    sponsorConsentInput.checked = false;
                }
            }

            if (groupTermsLink && groupTermsPlain) {
                groupTermsLink.classList.toggle('d-none', !hasTerms);
                groupTermsPlain.classList.toggle('d-none', hasTerms);
                if (groupTermsBody) {
                    groupTermsBody.innerHTML = hasTerms && eventTermsMap[eventId] ? eventTermsMap[eventId] : '';
                }
            }
        }

        function toggleTransferButton(option) {
            if (!transferBtn) return;
            const allow = option && option.value ? option.getAttribute('data-allow-transfer') : '1';
            const enabled = allow === '1';
            transferBtn.disabled = !enabled;
            transferBtn.closest('.col').classList.toggle('d-none', !enabled);
        }

        function syncTemplateLink(eventId) {
            if (!downloadTemplateBtn) return;
            if (eventId) {
                downloadTemplateBtn.href = templateUrlBase + '/' + eventId;
                downloadTemplateBtn.classList.remove('btn-outline-secondary');
                downloadTemplateBtn.classList.add('btn-primary');
                downloadTemplateBtn.setAttribute('title', 'Descargar plantilla Excel del evento seleccionado');
                if (eventSelect) eventSelect.classList.remove('is-invalid');
            } else {
                downloadTemplateBtn.href = '#';
                downloadTemplateBtn.classList.remove('btn-primary');
                downloadTemplateBtn.classList.add('btn-outline-secondary');
                downloadTemplateBtn.setAttribute('title', 'Selecciona primero un evento arriba');
            }
        }

        if (downloadTemplateBtn) {
            downloadTemplateBtn.addEventListener('click', function (e) {
                if (!eventSelect || !eventSelect.value) {
                    e.preventDefault();
                    if (eventSelect) {
                        eventSelect.classList.add('is-invalid');
                        eventSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        eventSelect.focus();
                    }
                }
            });
        }

        if (eventSelect) {
            eventSelect.addEventListener('change', function () {
                const selectedOption = this.options[this.selectedIndex];
                toggleTransferButton(selectedOption);
                syncEventConsentOptions(selectedOption);
                syncTemplateLink(this.value);
            });
            const initialOption = eventSelect.options[eventSelect.selectedIndex];
            toggleTransferButton(initialOption);
            syncEventConsentOptions(initialOption);
            syncTemplateLink(eventSelect.value);
        }

        // Manejo de orden de compra opcional (none | number | file)
        const poOptionNone = document.getElementById('po-option-none');
        const poOptionNumber = document.getElementById('po-option-number');
        const poOptionFile = document.getElementById('po-option-file');
        const poNumberWrapper = document.getElementById('po-number-wrapper');
        const poFileWrapper = document.getElementById('po-file-wrapper');
        const poNumberInput = document.querySelector('input[name="purchase_order_number"]');
        const poFileInput = document.querySelector('input[name="purchase_order_file"]');

        function setPurchaseOrderMode(mode) {
            const useNumber = mode === 'number';
            const useFile = mode === 'file';

            if (poNumberWrapper) poNumberWrapper.classList.toggle('d-none', !useNumber);
            if (poFileWrapper) poFileWrapper.classList.toggle('d-none', !useFile);

            if (poNumberInput) {
                poNumberInput.required = useNumber;
                if (!useNumber) poNumberInput.value = '';
            }
            if (poFileInput) {
                poFileInput.required = useFile;
                if (!useFile) poFileInput.value = '';
            }
        }

        if (poOptionNone && poOptionNumber && poOptionFile) {
            poOptionNone.addEventListener('click', () => setPurchaseOrderMode('none'));
            poOptionNumber.addEventListener('click', () => setPurchaseOrderMode('number'));
            poOptionFile.addEventListener('click', () => setPurchaseOrderMode('file'));
            const selectedMode = document.querySelector('input[name="po_input_mode"]:checked');
            setPurchaseOrderMode(selectedMode ? selectedMode.value : 'none');
        }

        document.addEventListener('DOMContentLoaded', function () {
            window.bindPaymentConfirmationModal({
                form: form,
                triggerSelector: '.payment-trigger',
                onTriggerClick: function (button) {
                    if (paymentMethodInput) {
                        paymentMethodInput.value = button.value;
                    }
                },
                getCourseName: function () {
                    const selectedOption = eventSelect ? eventSelect.options[eventSelect.selectedIndex] : null;
                    return selectedOption && selectedOption.value ? selectedOption.textContent.trim() : 'Sin evento seleccionado';
                },
                getAmountText: function () {
                    return amountInput ? amountInput.value.trim() : '$0';
                }
            });
        });
    </script>
@endsection
