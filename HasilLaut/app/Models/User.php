<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users'; // Memastikan nama tabel
    protected $primaryKey = 'id_users'; // <-- TAMBAHKAN BARIS INI

    protected $fillable = [
        'name',
        'username',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];
    public function kurirDetail()
    {
        return $this->hasOne(KurirDetail::class, 'users_id_users', 'id_users');
    }
}