<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use RuntimeException;

/**
 * Pelanggaran aturan bisnis yang ditolak oleh database (trigger/procedure/function).
 * Komponen basis data memakai SQLSTATE berawalan "AF", contoh AF001 = saldo tidak cukup.
 */
class BusinessRuleException extends RuntimeException
{
    public function __construct(string $message, public readonly string $sqlState = 'AF000', ?QueryException $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public static function fromQueryException(QueryException $exception): ?self
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());

        if (! str_starts_with($sqlState, 'AF')) {
            return null;
        }

        $detail = (string) ($exception->errorInfo[2] ?? $exception->getMessage());
        $firstLine = strtok($detail, "\n") ?: $detail;

        return new self(trim((string) preg_replace('/^ERROR:\s*/', '', $firstLine)), $sqlState, $exception);
    }

    /**
     * Menjalankan operasi database dan mengubah error aturan bisnis menjadi BusinessRuleException.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function guard(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (QueryException $exception) {
            throw self::fromQueryException($exception) ?? $exception;
        }
    }
}
