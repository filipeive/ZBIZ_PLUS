<?php

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * 4.4: apresentação de datas sensível ao idioma activo (doc 09 §3).
 *
 * Em vez de `->locale('pt')->translatedFormat(...)` fixo (que dava nomes de meses
 * em inglês quando o formato usava o token `F`, ou texto português numa UI inglesa),
 * usa-se um `isoFormat` que respeita o locale da aplicação (que o middleware SetLocale
 * já aplica ao Carbon). Não altera o fuso: ver TODO de fuso do tenant em doc 09 §1.
 */
if (! function_exists('localized_date')) {
    /**
     * @param  \Carbon\CarbonInterface|\DateTimeInterface|string|null  $date
     * @param  string  $preset  long | long_dt | month_year | short | <token isoFormat>
     */
    function localized_date($date, string $preset = 'long'): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        $c = $date instanceof CarbonInterface ? $date->copy() : Carbon::parse($date);
        $c->locale(app()->getLocale());

        return match ($preset) {
            'long'       => $c->isoFormat('LL'),          // 22 de dezembro de 2026 / December 22, 2026
            'long_dt'    => $c->isoFormat('LL · HH:mm'),
            'month_year' => Str::ucfirst($c->isoFormat('MMMM / YYYY')),
            'short'      => $c->isoFormat('L'),           // 22/12/2026 (numérico, por locale)
            default      => $c->isoFormat($preset),       // permite passar um token isoFormat directo
        };
    }
}
