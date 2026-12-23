<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kategori extends Model
{
    use HasFactory;

    protected $table = 'kategori';
    protected $primaryKey = 'IDK';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'Ket_Kategori',
    ];

    public function reports()
    {
        return $this->hasMany(Inputaspirasi::class, 'IDK', 'IDK');
    }
}
