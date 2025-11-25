<?php

namespace App\Exports;

use App\Models\Promo;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PromoExport implements FromCollection, WithHeadings, WithMapping
{

    private $key = 0; // untuk menampilkan nomor urut data

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return Promo::all();
    }

    public function headings(): array // menentukan header/kolom di excel
    {
        return [
            'No',
            'Kode Promo',
            'Total Potongan',
        ];
    }

    public function map($promo): array // menentukan data yang akan ditampilkan di excel // $movie -> parameter yg berisi data movie
    {
        return [
            $this->key += 1, // menampilkan nomor urut data
            $promo->promo_code,
            ($promo->type == 'rupiah' ? 'Rp' : '') . number_format($promo->discount, 0, ',' , '.') . ($promo->type == 'percent' ? '%' : '' ),
        ];
    }

}
