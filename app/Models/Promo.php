<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Promo extends Model
{
    // mendaftarkan softDeletes
    use SoftDeletes;

    // mendaftarkan detail data (column) agar data2 tsb bisa diisi
    protected $fillable = [
        'promo_code',
        'discount',
        'type',
        'actived',
    ];

        public function tickets() {
        return $this->hasMany(Ticket::class);
    }
}
