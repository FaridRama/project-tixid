<?php

namespace App\Exports;

use App\Models\Cinema;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CinemaExport implements FromCollection, WithHeadings, WithMapping
{

    private $key = 0; // untuk menampilkan nomor urut data

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return Cinema::all();
    }

    public function headings(): array // menentukan header/kolom di excel
    {
        return [
            'No',
            'Nama Bioskop',
            'Lokasi',
        ];
    }

    public function map($cinema): array // menentukan data yang akan ditampilkan di excel // $movie -> parameter yg berisi data movie
    {
        return [
            $this->key += 1, // menampilkan nomor urut data
            $cinema->name,
            $cinema->location,
        ];
    }
}
