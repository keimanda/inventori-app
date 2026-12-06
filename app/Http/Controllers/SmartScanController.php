<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmartScanController extends Controller
{
    public function scanItem(Request $request)
    {
        $request->validate([
            'image' => 'required|file|image|mimes:jpeg,png,webp|max:4096',
            'barcode' => 'nullable|string|max:64|regex:/^[A-Za-z0-9\-]+$/',
        ]);

        if (! config('services.gemini.key')) {
            return response()->json(['message' => 'GEMINI_API_KEY belum terbaca di .env.'], 500);
        }

        $startedAt = microtime(true);
        $deadline = $startedAt + 9.5; // Batas keras maksimal ~10 detik

        $barcodeHint = '';
        if ($request->filled('barcode')) {
            try {
                $offResp = Http::timeout(1.5)->get(
                    'https://world.openfoodfacts.org/api/v2/product/' . urlencode($request->barcode) . '.json'
                );
                if ($offResp->successful() && data_get($offResp->json(), 'status') === 1) {
                    $pName = data_get($offResp->json(), 'product.product_name', '');
                    $brand = data_get($offResp->json(), 'product.brands', '');
                    $barcodeHint = "Referensi barcode ({$request->barcode}): {$brand} {$pName}.";
                }
            } catch (\Throwable $e) {
                // Abaikan jika Open Food Facts lambat agar tidak memakan budget 10 detik
            }
        }

        $categories = Category::orderBy('name')->get(['id', 'name']);
        $categoryNames = $categories->pluck('name')->implode(', ');

        $imageFile = $request->file('image');
        $base64Image = base64_encode(file_get_contents($imageFile->getRealPath()));
        $mimeType = $imageFile->getMimeType();

        $prompt = "Kamu adalah asisten inventori & riset harga pasar ritel Indonesia. {$barcodeHint} "
                . "Analisis foto produk ini, identifikasi merek + seri model tepatnya, lalu WAJIB gunakan Google Search "
                . "untuk mencari produk tersebut di marketplace Indonesia (Tokopedia, Shopee, Blibli, atau web resmi). "
                . "Aturan wajib: "
                . "1) name: nama merek & model produk yang lengkap dan akurat. "
                . "2) item_type: varian/spesifikasi resmi dari hasil pencarian internet (misal: tipe konektor 3.5mm/Type-C DSP, edisi, ukuran/berat bersih, rasa, atau warna)—jangan hanya terpaku pada teks singkat di kotak jika di internet ada info varian yang lebih lengkap. "
                . "3) estimated_sell_price: harga jual pasar rata-rata produk BARU di marketplace/toko Indonesia dalam Rupiah (angka bulat). JANGAN menebak murah; cocokkan dengan harga riil di internet. "
                . "4) estimated_buy_price: estimasi harga modal/kulakan realistis (sekitar 75%-85% dari estimated_sell_price, angka bulat). "
                . "5) category: pilih SATU yang paling tepat dari daftar persis ini: [{$categoryNames}]. "
                . "6) barcode_detected: isi HANYA jika deretan angka barcode terlihat jelas di foto; jika tidak terlihat, isi \"\". "
                . "7) description: 1 kalimat ringkas spesifikasi utama produk dari hasil pencarian.";

        $models = array_values(array_unique([
            config('services.gemini.model', 'gemini-4-hydrogen'),
            'gemini-3.8-flash',
            'gemini-3.5-flash-lite',
        ]));

        // Prioritaskan dengan Google Search, lalu fallback cepat tanpa search jika timeout/error
        $attempts = [
            ['model' => $models[0], 'use_search' => true],
            ['model' => $models[1] ?? $models[0], 'use_search' => true],
            ['model' => $models[2] ?? $models[0], 'use_search' => false],
        ];

        $response = null;
        $usedModel = $attempts[0]['model'];
        $searchGrounded = false;
        $lastError = null;

        foreach ($attempts as $index => $attempt) {
            $remaining = $deadline - microtime(true);
            if ($remaining < 2.0) {
                break;
            }

            $usedModel = $attempt['model'];
            $attemptTimeout = ($index === 0) ? min(7.0, $remaining) : max(2.0, $remaining);

            try {
                $response = $this->callGeminiInteractions(
                    $usedModel,
                    $prompt,
                    $base64Image,
                    $mimeType,
                    $attempt['use_search'],
                    $attemptTimeout
                );

                if ($response->successful()) {
                    $searchGrounded = $attempt['use_search'];
                    break;
                }

                $lastError = 'HTTP ' . $response->status() . ' (' . $usedModel . '): '
                    . ($response->json('error.message') ?? $response->body());

                if (in_array($response->status(), [401, 403], true)) {
                    break;
                }
            } catch (\Throwable $e) {
                $lastError = $usedModel . ': ' . $e->getMessage();
                $response = null;
            }
        }

        if (! $response || ! $response->successful()) {
            Log::error('Gemini SmartScan Failed', ['error' => $lastError]);
            $detail = config('app.debug') && $lastError ? ' [' . $lastError . ']' : '';

            return response()->json([
                'message' => 'AI gagal memproses foto dalam batas waktu 10 detik.' . $detail,
            ], 502);
        }

        $steps = $response->json('steps', []);
        $modelOutput = collect($steps)->last(fn ($step) => ($step['type'] ?? null) === 'model_output');
        $textPart = collect($modelOutput['content'] ?? [])->first(fn ($part) => ($part['type'] ?? null) === 'text');
        $rawText = trim($textPart['text'] ?? '{}');
        $rawText = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $rawText);
        $data = json_decode($rawText, true) ?? [];

        $matchedCat = $categories->first(
            fn ($cat) => strtolower($cat->name) === strtolower($data['category'] ?? '')
        );
        $data['category_id'] = $matchedCat?->id;
        $data['model_used'] = $usedModel;
        $data['search_grounded'] = $searchGrounded;
        $data['elapsed_ms'] = (int) round((microtime(true) - $startedAt) * 1000);

        return response()->json($data);
    }

    private function callGeminiInteractions(
        string $model,
        string $prompt,
        string $base64Image,
        string $mimeType,
        bool $useSearch,
        float $timeoutSeconds
    ) {
        $payload = [
            'model' => $model,
            'store' => false,
            'generation_config' => [
                'thinking_level' => 'minimal',
            ],
            'input' => [
                [
                    'type' => 'user_input',
                    'content' => [
                        ['type' => 'text', 'text' => $prompt],
                        [
                            'type' => 'image',
                            'data' => $base64Image,
                            'mime_type' => $mimeType,
                            'resolution' => 'medium',
                        ],
                    ],
                ],
            ],
            'response_format' => [
                'type' => 'text',
                'mime_type' => 'application/json',
                'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'suggested_code' => ['type' => 'string'],
                        'barcode_detected' => ['type' => 'string'],
                        'name' => ['type' => 'string'],
                        'category' => ['type' => 'string'],
                        'item_type' => ['type' => 'string'],
                        'unit' => [
                            'type' => 'string',
                            'enum' => ['pcs', 'botol', 'pack', 'box', 'lusin', 'karton', 'kg', 'gram', 'unit', 'buah', 'set', 'rim'],
                        ],
                        'estimated_buy_price' => ['type' => 'integer'],
                        'estimated_sell_price' => ['type' => 'integer'],
                        'description' => ['type' => 'string'],
                    ],
                    'required' => [
                        'suggested_code', 'name', 'category', 'item_type',
                        'unit', 'estimated_buy_price', 'estimated_sell_price',
                    ],
                ],
            ],
        ];

        if ($useSearch) {
            $payload['tools'] = [['type' => 'google_search']];
        }

        return Http::timeout($timeoutSeconds)
            ->withHeaders(['x-goog-api-key' => config('services.gemini.key')])
            ->post('https://generativelanguage.googleapis.com/v1beta/interactions', $payload);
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
}