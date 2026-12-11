<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Controlador das páginas institucionais, legais, formulário de contacto anti-spam e sitemap.xml.
 */
class PublicPagesController extends Controller
{
    public function about(): View
    {
        return view('public.about');
    }

    public function terms(): View
    {
        return view('public.terms');
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }

    public function contact(): View
    {
        return view('public.contact', [
            'formLoadedAt' => time(),
        ]);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        // Campo Honeypot invisível para bloquear bots automatizados de spam
        if ($request->filled('website_url')) {
            Log::warning('[PublicContact] Submissão bloqueada pelo campo honeypot.', [
                'ip' => $request->ip(),
                'ua' => substr((string) $request->userAgent(), 0, 120),
            ]);

            return redirect()
                ->route('public.contact')
                ->with('success', 'Mensagem enviada com sucesso! A equipa da FDS Multiservices responderá brevemente.');
        }

        // Proteção adicional contra preenchimento instantâneo em produção
        $formTs = (int) $request->input('_form_ts', 0);
        if (!app()->runningUnitTests() && $formTs > 0 && (time() - $formTs) < 2) {
            Log::warning('[PublicContact] Submissão rejeitada por envio instantâneo suspeito.', [
                'ip' => $request->ip(),
            ]);

            return redirect()
                ->route('public.contact')
                ->with('success', 'Mensagem enviada com sucesso! A equipa da FDS Multiservices responderá brevemente.');
        }

        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:120'],
            'email'   => ['required', 'email', 'max:160'],
            'phone'   => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'name.required'    => 'Por favor informe o seu nome completo.',
            'email.required'   => 'Por favor informe o seu endereço de e-mail.',
            'email.email'      => 'Informe um endereço de e-mail válido.',
            'subject.required' => 'Indique o assunto do contacto.',
            'message.required' => 'Escreva a sua mensagem.',
            'message.min'      => 'A mensagem deve ter pelo menos 10 caracteres.',
        ]);

        Log::info('[PublicContact] Nova mensagem institucional recebida.', [
            'name'    => $validated['name'],
            'email'   => $validated['email'],
            'phone'   => $validated['phone'] ?? null,
            'subject' => $validated['subject'],
            'ip'      => $request->ip(),
        ]);

        return redirect()
            ->route('public.contact')
            ->with('success', 'Mensagem enviada com sucesso! A equipa da FDS Multiservices responderá brevemente.');
    }

    public function sitemap(): Response
    {
        $rawAppUrl = (string) config('app.url', 'https://zbizplus.online');
        $parsed = parse_url($rawAppUrl);
        $host = strtolower((string) ($parsed['host'] ?? ''));

        $isLocalOrPrivate = $host === ''
            || in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.test')
            || preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $host) === 1;

        if ($isLocalOrPrivate) {
            $host = 'zbizplus.online';
        }

        $host = (string) preg_replace('/^www\./i', '', $host);
        $configuredBase = 'https://' . $host;

        $today = now()->toDateString();
        $entries = [
            ['loc' => $configuredBase . '/',            'changefreq' => 'weekly',  'priority' => '1.0'],
            ['loc' => $configuredBase . '/sobre',       'changefreq' => 'monthly', 'priority' => '0.8'],
            ['loc' => $configuredBase . '/contacto',    'changefreq' => 'monthly', 'priority' => '0.8'],
            ['loc' => $configuredBase . '/termos',      'changefreq' => 'yearly',  'priority' => '0.5'],
            ['loc' => $configuredBase . '/privacidade', 'changefreq' => 'yearly',  'priority' => '0.5'],
        ];

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($entries as $entry) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . e($entry['loc']) . '</loc>';
            $xml[] = '    <lastmod>' . $today . '</lastmod>';
            $xml[] = '    <changefreq>' . $entry['changefreq'] . '</changefreq>';
            $xml[] = '    <priority>' . $entry['priority'] . '</priority>';
            $xml[] = '  </url>';
        }
        $xml[] = '</urlset>';

        return response(implode("\n", $xml) . "\n", 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
