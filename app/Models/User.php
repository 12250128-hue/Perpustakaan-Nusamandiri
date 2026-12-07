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
