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

        $barcodeHint = '';
        if ($request->filled('barcode')) {
            try {
                $offResp = Http::timeout(3)->get(
                    'https://world.openfoodfacts.org/api/v2/product/' . urlencode($request->barcode) . '.json'
                );
                if ($offResp->successful() && data_get($offResp->json(), 'status') === 1) {
                    $pName = data_get($offResp->json(), 'product.product_name', '');
                    $brand = data_get($offResp->json(), 'product.brands', '');
                    $barcodeHint = "Referensi resmi barcode ({$request->barcode}): {$brand} {$pName}.";
                }
            } catch (\Throwable $e) {
                // Abaikan jika Open Food Facts lambat
            }
        }

        $categories = Category::orderBy('name')->get(['id', 'name']);
        $categoryNames = $categories->pluck('name')->implode(', ');

        $imageFile = $request->file('image');
        $base64Image = base64_encode(file_get_contents($imageFile->getRealPath()));

        $prompt = "Kamu adalah asisten kasir & inventori POS profesional di Indonesia. {$barcodeHint} "
                . "Analisis foto produk ini dengan teliti berdasarkan tulisan kemasan dan bentuk fisiknya. "
                . "Aturan ketat: "
                . "1) Tulis nama merek & produk secara tepat sesuai kemasan. "
                . "2) Isi item_type dengan varian rasa, ukuran, berat bersih (gr/ml), warna, atau seri model yang terlihat. "
                . "3) Pilih SATU category yang paling tepat dari daftar persis ini: [{$categoryNames}]. "
                . "4) HANYA isi barcode_detected jika deretan angka barcode benar-benar terlihat dan terbaca jelas di foto; jika TIDAK terlihat di foto, WAJIB isi string kosong \"\". JANGAN pernah mengarang nomor barcode! "
                . "5) Berikan estimasi harga beli (grosir/modal) dan harga jual eceran realistis di minimarket/warung Indonesia dalam Rupiah (angka bulat, harga jual lebih tinggi dari harga beli).";

        $models = array_values(array_unique([
            config('services.gemini.model', 'gemini-4-hydrogen'),
            'gemini-3.8-flash',
            'gemini-3.5-flash-lite',
        ]));

        $response = null;
        $usedModel = $models[0];
        $lastError = null;

        foreach ($models as $model) {
            $usedModel = $model;

            try {
                $response = Http::timeout(20)
                    ->withHeaders(['x-goog-api-key' => config('services.gemini.key')])
                    ->post('https://generativelanguage.googleapis.com/v1/interactions', [
                        'model' => $model,
                        'store' => false,
                        'generation_config' => [
                            // Wajib 'low' agar respon cepat (2-4 detik) & tidak kena cURL timeout 28
                            'thinking_level' => 'low',
                        ],
                        'input' => [
                            [
                                'type' => 'user_input',
                                'content' => [
                                    ['type' => 'text', 'text' => $prompt],
                                    [
                                        'type' => 'image',
                                        'data' => $base64Image,
                                        'mime_type' => $imageFile->getMimeType(),
                                        // 'high' agar teks kecil/gramasi di kemasan terbaca tajam
                                        'resolution' => 'high',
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
                                    'unit' => ['type' => 'string', 'enum' => ['pcs', 'unit', 'box', 'buah', 'set', 'rim']],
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
                    ]);

                if ($response->successful()) {
                    break;
                }

                $lastError = 'HTTP ' . $response->status() . ' (' . $model . '): ' . ($response->json('error.message') ?? $response->body());

                // Jika error bukan sibuk/limit (misal 401/403 key salah), berhenti
                if (! in_array($response->status(), [429, 500, 503], true)) {
                    break;
                }
            } catch (\Throwable $e) {
                // Jika model ini timeout (cURL 28), otomatis lanjut ke model cadangan berikutnya!
                $lastError = $model . ': ' . $e->getMessage();
                $response = null;
                continue;
            }
        }

        if (! $response || ! $response->successful()) {
            Log::error('Gemini SmartScan Failed', ['error' => $lastError]);

            $detail = config('app.debug') && $lastError ? ' [' . $lastError . ']' : '';

            return response()->json([
                'message' => 'AI gagal memproses foto.' . $detail,
            ], 502);
        }

        $steps = $response->json('steps', []);
        $modelOutput = collect($steps)->last(fn ($step) => ($step['type'] ?? null) === 'model_output');
        $textPart = collect($modelOutput['content'] ?? [])->first(fn ($part) => ($part['type'] ?? null) === 'text');
        $data = json_decode($textPart['text'] ?? '{}', true) ?? [];

        $matchedCat = $categories->first(
            fn ($cat) => strtolower($cat->name) === strtolower($data['category'] ?? '')
        );
        $data['category_id'] = $matchedCat?->id;
        $data['model_used'] = $usedModel;

        return response()->json($data);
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