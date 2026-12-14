<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Browsershot\Browsershot;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PanController extends Controller
{
    /**
     * Concurrency lock timeout only
     */
    private const LOCK_TIMEOUT = 30;

    /**
     * POST /pan/search
     */
    public function searchPan(Request $request)
    {
        $request->validate(['pan' => 'required|digits:9']);

        $pan = $request->input('pan');

        // ── Lock — prevent N concurrent Chrome spawns for same PAN ───────────
        $lock = Cache::lock('pan:lock:' . $pan, self::LOCK_TIMEOUT);

        if (! $lock->get()) {
            return response()->json([
                'success' => false,
                'error'   => 'Another search for this PAN is in progress. Please retry.',
            ], 429, [], JSON_UNESCAPED_UNICODE);
        }

        try {
            // ── Scrape with optimised Browsershot ────────────────────────
            $data = $this->scrapeWithBrowsershot($pan);

            return response()->json([
                'success' => true,
                'pan'     => $pan,
                'data'    => $data,
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'error'   => $e->getMessage(),
            ], 500, [], JSON_UNESCAPED_UNICODE);
        } finally {
            $lock->release();
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Core scraping logic — all Browsershot optimisations in one place.
     */
    private function scrapeWithBrowsershot(string $pan): array
    {
        $bs = Browsershot::url('https://ird.gov.np/pan-search/');

        // ── Binary paths from config (optional) ─────────────────────────────
        if ($node   = config('browsershot.node_binary'))  $bs->setNodeBinary($node);
        if ($npm    = config('browsershot.npm_binary'))   $bs->setNpmBinary($npm);
        if ($chrome = config('browsershot.chrome_path'))  $bs->setChromePath($chrome);

        $bs->noSandbox();

        // ── Performance flags ─────────────────────────────────────────────────
        $bs->addChromiumArguments([
            'disable-dev-shm-usage',
            'disable-gpu',
            'disable-extensions',
            'disable-default-apps',
            'disable-sync',
            'disable-translate',
            'disable-background-networking',
            'disable-background-timer-throttling',
            'disable-backgrounding-occluded-windows',
            'disable-breakpad',
            'disable-client-side-phishing-detection',
            'disable-hang-monitor',
            'disable-popup-blocking',
            'disable-prompt-on-repost',
            'metrics-recording-only',
            'no-first-run',
            'safebrowsing-disable-auto-update',
            'password-store=basic',
            'use-mock-keychain',
            'blink-settings=imagesEnabled=false',
        ]);

        $bs
            ->userAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36')
            ->windowSize(1280, 800)
            ->timeout(45);

        $bs->waitForSelector('#pan', ['timeout' => 12000]);
        $bs->type('#pan', $pan);
        $bs->click('button#submit');
        $bs->waitForSelector('#result table', ['timeout' => 15000]);

        $html = $bs->bodyHtml();

        return $this->parsePanResult($html);
    }

    private function parsePanResult(string $html): array
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);

        $html = mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8');
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?>' . $html,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        $xpath = new \DOMXPath($dom);

        $result = [
            'panDetails'             => [],
            'businessDetail'         => [],
            'panRegistrationDetail'  => [],
            'panTaxClearance'        => [],
        ];

        // ── 1. PAN details
        $rows = $xpath->query("//div[@id='result']//table[1]//tr");
        foreach ($rows as $row) {
            $th = $xpath->query("th", $row)->item(0);
            $td = $xpath->query("td", $row)->item(0);
            if ($th && $td) {
                $camelKey = $this->camelCaseKey(trim($th->textContent));
                $result['panDetails'][0][$camelKey] = trim($td->textContent);
            }
        }

        // ── 2. Business details
        $businessTable = $xpath->query(
            "//div[@id='result']//h5[contains(text(),'Business')]/following-sibling::table[1]"
        )->item(0);
        if ($businessTable) {
            foreach ($xpath->query("tbody/tr", $businessTable) as $row) {
                $cells = $xpath->query("td", $row);
                if ($cells->length >= 3) {
                    $result['businessDetail'][] = [
                        'trade_Name_Eng' => trim($cells->item(0)->textContent),
                        'trade_Name_Nep' => trim($cells->item(1)->textContent),
                        'main_Business'  => trim($cells->item(2)->textContent),
                    ];
                }
            }
        }

        // ── 3. Registration details
        $regTable = $xpath->query(
            "//div[@id='result']//h5[contains(text(),'Registration')]/following-sibling::table[1]"
        )->item(0);
        if ($regTable) {
            foreach ($xpath->query("tbody/tr", $regTable) as $row) {
                $cells = $xpath->query("td", $row);
                if ($cells->length >= 4) {
                    $result['panRegistrationDetail'][] = [
                        'acctType'         => trim($cells->item(0)->textContent),
                        'registrationDate' => trim($cells->item(1)->textContent),
                        'filing_Period'    => trim($cells->item(2)->textContent),
                        'accountStatus'    => trim($cells->item(3)->textContent),
                    ];
                }
            }
        }

        // ── 4. Tax clearance
        $taxTable = $xpath->query(
            "//div[@id='result']//h5[contains(text(),'Tax')]/following-sibling::table[1]"
        )->item(0);
        if ($taxTable) {
            $taxData = [];
            foreach ($xpath->query("tbody/tr", $taxTable) as $row) {
                $th = $xpath->query("th", $row)->item(0);
                $td = $xpath->query("td", $row)->item(0);
                if ($th && $td) {
                    $key = $this->camelCaseKey(trim($th->textContent));
                    $taxData[$key] = trim($td->textContent);
                }
            }
            if (!empty($taxData)) {
                $result['panTaxClearance'][] = $taxData;
            }
        }

        return $result;
    }

    private function camelCaseKey(string $key): string
    {
        $key = str_replace([' ', '(', ')', '.'], '_', strtolower($key));
        $key = preg_replace('/[^a-z0-9_]/', '', $key);
        return lcfirst(str_replace('_', '', ucwords($key, '_')));
    }
}
