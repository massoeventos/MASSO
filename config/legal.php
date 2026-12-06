<?php

return [

    'privacy_policy' => [
        'version' => '1.0',
        'updated_label' => 'Diciembre de 2026',
    ],

    'company' => [
        'legal_name' => 'Paola Masso Masseventos E.I.R.L.',
        'rut' => env('LEGAL_COMPANY_RUT', 'RUT POR CONFIRMAR'),
        'address' => env('LEGAL_COMPANY_ADDRESS', 'DOMICILIO POR CONFIRMAR'),
        'privacy_email' => env('LEGAL_PRIVACY_EMAIL', 'PRIVACIDAD_POR_CONFIRMAR@MASSOEVENTOS.CL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Textos literales de consentimiento (auditoría)
    |--------------------------------------------------------------------------
    |
    | Se almacenan junto a cada aceptación/rechazo en customer_consents como
    | respaldo exacto de lo que el usuario leyó en el formulario.
    |
    */
    'consents' => [
        'privacy_and_terms' => [
            'esp' => 'He leído y acepto los Términos y Condiciones y la Política de Privacidad de Masso Eventos (necesario para gestionar tu inscripción, acreditar tu acceso y emitir tus certificados).',
            'eng' => 'I have read and accept the Terms and Conditions and Privacy Policy of Masso Eventos (necessary to manage your registration, accredit your access, and issue your certificates).',
        ],
        'marketing_masso' => [
            'esp' => 'Deseo recibir información, programas y fechas de futuros congresos, cursos y seminarios organizados por Masso Eventos.',
            'eng' => 'I would like to receive information, programs, and dates of future congresses, courses, and seminars organized by Masso Eventos.',
        ],
        'sponsor_sharing' => [
            'esp' => 'Autorizo compartir mis datos de contacto (nombre, correo e institución) con los laboratorios y auspiciadores oficiales de este congreso para recibir información científica o comercial.',
            'eng' => 'I authorize sharing my contact details (name, email, and institution) with the official laboratories and sponsors of this congress to receive scientific or commercial information.',
        ],
    ],

];
