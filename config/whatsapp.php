<?php

return [
    'graph_url' => env('WHATSAPP_GRAPH_URL', 'https://graph.facebook.com'),

    'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v23.0'),

    // Secreto de la app de Meta: verifica la firma X-Hub-Signature-256 del webhook.
    'app_secret' => env('WHATSAPP_APP_SECRET'),

    // Token que usted inventa y pega en Meta al registrar el webhook.
    'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),

    // Costo estimado por mensaje de utilidad (USD). Revise la tarifa vigente de Meta.
    'cost_per_message' => (float) env('WHATSAPP_COST_PER_MESSAGE', 0.0113),

    'default_language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'es'),

    // Número de Escobar Net (la plataforma) para mandar códigos de verificación a los clientes.
    // Plantilla de categoría «Autenticación» aprobada en Meta, con el código como variable.
    'platform' => [
        'phone_number_id' => env('WHATSAPP_PLATFORM_PHONE_NUMBER_ID'),
        'access_token' => env('WHATSAPP_PLATFORM_TOKEN'),
        'code_template' => env('WHATSAPP_TPL_CODE', 'codigo_verificacion'),
    ],

    // Nombres de las plantillas tal como se aprueban en Meta.
    'templates' => [
        'solicitud_recibida' => env('WHATSAPP_TPL_REQUEST', 'solicitud_recibida'),
        'confirmacion_reserva' => env('WHATSAPP_TPL_CONFIRMATION', 'confirmacion_reserva'),
        'recordatorio_24h' => env('WHATSAPP_TPL_REMINDER_24H', 'recordatorio_24h'),
        'recordatorio_2h' => env('WHATSAPP_TPL_REMINDER_2H', 'recordatorio_2h'),
        'pedido_recibido' => env('WHATSAPP_TPL_ORDER_RECEIVED', 'pedido_recibido'),
        'pedido_confirmado' => env('WHATSAPP_TPL_ORDER_CONFIRMED', 'pedido_confirmado'),
        'pedido_listo' => env('WHATSAPP_TPL_ORDER_READY', 'pedido_listo'),
    ],

    // Si es true, los mensajes no salen a Meta: se registran en el log (desarrollo).
    'fake' => (bool) env('WHATSAPP_FAKE', false),
];
