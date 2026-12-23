<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inputaspirasi extends Model
{
    use HasFactory;

    protected $table = 'inputaspirasi';
    protected $primaryKey = 'IDPelaporan';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'NIS',
        'IDK',
        'Lokasi',
        'Ket',
        'Status',
        'Urgensi',
        'Foto',
        'TanggalLaporan',
        'LastStaffReadFeedbackID',
    ];

    protected $casts = [
        'TanggalLaporan' => 'datetime',
        'LastStaffReadFeedbackID' => 'integer',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'NIS', 'NIS');
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'IDK', 'IDK');
    }

    public function feedback()
    {
        return $this->hasMany(Aspirasi::class, 'IDPelaporan', 'IDPelaporan')->orderBy('IDFeedback', 'asc');
    }

    public function studentFeedback()
    {
        return $this->hasMany(Aspirasi::class, 'IDPelaporan', 'IDPelaporan')
            ->where('IDA', 1)
            ->orderBy('IDFeedback', 'asc');
    }

    public function staffFeedback()
    {
        return $this->hasMany(Aspirasi::class, 'IDPelaporan', 'IDPelaporan')
            ->where('IDA', 0)
            ->orderBy('IDFeedback', 'asc');
    }
}
