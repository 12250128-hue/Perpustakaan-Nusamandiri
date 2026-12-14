<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $fillable = [
        'nama',
        'alamat',
        'email',
        'image',
        'password',
        'role_id',
        'is_active',
    ];

    public function keranjang(): HasMany
    {
        return $this->hasMany(Temp::class, 'id_user');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'user_id');
    }

    public function pinjaman(): HasMany
    {
        return $this->hasMany(Pinjam::class, 'id_user');
    }

    public function wishlist(): HasMany
    {
        return $this->hasMany(Wishlist::class, 'user_id');
    }

    public function ulasan(): HasMany
    {
        return $this->hasMany(Ulasan::class, 'user_id');
    }

    public function totalWishlist(): int
    {
        return $this->wishlist()->count();
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'member_id');
    }

    public function reservasi(): HasMany
    {
        return $this->hasMany(ReservasiBuku::class, 'user_id');
    }

    public function hasOverdueOrUnpaidFine(): ?string
    {
        if (! Schema::hasTable('pinjam') || ! Schema::hasTable('pinjam_detail')) {
            return null;
        }

        $overdueCount = PinjamDetail::query()
            ->where('status', 'Pinjam')
            ->whereNotNull('tgl_kembali')
            ->where('tgl_kembali', '<', now())
            ->whereHas('pinjam', fn ($query) => $query->whereBelongsTo($this, 'anggota'))
            ->count();

        if ($overdueCount > 0) {
            return 'Anda memiliki buku yang sudah melewati batas pengembalian. Harap kembalikan terlebih dahulu.';
        }

        $returnedWithUnpaid = PinjamDetail::query()
            ->where('status', 'Kembali')
            ->where('denda_status', 'belum')
            ->whereHas('pinjam', fn ($query) => $query->whereBelongsTo($this, 'anggota'))
            ->get()
            ->filter(fn (PinjamDetail $detail): bool => (float) ($detail->totalDenda() ?? 0) > 0);

        if ($returnedWithUnpaid->isNotEmpty()) {
            $totalUnpaid = $returnedWithUnpaid->sum(fn (PinjamDetail $detail): float => (float) ($detail->totalDenda() ?? 0));
            $formatted = number_format($totalUnpaid, 0, ',', '.');

            return "Masih ada tunggakan denda belum lunas sebesar Rp{$formatted}. Harap selesaikan dengan petugas.";
        }

        return null;
    }

    /**
     * @return array<int, array{icon: string, color: string, title: string, url: string}>
     */
    public function memberNotifications(): array
    {
        if ((int) $this->role_id !== 2) {
            return [];
        }

        $notifications = [];

        if (Schema::hasTable('pinjam') && Schema::hasTable('pinjam_detail')) {
            $activeLoans = PinjamDetail::query()
                ->with('buku')
                ->where('status', 'Pinjam')
                ->whereHas('pinjam', fn ($query) => $query->whereBelongsTo($this, 'anggota'))
                ->get();

            foreach ($activeLoans as $loan) {
                if ($loan->tgl_kembali === null) {
                    continue;
                }

                $titleBook = $loan->buku?->judul_buku ?? 'Buku';
                if ($loan->tgl_kembali->isPast()) {
                    $notifications[] = [
                        'icon' => 'fas fa-exclamation-triangle',
                        'color' => 'text-danger',
                        'title' => "Terlambat: {$titleBook} ({$loan->hariTerlambat()} hari)",
                        'url' => route('member.pinjam.index'),
                    ];
                } elseif ($loan->tgl_kembali->diffInHours(now(), false) >= -24) {
                    $notifications[] = [
                        'icon' => 'fas fa-clock',
                        'color' => 'text-warning',
                        'title' => "Segera jatuh tempo: {$titleBook}",
                        'url' => route('member.pinjam.index'),
                    ];
                }
            }

            $unpaidCount = PinjamDetail::query()
                ->where('status', 'Kembali')
                ->where('denda_status', 'belum')
                ->whereHas('pinjam', fn ($query) => $query->whereBelongsTo($this, 'anggota'))
                ->get()
                ->filter(fn (PinjamDetail $detail): bool => (float) ($detail->totalDenda() ?? 0) > 0)
                ->count();

            if ($unpaidCount > 0) {
                $notifications[] = [
                    'icon' => 'fas fa-money-bill-wave',
                    'color' => 'text-danger',
                    'title' => "Ada {$unpaidCount} tunggakan denda belum lunas",
                    'url' => route('member.pinjam.riwayat'),
                ];
            }
        }

        if (Schema::hasTable('reservasi_buku')) {
            $readyReservations = $this->reservasi()
                ->with('buku')
                ->where('status', 'siap_diambil')
                ->get();

            foreach ($readyReservations as $reservasi) {
                $notifications[] = [
                    'icon' => 'fas fa-bell',
                    'color' => 'text-success',
                    'title' => 'Antrean tersedia: '.($reservasi->buku?->judul_buku ?? 'Buku'),
                    'url' => route('member.reservasi.index'),
                ];
            }
        }

        return $notifications;
    }

    public function totalKeranjang(): int
    {
        return $this->keranjang()->count();
    }

    public function totalBooking(): int
    {
        return BookingDetail::query()
            ->whereIn('booking_id', $this->bookings()->select('id'))
            ->count();
    }

    public function totalSedangPinjam(): int
    {
        return PinjamDetail::query()
            ->where('status', 'Pinjam')
            ->whereHas('pinjam', fn ($query) => $query->whereBelongsTo($this, 'anggota'))
            ->count();
    }

    public function totalRiwayatPinjam(): int
    {
        return PinjamDetail::query()
            ->whereHas('pinjam', fn ($query) => $query->whereBelongsTo($this, 'anggota'))
            ->count();
    }

    public function totalUnreadChatMessages(): int
    {
        $messages = ChatMessage::query()->whereNull('read_at');

        if ($this->role_id === 1) {
            return $messages
                ->whereColumn('sender_id', 'member_id')
                ->count();
        }

        return $messages
            ->whereBelongsTo($this, 'member')
            ->where(fn ($query) => $query
                ->whereNull('sender_id')
                ->orWhere('sender_id', '!=', $this->id))
            ->count();
    }
}
