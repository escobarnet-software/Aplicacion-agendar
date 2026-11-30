<?php

return [
    /*
    | Nombre comercial del producto. Cámbielo aquí (o con APP_NAME en .env)
    | y se actualiza en toda la aplicación, los correos y la PWA.
    */
    'name' => env('APP_NAME', 'Puntual'),

    'company' => 'Escobar Net',

    // Modo demostración: las cuentas nuevas quedan verificadas sin correo (servidor sin SMTP).
    'demo' => (bool) env('SAAS_DEMO', false),

    'support_whatsapp' => env('SAAS_SUPPORT_WHATSAPP', '+50370000000'),

    'support_email' => env('SAAS_SUPPORT_EMAIL', 'soporte@escobarnet.com'),

    'trial_days' => (int) env('SAAS_TRIAL_DAYS', 14),

    'grace_days' => (int) env('SAAS_GRACE_DAYS', 5),

    // Aviso al dueño cuando use este porcentaje de sus mensajes del mes.
    'message_warning_threshold' => 0.8,

    // Color principal de la plataforma (azul Escobar Net).
    'brand_color' => '#1D4ED8',

    // Se considera "en riesgo" un negocio sin citas nuevas en estos días.
    'at_risk_days' => 7,

    // Datos bancarios que verá el negocio para pagar por transferencia.
    'payment_instructions' => env('SAAS_PAYMENT_INSTRUCTIONS', 'Transferencia a la cuenta de Escobar Net. Envíe el comprobante por WhatsApp a soporte.'),
];
