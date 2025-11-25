<?php

namespace App\Exports;

use App\Models\Movie;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
// class laravel untuk memanipulasi tanggal
use carbon\Carbon;

class MovieExport implements FromCollection, WithHeadings, WithMapping
{

    private $key = 0; // untuk menampilkan nomor urut data

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection() // menentukan data yang akan diexport
    {
        // mengambil semua data movie yang muncul di excel
        return Movie::all();
    }

    // memmunculkan data sesuai kolom di excel
    public function headings(): array // menentukan header/kolom di excel
    {
        return [
            'ID',
            'Judul Film',
            'Durasi',
            'Genre',
            'Sutradara',
            'Usia Minimal',
            'Poster',
            'Sinopsis',
        ];
    }

    public function map($movie): array // menentukan data yang akan ditampilkan di excel // $movie -> parameter yg berisi data movie
    {
        return [
            $this->key += 1, // menampilkan nomor urut data
            $movie->title,
            // format durasi (jam:menit), data asal : 01.30:00
            // parse() : mengambil data tanggal/jam yang akan dimanipulasi
            // format() : menentukan format data tanggal/jam
            Carbon::parse($movie->duration)->format('H') . " jam " . Carbon::parse($movie->duration)->format('i') . " menit",
            $movie->genre,
            $movie->director,
            // FORMAT : usia+ -> 17+
            $movie->age_rating . "+",
            // asset() : link buat liat gambar
            asset('storage/' . $movie->poster),
            $movie->description,

        ];
    }

}
