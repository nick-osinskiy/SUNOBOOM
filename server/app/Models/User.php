<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

final class User extends Authenticatable
{
    public $timestamps = false;
    protected $fillable = ['email', 'password'];
    protected $hidden = ['password'];
    protected $casts = ['is_admin' => 'boolean', 'is_owner' => 'boolean'];
}
