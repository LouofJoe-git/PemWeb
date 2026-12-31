<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{

    protected $except = [
        'api/*',
        'cetak',
        'cetak.php',
        'orders',
        'admin',
        'admin.php',
        'admin/*',
    ];
}
