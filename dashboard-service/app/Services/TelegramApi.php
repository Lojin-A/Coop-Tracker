<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramApi
{
        public function send($message, $chatId = null)
    {
        $token  = config('services.telegram.token');
        $chatId = $chatId ?: config('services.telegram.chat_id');

        if (! $token || ! $chatId) {
            return false;
        }

        try {
            $response = Http::timeout(10)
                ->post('https://api.telegram.org/bot' . $token . '/sendMessage', [
                    'chat_id' => $chatId,
                    'text'    => $message,
                ]);

            return $response->successful();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('telegram send failed: ' . $e->getMessage());

            return false;
        }
    }
}