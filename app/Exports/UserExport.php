<?php

namespace App\Exports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class UserExport implements FromCollection, WithHeadings, WithMapping
{

    private $key = 0; // untuk menampilkan nomor urut data

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return User::orderBy('role', 'asc')->get(); // mengurutkan data berdasarkan role
    }

    public function headings(): array // menentukan header/kolom di excel
    {
        return [
            'No',
            'Nama',
            'Email',
            'Role',
            'Tanggal Bergabung',
        ];
    }

    public function map($user): array // menentukan data yang akan ditampilkan di excel // $movie -> parameter yg berisi data movie
    {
        return [
            $this->key += 1, // menampilkan nomor urut data
            $user->name,
            $user->email,
            $user->role ,
            $user->created_at->format('d-m-Y'), // format tanggal 
        ];
    }

}
