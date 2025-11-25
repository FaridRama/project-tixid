<?php

use App\Http\Controllers\CinemaController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MovieController::class, 'home'])->name('home');
Route::get('/movies/active', [MovieController::class, 'homeMovies'])->name('home.movies.active');
Route::get('/schedules/{movie_id}', [MovieController::class, 'movieSchedule'])->name('schedules.detail-film');

Route::middleware('isUser')->group(function () {
    Route::get('/schedules/{scheduleId}/hours/{hourId}/ticket', [TicketController::class, 'showSeats'])->name('schedules.show_seats');
    Route::prefix('/tickets')->name('tickets.')->group(function () {
        Route::get('/list', [TicketController::class, 'index'])->name('index');
        Route::post('/', [TicketController::class, 'store'])->name('store');
        Route::get('/{ticketId}/order', [TicketController::class, 'ticketOrderPage'])->name('order');
        // pembuatan barcode pembayaran
        Route::post('/barcode', [TicketController::class, 'createBarcode'])->name('barcode');
        // halaman yang menampilkan barcode pembayaran
        Route::get('/{ticketId}/payment', [TicketController::class, 'ticketPaymentPage'])->name('payment.page');
        Route::patch('/{ticketId}/payment/update', [TicketController::class, 'updateStatusTicket'])->name('payment.update');
        Route::get('/{ticketId}', [TicketController::class, 'show'])->name('show');
        Route::get('/{ticketId}/export/pdf', [TicketController::class, 'exportPdf'])->name('export.pdf');
    });
});

// menu "bioskop" pada navbar user
Route::get('/cinemas/list', [CinemaController::class, 'cinemaList'])->name('cinemas.list');
Route::get('/cinemas/{cinema_id}/schedules', [CinemaController::class, 'cinemaSchedule'])->name('cinemas.schedule');

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/signup', function () {
    return view('auth.signup');
})->name('signup');

// httpmethod
// get : untuk menampilkan halaman
// post : untuk menambahkan data baru
// patch/put : mengubah data
// delete : menghapus data

Route::post('signup', [UserController::class, 'register'])->name('signup.register'); //untuk memproses
Route::post('login', [UserController::class, 'loginAuth'])->name('login.auth'); //untuk memproses
Route::get('logout', [UserController::class, 'logout'])->name('logout'); //untuk memproses

// halaman khusus admin
// midleware() : memanggil middleware yang akan digunakan
// group() : mengelompokan route agar mengikuti sifat sebelumnya
// prefix() -> awalan path. agar /admin ditulis 1 kali tapi digunakan berkali kali
Route::middleware('isAdmin')->prefix('/admin')->name('admin.')->group(function () {
    Route::get('/tickets/chart', [TicketController::class, 'dataChart'])->name('tickets.chart');
    // admin dashboard disimpan di group middleware agar dapat menggunakan middleware tsb
    Route::get('/dashboard', function () {
        return view('admin.dashboard');
    })->name('dashboard');

    // data bioskop
    Route::prefix('/cinemas')->name('cinemas.')->group(function () {
        Route::get('/datatables', [CinemaController::class, 'datatables'])->name('datatables'); //menampilkan banyak data kalau show menampilkan 1 data
        // ambil banyak data : index
        Route::get('/', [CinemaController::class, 'index'])->name('index');
        // resource create (function create controller) untuk memunculkan form tambah data
        Route::get('/create', [CinemaController::class, 'create'])->name('create');
        // resource store (function store controller) untuk memproses form tambah data
        Route::post('/store', [CinemaController::class, 'store'])->name('store');
        // {id} -> parameter placeholder, mengirim data ke controller, digunakan ketika akan mengambil data spesifik
        Route::get('/edit/{id}', [CinemaController::class, 'edit'])->name('edit');
        // put : proses data update data
        Route::put('/update/{id}', [CinemaController::class, 'update'])->name('update');
        // delete : menghapus data
        Route::delete('/destroy/{id}', [CinemaController::class, 'destroy'])->name('delete');
        Route::get('/export', [CinemaController::class, 'exportExcel'])->name('export'); //memproses export data
        Route::get('/trash', [CinemaController::class, 'trash'])->name('trash');
        Route::patch('/restore/{id}', [CinemaController::class, 'restore'])->name('restore');
        Route::delete('/delete-permanent/{id}', [CinemaController::class, 'deletePermanent'])->name('delete_permanent');
    });

    // data user
    Route::prefix('/users')->name('users.')->group(function () {
        Route::get('/datatables', [UserController::class, 'datatables'])->name('datatables');
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/store', [UserController::class, 'store'])->name('store');
        Route::get('/edit/{id}', [UserController::class, 'edit'])->name('edit');
        Route::put('/update/{id}', [UserController::class, 'update'])->name('update');
        Route::delete('/destroy/{id}', [UserController::class, 'destroy'])->name('delete');
        Route::get('/export', [UserController::class, 'exportExcel'])->name('export'); //memproses export data
        Route::get('/trash', [UserController::class, 'trash'])->name('trash');
        Route::patch('/restore/{id}', [UserController::class, 'restore'])->name('restore');
        Route::delete('/delete-permanent/{id}', [UserController::class, 'deletePermanent'])->name('delete_permanent');
    });

    // film
    Route::prefix('/movies')->name('movies.')->group(function () {
        Route::get('/chart', [MovieController::class, 'chart'])->name('chart'); 
        Route::get('/datatables', [MovieController::class, 'datatables'])->name('datatables'); //menampilkan banyak data kalau show menampilkan 1 data
        Route::get('/', [MovieController::class, 'index'])->name('index'); //menampilkan banyak data kalau show menampilkan 1 data
        Route::get('/create', [MovieController::class, 'create'])->name('create'); //menampilkan form
        Route::post('/store', [MovieController::class, 'store'])->name('store'); //memproses nambah data
        Route::patch('/deactivate/{id}', [MovieController::class, 'deactivate'])->name('deactivate'); //memproses nonaktifkan data
        Route::delete('/destroy/{id}', [MovieController::class, 'destroy'])->name('delete'); //memproses hapus data
        Route::get('/edit/{id}', [MovieController::class, 'edit'])->name('edit'); //menampilkan form edit data
        Route::put('/update/{id}', [MovieController::class, 'update'])->name('update'); //memproses update data
        Route::get('/export', [MovieController::class, 'exportExcel'])->name('export'); //memproses export data
        Route::get('/trash', [MovieController::class, 'trash'])->name('trash');
        Route::patch('/restore/{id}', [MovieController::class, 'restore'])->name('restore');
        Route::delete('/delete-permanent/{id}', [MovieController::class, 'deletePermanent'])->name('delete_permanent');
    });
});

// halaman khusus staff
Route::middleware('isStaff')->prefix('/staff')->name('staff.')->group(function () {
    Route::get('/dashboard', function () {
        return view('staff.dashboard');
    })->name('dashboard');

    // data promo
    Route::prefix('/promos')->name('promos.')->group(function () {
        Route::get('/datatables', [PromoController::class, 'datatables'])->name('datatables');
        Route::get('/', [PromoController::class, 'index'])->name('index');
        Route::get('/create', [PromoController::class, 'create'])->name('create');
        Route::post('/store', [PromoController::class, 'store'])->name('store');
        Route::get('/edit/{promo}', [PromoController::class, 'edit'])->name('edit');
        Route::put('/update/{promo}', [PromoController::class, 'update'])->name('update');
        Route::delete('/destroy/{promo}', [PromoController::class, 'destroy'])->name('delete');
        Route::get('/export', [PromoController::class, 'exportExcel'])->name('export'); //memproses export data
        Route::get('/trash', [PromoController::class, 'trash'])->name('trash');
        Route::patch('/restore/{id}', [PromoController::class, 'restore'])->name('restore');
        Route::delete('/delete-permanent/{id}', [PromoController::class, 'deletePermanent'])->name('delete_permanent');
    });

    // jadwal tayang
    Route::prefix('/schedules')->name('schedules.')->group(function () {
        Route::get('/datatables', [ScheduleController::class, 'datatables'])->name('datatables');
        Route::get('/', [ScheduleController::class, 'index'])->name('index');
        Route::post('store', [ScheduleController::class, 'store'])->name('store');
        Route::get('/edit/{id}', [ScheduleController::class, 'edit'])->name('edit');
        Route::patch('/update/{id}', [ScheduleController::class, 'update'])->name('update');
        Route::delete('/destroy/{id}', [ScheduleController::class, 'destroy'])->name('delete');
        Route::get('/trash', [ScheduleController::class, 'trash'])->name('trash');
        Route::patch('/restore/{id}', [ScheduleController::class, 'restore'])->name('restore');
        Route::delete('/delete-permanent/{id}', [ScheduleController::class, 'deletePermanent'])->name('delete_permanent');
        Route::get('/export', [ScheduleController::class, 'exportExcel'])->name('export'); //memproses export data
    });
});
