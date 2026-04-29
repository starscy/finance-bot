<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Telegram\Bot\Api;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Http\Request;

class BotPollCommand extends Command
{
    protected $signature = 'bot:poll';
    protected $description = 'Poll Telegram updates (no webhook needed)';

    public function handle()
    {
        $token = env('TELEGRAM_BOT_TOKEN');

        if (!$token) {
            $this->error('❌ TELEGRAM_BOT_TOKEN not found in .env file!');
            $this->info('Добавьте строку: TELEGRAM_BOT_TOKEN=ваш_токен');
            return 1;
        }

        $telegram = new Api($token);
        $lastUpdateId = 0;

        $this->info('✅ Бот запущен в режиме polling!');
        $this->info('👉 Напишите @' . $this->getBotUsername($telegram) . ' в Telegram');
        $this->info('👉 Или найдите бота по username');
        $this->info('👉 Отправьте команду /start');
        $this->info('');
        $this->info('🔄 Ожидание сообщений... (Ctrl+C для выхода)');
        $this->info('─────────────────────────────────────────────');

        while (true) {
            try {
                // Получаем новые сообщения
                $updates = $telegram->getUpdates([
                    'offset' => $lastUpdateId + 1,
                    'timeout' => 30,
                ]);

                foreach ($updates as $update) {
                    $lastUpdateId = $update->getUpdateId();

                    // Проверяем, что это сообщение от пользователя
                    if (!$update->has('message')) {
                        continue;
                    }

                    $message = $update->getMessage();
                    $chatId = $message->getChat()->getId();
                    $text = $message->getText() ?? '';
                    $username = $message->getFrom()->getFirstName() ?? 'User';

                    $this->info("📨 Получено от {$username}: {$text}");

                    // Отправляем запрос в ваш контроллер
                    $request = new Request();
                    $request->setMethod('POST');
                    $request->merge([
                        'message' => [
                            'chat' => ['id' => $chatId],
                            'text' => $text,
                            'from' => ['first_name' => $username]
                        ]
                    ]);

                    $controller = app(TelegramWebhookController::class);
                    $response = $controller->handle($request);

                    $this->info("✅ Ответ отправлен");
                }

            } catch (\Exception $e) {
                $this->error('❌ Ошибка: ' . $e->getMessage());
                sleep(5);
            }
        }
    }

    private function getBotUsername($telegram): string
    {
        try {
            $me = $telegram->getMe();
            return $me->getUsername();
        } catch (\Exception $e) {
            return 'вашего_бота';
        }
    }
}
