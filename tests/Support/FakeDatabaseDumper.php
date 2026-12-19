<?php

namespace Tests\Support;

use App\Services\Backups\DatabaseDumper;

/** Dumper de testes: escreve um ficheiro fictício (nenhum dump real). */
class FakeDatabaseDumper extends DatabaseDumper
{
    public int $calls = 0;

    public function dump(string $path): void
    {
        $this->calls++;
        file_put_contents($path, "-- fake dump for tests\n");
    }
}
