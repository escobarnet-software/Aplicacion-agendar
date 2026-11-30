<?php

namespace App\Messaging;

use App\Enums\MessageTemplate;

/** Mensaje de plantilla independiente del canal (WhatsApp, SMS, correo…). */
final class OutgoingTemplate
{
    /**
     * @param  array<int, string>  $bodyParams  Variables {{1}}, {{2}}… del cuerpo
     * @param  array<int, string>  $quickReplies  Payload de cada botón de respuesta rápida, en orden
     * @param  string|null  $urlSuffix  Parte variable del botón de enlace
     * @param  string  $fallbackText  Texto plano para canales sin plantillas (SMS, correo)
     */
    public function __construct(
        public readonly MessageTemplate $template,
        public readonly string $to,
        public readonly array $bodyParams,
        public readonly array $quickReplies = [],
        public readonly ?string $urlSuffix = null,
        public readonly string $fallbackText = '',
    ) {}
}
