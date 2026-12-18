<?php

namespace App\Models;

use App\Support\PhotoUrl;
use Database\Factories\PetHotelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'slug', 'description', 'address', 'city', 'lat', 'lng', 'cover_photo', 'is_active', 'capacity'])]
class PetHotel extends Model
{
    /** @use HasFactory<PetHotelFactory> */
    use HasFactory;

    /**
     * Appended rather than mapped in a controller: HotelController,
     * LandingController and HotelSearchController all serialise hotels
     * wholesale, so anything less would have to be repeated in each and would
     * be missed by the next one.
     *
     * @var list<string>
     */
    protected $appends = ['cover_photo_url'];

    /**
     * Mirrors the column default so a hotel made in memory (factories, the
     * admin form before it is saved) has a capacity before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['capacity' => 10];

    protected $casts = ['capacity' => 'integer'];

    /**
     * Hotels customers can see and book. An admin switches a hotel off with
     * is_active; every customer route that takes a hotel goes through this,
     * so a switched-off hotel cannot be reached by its slug either.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * The raw `cover_photo` column is left untouched — Filament's FileUpload
     * reads and writes it directly, and resolving it in place would write a URL
     * back into the column the first time a hotel was edited.
     */
    protected function coverPhotoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => PhotoUrl::resolve($this->cover_photo));
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(PetHotelFacility::class, 'hotel_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PetHotelPhoto::class, 'hotel_id')->orderBy('sort_order');
    }

    public function policy(): HasOne
    {
        return $this->hasOne(PetHotelPolicy::class, 'hotel_id');
    }

    public function pricing(): HasMany
    {
        return $this->hasMany(PetHotelPricing::class, 'hotel_id');
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(HotelAvailability::class, 'hotel_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'hotel_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'hotel_id')->where('is_visible', true);
    }

    public function owners(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'hotel_owner', 'hotel_id', 'user_id')
            ->using(HotelOwner::class)
            ->withPivot('role')
            ->withTimestamps();
    }
}
