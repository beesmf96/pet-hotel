<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PetHotel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * A hotel an admin has switched off is gone for customers: not only from
 * search and its profile page, but from every route that takes its slug.
 */
class InactiveHotelTest extends TestCase
{
    use RefreshDatabase;

    private function inactiveHotel(): PetHotel
    {
        $hotel = PetHotel::factory()->create(['is_active' => false]);
        $hotel->pricing()->create(['pet_type' => 'dog', 'price_per_night' => 50]);

        return $hotel;
    }

    public function test_booking_form_is_not_found(): void
    {
        $hotel = $this->inactiveHotel();

        $this->actingAs(User::factory()->create())
            ->get("/hotels/{$hotel->slug}/book")
            ->assertNotFound();
    }

    public function test_booking_request_is_refused(): void
    {
        Queue::fake();
        $hotel = $this->inactiveHotel();
        $user = User::factory()->create();
        $pet = $user->pets()->create(['name' => 'Buddy', 'species' => 'dog']);

        $this->actingAs($user)
            ->post("/hotels/{$hotel->slug}/bookings", [
                'pet_id' => $pet->id,
                'check_in' => now()->addDays(30)->toDateString(),
                'check_out' => now()->addDays(32)->toDateString(),
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('bookings', 0);
        Queue::assertNothingPushed();
    }

    public function test_availability_is_not_found(): void
    {
        $hotel = $this->inactiveHotel();

        $this->getJson("/hotels/{$hotel->slug}/availability")->assertNotFound();
    }

    public function test_reviews_page_is_not_found(): void
    {
        $hotel = $this->inactiveHotel();

        $this->get("/hotels/{$hotel->slug}/reviews")->assertNotFound();
    }

    public function test_review_is_refused(): void
    {
        $hotel = $this->inactiveHotel();
        $user = User::factory()->create();
        $pet = $user->pets()->create(['name' => 'Buddy', 'species' => 'dog']);
        $booking = Booking::create([
            'user_id' => $user->id,
            'hotel_id' => $hotel->id,
            'pet_id' => $pet->id,
            'check_in' => now()->subDays(5)->toDateString(),
            'check_out' => now()->subDays(3)->toDateString(),
            'status' => 'completed',
            'total_price' => 100,
        ]);

        $this->actingAs($user)
            ->post("/hotels/{$hotel->slug}/reviews", [
                'booking_id' => $booking->id,
                'rating' => 5,
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_active_scope_leaves_out_inactive_hotels(): void
    {
        $active = PetHotel::factory()->create();
        $this->inactiveHotel();

        $this->assertSame([$active->id], PetHotel::active()->pluck('id')->all());
    }
}
