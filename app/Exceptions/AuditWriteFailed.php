<?php

namespace App\Exceptions;

use RuntimeException;

class AuditWriteFailed extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The change could not be saved because its security audit record could not be written. Please try again.');
    }
}
