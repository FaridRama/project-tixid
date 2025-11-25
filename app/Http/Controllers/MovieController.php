<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Exports\MovieExport; // import class MovieExport
use Maatwebsite\Excel\Facades\Excel; // buat ngegenerate file excel
use Yajra\DataTables\Facades\DataTables;

class MovieController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $movies = Movie::all();
        return view('admin.movie.index', compact('movies'));
    }

    public function datatables()
    {
        // jika data yang diambil tidak ada relasi gunakan query() untuk menyiapkan, jika ada relasi gunakan wirh([]) : Movie::with(['schedules])
        // query() : menyiapkan query eloquent model untuk dipake di datatables
        $movie = Movie::query();
        // of() : mengambil query eloquent dari model yang akan diproses datanya
        return DataTables::of($movie)
            // memunculkan angka 1=dst di table
            ->addIndexColumn()
            // addColumn('', function) : membuat column, menyajikan data selain data asli dari db
            ->addColumn('imgPoster', function ($movie) {
                $imgUrl = asset('storage/' . $movie['poster']);
                return '<img src="' . $imgUrl . '" width="120">';
            })
            ->addColumn('activeBadge', function ($movie) {
                if ($movie['actived'] == 1) {
                    return '<span class="badge badge-success">Aktif</span>';
                } else {
                    return '<span class="badge badge-secondary">Non Aktif</span>';
                }
            })
            ->addColumn('btnActions', function ($movie) {
                $btnDetail = ' <button type="button" class="btn btn-secondary me-2" onclick=\'showModal(' . json_encode($movie) . ')\'>Detail</button>';

                $btnEdit = ' <a href="' . route('admin.movies.edit', $movie['id']) . '" class="btn btn-primary me-2">Edit</a>';

                $btnDelete = ' <form action="' . route('admin.movies.delete', $movie['id']) . '" method="POST">' .
                    csrf_field() .
                    method_field('DELETE') . '
                    <button type="submit" class="btn btn-danger">Hapus</button>
                    </form>';

                if ($movie['actived'] == 1) {
                    $btnDeactivate = '<form action="' . route('admin.movies.deactivate', $movie->id) . '" method="POST">' .
                        csrf_field() .
                        method_field('PATCH') . '
                        <button type="submit" class="btn btn-danger">Non Aktif</button>
                        </form>';
                } else {
                    $btnDeactivate = '';
                }

                return '<div class="d-flex gap-2">' . $btnDetail . $btnEdit . $btnDelete . $btnDeactivate . '</div>';
            })
            // daftarkan nama dari addColumn untuk dipanggil di JS datatables nya
            ->rawColumns(['imgPoster', 'activeBadge', 'btnActions'])
            // ubah query jadi json agar bisa di baca JS datatables
            ->make(true);
    }


    public function home()
    {
        // where() -> untuk mencari data. format yang digunakan where ('field', 'operator', 'value')
        // get() -> mengambil semua data hasil filter
        // first() -> mengambil 1 data pertama hasil filter
        // paginate() -> membagi data menjadi beberapa halaman
        // orderBy() -> untuk mengrutkan data. formatnya orderby ('field', 'type/asc|desc')
        // type ASC -> untuk mengurutkan dari A-Z, atau 0-9 atau dari data lama ke baru
        // type DESC -> untuk mengurutkan dari Z-A, atau 9-0 atau dari data baru ke lama
        // limit() -> mengambil data dengan jumlah tertentu formatnya limit(angka)
        $movies = Movie::where('actived', 1)->orderBy('created_at', 'desc')->limit(4)->get();
        return view('home', compact('movies'));
    }

    public function homeMovies(Request $request)
    {
        // pengambilan hasil data dari input form search
        $namaMovie = $request->search_movie;

        if ($namaMovie != "") {
            // LIKE : mencari data yang mirip/mengandung teks yang diminta
            // % depan : mencari kata belakang, % belakang : mencari kata depan, % depan belakang mencari dari kata depan belakangx
            $movies = Movie::where('title', 'LIKE', '%' . $namaMovie . '%')->where('actived', 1)->orderBy('created_at', 'DESC')->get();
        } else {
            $movies = Movie::where('actived', 1)->orderBy('created_at', 'desc')->get();
        }
        return view('movies', compact('movies'));
    }

     public function movieSchedule($movie_id, Request $request)
    {
        // sortir harga query params
        $sortirHarga = $request->sortirHarga; // mengambil ? bisa dengan Request $request
        if ($sortirHarga) {
            // with(['namarelasi' => function($q) {...}]) : melakukan filter di relasi
            $movie = Movie::where('id', $movie_id)->with(['schedules' => function ($q) use ($sortirHarga) {
                // $q mewakilkan query yang artinya model scedule
                // karna $sortirHarga ada di luar function($q) jadi import pake use()
                $q->orderBy('price', $sortirHarga);
            }, 'schedules.cinema'])->first();
        } else {
            $movie = Movie::where('id', $movie_id)->with(['schedules', 'schedules.cinema'])->first();
        }

        // sortir alfabet collection
        $sortirAlfabet = $request->sortirAlfabet;
        if ($sortirAlfabet == 'ASC') {
            // karena alfabet dari name di cinema, cinema di 'schedule.cinema' (cinema relasi ke dua) jadi gunakan collection untuk urutkannya
            // $movie->schedules : mengambil data dari $movie diatas bagian data schedules nya
            $movie->schedules = $movie->schedules->sortBy(function ($schedule) {
                return $schedule->cinema->name;
            })->values(); // ambil ulang data hasil sortir : values()
        } elseif ($sortirAlfabet == 'DESC') {
            $movie->schedules = $movie->schedules->sortByDesc(function ($schedule) {
                // sortByDesc : mengurutkan collection (hasil pengembalian data) secara DESC
                return $schedule->cinema->name;
            })->values(); // ambil ulang data hasil sortir : values()
        }
        return view('schedule.detail-film', compact('movie'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.movie.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // dd($request->all());
        $request->validate([
            'title' => 'required|min:3',
            'duration' => 'required',
            'genre' => 'required',
            'age_rating' => 'required|numeric|min:3',
            'director' => 'required',
            'description' => 'required|min:20',
            // mimes : menentukan ekstensi file yang diperbolehkan
            'poster' => 'required|mimes:jpeg,png,jpg,svg,webp',
        ], [
            'title.required' => 'Judul film wajib diisi',
            'title.min' => 'Judul film harus diisi minimal 3 karakter',
            'duration.required' => 'Durasi film wajib diisi',
            'genre.required' => 'Genre film wajib diisi',
            'age_rating.required' => 'Usia minimal penonton wajib diisi',
            'age_rating.numeric' => 'Usia minimal penonton harus berupa angka',
            'age_rating.min' => 'Usia penonton harus diisi dalam bentuk angka minimal 3 tahun',
            'director.required' => 'Sutradara wajib diisi',
            'description.required' => 'Sinopsis wajib diisi',
            'description.min' => 'Sinopsis film harus diisi minimal 20 karakter',
            'poster.required' => 'Gambar poster harus diupload',
            'poster.mimes' => 'Gambar poster harus diupload dengan tipe (jpeg/png/jpg/svg)',
        ]);

        // ambil file yang diupload
        $poster = $request->file('poster');
        // buat nama file yg akan disimpan di folder public/storage
        // nama dibuat baru dan unik untuk menhindari duplikasi file : <acak>->poster.jpg contoh nama barunya
        // getClientOriginalExtension() : untuk mengambil ekstensi file yang diupload
        $namaFile = 'poster-' . rand(1, 10) . "-poster." . $poster->getClientOriginalExtension();
        // simpan file yang diupload ke folder public/store
        // storeAs('namaFolder', 'namaFile', 'visibility/public')
        $path = $poster->storeAs('poster', $namaFile, 'public');

        $createData = Movie::create([
            'title' => $request->title,
            'duration' => $request->duration,
            'genre' => $request->genre,
            'age_rating' => $request->age_rating,
            'director' => $request->director,
            'description' => $request->description,
            'poster' => $path, // disimpan di db bagian alamat lokasi file
            'actived' => 1 // default aktif
        ]);

        if ($createData) {
            return redirect()->route('admin.movies.index')->with('success', 'Berhasil menambahkan data film baru!');
        } else {
            return redirect()->back()->with('error', 'Gagal menambahkan data film, coba lagi!');
        }
    }

    /**
     * Display the specified resource.
     */
    public function deactivate($id)
    {
        Movie::where('id', $id)->update([
            'actived' => 0
        ]);
        return redirect()->route('admin.movies.index')->with('success', 'Film berhasil dinonaktifkan');
    }


    /**
     * Display the specified resource.
     */
    public function show(Movie $movie)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $movie = Movie::find($id);
        return view('admin.movie.edit', compact('movie'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        // dd($request->all());
        $request->validate([
            'title' => 'required|min:3',
            'duration' => 'required',
            'genre' => 'required',
            'age_rating' => 'required|numeric|min:3',
            'director' => 'required',
            'description' => 'required|min:20',
            // mimes : menentukan ekstensi file yang diperbolehkan
            'poster' => 'mimes:jpeg,png,jpg,svg,webp',
        ], [
            'title.required' => 'Judul film wajib diisi',
            'title.min' => 'Judul film harus diisi minimal 3 karakter',
            'duration.required' => 'Durasi film wajib diisi',
            'genre.required' => 'Genre film wajib diisi',
            'age_rating.required' => 'Usia minimal penonton wajib diisi',
            'age_rating.numeric' => 'Usia minimal penonton harus berupa angka',
            'age_rating.min' => 'Usia penonton harus diisi dalam bentuk angka minimal 3 tahun',
            'director.required' => 'Sutradara wajib diisi',
            'description.required' => 'Sinopsis wajib diisi',
            'description.min' => 'Sinopsis film harus diisi minimal 20 karakter',
            'poster.required' => 'Gambar poster harus diupload',
            'poster.mimes' => 'Gambar poster harus diupload dengan tipe (jpeg/png/jpg/svg)',
        ]);

        // ambil data sebelummnya
        $movie = Movie::find($id);
        // cek jika ada poster baru
        if ($request->file('poster')) {
            // ambil lokasi poster lama : storage_path()
            $posterSebelumnya = storage_path('app/public/' . $movie->poster);
            // cek jika file ada di folder storage : file_exists()
            if (file_exists($posterSebelumnya)) {
                // hapus file lama : unlink()
                unlink($posterSebelumnya);
            }

            // ambil file yang diupload
            $poster = $request->file('poster');
            // buat nama file yg akan disimpan di folder public/storage
            // nama dibuat baru dan unik untuk menhindari duplikasi file : <acak>->poster.jpg contoh nama barunya
            // getClientOriginalExtension() : untuk mengambil ekstensi file yang diupload
            $namaFile = 'poster-' . rand(1, 10) . "-poster." . $poster->getClientOriginalExtension();
            // simpan file yang diupload ke folder public/store
            // storeAs('namaFolder', 'namaFile', 'visibility/public')
            $path = $poster->storeAs('poster', $namaFile, 'public');
        }

        $createData = Movie::where('id', $id)->update([
            'title' => $request->title,
            'duration' => $request->duration,
            'genre' => $request->genre,
            'age_rating' => $request->age_rating,
            'director' => $request->director,
            'description' => $request->description,
            // ?? ternary : (if, jika ada ambil) ?? (else, jika gaada gunakan yang disini)
            'poster' => $path ?? $movie['poster'], // disimpan di db bagian alamat lokasi file
            'actived' => 1 // default aktif
        ]);

        if ($createData) {
            return redirect()->route('admin.movies.index')->with('success', 'Berhasil mengedit data film!');
        } else {
            return redirect()->back()->with('error', 'Gagal menambahkan data film, coba lagi!');
        }
    }



    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $schedules = Schedule::where('movie_id', $id)->count();
        if ($schedules) {
            return redirect()->route('admin.movies.index')->with('error', 'Tidak dapat menghapus data bioskop! Data tertaut dengan jadwal tayang');

            $movie = Movie::find($id);
            if ($movie) {
                // ambil lokasi poster lama : storage_path()
                $posterSebelumnya = storage_path('app/public/' . $movie->poster);
                // cek jika file ada di folder storage : file_exists()
                if (file_exists($posterSebelumnya)) {
                    // hapus file lama : unlink()
                    unlink($posterSebelumnya);
                }
            }
        }


        Movie::where('id', $id)->delete();
        return redirect()->route('admin.movies.index')->with('success', 'Data film berhasil dihapus');
    }



    public function exportExcel()
    {
        // buat nama file yang akan di download
        $fileName = 'data-film.xlsx';
        // download() : untuk mendownload file
        // new MovieExport : memanggil class MovieExport
        return Excel::download(new MovieExport, $fileName);
    }

    public function trash()
    {
        $movieTrash = Movie::onlyTrashed()->get();
        return view('admin.movie.trash', compact('movieTrash'));
    }

    public function restore($id)
    {
        $movie = Movie::onlyTrashed()->find($id);
        $movie->restore();
        return redirect()->route('admin.movies.index')->with('success', 'Berhasil mengembalikan data!');
    }

    public function deletePermanent($id)
    {
        $movie = Movie::onlyTrashed()->find($id);
        if ($movie->poster) {
            // ambil lokasi poster lama : storage_path()
            $posterSebelumnya = storage_path('app/public/' . $movie->poster);
            // cek jika file ada di folder storage : file_exists()
            if (file_exists($posterSebelumnya)) {
                // hapus file lama : unlink()
                unlink($posterSebelumnya);
            }
        }
        $movie->forceDelete();
        return redirect()->back()->with('success', 'Berhasil menghapus seutuhnya!');
    }

    public function chart() {
        $movieActive = Movie::where('actived', 1)->count();
        $movieNonActive = Movie::where('actived', 0)->count();
        // yang diperlukan jumlah data, gunakan count untuk menghitungnya
        $data = [$movieActive, $movieNonActive];
        return response()->json([
            'data' => $data
        ]);
    }
}
