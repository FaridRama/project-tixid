<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Exports\UserExport; // import class UserExport
use Maatwebsite\Excel\Facades\Excel; // buat ngegenerate file excel
use Yajra\DataTables\Facades\DataTables;


class UserController extends Controller
{

    /**
     * Display a listing of the resource.
     */
    public function register(Request $request)
    {
        // request $request : mengambil value request/input dari form
        // dd() : debugging, cek data yang dikirim
        // dd($request->all());

        // validasi data
        $request->validate([
            // 'name_input' => 'validasi'
            'first_name' => 'required|min:3',
            'last_name' => 'required|min:3',
            // email : dns memastikan email valid
            'email' => 'required',
            'password' => 'required'
        ], [
            // custom pesan
            // format : 'name_input.validasi' => 'pesan error'
            'first_name.required' => 'Nama depan wajib diisi',
            'first_name.min' => 'Nama depan diisi minimal 3 karakter',
            'last_name.required' => 'Nama belakang wajib diisi',
            'last_name.min' => 'Nama belakang diisi minimal 3 karakter',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Email diisi dengan data valid',
            'password.required' => 'Password wajib diisi'
        ]);

        // eloquent (fungsi model) tambah data baru : create([])
        $createData = User::create([
            // 'column' => $request->name_input
            'name' => $request->first_name . ' ' . $request->last_name,
            'email' => $request->email,
            // enkripsi data : merubah karakter acak, tidak ada yang bisa tau isi datanya : Hash::make()
            'password' => Hash::make($request->password),
            // role diisi langsung sebagai user agar tidak bisa menjadi admin/staff bagi pendata akun
            'role' => 'user'
        ]);

        if ($createData) {
            // redirect() perpindahan halaman, route() nama route yang akan di panggil
            // with() mengirim data session, biasanya untuk notifikasi
            return redirect()->route('login.auth')->with('success', 'Berhasil membuat akun. Silahkan login!');
        } else {
            // back() kembali kehalaman sebelumnya yang dia akses
            return redirect()->back()->with('error', 'Gagal!. Silahkan coba lagi!');
        }
    }

    public function loginAuth(Request $request)
    {
        // validasi data
        $request->validate([
            // 'name_input' => 'validasi'
            'email' => 'required', //|email:dns
            'password' => 'required'
        ], [
            // custom pesan
            // format : 'name_input.validasi' => 'pesan error'
            'email.required' => 'Email wajib diisi',
            'password.required' => 'Password wajib diisi'
        ]);
        // menyimpan data yang akan diverifikasi
        $data = $request->only('email', 'password');
        // Auth::attempt() : verifikasi kecocokan email-pw atau username-pw
        if (Auth::attempt($data)) {
            // setelah berhasil login, dicek lagi terkait role nya untuk menentukan perpindahan halaman
            if (Auth::user()->role == 'admin') {
                return redirect()->route('admin.dashboard')->with('success', 'Berhasil login');
            } elseif (Auth::user()->role == 'staff') {
                return redirect()->route('staff.dashboard')->with('success', 'Berhasil login');
            } else {
                return redirect()->route('home')->with('success', 'Berhasil login');
            }
        } else {
            return redirect()->back()->with('error', 'Gagal! pastikan email dan password benar');
        }
    }

    public function logout()
    {
        // logout() : menghapus session login
        Auth::logout();
        return redirect()->route('home')->with('logout', 'Anda sudah logout! silahkan login kembali untuk akses lengkap');
    }

    public function index()
    {
        // hanya ambil admin & staff
        $users = User::whereIn('role', ['admin', 'staff'])->get();
        return view('admin.user.index', compact('users'));
    }

    public function datatables()
    {
        // jika data yang diambil tidak ada relasi gunakan query() untuk menyiapkan, jika ada relasi gunakan wirh([]) : Movie::with(['schedules])
        $user = User::whereIn('role', ['admin', 'staff'])->get();
        // of() : mengambil query eloquent dari model yang akan diproses datanya
        return DataTables::of($user)
            // memunculkan angka 1=dst di table
            ->addIndexColumn()
            // addColumn('', function) : membuat column, menyajikan data selain data asli dari db
            ->addColumn('role', function ($user) {
                return ucfirst($user->role); // ucfirst() : huruf pertama jadi kapital
            })
            ->addColumn('btnActions', function ($user) {
                $btnEdit = ' <a href="' . route('admin.users.edit', $user['id']) . '" class="btn btn-primary me-2">Edit</a>';
                $btnDelete = ' <form action="' . route('admin.users.delete', $user['id']) . '" method="POST">' .
                    csrf_field() .
                    method_field('DELETE') . '
                    <button type="submit" class="btn btn-danger">Hapus</button>
                    </form>';

                return '<div class="d-flex gap-2">'. $btnEdit . $btnDelete .'</div>';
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
        return view('admin.user.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|min:3',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
        ], [
            'name.required' => 'Nama lengkap wajib diisi',
            'name.min' => 'Nama lengkap minimal 3 karakter',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah terdaftar',
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 6 karakter',
        ]);

        $createData = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'staff', // default
        ]);

        if ($createData) {
            return redirect()->route('admin.users.index')
                ->with('success', 'Berhasil menambahkan pengguna baru');
        } else {
            return redirect()->back()
                ->with('error', 'Gagal menambahkan pengguna, coba lagi!');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $user = User::find($id);
        return view('admin.user.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|min:3',
            'email' => 'required|email',
            'password' => 'nullable|min:6', // password opsional
        ], [
            'name.required' => 'Nama lengkap wajib diisi',
            'name.min' => 'Nama lengkap minimal 3 karakter',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Email diisi dengan data valid',
            'password.min' => 'Password minimal 6 karakter',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role' => 'staff', // otomatis admin
        ];

        // update password hanya jika diisi
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $updateData = User::where('id', $id)->update($data);

        if ($updateData) {
            return redirect()->route('admin.users.index')->with('success', 'Berhasil mengubah data pengguna');
        } else {
            return redirect()->back()->with('error', 'Gagal! silahkan coba lagi');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        User::find($id)->delete(); // soft delete
        return redirect()->route('admin.users.index')->with('success', 'Berhasil menghapus pengguna');
    }

    // export data user ke excel
    public function exportExcel()
    {
        // buat nama file yang akan di download
        $fileName = 'data-user.xlsx';
        // download() : untuk mendownload file
        // new UserExport : memanggil class UserExport
        return Excel::download(new UserExport, $fileName);
    }

    public function trash()
    {
        $userTrash = User::onlyTrashed()->get();
        return view('admin.user.trash', compact('userTrash'));
    }

    public function restore($id)
    {
        $user = User::withTrashed()->find($id);
        $user->restore();
        return redirect()->route('admin.users.trash')->with('success', 'Bioskop berhasil direstore');
    }

    public function deletePermanent($id)
    {
        $user = User::onlyTrashed()->find($id);
        $user->forceDelete();
        return redirect()->back()->with('success', 'Berhasil menghapus seutuhnya!');
    }
}
