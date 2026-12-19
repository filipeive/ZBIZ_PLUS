<?php

namespace App\Support\Sync;

use RuntimeException;

/** Destino de sincronização recusado. A mensagem é segura para mostrar (não contém tokens). */
class UnsafeSyncTargetException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $unresolvable = false)
    {
        parent::__construct($message);
    }
}
