<?php

namespace App\Services\Agent\Exceptions;

use RuntimeException;

class CopilotCancelledException extends RuntimeException
{
    public function __construct(string $message = 'Permintaan ke Solve dihentikan oleh pengguna.')
    {
        parent::__construct($message);
    }
}
