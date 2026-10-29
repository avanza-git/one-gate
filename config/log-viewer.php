<?php

use Opcodes\LogViewer\Http\Middleware\AuthorizeLogViewer;

return [
    'middleware' => ['web', 'auth', 'verified', AuthorizeLogViewer::class],

    'api_middleware' => ['web', 'auth', 'verified', AuthorizeLogViewer::class],
];
