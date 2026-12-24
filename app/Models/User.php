<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * The role and suspension are left out of the fillable attributes so that they
 * can only be set deliberately, never by extra fields in a submitted form.
 */
#[Fillable(['name', 'email', 'password', 'phone', 'city_id'])]
#[Hidden(['password', 'remember_token', 'phone'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const string SUSPENDED_MESSAGE = 'This account is suspended. Contact the administrator.';

    /**
     * New users are not suspended, also before they are reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'suspended_at' => null,
    ];

    /**
     * @return BelongsTo<City, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * The listings this user has posted as a seller.
     *
     * @return HasMany<Listing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /**
     * The enquiries this user has sent as a buyer.
     *
     * @return HasMany<Enquiry, $this>
     */
    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class, 'buyer_id');
    }

    /**
     * The listings this user has saved.
     *
     * @return BelongsToMany<Listing, $this>
     */
    public function favourites(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class, 'favourites')->withTimestamps();
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /**
     * The listings to show as already saved. Only buyers can save.
     *
     * @return list<int>
     */
    public function savedListingIds(): array
    {
        return $this->role === UserRole::Buyer
            ? $this->favourites()->pluck('listings.id')->all()
            : [];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'suspended_at' => 'datetime',
        ];
    }
}
