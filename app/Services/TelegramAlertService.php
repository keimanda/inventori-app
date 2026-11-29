<?php

namespace App\Services;

use App\Models\Item;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramAlertService
{
    public static function sendLowStockAlert(Item $item, string $actorName = 'Sistem'): void
    {
        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id');

        // Jika token Telegram belum diisi di .env, lewati dengan aman tanpa error
        if (! $token || ! $chatId) {
            return;
        }

        if ($item->stock > $item->minimum_stock) {
            return;
        }

        $text = "⚠️ *PERINGATAN STOK MENIPIS — Stockify POS*\n\n"
              . "Barang: *{$item->name}*\n"
              . "Kode: `{$item->item_code}`\n"
              . "Sisa Stok: *{$item->stock} {$item->unit}* (Min: {$item->minimum_stock})\n"
              . "Dicatat oleh: {$actorName}\n"
              . "Waktu: " . now()->format('d/m/Y H:i');

        try {
            Http::timeout(5)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'Markdown',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Telegram Alert gagal terkirim', ['error' => $e->getMessage()]);
        }
    }
}