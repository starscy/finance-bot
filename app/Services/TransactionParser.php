<?php

namespace App\Services;

class TransactionParser
{
    /**
     * Парсит сообщение типа "/add 500 такси"
     * Возвращает ['amount' => 500, 'description' => 'такси', 'type' => 'expense']
     */
    public function parse(string $text): ?array
    {
        // Убираем команду /add
        $text = preg_replace('/^\/add\s+/i', '', trim($text));

        // Ищем сумму (первое число)
        if (!preg_match('/(\d+(?:\.\d{1,2})?)/', $text, $amountMatch)) {
            return null;
        }

        $amount = (float) $amountMatch[1];
        $description = trim(preg_replace('/\d+(?:\.\d{1,2})?/', '', $text));

        // Определяем тип: если в описании есть "зп", "зарплата", "доход" - то income
        $incomeKeywords = ['зп', 'зарплат', 'доход', 'преми', 'з/п', 'salary', 'income'];
        $type = 'expense';

        foreach ($incomeKeywords as $keyword) {
            if (stripos($description, $keyword) !== false) {
                $type = 'income';
                break;
            }
        }

        return [
            'amount' => $amount,
            'description' => $description ?: 'Без описания',
            'type' => $type,
        ];
    }
}
