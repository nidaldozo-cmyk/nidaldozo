<?php

class Logger
{
    public static function info(string $message, array $context = []): void
    {
        self::write('info', 'INFO', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('error', 'ERROR', $message, $context);
    }

    private static function write(string $fileName, string $level, string $message, array $context): void
    {
        $logDirectory = __DIR__ . '/../logs';

        if (!is_dir($logDirectory)) {
            mkdir($logDirectory, 0777, true);
        }

        $timestamp = date('Y-m-d H:i:s');
        $message = str_replace(["\r", "\n"], ' ', $message);
        $jsonContext = json_encode($context, JSON_UNESCAPED_SLASHES);

        if ($jsonContext === false) {
            $jsonContext = '{}';
        }

        $entry = sprintf('[%s] [%s] %s %s' . PHP_EOL, $timestamp, $level, $message, $jsonContext);
        file_put_contents(
            $logDirectory . '/' . $fileName . '.log',
            $entry,
            FILE_APPEND | LOCK_EX
        );
    }
}
