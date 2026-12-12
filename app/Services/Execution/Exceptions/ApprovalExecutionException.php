<?php

namespace App\Services\Execution\Exceptions;

use App\Enums\ActionStatus;
use RuntimeException;
use Throwable;

class ApprovalExecutionException extends RuntimeException
{
    public static function notExecutable(ActionStatus $status): self
    {
        return new self(
            'Aksi tidak dapat dieksekusi karena statusnya "'.$status->label().'".'
        );
    }

    public static function notRejectable(ActionStatus $status): self
    {
        return new self(
            'Aksi tidak dapat ditolak karena statusnya "'.$status->label().'".'
        );
    }

    public static function invalid(string $message): self
    {
        return new self($message);
    }

    public static function executionFailed(Throwable $exception): self
    {
        return new self(
            'Eksekusi gagal: '.$exception->getMessage(),
            0,
            $exception
        );
    }
}
