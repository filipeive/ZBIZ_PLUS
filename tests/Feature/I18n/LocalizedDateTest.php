<?php

namespace Tests\Feature\I18n;

use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * 4.4: o helper localized_date() apresenta datas no idioma activo (doc 09 §3).
 */
class LocalizedDateTest extends TestCase
{
    protected function tearDown(): void
    {
        app()->setLocale('pt');
        parent::tearDown();
    }

    public function test_long_date_follows_locale(): void
    {
        $date = Carbon::create(2026, 12, 22, 10, 0, 0);

        app()->setLocale('pt');
        $this->assertSame('22 de dezembro de 2026', localized_date($date, 'long'));

        app()->setLocale('en');
        $this->assertSame('December 22, 2026', localized_date($date, 'long'));
    }

    public function test_month_year_is_capitalized_per_locale(): void
    {
        $date = Carbon::create(2026, 12, 1);

        app()->setLocale('pt');
        $this->assertSame('Dezembro / 2026', localized_date($date, 'month_year'));

        app()->setLocale('en');
        $this->assertSame('December / 2026', localized_date($date, 'month_year'));
    }

    public function test_short_date_is_numeric_per_locale(): void
    {
        $date = Carbon::create(2026, 12, 22);

        app()->setLocale('pt');
        $this->assertSame('22/12/2026', localized_date($date, 'short'));

        app()->setLocale('en');
        $this->assertSame('12/22/2026', localized_date($date, 'short'));
    }

    public function test_accepts_string_and_empty(): void
    {
        app()->setLocale('pt');
        $this->assertSame('22 de dezembro de 2026', localized_date('2026-12-22', 'long'));
        $this->assertSame('', localized_date(null));
        $this->assertSame('', localized_date(''));
    }
}
