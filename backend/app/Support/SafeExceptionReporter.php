<?php

namespace App\Support;

use Throwable;

class SafeExceptionReporter
{
    public static function write(Throwable $exception): void
    {
        $details = [];

        do {
            $sqlState = preg_match('/SQLSTATE\[([A-Z0-9]{5})\]/', $exception->getMessage(), $matches)
                ? " SQLSTATE={$matches[1]}"
                : '';
            $details[] = sprintf(
                '%s%s at %s:%d',
                $exception::class,
                $sqlState,
                basename($exception->getFile()),
                $exception->getLine(),
            );
            $exception = $exception->getPrevious();
        } while ($exception !== null);

        // Pesan dan trace mentah dapat memuat DB_URL, token, atau kata sandi.
        @file_put_contents('php://stderr', '[PiketYuk] '.implode(' caused by ', $details)."\n");
    }
}
