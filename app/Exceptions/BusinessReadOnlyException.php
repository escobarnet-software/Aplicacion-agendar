<?php

namespace App\Exceptions;

use RuntimeException;

class BusinessReadOnlyException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('La suscripción está vencida. Puede consultar su información, pero no hacer cambios hasta renovar.');
    }
}
