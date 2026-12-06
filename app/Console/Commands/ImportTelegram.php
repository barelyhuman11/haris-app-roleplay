<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ImportTelegram extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:telegram';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $path = storage_path('app/result.json');

        if (! file_exists($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $data = json_decode(file_get_contents($path), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error('Invalid JSON: ' . json_last_error_msg());

            return self::FAILURE;
        }

        $messages = $data['messages'] ?? [];
        $botId = 'user' . ($data['id'] ?? '');
        $formattedMessages = [];

        foreach ($messages as $message) {
            if (($message['type'] ?? '') !== 'message') {
                continue;
            }

            $text = $message['text'] ?? '';
            if (is_array($text)) {
                $text = implode('', array_map(
                    fn ($part) => is_string($part) ? $part : ($part['text'] ?? ''),
                    $text
                ));
            }

            if ($text === '' || str_contains($text, 'AI Usage:')) {
                continue;
            }

            $formattedMessages[] = [
                'role' => ($message['from_id'] ?? '') === $botId ? 'assistant' : 'user',
                'content' => $text,
            ];
        }

        $outputPath = storage_path('app/result-clean.json');
        file_put_contents($outputPath, json_encode($formattedMessages, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info('Saved ' . count($formattedMessages) . " messages to {$outputPath}.");

        return self::SUCCESS;
    }
}
