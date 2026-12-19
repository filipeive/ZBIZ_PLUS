<?php

namespace Tests;

use App\Support\Sync\HostResolver;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\FakeHostResolver;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // C9.3: nenhum teste faz resolução DNS real.
        $this->app->instance(HostResolver::class, new FakeHostResolver());
    }
}
