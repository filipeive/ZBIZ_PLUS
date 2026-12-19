<?php

namespace App\Console\Concerns;

use Illuminate\Support\Env;

/**
 * Lê uma palavra-passe sem a expor: `--password-stdin`, variável de ambiente
 * indicada, ou pergunta oculta com confirmação (modo interactivo).
 * Nunca aceita a palavra-passe como argumento (ficaria no histórico e na lista de processos).
 */
trait ReadsPrivilegedPassword
{
    protected function readPrivilegedPassword(?string $envVar = null): ?string
    {
        if ($this->hasOption('password-stdin') && $this->option('password-stdin')) {
            $value = stream_get_contents(STDIN);

            return is_string($value) ? rtrim($value, "\r\n") : null;
        }

        if ($envVar !== null) {
            $value = Env::get($envVar);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        if (!$this->input->isInteractive()) {
            return null;
        }

        $first = (string) $this->secret('Palavra-passe (mín. 12 caracteres, maiúsculas, minúsculas, números e símbolos)');
        $second = (string) $this->secret('Confirme a palavra-passe');

        if ($first === '' || !hash_equals($first, $second)) {
            $this->error('As palavras-passe não coincidem ou estão vazias.');

            return null;
        }

        return $first;
    }
}
