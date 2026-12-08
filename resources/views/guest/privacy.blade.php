@extends('layouts.public')

@section('content')

    <div id="page-banner-area" class="page-banner-area little-area privacy-banner" style="background-image:url(/images/shap/subscribe_pattern.png)">
        <div class="page-banner-title">
            <div class="text-center">
                <h2>Política de Privacidad y Protección de Datos Personales</h2>
            </div>
        </div>
    </div>

    <section class="ts-speakers-standard section-bg py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-9 mx-auto">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4 p-md-5 legal-policy-content">
                            <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3 mb-4 text-muted small">
                                <span><strong>Última actualización:</strong> {{ $legal['privacy_policy']['updated_label'] }}</span>
                                <span class="badge badge-light border px-2 py-1">Versión {{ $legal['privacy_policy']['version'] }}</span>
                            </div>

                            <section class="mb-4">
                                <h4>1. Responsable del Tratamiento de Datos</h4>
                                <p>En cumplimiento de la legislación chilena vigente sobre protección de datos personales (Ley N° 19.628 y Ley N° 21.719), informamos que el responsable del tratamiento de los datos recopilados a través de este sitio web es:</p>
                                <div class="legal-info-box p-3 mb-3">
                                    <p class="mb-1"><strong>Razón Social:</strong> {{ $legal['company']['legal_name'] }}</p>
                                    <p class="mb-1"><strong>RUT:</strong> {{ $legal['company']['rut'] }}</p>
                                    <p class="mb-1"><strong>Domicilio:</strong> {{ $legal['company']['address'] }}</p>
                                    <p class="mb-0"><strong>Correo de contacto para privacidad:</strong> <a href="mailto:{{ $legal['company']['privacy_email'] }}">{{ $legal['company']['privacy_email'] }}</a></p>
                                </div>
                            </section>

                            <section class="mb-4">
                                <h4>2. Datos Personales que Recopilamos</h4>
                                <p>Para gestionar la inscripción, venta de entradas y acreditación en congresos, seminarios y eventos académicos o corporativos, recopilamos únicamente los datos necesarios según tu categoría de asistente:</p>
                                <ul>
                                    <li><strong>Datos de identificación y contacto:</strong> Nombre completo, RUT o número de pasaporte/documento de identidad (para asistentes extranjeros), correo electrónico, teléfono y país de residencia.</li>
                                    <li><strong>Datos profesionales y académicos:</strong> Institución, universidad, clínica u hospital de pertenencia, especialidad médica o profesión, y calidad de socio (cuando corresponda para validar tarifas preferenciales).</li>
                                    <li><strong>Documentos de respaldo:</strong> Certificados de alumno regular, acreditaciones de becado/residente o comprobantes de socio patrocinador, únicamente cuando selecciones una tarifa con descuento sujeta a validación.</li>
                                    <li><strong>Datos de facturación y pago:</strong> Razón social, RUT y giro (en caso de requerir factura) e historial de transacciones. <em>Nota: Masso Eventos no almacena los datos completos de tarjetas de crédito o débito; los pagos son procesados directamente por pasarelas de pago externas certificadas.</em></li>
                                </ul>
                            </section>

                            <section class="mb-4">
                                <h4>3. Finalidades y Bases Legales del Tratamiento</h4>
                                <p>Tus datos personales serán tratados exclusivamente para las siguientes finalidades:</p>
                                <ul>
                                    <li><strong>Gestión de inscripciones y acreditación (Ejecución de contrato - Obligatorio):</strong> Procesar tu compra, emitir tu ticket o credencial de acceso, validar requisitos para tarifas especiales y controlar el ingreso al recinto o plataforma virtual.</li>
                                    <li><strong>Certificación académica (Ejecución de contrato - Obligatorio):</strong> Emitir y enviar los certificados de asistencia, participación o presentación de trabajos científicos del evento.</li>
                                    <li><strong>Gestión tributaria y administrativa (Obligación legal):</strong> Emitir boletas o facturas electrónicas y dar cumplimiento a las normativas del Servicio de Impuestos Internos (SII) en Chile.</li>
                                    <li><strong>Comunicaciones operativas del evento (Ejecución de contrato):</strong> Enviarte información relevante sobre cambios de programa, horarios, salas o instrucciones de acceso.</li>
                                    <li><strong>Difusión de futuros congresos y actividades (Consentimiento expreso - Opcional):</strong> Enviarte información sobre próximos seminarios, cursos o congresos organizados por Masso Eventos, únicamente si marcaste la casilla opcional de autorización en el formulario.</li>
                                </ul>
                            </section>

                            <section class="mb-4">
                                <h4>4. Comunicación de Datos a Terceros</h4>
                                <p>Dado el carácter académico, científico y corporativo de nuestros eventos, tus datos podrán ser comunicados estrictamente bajo las siguientes condiciones:</p>
                                <ul>
                                    <li><strong>Comités Organizadores, Universidades y Sociedades Científicas:</strong> Compartiremos los datos de los inscritos (nombre, RUT/pasaporte, correo, institución y categoría) con la entidad organizadora o patrocinadora académica del evento para fines de control de asistencia, validación de membresías y emisión de certificados.</li>
                                    <li><strong>Auspiciadores e Industria (Solo con consentimiento expreso):</strong> Masso Eventos <strong>no</strong> entrega tu base de datos a laboratorios, marcas ni auspiciadores comerciales para fines de marketing, salvo que hayas autorizado expresamente dicha cesión mediante la casilla específica habilitada en el formulario de registro.</li>
                                    <li><strong>Proveedores tecnológicos (Encargados del tratamiento):</strong> Pasarelas de pago, servicios de alojamiento en la nube (<em>hosting</em>) y plataformas de envío de correos transaccionales, quienes operan bajo estrictos acuerdos de confidencialidad y seguridad.</li>
                                </ul>
                            </section>

                            <section class="mb-4">
                                <h4>5. Plazo de Conservación de los Datos</h4>
                                <ul>
                                    <li><strong>Documentos de respaldo:</strong> Los certificados adjuntados para validar tarifas preferenciales (ej. calidad de residente o socio) serán eliminados una vez verificada la inscripción o finalizado el evento.</li>
                                    <li><strong>Datos de inscripción y facturación:</strong> Se conservarán durante el tiempo necesario para gestionar el evento, emitir certificados posteriores y cumplir con los plazos legales exigidos por la normativa tributaria chilena (6 años para registros contables/tributarios).</li>
                                    <li><strong>Datos para difusión:</strong> Se mantendrán hasta que solicites tu baja o revoques tu consentimiento.</li>
                                </ul>
                            </section>

                            <section class="mb-4">
                                <h4>6. Derechos de los Titulares (Derechos ARCO y Portabilidad)</h4>
                                <p>De acuerdo con la legislación chilena vigente, puedes ejercer en cualquier momento tus derechos de <strong>Acceso, Rectificación, Cancelación/Supresión, Oposición, Portabilidad y Revocación del consentimiento</strong>.</p>
                                <p>Para ejercerlos, envía una solicitud gratuita al correo <a href="mailto:{{ $legal['company']['privacy_email'] }}">{{ $legal['company']['privacy_email'] }}</a> indicando tu nombre completo, RUT o pasaporte, el evento en el que participaste y el derecho que deseas ejercer. Responderemos tu solicitud en un plazo máximo de <strong>15 días hábiles</strong>.</p>
                                <p>Adicionalmente, si cuentas con acceso a <a href="{{ route('customer.account') }}">Mi Cuenta</a>, podrás actualizar tus preferencias de difusión comercial desde tu perfil, o solicitar tu baja en cualquier momento mediante los canales indicados en nuestras comunicaciones.</p>
                            </section>

                            <section class="mb-4">
                                <h4>7. Seguridad de la Información y Uso de Cookies</h4>
                                <p>Masso Eventos aplica medidas de seguridad técnicas y organizativas (protocolos de cifrado SSL/TLS y accesos restringidos) para proteger tus datos contra pérdida, alteración o acceso no autorizado. Nuestro sitio utiliza cookies esenciales para gestionar el proceso de inscripción y selección de tickets, las cuales puedes administrar o bloquear desde la configuración de tu navegador.</p>
                            </section>

                            <section class="mb-0">
                                <h4>8. Modificaciones a esta Política</h4>
                                <p class="mb-0">Nos reservamos el derecho de actualizar esta Política de Privacidad para adaptarla a cambios normativos o mejoras en nuestros servicios. Cualquier modificación será publicada en esta misma página indicando la fecha y versión de su última actualización.</p>
                            </section>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <style>
        .privacy-banner {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 24px;
            min-height: 200px;
        }
        .privacy-banner .page-banner-title {
            position: relative;
            top: auto;
            height: auto;
            max-width: 960px;
            margin: 0 auto;
        }
        .privacy-banner .page-banner-title h2 {
            margin: 0;
            font-size: 30px;
            line-height: 1.3;
            letter-spacing: 0.5px;
        }
        @media (max-width: 767px) {
            .privacy-banner .page-banner-title h2 {
                font-size: 22px;
                line-height: 1.35;
            }
        }
        .legal-policy-content h4 {
            color: #1b1e21;
            font-weight: 700;
            font-size: 1.15rem;
            margin-bottom: 12px;
        }
        .legal-policy-content p,
        .legal-policy-content li {
            color: #495057;
            line-height: 1.65;
        }
        .legal-policy-content ul {
            padding-left: 20px;
            margin-bottom: 14px;
        }
        .legal-policy-content li {
            margin-bottom: 6px;
        }
        .legal-policy-content a {
            color: #e7015e;
            text-decoration: underline;
        }
        .legal-info-box {
            background-color: #f8f9fa;
            border-left: 4px solid #e7015e;
            border-radius: 4px;
        }
    </style>

@endsection
