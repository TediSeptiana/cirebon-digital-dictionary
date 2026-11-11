<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class AdminUser extends Authenticatable
{
    protected $table = 'admin_users';
    public $timestamps = false; 

    protected $fillable = [
        'username',
        'password_hash',
    ];

    protected $hidden = [
        'password_hash',
    ];

    // Untuk membaca password saat login
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    // TAMBAHKAN INI: Untuk menyimpan password (rehashing) ke kolom yang benar
    public function setPasswordAttribute($value)
    {
        $this->attributes['password_hash'] = $value;
    }
}