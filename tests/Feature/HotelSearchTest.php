<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\HotelAvailability;
use App\Models\PetHotel;
use App\Models\PetHotelFacility;
use App\Models\PetHotelPricing;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelSearchTest extends TestCase
{
    use RefreshDatabase;

    private function makeHotel(array $attrs = [], array $pricing = [], array $facilities = []): PetHotel
    {
        $hotel = PetHotel::factory()->create($attrs);

        $defaultPricing = $pricing ?: [['pet_type' => 'dog', 'price_per_night' => 50.00]];
        foreach ($defaultPricing as $p) {
            PetHotelPricing::create(['hotel_id' => $hotel->id, ...$p]);
        }

        foreach ($facilities as $type) {
            PetHotelFacility::create(['hotel_id' => $hotel->id, 'type' => $type]);
        }

        return $hotel;
    }

    public function test_guest_can_access_search_page(): void
    {
        $this->get('/hotels')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Hotels/SearchPage'));
    }

    public function test_authenticated_user_can_access_search_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/hotels')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Hotels/SearchPage'));
    }

    public function test_search_returns_all_hotels_with_no_filters(): void
    {
        $this->makeHotel();
        $this->makeHotel();

        $this->get('/hotels')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('hotels.total', 2));
    }

    public function test_filter_by_city(): void
    {
        $this->makeHotel(['city' => 'Kuala Lumpur']);
        $this->makeHotel(['city' => 'Penang']);

        $this->get('/hotels?city=Kuala')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('hotels.total', 1));
    }

    public function test_city_filter_is_case_insensitive(): void
    {
        $this->makeHotel(['city' => 'Kuala Lumpur']);

        $this->get('/hotels?city=kuala')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('hotels.total', 1));
    }

    public function test_filter_by_pet_type(): void
    {
        $this->makeHotel([], [['pet_type' => 'dog', 'price_per_night' => 50]]);
        $this->makeHotel([], [['pet_type' => 'cat', 'price_per_night' => 40]]);

        $this->get('/hotels?pet_type=dog')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('hotels.total', 1));
    }

    public function test_filter_by_price_min(): void
    {
        $this->makeHotel([], [['pet_type' => 'dog', 'price_per_night' => 30]]);
        $this->makeHotel([], [['pet_type' => 'dog', 'price_per_night' => 80]]);

        $this->get('/hotels?price_min=50')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('hotels.total', 1));
    }

    public function test_filter_by_price_max(): void
    {
        $this->makeHotel([], [['pet_type' => 'dog', 'price_per_night' => 30]]);
        $this->makeHotel([], [['pet_type' => 'dog', 'price_per_night' => 80]]);

        $this->get('/hotels?price_max=50')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('hotels.total', 1));
    }

    public function test_filter_by_price_range(): void
    {
        $this->makeHotel([], [['pet_type' => 'dog', 'price_per_night' => 20]]);
        $this->makeHotel([], [['pet_type' => 'dog', 'price_per_night' => 60]]);
        $this->makeHotel([], [['pet_type' => 'dog', 'price_per_night' => 120]]);

        $this->get('/hotels?price_min=40&price_max=100')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('hotels.total', 1));
    }

    public function test_filter_by_facility(): void
    {
        $this->makeHotel([], [], ['grooming', 'play_area']);
        $this->makeHotel([], [], ['vet_care']);

        $this->get('/hotels?facilities[]=grooming')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('hotels.total', 1));
    }

    public function test_filter_by_multiple_facilities_requires_all(): void
    {
        $this->makeHotel([], [], ['grooming', 'play_area']);
        $this->makeHotel([], [], ['grooming']);

        $this->get('/hotels?facilities[]=grooming&facilities[]=play_area')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('hotels.total', 1));
    }

    public function test_sort_by_price_asc(): void
    {
        $cheap = $this->makeHotel([], [['pet_type' => 'dog', 'price_per_night' => 30]]);
        $expensive = $this->makeHotel([], [['pet_type' => 'dog', 'price_per_night' => 100]]);

        $this->get('/hotels?sort=price_asc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('hotels.data.0.id', $cheap->id)
                ->where('hotels.data.1.id', $expensive->id)
            );
    }

    public function test_sort_by_price_desc(): void
    {
        $cheap = $this->makeHotel([], [['pet_type' => 'dog', 'price_per_night' => 30]]);
        $expensive = $this->makeHotel([], [['pet_type' => 'dog', 'price_per_night' => 100]]);

        $this->get('/hotels?sort=price_desc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('hotels.data.0.id', $expensive->id)
                ->where('hotels.data.1.id', $cheap->id)
            );
    }

    public function test_results_include_price_from(): void
    {
        $this->makeHotel([], [
            ['pet_type' => 'dog', 'price_per_night' => 80],
            ['pet_type' => 'cat', 'price_per_night' => 40],
        ]);

        $this->get('/hotels')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('hotels.data.0.price_from', 40)
            );
    }

    public function test_results_include_average_rating(): void
    {
        $hotel = $this->makeHotel();
        Review::factory()->create(['hotel_id' => $hotel->id, 'rating' => 5]);
        Review::factory()->create(['hotel_id' => $hotel->id, 'rating' => 4]);
        Review::factory()->create(['hotel_id' => $hotel->id, 'rating' => 1, 'is_visible' => false]);

        $this->get('/hotels')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('hotels.data.0.reviews_avg_rating', 4.5)
            );
    }

    public function test_pagination_returns_15_per_page(): void
    {
        PetHotel::factory(20)->create();

        $this->get('/hotels')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('hotels.per_page', 15)
                ->where('hotels.total', 20)
                ->has('hotels.data', 15)
            );
    }

    public function test_filters_are_passed_back_to_page(): void
    {
        $this->get('/hotels?city=Kuala+Lumpur&pet_type=dog&sort=price_asc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.city', 'Kuala Lumpur')
                ->where('filters.pet_type', 'dog')
                ->where('filters.sort', 'price_asc')
            );
    }

    public function test_check_in_and_check_out_are_passed_back_to_page(): void
    {
        $this->get('/hotels?check_in=2025-06-01&check_out=2025-06-07')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.check_in', '2025-06-01')
                ->where('filters.check_out', '2025-06-07')
            );
    }

    // ── Stay dates ────────────────────────────────────────────────────────────

    public function test_stay_dates_hide_hotels_full_or_closed_on_any_night(): void
    {
        $open = $this->makeHotel(['name' => 'Open Inn', 'capacity' => 1]);
        $full = $this->makeHotel(['name' => 'Full Inn', 'capacity' => 1]);
        Booking::factory()->for($full, 'hotel')->confirmed()->create([
            'check_in' => '2030-08-02',
            'check_out' => '2030-08-03',
        ]);
        $closed = $this->makeHotel(['name' => 'Closed Inn']);
        HotelAvailability::create(['hotel_id' => $closed->id, 'date' => '2030-08-03', 'is_blocked' => true]);

        $this->get('/hotels?check_in=2030-08-01&check_out=2030-08-04')
            ->assertInertia(fn ($page) => $page
                ->where('hotels.total', 1)
                ->where('hotels.data.0.name', 'Open Inn')
                ->where('stay', ['check_in' => '2030-08-01', 'check_out' => '2030-08-04', 'nights' => 3])
            );
    }

    public function test_stay_dates_keep_hotels_whose_problem_night_is_outside_the_stay(): void
    {
        $hotel = $this->makeHotel(['capacity' => 1]);
        Booking::factory()->for($hotel, 'hotel')->confirmed()->create([
            'check_in' => '2030-07-30',
            'check_out' => '2030-08-01',
        ]);
        // Check-out day is not a night.
        HotelAvailability::create(['hotel_id' => $hotel->id, 'date' => '2030-08-04', 'is_blocked' => true]);
        // Pending requests hold no spot.
        Booking::factory()->for($hotel, 'hotel')->create([
            'check_in' => '2030-08-01',
            'check_out' => '2030-08-04',
            'status' => 'pending',
        ]);

        $this->get('/hotels?check_in=2030-08-01&check_out=2030-08-04')
            ->assertInertia(fn ($page) => $page->where('hotels.total', 1));
    }

    public function test_stay_dates_use_a_raised_capacity_for_the_night(): void
    {
        $hotel = $this->makeHotel(['capacity' => 1]);
        Booking::factory()->for($hotel, 'hotel')->confirmed()->create([
            'check_in' => '2030-08-01',
            'check_out' => '2030-08-02',
        ]);
        HotelAvailability::create(['hotel_id' => $hotel->id, 'date' => '2030-08-01', 'capacity' => 2]);

        $this->get('/hotels?check_in=2030-08-01&check_out=2030-08-02')
            ->assertInertia(fn ($page) => $page->where('hotels.total', 1));
    }

    public function test_stay_dates_hide_a_hotel_with_no_capacity(): void
    {
        $this->makeHotel(['capacity' => 0]);

        $this->get('/hotels?check_in=2030-08-01&check_out=2030-08-02')
            ->assertInertia(fn ($page) => $page->where('hotels.total', 0));
    }

    public function test_incomplete_or_invalid_stay_dates_filter_nothing(): void
    {
        $hotel = $this->makeHotel(['capacity' => 1]);
        HotelAvailability::create(['hotel_id' => $hotel->id, 'date' => '2030-08-01', 'is_blocked' => true]);

        foreach ([
            'check_in=2030-08-01',
            'check_in=2030-08-02&check_out=2030-08-01',
            'check_in=2030-08-01&check_out=2030-08-01',
            'check_in=2030-02-30&check_out=2030-03-02',
            'check_in=tomorrow&check_out=2030-08-02',
            'check_in[]=2030-08-01&check_out=2030-08-02',
        ] as $query) {
            $this->get("/hotels?{$query}")
                ->assertOk()
                ->assertInertia(fn ($page) => $page->where('hotels.total', 1)->where('stay', null));
        }
    }

    public function test_pagination_page_two_returns_remaining_results(): void
    {
        PetHotel::factory(20)->create();

        $this->get('/hotels?page=2')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('hotels.current_page', 2)
                ->where('hotels.total', 20)
                ->has('hotels.data', 5)
            );
    }

    public function test_empty_city_returns_all_hotels(): void
    {
        $this->makeHotel(['city' => 'Penang']);
        $this->makeHotel(['city' => 'Johor']);

        $this->get('/hotels?city=')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('hotels.total', 2));
    }

    public function test_sort_by_distance_without_coords_falls_back_to_latest(): void
    {
        $this->makeHotel();
        $this->makeHotel();

        $this->get('/hotels?sort=distance')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('hotels.total', 2));
    }

    public function test_sort_by_distance_with_coords_orders_by_proximity(): void
    {
        $near = $this->makeHotel(['lat' => 1.3, 'lng' => 103.8]);
        $far = $this->makeHotel(['lat' => 3.1, 'lng' => 101.7]);

        $this->get('/hotels?sort=distance&lat=1.3&lng=103.8')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('hotels.data.0.id', $near->id)
                ->where('hotels.data.1.id', $far->id)
            );
    }

    public function test_facilities_filter_accepts_comma_separated_string(): void
    {
        $this->makeHotel([], [], ['grooming', 'play_area']);
        $this->makeHotel([], [], ['vet_care']);

        $this->get('/hotels?facilities=grooming,play_area')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('hotels.total', 1));
    }

    public function test_empty_result_set_has_correct_shape(): void
    {
        $this->get('/hotels')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('hotels.total', 0)
                ->has('hotels.data', 0)
            );
    }

    // ── Input checks ──────────────────────────────────────────────────────────

    public function test_city_sent_as_an_array_is_refused_not_a_server_error(): void
    {
        $this->get('/hotels?city[]=x')->assertSessionHasErrors('city');
    }

    public function test_more_facilities_than_exist_are_refused(): void
    {
        $facilities = array_map(fn (int $i) => 'f'.$i, range(1, 50));

        $this->get('/hotels?'.http_build_query(['facilities' => $facilities]))
            ->assertSessionHasErrors('facilities');
    }

    public function test_unknown_pet_type_is_refused(): void
    {
        $this->get('/hotels?pet_type=dragon')->assertSessionHasErrors('pet_type');
    }

    public function test_coordinates_out_of_range_are_refused(): void
    {
        $this->get('/hotels?sort=distance&lat=91&lng=200')->assertSessionHasErrors(['lat', 'lng']);
    }

    public function test_facilities_as_a_comma_list_still_work(): void
    {
        $this->get('/hotels?facilities=grooming,webcam')->assertOk()->assertSessionHasNoErrors();
    }
}
