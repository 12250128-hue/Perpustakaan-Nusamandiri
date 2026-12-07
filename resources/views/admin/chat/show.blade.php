@extends('admin.layout.main')

@section('title', 'Chat dengan '.$member->nama)
@section('content')
    <div class="container-fluid">
        @if ($errors->hasBag('chat') && $errors->getBag('chat')->any())
            <div class="alert alert-danger" role="alert">
                {{ $errors->getBag('chat')->first() }}
            </div>
        @endif

        <div class="card">
            <div class="card-header">
                <strong>{{ $member->nama }}</strong>
                <span class="text-muted">({{ $member->email }})</span>
            </div>
            <div class="card-body">
                <div class="border rounded p-3 mb-3" style="max-height: 55vh; overflow-y: auto;">
                    @forelse ($messages as $chatMessage)
                        <div class="mb-3">
                            <strong>
                                {{ $chatMessage->sender_id === $member->id ? $member->nama : ($chatMessage->sender?->nama ?? 'Admin') }}
                            </strong>
                            <small class="text-muted">
                                {{ $chatMessage->created_at->format('d/m/Y H:i') }}
                            </small>
                            <p class="mb-0">{{ $chatMessage->message }}</p>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Belum ada pesan pada percakapan ini.</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('admin.transaksi.chat.store', $member) }}">
                    @csrf
                    <div class="form-group">
                        <label for="adminChatMessage">Balasan</label>
                        <textarea id="adminChatMessage" name="message" rows="3" maxlength="2000"
                            class="form-control @error('message', 'chat') is-invalid @enderror"
                            placeholder="Tulis balasan untuk anggota..." required>{{ old('message') }}</textarea>
                        @error('message', 'chat')
                            <span class="invalid-feedback" role="alert">{{ $message }}</span>
                        @enderror
                    </div>
                    <a href="{{ route('admin.transaksi.chat.index') }}" class="btn btn-outline-secondary">Kembali</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Kirim Balasan
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
