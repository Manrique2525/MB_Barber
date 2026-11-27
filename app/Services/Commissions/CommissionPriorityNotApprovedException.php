<?php

namespace App\Services\Commissions;

use RuntimeException;

final class CommissionPriorityNotApprovedException extends RuntimeException
{
    public static function pending(): self
    {
        return new self('La prioridad de las reglas de comisión depende de la decisión D-04, que sigue pendiente.');
    }
}
