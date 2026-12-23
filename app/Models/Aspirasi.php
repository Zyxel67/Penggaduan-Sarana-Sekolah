<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Aspirasi extends Model
{
    use HasFactory;

    protected $table = 'aspirasi';
    protected $primaryKey = 'IDFeedback';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'IDPelaporan',
        'IDA',
        'Feedback',
        'Foto',
    ];

    protected $casts = [
        'IDA' => 'integer',
    ];

    public function report()
    {
        return $this->belongsTo(Inputaspirasi::class, 'IDPelaporan', 'IDPelaporan');
    }
}
