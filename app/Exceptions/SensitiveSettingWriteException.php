<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** Tentativa de gravar uma definição sensível fora do caminho autorizado (C11.2). Responde 403. */
class SensitiveSettingWriteException extends AccessDeniedHttpException
{
}
