<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use Illuminate\Http\Request;
use App\Exports\PromoExport; // import class MovieExport
use Maatwebsite\Excel\Facades\Excel; // buat ngegenerate file excel
use Yajra\DataTables\Facades\DataTables;

class PromoController extends Controller
{

    public function index()
    {
        $promos = Promo::all();
        return view('staff.promo.index', compact('promos'));
    }

    public function datatables()
    {
        // jika data yang diambil tidak ada relasi gunakan query() untuk menyiapkan, jika ada relasi gunakan wirh([]) : Movie::with(['schedules])
        // query() : menyiapkan query eloquent model untuk dipake di datatables
        $promo = Promo::query()->get();
        // of() : mengambil query eloquent dari model yang akan diproses datanya
        return DataTables::of($promo)
            // memunculkan angka 1=dst di table
            ->addIndexColumn()
            // addColumn('', function) : membuat column, menyajikan data selain data asli dari db
            ->addColumn('discount', function ($promo) {
                if ($promo->type == 'percent') {
                    return $promo->discount . '%';
                } else {
                    return 'Rp ' . number_format($promo->discount, 0, ',', '.');
                }
            })
            ->addColumn('btnActions', function ($promo) {
                $btnEdit = '<a href="' . route('staff.promos.edit', $promo['id']) . '" class="btn btn-secondary">Edit</a>';
                $btnDelete = '<form action="' . route('staff.promos.delete', $promo->id) . '" method="POST">' .
                    csrf_field() .
                    method_field('DELETE') . '
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>';

                return '<div class="d-flex gap-2">' . $btnEdit . $btnDelete . '</div>';
            })

            // daftarkan nama dari addColumn untuk dipanggil di JS datatables nya
            ->rawColumns(['btnActions'])
            // ubah query jadi json agar bisa di baca JS datatables
            ->make(true);
    }

    public function create()
    {
        return view('staff.promo.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'promo_code' => 'required|unique:promos,promo_code',
            'type'       => 'required|in:percent,rupiah',
            'discount'   => 'required|numeric|min:1',
        ]);

        // Validasi tambahan
        if ($request->type === 'percent' && $request->discount > 100) {
            return back()->withErrors(['discount' => 'Diskon dalam persen tidak boleh lebih dari 100'])->withInput();
        }

        if ($request->type === 'rupiah' && $request->discount < 1000) {
            return back()->withErrors(['discount' => 'Diskon dalam rupiah minimal Rp 1.000'])->withInput();
        }

        Promo::create([
            'promo_code' => $request->promo_code,
            'type'       => $request->type,
            'discount'   => $request->discount,
            'actived'    => 1
        ]);

        return redirect()->route('staff.promos.index')->with('success', 'Promo berhasil ditambahkan');
    }

    public function edit($id)
    {
        $promo = Promo::findOrFail($id);
        return view('staff.promo.edit', compact('promo'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'promo_code' => 'required|unique:promos,promo_code,' . $id,
            'discount' => 'required|numeric|min:1',
            'type' => 'required|in:percent,rupiah',
        ]);

        // Validasi tambahan sama kaya di store
        if ($request->type === 'percent' && $request->discount > 100) {
            return back()->withErrors(['discount' => 'Diskon dalam persen tidak boleh lebih dari 100'])->withInput();
        }

        if ($request->type === 'rupiah' && $request->discount < 1000) {
            return back()->withErrors(['discount' => 'Diskon dalam rupiah minimal Rp 1.000'])->withInput();
        }

        $promo = Promo::findOrFail($id);
        $promo->update([
            'promo_code' => $request->promo_code,
            'discount'   => $request->discount,
            'type'       => $request->type,
        ]);

        return redirect()->route('staff.promos.index')->with('success', 'Promo berhasil diperbarui');
    }


    public function destroy($id)
    {
        $promo = Promo::findOrFail($id);
        $promo->delete();
        return redirect()->route('staff.promos.index')->with('success', 'Promo berhasil dihapus');
    }

    public function trash()
    {
        $promoTrash = Promo::onlyTrashed()->get();
        return view('staff.promo.trash', compact('promoTrash'));
    }

    public function restore($id)
    {
        $promo = Promo::onlyTrashed()->find($id);
        $promo->restore();
        return redirect()->route('staff.promos.index')->with('success', 'Berhasil mengembalikan data!');
    }

    public function deletePermanent($id)
    {
        $promo = Promo::onlyTrashed()->find($id);
        $promo->forceDelete();
        return redirect()->back()->with('success', 'Berhasil menghapus seutuhnya!');
    }


    // export data promo ke excel
    public function exportExcel()
    {
        // buat nama file yang akan di download
        $fileName = 'data-promo.xlsx';
        // download() : untuk mendownload file
        // new PromoExport : memanggil class PromoExport
        return Excel::download(new PromoExport, $fileName);
    }
}
