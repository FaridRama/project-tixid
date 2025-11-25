<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Schedule extends Model
{
    // mendaftarkan softDeletes
    use SoftDeletes;

    // mendaftarkan detail data (column) agar data2 tsb bisa diisi
    protected $fillable = [
        'cinema_id',
        'movie_id',
        'hours',
        'price'
    ];

    // array : [], json : {}/"[]"
    // di migration support json, biar sii data jsonnya menggunakan format array, tambahkan :

    protected function casts(): array{
        return [
            'hours' => 'array'
        ];
    }

    // karna cinema posisi one, jadi tunggal
    public function cinema(){
        // karna schedule ada di posisi dua, gunakan belongsTo untuk menyambungkan
        return $this->belongsTo(Cinema::class);
    }

    public function movie(){
        return $this->belongsTo(Movie::class);
    }

    public function tickets() {
        return $this->hasMany(Ticket::class);
    }
}
