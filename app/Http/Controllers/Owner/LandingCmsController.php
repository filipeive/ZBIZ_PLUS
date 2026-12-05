<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\Cms\LandingPageContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingCmsController extends Controller
{
    public function __construct(
        protected LandingPageContentService $cms
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeOwner();

        $sections = $this->cms->getAllForEditor();
        $activeKey = (string) $request->query('section', array_key_first($sections));
        if (!isset($sections[$activeKey])) {
            $activeKey = (string) array_key_first($sections);
        }

        return view('owner.cms.index', compact('sections', 'activeKey'));
    }

    public function update(Request $request, string $sectionKey): RedirectResponse
    {
        $this->authorizeOwner();

        $defaults = $this->cms->defaults();
        abort_unless(isset($defaults[$sectionKey]), 404);

        $rawContent = $request->input('content', []);
        if (!is_array($rawContent)) {
            $rawContent = [];
        }

        $normalized = $this->normalizeSectionContent($sectionKey, $rawContent, $defaults[$sectionKey]['content']);
        $isVisible = $request->boolean('is_visible');

        $section = $this->cms->saveSection($sectionKey, $normalized, $isVisible, auth()->id());

        return redirect()
            ->route('owner.cms.index', ['section' => $sectionKey])
            ->with('success', "Secção \"{$section->title}\" guardada e publicada na página inicial.");
    }

    public function reset(string $sectionKey): RedirectResponse
    {
        $this->authorizeOwner();

        $defaults = $this->cms->defaults();
        abort_unless(isset($defaults[$sectionKey]), 404);

        $section = $this->cms->resetSection($sectionKey, auth()->id());

        return redirect()
            ->route('owner.cms.index', ['section' => $sectionKey])
            ->with('success', "Secção \"{$section->title}\" restaurada para os textos originais.");
    }

    public function resetAll(): RedirectResponse
    {
        $this->authorizeOwner();

        $this->cms->resetAll(auth()->id());

        return redirect()
            ->route('owner.cms.index')
            ->with('success', 'Todas as secções da página inicial foram restauradas para o conteúdo padrão.');
    }

    private function normalizeSectionContent(string $sectionKey, array $input, array $defaultContent): array
    {
        switch ($sectionKey) {
            case 'topbar':
                $data = $this->extractScalars($input, $defaultContent);
                $data['whatsapp_url'] = LandingPageContentService::safeUrl($data['whatsapp_url'] ?? '', 'https://wa.me/258862134230');
                return $data;

            case 'hero':
                $data = $this->extractScalars($input, $defaultContent);
                $data['checks'] = $this->normalizeStringList($input['checks_text'] ?? $input['checks'] ?? $defaultContent['checks']);
                $data['android_url'] = LandingPageContentService::safeUrl($data['android_url'] ?? '', 'downloads/zbiz-plus.apk');
                return $data;

            case 'hero_receipts':
                $data = [
                    'tab_retail' => trim((string) ($input['tab_retail'] ?? $defaultContent['tab_retail'])),
                    'tab_pharmacy' => trim((string) ($input['tab_pharmacy'] ?? $defaultContent['tab_pharmacy'])),
                    'tab_shift' => trim((string) ($input['tab_shift'] ?? $defaultContent['tab_shift'])),
                ];
                foreach (['retail', 'pharmacy', 'shift'] as $mode) {
                    $modeInput = is_array($input[$mode] ?? null) ? $input[$mode] : [];
                    $modeDefault = $defaultContent[$mode];
                    $modeData = $this->extractScalars($modeInput, $modeDefault);
                    $rawItems = is_array($modeInput['items'] ?? null) ? $modeInput['items'] : $modeDefault['items'];
                    $cleanItems = [];
                    foreach ($rawItems as $item) {
                        if (!is_array($item)) {
                            continue;
                        }
                        $label = trim((string) ($item['label'] ?? ''));
                        if ($label === '') {
                            continue;
                        }
                        $cleanItems[] = [
                            'label' => $label,
                            'price' => trim((string) ($item['price'] ?? '')),
                            'meta' => trim((string) ($item['meta'] ?? '')),
                        ];
                    }
                    $modeData['items'] = $cleanItems;
                    $data[$mode] = $modeData;
                }
                return $data;

            case 'indicators':
                $rawItems = is_array($input['items'] ?? null) ? $input['items'] : $defaultContent['items'];
                $items = [];
                foreach ($rawItems as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $value = trim((string) ($item['value'] ?? ''));
                    $desc = trim((string) ($item['description'] ?? ''));
                    if ($value === '' && $desc === '') {
                        continue;
                    }
                    $items[] = [
                        'value' => $value,
                        'description' => $desc,
                        'accent' => !empty($item['accent']),
                    ];
                }
                return ['items' => $items];

            case 'features':
                $data = $this->extractScalars($input, $defaultContent);
                $rawItems = is_array($input['items'] ?? null) ? $input['items'] : $defaultContent['items'];
                $items = [];
                foreach ($rawItems as $idx => $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $title = trim((string) ($item['title'] ?? ''));
                    $desc = trim((string) ($item['description'] ?? ''));
                    if ($title === '' && $desc === '') {
                        continue;
                    }
                    $items[] = [
                        'number' => trim((string) ($item['number'] ?? str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT))),
                        'title' => $title,
                        'description' => $desc,
                    ];
                }
                $data['items'] = $items;
                return $data;

            case 'segments':
                $data = $this->extractScalars($input, $defaultContent);
                $data['side_whatsapp_url'] = LandingPageContentService::safeUrl(
                    $data['side_whatsapp_url'] ?? '',
                    'https://wa.me/258862134230'
                );
                $rawItems = is_array($input['items'] ?? null) ? $input['items'] : $defaultContent['items'];
                $items = [];
                foreach ($rawItems as $idx => $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $title = trim((string) ($item['title'] ?? ''));
                    $tabLabel = trim((string) ($item['tab_label'] ?? ''));
                    if ($title === '' && $tabLabel === '') {
                        continue;
                    }
                    $key = preg_replace('/[^a-z0-9_-]/i', '', (string) ($item['key'] ?? ''));
                    $items[] = [
                        'key' => $key !== '' ? strtolower($key) : 'sector_' . ($idx + 1),
                        'tab_label' => $tabLabel !== '' ? $tabLabel : $title,
                        'badge' => trim((string) ($item['badge'] ?? '')),
                        'title' => $title,
                        'description' => trim((string) ($item['description'] ?? '')),
                        'bullets' => $this->normalizeStringList($item['bullets_text'] ?? $item['bullets'] ?? []),
                    ];
                }
                $data['items'] = $items;
                return $data;

            case 'mobile_app':
                $data = $this->extractScalars($input, $defaultContent);
                $data['android_url'] = LandingPageContentService::safeUrl($data['android_url'] ?? '', 'downloads/zbiz-plus.apk');
                $data['android_steps'] = $this->normalizeStringList($input['android_steps_text'] ?? $input['android_steps'] ?? $defaultContent['android_steps']);
                $data['ios_steps'] = $this->normalizeStringList($input['ios_steps_text'] ?? $input['ios_steps'] ?? $defaultContent['ios_steps']);
                return $data;

            case 'plans':
                $data = $this->extractScalars($input, $defaultContent);
                $rawCards = is_array($input['cards'] ?? null) ? $input['cards'] : $defaultContent['cards'];
                $cards = [];
                foreach ($rawCards as $idx => $card) {
                    if (!is_array($card)) {
                        continue;
                    }
                    $name = trim((string) ($card['name'] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    $slug = preg_replace('/[^a-z0-9_-]/i', '', (string) ($card['slug'] ?? ''));
                    $cards[] = [
                        'slug' => $slug !== '' ? strtolower($slug) : 'plan_' . ($idx + 1),
                        'sector' => trim((string) ($card['sector'] ?? '')),
                        'name' => $name,
                        'description' => trim((string) ($card['description'] ?? '')),
                        'monthly_price' => max(0, round((float) str_replace(',', '.', (string) ($card['monthly_price'] ?? 0)), 2)),
                        'badge' => trim((string) ($card['badge'] ?? '')),
                        'featured' => !empty($card['featured']),
                        'cta_label' => trim((string) ($card['cta_label'] ?? 'Experimente grátis')),
                        'features' => $this->normalizeStringList($card['features_text'] ?? $card['features'] ?? []),
                    ];
                }
                $data['cards'] = $cards;

                $rawRows = is_array($input['comparison_rows'] ?? null) ? $input['comparison_rows'] : $defaultContent['comparison_rows'];
                $rows = [];
                foreach ($rawRows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $feature = trim((string) ($row['feature'] ?? ''));
                    if ($feature === '') {
                        continue;
                    }
                    $rows[] = [
                        'feature' => $feature,
                        'starter' => trim((string) ($row['starter'] ?? '—')),
                        'pro' => trim((string) ($row['pro'] ?? '—')),
                        'pharmacy_plus' => trim((string) ($row['pharmacy_plus'] ?? '—')),
                        'business' => trim((string) ($row['business'] ?? '—')),
                    ];
                }
                $data['comparison_rows'] = $rows;
                return $data;

            case 'trial_cta':
                $data = $this->extractScalars($input, $defaultContent);
                $digits = preg_replace('/[^\d]/', '', (string) ($data['whatsapp_number'] ?? ''));
                $data['whatsapp_number'] = $digits !== '' ? $digits : '258862134230';
                return $data;

            case 'faq':
                $data = $this->extractScalars($input, $defaultContent);
                $rawItems = is_array($input['items'] ?? null) ? $input['items'] : $defaultContent['items'];
                $items = [];
                foreach ($rawItems as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $q = trim((string) ($item['question'] ?? ''));
                    $a = trim((string) ($item['answer'] ?? ''));
                    if ($q === '' && $a === '') {
                        continue;
                    }
                    $items[] = [
                        'question' => $q,
                        'answer' => $a,
                    ];
                }
                $data['items'] = $items;
                return $data;

            case 'footer':
                $data = $this->extractScalars($input, $defaultContent);
                $data['apk_url'] = LandingPageContentService::safeUrl($data['apk_url'] ?? '', 'downloads/zbiz-plus.apk');
                $data['whatsapp_url'] = LandingPageContentService::safeUrl($data['whatsapp_url'] ?? '', 'https://wa.me/258862134230');
                $data['email_url'] = LandingPageContentService::safeUrl($data['email_url'] ?? '', 'mailto:fdsmultiservices@gmail.com');
                return $data;

            default:
                return $this->extractScalars($input, $defaultContent);
        }
    }

    private function extractScalars(array $input, array $defaultContent): array
    {
        $result = [];
        foreach ($defaultContent as $key => $defaultVal) {
            if (is_array($defaultVal)) {
                continue;
            }
            if (array_key_exists($key, $input)) {
                $result[$key] = trim((string) $input[$key]);
            } else {
                $result[$key] = (string) $defaultVal;
            }
        }

        return $result;
    }

    private function normalizeStringList(mixed $raw): array
    {
        if (is_string($raw)) {
            $lines = preg_split('/\r\n|\n|\r/', $raw) ?: [];
        } elseif (is_array($raw)) {
            $lines = $raw;
        } else {
            return [];
        }

        $clean = [];
        foreach ($lines as $line) {
            $val = trim((string) $line);
            if ($val !== '') {
                $clean[] = $val;
            }
        }

        return $clean;
    }

    private function authorizeOwner(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }
}
