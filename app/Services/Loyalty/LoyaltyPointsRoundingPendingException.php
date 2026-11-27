<?php

namespace App\Services\Loyalty;

use RuntimeException;

final class LoyaltyPointsRoundingPendingException extends RuntimeException
{
    public static function pending(): self
    {
        return new self('El cálculo de puntos depende de D-05, que no resuelve su aplicación; el devengo real permanece desactivado.');
    }
}
