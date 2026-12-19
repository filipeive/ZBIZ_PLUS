<?php

namespace Tests\Feature\Security;

use App\Services\Backups\DatabaseDumper;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** C9.4 / R12 — a password da base de dados nunca vai na linha de comandos do mysqldump. */
#[Group('c9-security')]
class DatabaseDumperTest extends TestCase
{
    public function test_mysqldump_arguments_never_contain_credentials(): void
    {
        $args = (new DatabaseDumper())->mysqldumpArguments('/tmp/opts.cnf', '/tmp/out.sql', 'zbiz_db');

        $this->assertSame('mysqldump', $args[0]);
        $this->assertContains('--defaults-extra-file=/tmp/opts.cnf', $args);
        foreach ($args as $arg) {
            $this->assertStringNotContainsString('--password', $arg);
            $this->assertStringNotContainsString('--user', $arg);
            $this->assertDoesNotMatchRegularExpression('/^-p./', $arg);
        }
    }

    /** Só em MariaDB/MySQL descartável: dump real com o ficheiro de opções. */
    public function test_real_dump_on_disposable_mysql_compatible_database(): void
    {
        if (!in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Só corre na base descartável MariaDB/MySQL.');
        }
        if (!str_contains((string) DB::connection()->getDatabaseName(), 'test')) {
            $this->markTestSkipped('Recusado: a base de dados não é uma base de teste.');
        }

        $path = sys_get_temp_dir() . '/c9-dump-' . bin2hex(random_bytes(4)) . '.sql';
        try {
            (new DatabaseDumper())->dump($path);
            $this->assertFileExists($path);
            $this->assertStringContainsString('CREATE TABLE', (string) file_get_contents($path));
            $this->assertSame('0600', substr(sprintf('%o', fileperms($path)), -4));
        } finally {
            @unlink($path);
        }
    }
}
