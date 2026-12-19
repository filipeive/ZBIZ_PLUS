<?php

namespace App\Services\Backups;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Gera o dump da base de dados (C9.4). A password nunca vai na linha de
 * comandos: é passada ao mysqldump por um ficheiro de opções temporário 0600.
 */
class DatabaseDumper
{
    public function dump(string $path): void
    {
        $connection = config('database.default');
        $cfg = config("database.connections.{$connection}", []);
        $driver = $cfg['driver'] ?? $connection;

        if ($driver === 'sqlite') {
            $db = (string) ($cfg['database'] ?? '');
            if ($db === '' || $db === ':memory:' || !File::exists($db)) {
                throw new RuntimeException('Base de dados SQLite não disponível para backup.');
            }
            File::copy($db, $path);
            @chmod($path, 0600);
            return;
        }

        if (!in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Motor de base de dados não suportado para backup.');
        }

        if (!$this->mysqldump($cfg, $path)) {
            $this->phpDump((string) ($cfg['database'] ?? ''), $path);
        }
        @chmod($path, 0600);
    }

    private function mysqldump(array $cfg, string $path): bool
    {
        $defaults = tempnam(sys_get_temp_dir(), 'zbizdump');
        if ($defaults === false) {
            return false;
        }

        try {
            @chmod($defaults, 0600);
            $quote = fn ($v) => '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $v) . '"';
            file_put_contents($defaults, "[client]\n"
                . 'user=' . $quote($cfg['username'] ?? '') . "\n"
                . 'password=' . $quote($cfg['password'] ?? '') . "\n"
                . 'host=' . $quote($cfg['host'] ?? '127.0.0.1') . "\n"
                . 'port=' . (int) ($cfg['port'] ?? 3306) . "\n"
                . (!empty($cfg['unix_socket']) ? 'socket=' . $quote($cfg['unix_socket']) . "\n" : ''));

            $process = new Process($this->mysqldumpArguments($defaults, $path, (string) ($cfg['database'] ?? '')));
            $process->setTimeout(600);
            $process->run();

            return $process->isSuccessful() && File::exists($path) && File::size($path) > 0;
        } catch (\Throwable) {
            return false;
        } finally {
            @unlink($defaults);
        }
    }

    /** Argumentos do mysqldump: credenciais só no ficheiro de opções, nunca na linha de comandos. */
    public function mysqldumpArguments(string $defaultsFile, string $path, string $database): array
    {
        return [
            'mysqldump',
            '--defaults-extra-file=' . $defaultsFile,
            '--single-transaction',
            '--result-file=' . $path,
            $database,
        ];
    }

    /** Alternativa quando o mysqldump não está disponível (mesma lógica do gerador anterior). */
    private function phpDump(string $dbName, string $path): void
    {
        $handle = fopen($path, 'w');
        if ($handle === false) {
            throw new RuntimeException('Não foi possível escrever o ficheiro de backup.');
        }

        try {
            fwrite($handle, "-- ZBIZ+ BACKUP - " . date('Y-m-d H:i:s') . "\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            foreach (DB::select('SHOW TABLES') as $tableObj) {
                $vars = get_object_vars($tableObj);
                $table = $vars['Tables_in_' . $dbName] ?? reset($vars);
                if (!$table) {
                    continue;
                }
                $create = DB::select("SHOW CREATE TABLE `{$table}`");
                fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n" . ($create[0]->{'Create Table'} ?? '') . ";\n\n");
                foreach (DB::table($table)->cursor() as $row) {
                    $row = (array) $row;
                    $values = array_map(fn ($v) => is_null($v) ? 'NULL' : "'" . addslashes((string) $v) . "'", array_values($row));
                    fwrite($handle, "INSERT INTO `{$table}` (`" . implode('`, `', array_keys($row)) . '`) VALUES (' . implode(', ', $values) . ");\n");
                }
                fwrite($handle, "\n");
            }
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }
    }
}
