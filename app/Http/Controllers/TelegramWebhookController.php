<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionParser;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    protected $parser;

    public function __construct(TransactionParser $parser)
    {
        $this->parser = $parser;
    }

    public function handle(Request $request)
    {
        $update = $request->all();

        // Проверяем, что это сообщение от пользователя
        if (!isset($update['message'])) {
            return response()->json(['status' => 'ok']);
        }

        $message = $update['message'];
        $chatId = $message['chat']['id'];
        $text = trim($message['text'] ?? '');
        $username = $message['from']['username'] ?? 'unknown';

        // Находим или создаём пользователя
        $user = User::firstOrCreate(
            ['telegram_id' => $chatId],
            [
                'name' => $message['from']['first_name'] ?? $username,
                'telegram_username' => $username,
                'email' => "tg_{$chatId}@temp.com", // временный email
            ]
        );

        // Обработка команд
        $response = match (true) {
            $text === '/start' => $this->handleStart(),
            $text === '/help' => $this->handleHelp(),
            str_starts_with($text, '/add') => $this->handleAdd($user, $text),
            $text === '/stats' || str_starts_with($text, '/stats ') => $this->handleStats($user, $text),
            default => "❌ Неизвестная команда.\n\n/help — список команд",
        };

        $this->sendMessage($chatId, $response);

        return response()->json(['status' => 'ok']);
    }

    private function handleStart(): string
    {
        return "🤖 *FinanceBot* — ваш личный финансовый трекер\n\n"
            . "📝 *Добавить расход:*\n"
            . "`/add 500 такси`\n\n"
            . "💰 *Добавить доход:*\n"
            . "`/add 30000 зарплата`\n\n"
            . "📊 *Статистика:*\n"
            . "`/stats` — за сегодня\n"
            . "`/stats week` — за неделю\n\n"
            . "❓ *Помощь:* /help";
    }

    private function handleHelp(): string
    {
        return "📖 *Доступные команды:*\n\n"
            . "💰 `/add [сумма] [описание]` — добавить трату\n"
            . "   Пример: `/add 500 кофе`\n\n"
            . "💵 Для дохода просто добавьте ключевое слово: `зп`, `зарплата`, `доход`\n"
            . "   Пример: `/add 50000 зарплата`\n\n"
            . "📊 `/stats` — статистика за сегодня\n"
            . "📊 `/stats week` — статистика за неделю\n"
            . "📊 `/stats month` — статистика за месяц\n\n"
            . "❓ `/help` — эта справка";
    }

    private function handleAdd(User $user, string $text): string
    {
        $parsed = $this->parser->parse($text);

        if (!$parsed) {
            return "❌ Неправильный формат.\n\n"
                . "Пример: `/add 500 такси`\n"
                . "Для дохода: `/add 30000 зарплата`";
        }

        // Ищем категорию по описанию (упрощённо)
        $category = Category::where('name', 'like', "%{$parsed['description']}%")
            ->orWhere('name', $parsed['type'] === 'income' ? 'Доход' : 'Прочее')
            ->first();

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'category_id' => $category?->id,
            'type' => $parsed['type'],
            'amount' => $parsed['amount'],
            'description' => $parsed['description'],
            'date' => Carbon::today(),
        ]);

        $typeEmoji = $parsed['type'] === 'expense' ? '💸 Расход' : '💰 Доход';
        $categoryName = $category?->name ?? ($parsed['type'] === 'income' ? 'Доход' : 'Разное');

        return "✅ *Добавлено!*\n\n"
            . "{$typeEmoji}: {$parsed['amount']} ₽\n"
            . "📂 Категория: {$categoryName}\n"
            . "📝 {$parsed['description']}";
    }

    private function handleStats(User $user, string $text): string
    {
        // Парсим период
        if (str_contains($text, 'week')) {
            $startDate = Carbon::now()->startOfWeek();
            $endDate = Carbon::now()->endOfWeek();
            $periodName = 'эта неделя';
        } elseif (str_contains($text, 'month')) {
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
            $periodName = 'этот месяц';
        } else {
            $startDate = Carbon::today();
            $endDate = Carbon::today();
            $periodName = 'сегодня';
        }

        // Получаем статистику
        $transactions = Transaction::where('user_id', $user->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();

        $totalIncome = $transactions->where('type', 'income')->sum('amount');
        $totalExpense = $transactions->where('type', 'expense')->sum('amount');
        $balance = $totalIncome - $totalExpense;

        if ($transactions->isEmpty()) {
            return "📊 За {$periodName} пока нет транзакций.\n\nДобавьте первую: `/add 500 такси`";
        }

        // Группировка по категориям (траты)
        $expensesByCategory = $transactions
            ->where('type', 'expense')
            ->groupBy(fn($t) => $t->category?->name ?? 'Без категории')
            ->map(fn($items) => $items->sum('amount'))
            ->sortDesc()
            ->take(5);

        $result = "📊 *Статистика за {$periodName}*\n\n"
            . "💰 Доходы: +{$totalIncome} ₽\n"
            . "💸 Расходы: -{$totalExpense} ₽\n"
            . "📈 Баланс: " . ($balance >= 0 ? "+{$balance}" : $balance) . " ₽\n\n";

        if ($expensesByCategory->isNotEmpty()) {
            $result .= "📂 *Основные траты:*\n";
            foreach ($expensesByCategory as $category => $amount) {
                $result .= "• {$category}: {$amount} ₽\n";
            }
        }

        return $result;
    }

    private function sendMessage(int $chatId, string $text)
    {
        $token = env('TELEGRAM_BOT_TOKEN');
        $url = "https://api.telegram.org/bot{$token}/sendMessage";

        $client = new \GuzzleHttp\Client();

        try {
            $client->post($url, [
                'json' => [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'Markdown',
                ],
                'timeout' => 3,
            ]);
        } catch (\Exception $e) {
            Log::error('Telegram send error: ' . $e->getMessage());
        }
    }
}
