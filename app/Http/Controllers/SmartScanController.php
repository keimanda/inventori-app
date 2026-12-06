<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmartScanController extends Controller
{
    private const UNITS = [
        'pcs', 'botol', 'pack', 'box', 'lusin', 'karton',
        'kg', 'gram', 'unit', 'buah', 'set', 'rim',
    ];

    public function scanItem(Request $request)
    {
        $startedAt = microtime(true);
        // Target batas maksimal <= 9 detik di server agar total end-to-end tetap <= 10 detik
        $hardDeadline = $startedAt + 9.0;

        $request->validate([
            'image' => 'required|file|image|mimes:jpeg,png,webp|max:4096',
            'barcode' => 'nullable|string|max:64|regex:/^[A-Za-z0-9\-]+$/',
        ]);

        $apiKey = (string) config('services.gemini.key');
        if ($apiKey === '') {
            return response()->json(['message' => 'GEMINI_API_KEY belum terbaca di .env.'], 500);
        }

        $categories = Category::orderBy('name')->get(['id', 'name']);
        $categoryNames = $categories->pluck('name')->implode(', ');

        $imageFile = $request->file('image');
        $base64Image = base64_encode(file_get_contents($imageFile->getRealPath()));
        $mimeType = $imageFile->getMimeType() ?: 'image/jpeg';
        $inputBarcode = trim((string) $request->input('barcode', ''));

        // Opsional: jika API key Gemini mendukung Google Search Grounding (Paid Tier)
        if (config('services.gemini.search_grounding') && ! Cache::get('gemini_search_grounding_blocked')) {
            $grounded = $this->tryGeminiSearchGroundedScan(
                $apiKey,
                $base64Image,
                $mimeType,
                $inputBarcode,
                $categoryNames,
                $this->remainingTime($hardDeadline, 7.5)
            );

            if ($grounded['ok']) {
                return response()->json($this->finalizePayload(
                    $grounded['data'],
                    $categories,
                    $grounded['model'],
                    ['Google Search Grounding'],
                    $startedAt
                ));
            }

            if (($grounded['status'] ?? 0) === 429) {
                Cache::put('gemini_search_grounding_blocked', true, now()->addHours(6));
            }
        }

        // =====================================================================
        // TAHAP 1: Vision Cepat (~1,2 - 1,8 detik) — identifikasi merek & model
        // =====================================================================
        $vision = $this->identifyProductFromImage(
            $apiKey,
            $base64Image,
            $mimeType,
            $inputBarcode,
            $categoryNames,
            $this->remainingTime($hardDeadline, 4.5)
        );

        if (! $vision['ok']) {
            Log::error('Gemini SmartScan Stage 1 Failed', ['error' => $vision['error']]);
            $detail = config('app.debug') && $vision['error'] ? ' [' . $vision['error'] . ']' : '';

            return response()->json(['message' => 'AI gagal memproses foto.' . $detail], 502);
        }

        $vData = $vision['data'];
        $brand = trim((string) ($vData['brand'] ?? ''));
        $modelName = trim((string) ($vData['model_name'] ?? ''));
        $queryName = trim((string) ($vData['short_search_query'] ?? ''));
        if ($queryName === '') {
            $queryName = $this->buildCleanProductQuery($brand, $modelName);
        }
        $visibleVariant = trim((string) ($vData['visible_variant'] ?? ''));
        $productType = (string) ($vData['product_type'] ?? 'impor_elektronik_umum');
        $detectedBarcode = trim((string) ($vData['barcode_detected'] ?? ''));
        $effectiveBarcode = $inputBarcode !== '' ? $inputBarcode : $detectedBarcode;

        // =====================================================================
        // TAHAP 2: Pencarian Internet Paralel (~0,5 - 2,2 detik via Http::pool)
        // =====================================================================
        $webTimeout = $this->remainingTime($hardDeadline, 2.2);
        $internetData = ($queryName !== '' && $webTimeout >= 1.2)
            ? $this->fetchLiveInternetData($queryName, $effectiveBarcode, $productType, $webTimeout)
            : ['context' => '', 'sources' => []];

        // =====================================================================
        // TAHAP 3: Sintesis Harga Marketplace ID & Varian Resmi (~1,3 - 2,0 dtk)
        // =====================================================================
        $synthTimeout = $this->remainingTime($hardDeadline, 3.8);
        $synthesized = $this->synthesizeProductCatalog(
            $apiKey,
            $vData,
            $queryName,
            $visibleVariant,
            $effectiveBarcode,
            $categoryNames,
            $internetData['context'],
            $synthTimeout
        );

        if ($synthesized['ok']) {
            $finalData = $synthesized['data'];
            $finalData['barcode_detected'] = $detectedBarcode;
            $finalData['unit'] = $finalData['unit'] ?? ($vData['unit'] ?? 'pcs');

            return response()->json($this->finalizePayload(
                $finalData,
                $categories,
                $synthesized['model'],
                $internetData['sources'],
                $startedAt
            ));
        }

        // Fallback aman jika Stage 3 timeout (tetap kembalikan hasil Stage 1!)
        Log::warning('Gemini SmartScan Stage 3 fallback to Stage 1', ['error' => $synthesized['error']]);
        $fallbackSell = max(0, (int) ($vData['fallback_sell_price'] ?? 0));
        $fallbackData = [
            'suggested_code' => $this->makeFallbackSku($queryName),
            'barcode_detected' => $detectedBarcode,
            'name' => $queryName ?: 'Produk Baru',
            'category' => $vData['fallback_category'] ?? '',
            'item_type' => $visibleVariant,
            'unit' => $vData['unit'] ?? 'pcs',
            'estimated_sell_price' => $fallbackSell,
            'estimated_buy_price' => (int) round($fallbackSell * 0.8),
            'price_reference' => 'Estimasi cepat AI',
            'variants' => [],
            'description' => $queryName,
        ];

        return response()->json($this->finalizePayload(
            $fallbackData,
            $categories,
            $vision['model'],
            $internetData['sources'],
            $startedAt
        ));
    }

    public function lookupBarcode(string $code)
    {
        $item = Item::with('category')
            ->where('barcode', $code)
            ->orWhere('item_code', $code)
            ->first();

        if (! $item) {
            return response()->json(['found' => false, 'message' => 'Barang belum terdaftar.'], 404);
        }

        return response()->json([
            'found' => true,
            'item' => $item,
        ]);
    }

    private function identifyProductFromImage(
        string $apiKey,
        string $base64Image,
        string $mimeType,
        string $inputBarcode,
        string $categoryNames,
        float $timeout
    ): array {
        $barcodeNote = $inputBarcode !== '' ? " Barcode dari scanner: {$inputBarcode}." : '';
        $prompt = "Identifikasi cepat produk pada foto kemasan/barang ini.{$barcodeNote}\n"
            . "Aturan:\n"
            . "1) brand: nama merek.\n"
            . "2) model_name: nama model/seri produk lengkap sesuai kemasan.\n"
            . "3) short_search_query: HANYA 2-4 kata kunci pencarian produk paling bersih (merek + nama model utama, TANPA kata generik seperti 'Dynamic Driver', 'Earphone', 'Kemasan', 'Original'). Contoh: 'Tanchjim Bunny', 'Logitech G102 Lightsync', 'SanQua Air Mineral'.\n"
            . "4) visible_variant: varian/ukuran/warna/konektor yang tertulis di kemasan (kosongkan \"\" jika tidak tertulis jelas).\n"
            . "5) product_type: pilih 'fmcg_lokal' untuk makanan/minuman/kebutuhan minimarket lokal Indonesia, atau 'impor_elektronik_umum' untuk elektronik/audio/IEM/gadget/hobi/aksesori/kosmetik global.\n"
            . "6) barcode_detected: HANYA isi jika deretan angka barcode terbaca jelas di foto, jika tidak WAJIB \"\".\n"
            . "7) unit: satuan paling sesuai.\n"
            . "8) fallback_category: pilih satu dari [{$categoryNames}].\n"
            . "9) fallback_sell_price: estimasi kasar harga jual pasar Indonesia dalam IDR bulat.";

        $schema = [
            'type' => 'object',
            'properties' => [
                'brand' => ['type' => 'string'],
                'model_name' => ['type' => 'string'],
                'short_search_query' => ['type' => 'string'],
                'visible_variant' => ['type' => 'string'],
                'product_type' => ['type' => 'string', 'enum' => ['fmcg_lokal', 'impor_elektronik_umum']],
                'barcode_detected' => ['type' => 'string'],
                'unit' => ['type' => 'string', 'enum' => self::UNITS],
                'fallback_category' => ['type' => 'string'],
                'fallback_sell_price' => ['type' => 'integer'],
            ],
            'required' => [
                'brand', 'model_name', 'short_search_query', 'visible_variant', 'product_type',
                'barcode_detected', 'unit', 'fallback_category', 'fallback_sell_price',
            ],
        ];

        $content = [
            ['type' => 'text', 'text' => $prompt],
            [
                'type' => 'image',
                'data' => $base64Image,
                'mime_type' => $mimeType,
                'resolution' => 'medium',
            ],
        ];

        return $this->callGeminiWithFallback($apiKey, [
            ['model' => 'gemini-3.5-flash-lite', 'thinking' => 'minimal', 'timeout' => $timeout],
            ['model' => 'gemini-3.5-flash-lite', 'thinking' => 'minimal', 'timeout' => 3.5],
        ], $content, $schema);
    }

    private function fetchLiveInternetData(string $queryName, string $barcode, string $productType, float $timeout): array
    {
        $serperKey = (string) config('services.search.serper_key', '');
        $tavilyKey = (string) config('services.search.tavily_key', '');
        $tShort = min(1.3, $timeout);
        $tApi = min(2.2, $timeout);

        $responses = Http::pool(function (Pool $pool) use ($queryName, $barcode, $productType, $serperKey, $tavilyKey, $tShort, $tApi) {
            $ua = 'StockifyPOS/2.0 (Inventory POS Assistant)';

            $pool->as('ac_main')->timeout($tShort)->withUserAgent($ua)
                ->get('https://suggestqueries.google.com/complete/search', [
                    'client' => 'firefox',
                    'hl' => 'id',
                    'gl' => 'id',
                    'q' => $queryName . ' ',
                ]);

            $pool->as('ac_var')->timeout($tShort)->withUserAgent($ua)
                ->get('https://suggestqueries.google.com/complete/search', [
                    'client' => 'firefox',
                    'hl' => 'id',
                    'gl' => 'id',
                    'q' => $queryName . ' varian ',
                ]);

            if ($productType !== 'fmcg_lokal') {
                $pool->as('upc_search')->timeout($tApi)->withUserAgent($ua)
                    ->get('https://api.upcitemdb.com/prod/trial/search', [
                        's' => $queryName,
                        'match_mode' => 0,
                        'type' => 'product',
                    ]);
            } else {
                $pool->as('off_search')->timeout($tApi)->withUserAgent($ua)
                    ->get('https://id.openfoodfacts.org/cgi/search.pl', [
                        'search_terms' => $queryName,
                        'search_simple' => 1,
                        'action' => 'process',
                        'json' => 1,
                        'page_size' => 5,
                    ]);
            }

            if ($barcode !== '') {
                $pool->as('upc_barcode')->timeout($tApi)->withUserAgent($ua)
                    ->get('https://api.upcitemdb.com/prod/trial/lookup', ['upc' => $barcode]);

                $pool->as('off_barcode')->timeout($tShort)->withUserAgent($ua)
                    ->get('https://world.openfoodfacts.org/api/v2/product/' . urlencode($barcode) . '.json');
            }

            if ($serperKey !== '') {
                $pool->as('serper_shopping')->timeout($tApi)
                    ->withHeaders(['X-API-KEY' => $serperKey])
                    ->post('https://google.serper.dev/shopping', [
                        'q' => $queryName,
                        'gl' => 'id',
                        'hl' => 'id',
                        'num' => 6,
                    ]);
            } elseif ($tavilyKey !== '') {
                $pool->as('tavily')->timeout($tApi)
                    ->post('https://api.tavily.com/search', [
                        'api_key' => $tavilyKey,
                        'query' => "{$queryName} harga Tokopedia Shopee varian rupiah",
                        'search_depth' => 'basic',
                        'max_results' => 5,
                    ]);
            }
        });

        $lines = [];
        $sources = [];

        // 1. Google Suggest Indonesia (sinyal varian populer & pencarian lokal)
        $acSuggestions = [];
        foreach (['ac_main', 'ac_var'] as $key) {
            if (isset($responses[$key]) && $responses[$key] instanceof \Illuminate\Http\Client\Response && $responses[$key]->successful()) {
                $json = $responses[$key]->json();
                foreach ((array) ($json[1] ?? []) as $s) {
                    $acSuggestions[] = (string) $s;
                }
            }
        }
        $acSuggestions = array_values(array_unique(array_slice($acSuggestions, 0, 12)));
        if (! empty($acSuggestions)) {
            $sources[] = 'Google Suggest ID';
            $lines[] = 'Sinyal pencarian & varian populer Indonesia (Google Suggest): ' . implode(' | ', $acSuggestions);
        }

        // 2. UPCItemDB (katalog produk global + harga retail USD asli)
        $upcLines = [];
        foreach (['upc_barcode', 'upc_search'] as $key) {
            if (isset($responses[$key]) && $responses[$key] instanceof \Illuminate\Http\Client\Response && $responses[$key]->successful()) {
                foreach (array_slice((array) ($responses[$key]->json('items') ?? []), 0, 4) as $item) {
                    $title = trim((string) ($item['title'] ?? ''));
                    $low = (float) ($item['lowest_recorded_price'] ?? 0);
                    $high = (float) ($item['highest_recorded_price'] ?? 0);
                    if ($title !== '') {
                        $priceInfo = ($low > 0 || $high > 0) ? " [Harga retail global: \${$low}-\${$high} USD]" : '';
                        $upcLines[] = $title . $priceInfo;
                    }
                }
            }
        }
        if (! empty($upcLines)) {
            $sources[] = 'UPCItemDB';
            $lines[] = 'Data katalog & harga retail global (UPCItemDB): ' . implode(' ; ', $upcLines);
        }

        // 3. OpenFoodFacts (produk FMCG / makanan / minuman)
        $offLines = [];
        if (isset($responses['off_barcode']) && $responses['off_barcode'] instanceof \Illuminate\Http\Client\Response && $responses['off_barcode']->successful()) {
            $j = $responses['off_barcode']->json();
            if (($j['status'] ?? 0) === 1) {
                $offLines[] = trim(($j['product']['brands'] ?? '') . ' ' . ($j['product']['product_name'] ?? '') . ' ' . ($j['product']['quantity'] ?? ''));
            }
        }
        if (isset($responses['off_search']) && $responses['off_search'] instanceof \Illuminate\Http\Client\Response && $responses['off_search']->successful()) {
            foreach (array_slice((array) ($responses['off_search']->json('products') ?? []), 0, 5) as $p) {
                $label = trim(($p['product_name'] ?? '') . ' (' . ($p['quantity'] ?? '') . ')');
                if ($label !== '()') {
                    $offLines[] = $label;
                }
            }
        }
        if (! empty($offLines)) {
            $sources[] = 'OpenFoodFacts';
            $lines[] = 'Data kemasan & varian FMCG (OpenFoodFacts): ' . implode(' ; ', array_unique($offLines));
        }

        // 4. Serper Google Shopping Indonesia (jika SERPER_API_KEY diset)
        if (isset($responses['serper_shopping']) && $responses['serper_shopping'] instanceof \Illuminate\Http\Client\Response && $responses['serper_shopping']->successful()) {
            $shopLines = [];
            foreach (array_slice((array) ($responses['serper_shopping']->json('shopping') ?? []), 0, 6) as $s) {
                $shopLines[] = trim(($s['title'] ?? '') . ' = ' . ($s['price'] ?? '') . ' (' . ($s['source'] ?? '') . ')');
            }
            if (! empty($shopLines)) {
                $sources[] = 'Google Shopping ID';
                $lines[] = 'HARGA LIVE MARKETPLACE INDONESIA (Google Shopping): ' . implode(' ; ', $shopLines);
            }
        }

        // 5. Tavily Search (jika TAVILY_API_KEY diset)
        if (isset($responses['tavily']) && $responses['tavily'] instanceof \Illuminate\Http\Client\Response && $responses['tavily']->successful()) {
            $tavLines = [];
            foreach (array_slice((array) ($responses['tavily']->json('results') ?? []), 0, 4) as $r) {
                $tavLines[] = trim(($r['title'] ?? '') . ': ' . mb_substr((string) ($r['content'] ?? ''), 0, 140));
            }
            if (! empty($tavLines)) {
                $sources[] = 'Tavily Web';
                $lines[] = 'HASIL PENCARIAN WEB MARKETPLACE INDONESIA: ' . implode(' ; ', $tavLines);
            }
        }

        return [
            'context' => implode("\n", $lines),
            'sources' => array_values(array_unique($sources)),
        ];
    }

    private function synthesizeProductCatalog(
        string $apiKey,
        array $vData,
        string $queryName,
        string $visibleVariant,
        string $barcode,
        string $categoryNames,
        string $internetContext,
        float $timeout
    ): array {
        $internetBlock = $internetContext !== ''
            ? "DATA INTERNET REAL-TIME YANG DITEMUKAN:\n{$internetContext}\n"
            : "Tidak ada cuplikan katalog tambahan; gunakan pengetahuan pasar & MSRP resmi terbaru.\n";

        $barcodeInfo = $barcode !== '' ? "Barcode: {$barcode}\n" : '';
        $visibleInfo = $visibleVariant !== '' ? $visibleVariant : 'tidak tertulis spesifik di foto';

        $prompt = "Kamu adalah pakar katalog produk & harga marketplace Indonesia (Tokopedia, Shopee, Blibli, minimarket).\n"
            . "Produk terdeteksi: {$queryName}\n"
            . "Varian terlihat di foto: {$visibleInfo}\n"
            . "Tipe produk: " . ($vData['product_type'] ?? 'impor_elektronik_umum') . "\n"
            . $barcodeInfo
            . $internetBlock
            . "Kategori tersedia (pilih SATU persis): [{$categoryNames}]\n\n"
            . "ATURAN WAJIB:\n"
            . "1) HARGA AKURAT MARKETPLACE INDONESIA (TOKOPEDIA/SHOPEE): Jika ada HARGA LIVE MARKETPLACE INDONESIA di atas, WAJIB ikuti median harga Rupiah tersebut. Jika hanya ada harga retail global USD dari UPCItemDB/Amazon/HiFiGo, PERHATIKAN bahwa harga retail US sering memiliki markup Barat 30-50% lebih mahal dibanding pasar Indonesia/China direct! Untuk produk audio/IEM/elektronik/gadget/merek Asia, hitung harga jual Tokopedia/Shopee Indonesia mendekati MSRP pabrik (sekitar 65-75% dari harga retail US UPCItemDB × Rp 16.500), BUKAN mengalikan harga retail US mentah-mentah dan BUKAN pula menebak terlalu murah setengah dari MSRP. Untuk produk FMCG lokal Indonesia, gunakan harga retail wajar Alfamart/Indomaret/Tokopedia.\n"
            . "2) VARIAN DARI INTERNET (3-6 VARIAN): Field 'variants' WAJIB berisi 3-6 varian RESMI produk ini yang beredar di marketplace Indonesia berdasarkan DATA INTERNET di atas & lineup resmi produk — JANGAN hanya terpaku pada tulisan di foto kemasan! Contoh: konektor/fitur (3.5mm Non-Mic, 3.5mm + Mic, Type-C DSP), kapasitas/warna (Hitam, Putih, 128GB, 256GB), atau ukuran kemasan (330ml, 600ml, 1.5L, Pack isi 5). Setiap varian WAJIB memiliki harga jual (sell) spesifik varian tersebut dalam Rupiah bulat (kelipatan 500/1000) dan modal (buy, ~78-85% dari sell).\n"
            . "3) item_type: pilih 1 label varian utama (sesuai foto jika jelas, atau varian standar/terpopuler dari daftar variants).\n"
            . "4) estimated_sell_price & estimated_buy_price: samakan dengan varian utama tersebut.\n"
            . "5) suggested_code: kode SKU ringkas unik (contoh: TCH-BNY, LGT-G102, SNQ-600).\n"
            . "6) price_reference: ringkasan kisaran harga singkat (maks 50 karakter, misal 'Marketplace ID: Rp 340rb–410rb').\n"
            . "7) description: 1-2 kalimat ringkas bahasa Indonesia tentang produk.";

        $schema = $this->catalogOutputSchema();

        return $this->callGeminiWithFallback($apiKey, [
            ['model' => 'gemini-3.5-flash-lite', 'thinking' => 'low', 'timeout' => $timeout],
            ['model' => 'gemini-3.6-flash', 'thinking' => 'minimal', 'timeout' => max(2.5, $timeout)],
        ], [['type' => 'text', 'text' => $prompt]], $schema);
    }

    private function tryGeminiSearchGroundedScan(
        string $apiKey,
        string $base64Image,
        string $mimeType,
        string $inputBarcode,
        string $categoryNames,
        float $timeout
    ): array {
        $barcodeNote = $inputBarcode !== '' ? " Barcode: {$inputBarcode}." : '';
        $prompt = "Analisis foto produk ini lalu WAJIB gunakan Google Search untuk mencari harga jual terbaru di marketplace Indonesia (Tokopedia/Shopee/Blibli) dalam Rupiah dan semua varian resmi produk ini yang dijual di Indonesia.{$barcodeNote}\n"
            . "Kategori tersedia: [{$categoryNames}].\n"
            . "Isi variants dengan 3-6 varian resmi beserta harga jual (sell) & modal (buy, ~80% sell) dalam Rupiah bulat. "
            . "HANYA isi barcode_detected jika angka barcode terbaca jelas di foto, selain itu \"\".";

        $schema = $this->catalogOutputSchema(true);
        $content = [
            ['type' => 'text', 'text' => $prompt],
            ['type' => 'image', 'data' => $base64Image, 'mime_type' => $mimeType, 'resolution' => 'medium'],
        ];

        return $this->callGeminiWithFallback($apiKey, [
            ['model' => 'gemini-3.5-flash-lite', 'thinking' => 'low', 'timeout' => $timeout],
            ['model' => 'gemini-3.6-flash', 'thinking' => 'minimal', 'timeout' => $timeout],
        ], $content, $schema, [['type' => 'google_search']]);
    }

    private function catalogOutputSchema(bool $includeBarcode = false): array
    {
        $props = [
            'suggested_code' => ['type' => 'string'],
            'name' => ['type' => 'string'],
            'category' => ['type' => 'string'],
            'unit' => ['type' => 'string', 'enum' => self::UNITS],
            'msrp_usd' => ['type' => 'number'],
            'variants' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'label' => ['type' => 'string'],
                        'sell' => ['type' => 'integer'],
                        'buy' => ['type' => 'integer'],
                    ],
                    'required' => ['label', 'sell', 'buy'],
                ],
            ],
            'item_type' => ['type' => 'string'],
            'estimated_sell_price' => ['type' => 'integer'],
            'estimated_buy_price' => ['type' => 'integer'],
            'price_reference' => ['type' => 'string'],
            'description' => ['type' => 'string'],
        ];

        $required = [
            'suggested_code', 'name', 'category', 'unit', 'msrp_usd',
            'variants', 'item_type', 'estimated_sell_price', 'estimated_buy_price',
            'price_reference', 'description',
        ];

        if ($includeBarcode) {
            $props['barcode_detected'] = ['type' => 'string'];
            $required[] = 'barcode_detected';
        }

        return [
            'type' => 'object',
            'properties' => $props,
            'required' => $required,
        ];
    }

    private function callGeminiWithFallback(
        string $apiKey,
        array $attempts,
        array $content,
        array $schema,
        ?array $tools = null
    ): array {
        $lastError = null;
        $lastStatus = 0;

        foreach ($attempts as $attempt) {
            $model = $attempt['model'];
            $thinking = $attempt['thinking'];
            $timeout = max(2.0, (float) $attempt['timeout']);

            $payload = [
                'model' => $model,
                'store' => false,
                'generation_config' => [
                    'thinking_level' => $thinking,
                ],
                'input' => [[
                    'type' => 'user_input',
                    'content' => $content,
                ]],
                'response_format' => [
                    'type' => 'text',
                    'mime_type' => 'application/json',
                    'schema' => $schema,
                ],
            ];

            if (! empty($tools)) {
                $payload['tools'] = $tools;
            }

            try {
                $response = Http::timeout($timeout)
                    ->withHeaders([
                        'x-goog-api-key' => $apiKey,
                        'Api-Revision' => '2026-05-20',
                    ])
                    ->post('https://generativelanguage.googleapis.com/v1/interactions', $payload);

                $lastStatus = $response->status();

                if ($response->successful()) {
                    $steps = $response->json('steps', []);
                    $modelOutput = collect($steps)->last(fn ($s) => ($s['type'] ?? null) === 'model_output');
                    $textPart = collect($modelOutput['content'] ?? [])->first(fn ($p) => ($p['type'] ?? null) === 'text');
                    $parsed = json_decode($textPart['text'] ?? '{}', true);

                    if (is_array($parsed) && ! empty($parsed)) {
                        return ['ok' => true, 'data' => $parsed, 'model' => $model, 'status' => 200, 'error' => null];
                    }

                    $lastError = "{$model}: respons JSON kosong";
                    continue;
                }

                $lastError = "HTTP {$lastStatus} ({$model}): " . ($response->json('error.message') ?? mb_substr($response->body(), 0, 200));

                // Jika key invalid (401/403) atau 429 pada search grounding, langsung berhenti
                if (! in_array($lastStatus, [429, 500, 503], true) || (! empty($tools) && $lastStatus === 429)) {
                    break;
                }
            } catch (\Throwable $e) {
                $lastError = "{$model}: {$e->getMessage()}";
                continue;
            }
        }

        return ['ok' => false, 'data' => [], 'model' => $attempts[0]['model'] ?? '', 'status' => $lastStatus, 'error' => $lastError];
    }

    private function finalizePayload(
        array $data,
        $categories,
        string $usedModel,
        array $internetSources,
        float $startedAt
    ): array {
        $sell = max(0, (int) ($data['estimated_sell_price'] ?? 0));
        $buy = max(0, (int) ($data['estimated_buy_price'] ?? 0));
        if ($sell > 0 && ($buy <= 0 || $buy >= $sell)) {
            $buy = $this->roundRupiah((int) round($sell * 0.8));
        }

        $variants = [];
        $seenLabels = [];
        foreach ((array) ($data['variants'] ?? []) as $v) {
            $label = trim((string) ($v['label'] ?? ''));
            if ($label === '' || isset($seenLabels[strtolower($label)])) {
                continue;
            }
            $seenLabels[strtolower($label)] = true;
            $vSell = max(0, (int) ($v['sell'] ?? $v['estimated_sell_price'] ?? $sell));
            $vBuy = max(0, (int) ($v['buy'] ?? $v['estimated_buy_price'] ?? 0));
            if ($vSell > 0 && ($vBuy <= 0 || $vBuy >= $vSell)) {
                $vBuy = $this->roundRupiah((int) round($vSell * 0.8));
            }
            $variants[] = [
                'label' => $label,
                'estimated_sell_price' => $vSell,
                'estimated_buy_price' => $vBuy,
            ];
        }

        $matchedCat = $categories->first(
            fn ($cat) => strtolower($cat->name) === strtolower((string) ($data['category'] ?? ''))
        );

        $barcode = preg_replace('/[^A-Za-z0-9\-]/', '', (string) ($data['barcode_detected'] ?? ''));
        $unit = in_array($data['unit'] ?? '', self::UNITS, true) ? $data['unit'] : 'pcs';
        $productName = trim((string) ($data['name'] ?? ''));

        return [
            'suggested_code' => trim((string) ($data['suggested_code'] ?? $this->makeFallbackSku($productName))),
            'barcode_detected' => $barcode ?: '',
            'name' => $productName,
            'category' => $data['category'] ?? '',
            'category_id' => $matchedCat?->id,
            'item_type' => trim((string) ($data['item_type'] ?? ($variants[0]['label'] ?? ''))),
            'unit' => $unit,
            'estimated_buy_price' => $buy,
            'estimated_sell_price' => $sell,
            'price_reference' => trim((string) ($data['price_reference'] ?? '')),
            'variants' => array_slice($variants, 0, 6),
            'description' => trim((string) ($data['description'] ?? '')),
            'internet_sources' => $internetSources,
            'marketplace_links' => $productName !== '' ? [
                'tokopedia' => 'https://www.tokopedia.com/search?q=' . urlencode($productName),
                'shopee' => 'https://shopee.co.id/search?keyword=' . urlencode($productName),
            ] : null,
            'model_used' => $usedModel,
            'scan_duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ];
    }

    private function buildCleanProductQuery(string $brand, string $model): string
    {
        if ($brand === '') {
            return $model;
        }
        if ($model === '') {
            return $brand;
        }
        if (stripos($model, $brand) === 0) {
            return $model;
        }

        return trim("{$brand} {$model}");
    }

    private function makeFallbackSku(string $name): string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $name));
        $prefix = substr($clean ?: 'BRG', 0, 4);

        return $prefix . '-' . random_int(100, 999);
    }

    private function roundRupiah(int $amount): int
    {
        if ($amount >= 10000) {
            return (int) (round($amount / 1000) * 1000);
        }
        if ($amount >= 1000) {
            return (int) (round($amount / 100) * 100);
        }

        return $amount;
    }

    private function remainingTime(float $deadline, float $cap): float
    {
        return max(1.5, min($cap, $deadline - microtime(true)));
    }
}
