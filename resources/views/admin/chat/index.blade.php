@extends('admin.layout.main')

@section('title', 'Chat Anggota')
@section('content')
    <div class="container-fluid">
        <div class="card">
            <div class="card-body table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Anggota</th>
                            <th>Email</th>
                            <th>Pesan Terakhir</th>
                            <th>Waktu</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($conversations as $conversation)
                            <tr>
                                <td>{{ $conversations->firstItem() + $loop->index }}</td>
                                <td>{{ $conversation->member->nama }}</td>
                                <td>{{ $conversation->member->email }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($conversation->message, 100) }}</td>
                                <td>{{ $conversation->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    <a href="{{ route('admin.transaksi.chat.show', $conversation->member) }}"
                                        class="btn btn-primary btn-sm">
                                        <i class="fas fa-comments"></i> Buka Chat
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center">Belum ada pesan dari anggota.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                {{ $conversations->links() }}
            </div>
        </div>
    </div>
@endsection
