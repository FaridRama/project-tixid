    @extends('tamplates.app')

    @section('content')
        <div class="container my-5">
            @if (Session::get('success'))
                <div class="alert alert-success">{{ Session::get('success') }}</div>
            @endif
            @if (Session::get('error'))
                <div class="alert alert-danger">{{ Session::get('error') }}</div>
            @endif
            <div class="d-flex justify-content-end">
                <a href="{{ route('admin.movies.export') }}" class="btn btn-secondary me-2">Export (.xlsx)</a>
                <a href="{{ route('admin.movies.trash') }}" class="btn btn-secondary me-2">Data Sampah</a>
                <a href="{{ route('admin.movies.create') }}" class="btn btn-success">Tambah Data</a>
            </div>
            <h5>Data Film</h5>
            <table class="table table-bordered" id="tableMovie">
                <tr>
                    <th>#</th>
                    <th class="text-center">Poster</th>
                    <th class="text-center">Judul Film</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </table>
            <!-- Modal -->
            <div class="modal fade" id="modalDetail" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h1 class="modal-title" id="modalDetail">Detail Film</h1>
                            <button type="button" class="btn-close" onclick="closeModal()" data-mdb-ripple-init
                                data-mdb-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" id="modalDetailBody">...</div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" onclick="closeModal()" data-mdb-ripple-init
                                data-mdb-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" data-mdb-ripple-init>Save changes</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection

    {{-- mengisi stacks --}}
    @push('script')
        <script>
            // inisialisasi datatables
            $(function() {
                $("#tableMovie").DataTable({
                    processing: true, // tanda load pas lagi proses data
                    serverSide: true, // data di proses di belakanng / controller
                    ajax: "{{ route('admin.movies.datatables') }}", // ambil data dari route ini
                    columns: [
                        // urutan <td>
                        { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                        { data: 'imgPoster', name: 'imgPoster', orderable: false, searchable: false },
                        { data: 'title', name: 'title', orderable: true, searchable: true },
                        { data: 'activeBadge', name: 'activeBadge', orderable: true, searchable: true },
                        { data: 'btnActions', name: 'btnActions', orderable: false, searchable: false },
                    ]
                })
            })


            let modalDetail = new bootstrap.Modal(document.querySelector('#modalDetail'));

            function showModal(item) {
                // item mengambil data film yang di klik dari di onclick
                // menyiapkan gambar dengan asset
                // kurawal dua kali : memanggil fungsi php, kurawal satu kali : memanggil variabel JS
                let image = "{{ asset('storage/') }}" + "/" + item.poster;
                // menyiapkan konten HTML yang akan ditambahkan ke dalam modal
                // backtip (diatas tab) : menulis string lebih dari 1 baris
                let content = `
                    <img src="${image}" width="120" class="d-block mx-auto my-3">
                    <ul>
                        <li>Judul : ${item.title}</li>
                        <li>Durasi : ${item.duration} menit</li>
                        <li>Genre : ${item.genre}</li>
                        <li>Sutradara : ${item.director}</li>
                        <li>Usia Minimal : <span class="badge badge-danger">${item.age_rating}</span></li>
                        <li>Sinopsis : ${item.description}</li>
                    </ul>
            `;
                // document.querySelector : mengambil element HTML, # berdasarkan id
                let modalDetailBody = document.querySelector('#modalDetailBody');
                // innerHTML simpan konten HTML yang dibuat diatas ke element HTML id="modalDetailBody"
                modalDetailBody.innerHTML = content;

                // munculkan modal bootstrap, modal yang idnya id="modalDetail"
                modalDetail.show();
            }

            function closeModal() {
                modalDetail.hide();
            }
        </script>
    @endpush
