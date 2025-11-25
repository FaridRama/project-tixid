<?php

namespace App\Http\Controllers;

use App\Models\Cinema;
use App\Models\Schedule;
use Illuminate\Http\Request;
use App\Exports\CinemaExport; // import class CinemaExport
use Maatwebsite\Excel\Facades\Excel; // buat ngegenerate file excel
use Yajra\DataTables\Facades\DataTables;

class CinemaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $cinemas = Cinema::all();
        // Cinema::all() -> untuk mengambil semua data dari model Cinema
        // mengirim data dari controller ke blade/view -> compact()
        // isi compact sama dengan nama variable
        // orm -> object relational mapping
        // olequent -> eloquent
        return view('admin.cinema.index', compact('cinemas'));
    }

    public function datatables()
    {
        // jika data yang diambil tidak ada relasi gunakan query() untuk menyiapkan, jika ada relasi gunakan wirh([]) : Movie::with(['schedules])
        // query() : menyiapkan query eloquent model untuk dipake di datatables
        $cinema = Cinema::query();
        // of() : mengambil query eloquent dari model yang akan diproses datanya
        return DataTables::of($cinema)
            // memunculkan angka 1=dst di table
            ->addIndexColumn()
            // addColumn('', function) : membuat column, menyajikan data selain data asli dari db
            // ->addColumn('name', function ($cinema) {
            //     return $cinema->name;
            // })
            // ->addColumn('location', function ($cinema) {
            //     return $cinema->location;
            // })
            ->addColumn('btnActions', function ($cinema) {
                $btnEdit = '<a href="' . route('admin.cinemas.edit', $cinema['id']) . '" class="btn btn-secondary">Edit</a>';
                $btnDelete = '<form action="' . route('admin.cinemas.delete', $cinema->id) . '" method="POST">' .
                    csrf_field() .
                    method_field('DELETE') . '
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>';

                return '<div class="d-flex gap-2">' . $btnEdit . $btnDelete .'</div>';
            })

            // daftarkan nama dari addColumn untuk dipanggil di JS datatables nya
            ->rawColumns(['btnActions'])
            // ubah query jadi json agar bisa di baca JS datatables
            ->make(true);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.cinema.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'location' => 'required|min:10',
        ], [
            'name.required' => 'Nama bioskop wajib diisi',
            'location.required' => 'Lokasi bioskop wajib diisi',
            'location.min' => 'Lokasi bioskop minimal 10 karakter',
        ]);
        $createData = Cinema::create([
            'name' => $request->name,
            'location' => $request->location,
        ]);

        if ($createData) {
            return redirect()->route('admin.cinemas.index')->with('success', 'Data bioskop berhasil ditambahkan');
        } else {
            return redirect()->back()->with('error', 'Gagal! silahkan coba lagi');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Cinema $cinema)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        // edit($id) -> $id diambil dari route
        $cinema = Cinema::find($id);
        // find() -> untuk mengambil data berdasarkan id
        return view('admin.cinema.edit', compact('cinema'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required',
            'location' => 'required|min:10',
        ], [
            'name.required' => 'Nama bioskop wajib diisi',
            'location.required' => 'Lokasi bioskop wajib diisi',
            'location.min' => 'Lokasi bioskop harus diisi minimal 10 karakter',
        ]);
        // where() -> untuk mencari data. format where('nama_column', 'value')
        // sebelum update() wajib ada where() untuk mencari data yang akan di updatenya
        $updateData = Cinema::where('id', $id)->update([
            'name' => $request->name,
            'location' => $request->location,
        ]);
        if ($updateData) {
            return redirect()->route('admin.cinemas.index')->with('success', 'Data bioskop berhasil diupdate');
        } else {
            return redirect()->back()->with('error', 'Gagal! silahkan coba lagi');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $schedules = Schedule::where('cinema_id', $id)->count();
        if ($schedules) {
            return redirect()->route('admin.cinemas.index')->with('error', 'Tidak dapat menghapus data bioskop! Data tertaut dengan jadwal tayang');
        }
        // sebelum dihapus di cari dulu datanya pake where
        Cinema::where('id', $id)->delete();
        return redirect()->route('admin.cinemas.index')->with('success', 'Data bioskop berhasil dihapus');
    }

    // export data bioskop ke excel
    public function exportExcel()
    {
        // buat nama file yang akan di download
        $fileName = 'data-bioskop.xlsx';
        // download() : untuk mendownload file
        // new CinemaExport : memanggil class CinemaExport
        return Excel::download(new CinemaExport, $fileName);
    }

    public function trash()
    {
        $cinemaTrash = Cinema::onlyTrashed()->get();
        return view('admin.cinema.trash', compact('cinemaTrash'));
    }

    public function restore($id)
    {
        $cinema = Cinema::withTrashed()->find($id);
        $cinema->restore();
        return redirect()->route('admin.cinemas.trash')->with('success', 'Bioskop berhasil direstore');
    }

    public function deletePermanent($id)
    {
        $cinema = Cinema::onlyTrashed()->find($id);
        $cinema->forceDelete();
        return redirect()->back()->with('success', 'Berhasil menghapus seutuhnya!');
    }

    public function cinemaList() {
        $cinemas = Cinema::all();
        return view('schedule.cinemas', compact('cinemas'));
    }

    public function cinemaSchedule($cinema_id){
        // whereHas('namarelasi', function($q) {...} : argumen 1 (nama relasi) wajib, argumen 2 (func untuk filter pada relasi) optional
        // whereHas('namarelasi') -> Movie::whereHas('schedules') mengambil data film hanya yang memiliki relasi (memiliki data) schedules
        // whereHas('namarelasi', function($q) {...}) -> schedule::whereHas('movie', function($q) {$q->where('actived', 1); }) mengamnbil data schedules hanya yang memiliki relasi (memiliki data) movie dan nilai actived pada movienya 1
        $schedules = Schedule::where('cinema_id', $cinema_id)->with('movie')->whereHas('movie', function($q) {
            $q->where('actived', 1);
        })->get();
        return view('schedule.cinema-schedules', compact('schedules'));
    }
}
