<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Siswa extends Model
{
    use HasFactory, Notifiable;

    protected $table = 'siswa';
    protected $primaryKey = 'NIS';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'NIS',
        'Nama',
        'Telepon',
        'TglLahir',
        'Kelas',
        'Password',
    ];

    protected $hidden = [
        'Password',
    ];

    protected $casts = [
        'Password' => 'hashed',
        'TglLahir' => 'date',
    ];
}
