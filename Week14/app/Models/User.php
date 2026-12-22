<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Model User - Modul Backend & JWT Security (Week 11)
 * Merepresentasikan akun pengguna / operator Cepatik pada tabel `users`.
 */
class User extends Authenticatable
{
    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'kiosk_slug',
    ];

    protected $hidden = [
        'password',
    ];
}
