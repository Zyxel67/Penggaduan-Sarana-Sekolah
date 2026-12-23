<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Admin extends Model
{
    use HasFactory, Notifiable;

    protected $table = 'admin';
    protected $primaryKey = 'IDA';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'Username',
        'Password',
        'Telp',
        'Email',
        'Hak',
    ];

    protected $hidden = [
        'Password',
    ];

    protected $casts = [
        'Password' => 'hashed',
    ];

    public function isAdmin(): bool
    {
        return $this->Hak === 'Admin';
    }

    public function isPetugas(): bool
    {
        return $this->Hak === 'Petugas';
    }
}
