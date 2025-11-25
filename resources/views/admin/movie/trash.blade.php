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
                <a href="{{ route('admin.movies.index') }}" class="btn btn-secondary">Kembali</a>
            </div>
            <h5>Data Film</h5>
            <table class="table table-bordered">
                <tr>
                    <th>#</th>
                    <th class="text-center">Poster</th>
                    <th class="text-center">Judul Film</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
                @foreach ($movieTrash as $key => $item)
                    <tr>
                        <td class="text-center">{{ $key + 1 }}</td>
                        <td>
                            <img src="{{ asset('storage/' . $item->poster) }}" width="120"
                                alt="">
                        </td>
                        <td>{{ $item['title'] }}</td>
                        <td>
                            @if ($item['actived'] == 1)
                                <span class="badge bg-success">Aktif</span>
                            @else
                                <span class="badge bg-danger">Tidak Aktif</span>
                            @endif
                        </td>
                        <td class="d-flex">
                            <form action="{{ route('admin.movies.restore', $item->id) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-success ms-2">Kembalikan</button>
                            </form>
                            <form action="{{ route('admin.movies.delete_permanent', $item->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger ms-2">Hapus Permanen</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endsection
