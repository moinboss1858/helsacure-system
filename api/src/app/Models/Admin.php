<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Admin represents an administrative user.  Although the API uses a
 * bearer token for authorization, storing admin credentials allows
 * you to change the password later and to return consistent
 * metadata.  The `AdminUserSeeder` populates an initial admin
 * account during deployment.
 */
class Admin extends Authenticatable
{
    use Notifiable;

    protected $guard = 'admin';

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];
}