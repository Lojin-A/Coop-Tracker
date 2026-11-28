<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class TelegramApi
{
    public function send($message)
    {
        $token = config('services.telegram.token');

        if (! $token) {
            return false;
        }

        try {
            $response = Http::timeout(5)
                ->post('https://api.telegram.org/bot' . $token . '/sendMessage', [
                    'chat_id' => config('services.telegram.chat_id'),
                    'text'    => $message,
                ]);

            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }
}