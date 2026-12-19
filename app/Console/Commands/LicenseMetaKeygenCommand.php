<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * C11 §7 (preparação): gera um par de chaves ECDSA P-256 para assinar os metadados de licença.
 * A chave privada é escrita num ficheiro novo com permissões 0600 e NUNCA é impressa.
 * Só a chave pública (para LICENSE_META_PUBLIC_KEYS das instalações) é mostrada.
 */
class LicenseMetaKeygenCommand extends Command
{
    protected $signature = 'zbiz:license:meta-keygen
                            {--out= : caminho do ficheiro (novo) para a chave privada PEM}
                            {--kid= : identificador da chave (por omissão: data + aleatório)}';

    protected $description = 'Gera par de chaves ECDSA P-256 para assinar license_meta (não altera configuração)';

    public function handle(): int
    {
        $out = (string) $this->option('out');
        if ($out === '') {
            $this->error('Indique --out=/caminho/seguro/license-meta.pem (fora do repositório e do directório público).');

            return self::FAILURE;
        }
        if (file_exists($out)) {
            $this->error('O ficheiro já existe: nada foi alterado.');

            return self::FAILURE;
        }
        $kid = (string) ($this->option('kid') ?: 'lm-' . now()->format('Ymd') . '-' . Str::lower(Str::random(6)));
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $kid)) {
            $this->error('kid inválido (3–40 caracteres: letras, números, ponto, hífen, sublinhado).');

            return self::FAILURE;
        }

        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        if ($key === false || !openssl_pkey_export($key, $privatePem)) {
            $this->error('Não foi possível gerar a chave.');

            return self::FAILURE;
        }
        $publicPem = openssl_pkey_get_details($key)['key'];

        $old = umask(0077);
        try {
            if (@file_put_contents($out, $privatePem, LOCK_EX) === false) {
                $this->error('Não foi possível escrever o ficheiro.');

                return self::FAILURE;
            }
            @chmod($out, 0600);
        } finally {
            umask($old);
        }

        $this->info("Chave privada escrita em {$out} (0600). Não é mostrada.");
        $this->line('Nuvem (segredo; usar o conteúdo do ficheiro em base64):');
        $this->line("  LICENSE_META_KID={$kid}");
        $this->line('  LICENSE_META_PRIVATE_KEY=<base64 do ficheiro acima>');
        $this->line('Instalações locais (público; acrescentar à lista durante a transição):');
        $this->line("  LICENSE_META_PUBLIC_KEYS={$kid}:" . base64_encode($publicPem));

        return self::SUCCESS;
    }
}
