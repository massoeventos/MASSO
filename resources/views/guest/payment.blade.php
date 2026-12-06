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
                    <div class="alert alert-dark">En esta sección podrá enviar pagos grupales personalizados, en caso de gestionar una inscripción a un evento, favor revisar <a href="/" class="">acá</a> los eventos que se encuentran disponibles.</small></div>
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
                <div class="newsletter-form col-lg-9 mx-auto">
                    <form method="POST" action="{{ route('public.payment2') }}" class="media align-items-end row" id="group-payment-form" enctype="multipart/form-data">
                        @csrf

                        @php
                            $autofill = (isset($autofill) && is_array($autofill)) ? $autofill : [];
                            $initialPoMode = old('po_input_mode', 'number');
                            $initialNationalityId = old('nationality_country_id', $autofill['nationality_country_id'] ?? null);
                            $initialIsChile = isset($chile) && (string) $initialNationalityId === (string) $chile->id;
                        @endphp

                        <input type="hidden" name="payment" id="payment-method-input" value="">
                        <div class="col-md-12">
                            <h4>Datos del Participante</h4>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Nombres</label>
                            <input type="text" name="name" value="{{ old('name', $autofill['name'] ?? null) }}" class="form-control" placeholder="Indica tus nombres acá." autocomplete="off" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Apellidos</label>
                            <input type="text" name="lastname" value="{{ old('lastname', $autofill['lastname'] ?? null) }}" class="form-control" placeholder="Indica tus apellidos acá." autocomplete="off" required>
                        </div>
                        <div class="col-md-12 form-group">
                            <label>Email</label>
                            <input type="email" name="email" value="{{ old('email', $autofill['email'] ?? null) }}" class="form-control" placeholder="Indica acá tu correo electrónico." autocomplete="off" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Nacionalidad</label>
                            <select name="nationality_country_id" id="nationality-select" class="form-control {{ $errors->has('nationality_country_id') ? 'is-invalid' : '' }}" autocomplete="off" required>
                                <option value="">Seleccione un país</option>
                                @foreach($countries as $id => $country)
                                    <option value="{{ $id }}" {{ (string) $initialNationalityId === (string) $id ? 'selected' : '' }}>{{ $country }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group {{ $initialIsChile ? '' : 'd-none' }}" id="rut-group">
                            <label>RUT</label>
                            <input type="text" name="rut" id="rut-input" value="{{ old('rut', $autofill['rut'] ?? null) }}" class="form-control {{ $errors->has('rut') ? 'is-invalid' : '' }}" placeholder="Ej: 12345678-9" maxlength="11" autocomplete="off" {{ $initialIsChile ? 'required' : 'disabled' }}>
                        </div>
                        <div class="col-md-6 form-group {{ $initialIsChile ? 'd-none' : '' }}" id="passport-group">
                            <label>DNI / Pasaporte</label>
                            <input type="text" name="passport" id="passport-input" value="{{ old('passport', $autofill['passport'] ?? null) }}" class="form-control {{ $errors->has('passport') ? 'is-invalid' : '' }}" placeholder="Indica tu DNI o pasaporte." maxlength="50" autocomplete="off" {{ $initialIsChile ? 'disabled' : 'required' }}>
                        </div>
                        <div class="col-md-12 form-group">
                            <label>Evento</label>
                            <select id="event-select" class="form-control" autocomplete="off" required>
                                <option value="">Selecciona un evento</option>
                                @foreach($events as $event)
                                    <option
                                        value="{{ $event->id }}"
                                        data-allow-transfer="{{ $event->allow_bank_transfer ? '1' : '0' }}"
                                        data-allow-sponsor-sharing="{{ $event->allow_sponsor_data_sharing ? '1' : '0' }}"
                                        data-has-terms="{{ trim(strip_tags((string) $event->terms_and_conditions)) !== '' ? '1' : '0' }}"
                                    >{{ $event->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-12 form-group">
                            <label>Tipo de Ticket</label>
                            <select name="ticket_id" id="ticket-select" class="form-control" autocomplete="off" required disabled>
                                <option value="">Selecciona un ticket</option>
                            </select>
                        </div>
                        <div class="col-md-12 form-group">
                            <label>Monto a Pagar</label>
                            <input type="text" name="amount" value="{{ old('amount') }}" class="form-control currency" placeholder="$0" autocomplete="off" required>
                        </div>
                        <div class="col-md-12 form-group">
                            <label>Observación (Opcional)</label>
                            <input type="text" name="user_observation" value="{{ old('user_observation') }}" class="form-control" placeholder="Agrega alguna nota de referencia" autocomplete="off">
                        </div>
                        <div class="col-md-12 form-group">
                            <label class="d-block">Orden de compra / documento asociado</label>
                            <div class="btn-group btn-group-toggle mb-2" data-toggle="buttons">
                                <label class="btn btn-outline-primary {{ $initialPoMode === 'number' ? 'active' : '' }}" id="po-option-number">
                                    <input type="radio" name="po_input_mode" value="number" autocomplete="off" {{ $initialPoMode === 'number' ? 'checked' : '' }}> Número
                                </label>
                                <label class="btn btn-outline-primary {{ $initialPoMode === 'file' ? 'active' : '' }}" id="po-option-file">
                                    <input type="radio" name="po_input_mode" value="file" autocomplete="off" {{ $initialPoMode === 'file' ? 'checked' : '' }}> Documento
                                </label>
                            </div>
                            <div id="po-number-wrapper" class="mt-1">
                                <input type="text" name="purchase_order_number" value="{{ old('purchase_order_number') }}" class="form-control" placeholder="Ingresa el número de la orden de compra">
                            </div>
                            <div id="po-file-wrapper" class="mt-2 d-none">
                                <input type="file" name="purchase_order_file" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png">
                                <small class="form-text text-muted">PDF o imagen de la orden.</small>
                            </div>
                        </div>

                        <div class="col-md-12 form-group">
                            <label>Participantes (Excel opcional)</label>
                            <input type="file" name="participants_excel" class="form-control-file" accept=".xlsx,.xls,.csv">
                            <small class="form-text text-muted">Adjunta un Excel con el listado de participantes según el formato (se validan los campos obligatorios marcados con *).</small>
                            <small class="form-text text-muted mt-1">Puedes descargar la plantilla acá: <a href="{{ asset('website/FORMULARIO%20INSCRIPCION%20GRUPAL.xlsx') }}" download>Plantilla Excel</a></small>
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

    <style>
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
        
        /* Toggle de modo de pago */
        .btn-group-toggle .btn {
            color: inherit;
            background: inherit;
            height: 30px;
            line-height: 30px;
            box-shadow: none !important;
            text-transform: none;
        }

        .btn-group-toggle .btn-outline-primary{
            border-color: #3b1d82;
        }

        .btn-outline-primary:not([disabled]):not(.disabled).active, .btn-outline-primary:not([disabled]):not(.disabled):active, .show>.btn-outline-primary.dropdown-toggle {
            color: #fff;
            background-color: #3b1d82;
            border-color: #3b1d82;
        }
        /* FIN- Toggle de modo de pago */
    </style>

    <script>
        const form = document.getElementById('group-payment-form');
        const eventSelect = document.getElementById('event-select');
        const ticketSelect = document.getElementById('ticket-select');
        const transferBtn = document.querySelector('button[name="payment"][value="transfer"]');
        const paymentButtons = document.querySelectorAll('.payment-trigger');
        const paymentMethodInput = document.getElementById('payment-method-input');
        const amountInput = document.querySelector('input[name="amount"]');
        const CHILE_ID = '{{ $chile->id }}';
        const nationalitySelect = document.getElementById('nationality-select');
        const rutGroup = document.getElementById('rut-group');
        const rutInput = document.getElementById('rut-input');
        const passportGroup = document.getElementById('passport-group');
        const passportInput = document.getElementById('passport-input');
        const eventTermsMap = @json($events->mapWithKeys(fn ($ev) => [$ev->id => html_entity_decode((string) $ev->terms_and_conditions)]));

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

        function validateRutField() {
            if (!rutInput || rutInput.disabled) return;
            const isValid = rutInput.value ? validarRUT(rutInput.value) : true;
            if (isValid) {
                rutInput.classList.remove('is-invalid');
                rutInput.setCustomValidity('');
            } else {
                rutInput.classList.add('is-invalid');
                rutInput.setCustomValidity('El RUT es inválido');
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
                    if (clearInactive) rutInput.value = '';
                } else {
                    validateRutField();
                }
            }

            if (passportInput) {
                passportInput.disabled = isChile;
                passportInput.required = !isChile;
                if (isChile) {
                    passportInput.classList.remove('is-invalid');
                    passportInput.setCustomValidity('');
                    if (clearInactive) passportInput.value = '';
                }
            }
        }

        if (rutInput) {
            rutInput.addEventListener('input', function () {
                removeInvalidRutCharacters(rutInput);
                validateRutField();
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
                toggleRutPassportFields(this.value, true);
            });
            toggleRutPassportFields(nationalitySelect.value, false);
        }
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
            const allow = option ? option.getAttribute('data-allow-transfer') : null;
            const enabled = allow === '1';
            transferBtn.disabled = !enabled;
            transferBtn.closest('.col').classList.toggle('d-none', !enabled);
        }

        eventSelect.addEventListener('change', function () {
            const eventId = this.value;
            const selectedOption = this.options[this.selectedIndex];

            toggleTransferButton(selectedOption);
            syncEventConsentOptions(selectedOption);

            ticketSelect.innerHTML = '<option value="">Cargando tickets...</option>';
            ticketSelect.disabled = true;

            if (eventId) {
                fetch(`/event-tickets/${eventId}`)
                    .then(response => response.json())
                    .then(data => {
                        ticketSelect.innerHTML = '<option value="">Selecciona un ticket</option>';
                        data.forEach(ticket => {
                            const option = document.createElement('option');
                            option.value = ticket.id;
                            option.textContent = ticket.name;
                            ticketSelect.appendChild(option);
                        });
                        ticketSelect.disabled = false;
                    })
                    .catch(error => {
                        console.error('Error al cargar tickets:', error);
                        ticketSelect.innerHTML = '<option value="">Error al cargar</option>';
                        ticketSelect.disabled = true;
                    });
            } else {
                ticketSelect.innerHTML = '<option value="">Selecciona un ticket</option>';
                ticketSelect.disabled = true;
            }
        });

        // Estado inicial (por si hay valor precargado)
        toggleTransferButton(eventSelect.options[eventSelect.selectedIndex]);
        syncEventConsentOptions(eventSelect.options[eventSelect.selectedIndex]);

        // Manejo de orden de compra
        const poOptionNumber = document.getElementById('po-option-number');
        const poOptionFile = document.getElementById('po-option-file');
        const poNumberWrapper = document.getElementById('po-number-wrapper');
        const poFileWrapper = document.getElementById('po-file-wrapper');
        const poNumberInput = document.querySelector('input[name="purchase_order_number"]');
        const poFileInput = document.querySelector('input[name="purchase_order_file"]');
        
        function setPurchaseOrderMode(mode) {
            const useNumber = mode === 'number';

            poNumberWrapper.classList.toggle('d-none', !useNumber);
            poFileWrapper.classList.toggle('d-none', useNumber);

            if (poNumberInput) {
                poNumberInput.required = useNumber;
                if (!useNumber) poNumberInput.value = '';
            }
            if (poFileInput) {
                poFileInput.required = !useNumber;
                if (useNumber) poFileInput.value = '';
            }
        }

        if (poOptionNumber && poOptionFile) {
            poOptionNumber.addEventListener('click', () => setPurchaseOrderMode('number'));
            poOptionFile.addEventListener('click', () => setPurchaseOrderMode('file'));
            // Initial state based on selected radio
            const selectedMode = document.querySelector('input[name="po_input_mode"]:checked');
            setPurchaseOrderMode(selectedMode ? selectedMode.value : 'number');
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