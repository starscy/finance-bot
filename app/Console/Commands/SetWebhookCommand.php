<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SetWebhookCommand extends Command
{
    protected $signature = 'telegram:set-webhook {url?}';
    protected $description = 'Set Telegram bot webhook';

    public function handle()
    {
        $token = env('TELEGRAM_BOT_TOKEN');

        if (!$token) {
            $this->error('TELEGRAM_BOT_TOKEN not set in .env');
            return 1;
        }

        $url = $this->argument('url') ?? url('/api/telegram/webhook');

        $response = Http::post("https://api.telegram.org/bot{$token}/setWebhook", [
            'url' => $url,
        ]);

        if ($response->json('ok')) {
            $this->info('✅ Webhook set successfully!');
            $this->info("URL: {$url}");
        } else {
            $this->error('❌ Error: ' . $response->json('description'));
            return 1;
        }

        return 0;
    }
}
