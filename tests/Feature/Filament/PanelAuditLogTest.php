<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\BookingResource\Pages\ListBookings;
use App\Filament\Resources\HotelResource\Pages\EditHotel;
use App\Filament\Resources\HotelResource\RelationManagers\OwnersRelationManager;
use App\Filament\Resources\ReviewResource\Pages\ListReviews;
use App\Models\Booking;
use App\Models\PetHotel;
use App\Models\PetHotelPolicy;
use App\Models\Review;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * A change made through either Filament panel leaves one log line: who, in
 * which panel, what record, and which fields. Free text (names, notes,
 * comments) is never copied into the line; only a few status-like values are.
 */
class PanelAuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Filament::setCurrentPanel('admin');
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
        Event::listen(MessageLogged::class, fn (MessageLogged $line) => $this->lines[] = $line);
    }

    /** @var list<MessageLogged> */
    private array $lines = [];

    /** Context of each line logged with $message. */
    private function logged(string $message): array
    {
        return collect($this->lines)->where('message', $message)->pluck('context')->all();
    }

    public function test_attaching_an_owner_is_logged(): void
    {
        $hotel = PetHotel::factory()->create();
        $owner = User::factory()->create();
        $this->lines = [];

        Livewire::test(OwnersRelationManager::class, ['ownerRecord' => $hotel, 'pageClass' => EditHotel::class])
            ->callTableAction('attach', data: ['recordId' => $owner->id])
            ->assertHasNoErrors();

        $line = collect($this->logged('panel.created'))->firstWhere('model', 'HotelOwner');
        $this->assertNotNull($line);
        $this->assertSame('admin', $line['panel']);
        $this->assertSame($this->admin->id, $line['user_id']);
        $this->assertSame($hotel->id, $line['values']['hotel_id']);
        $this->assertSame($owner->id, $line['values']['user_id']);
    }

    public function test_detaching_an_owner_is_logged(): void
    {
        $hotel = PetHotel::factory()->create();
        $owner = User::factory()->create();
        $hotel->owners()->attach($owner, ['role' => 'owner']);
        $this->lines = [];

        Livewire::test(OwnersRelationManager::class, ['ownerRecord' => $hotel, 'pageClass' => EditHotel::class])
            ->callTableAction('detach', $owner)
            ->assertHasNoErrors();

        $this->assertFalse($hotel->owners()->whereKey($owner->id)->exists());
        $line = collect($this->logged('panel.deleted'))->firstWhere('model', 'HotelOwner');
        $this->assertNotNull($line);
        $this->assertSame($owner->id, $line['values']['user_id']);
    }

    public function test_switching_a_hotel_off_is_logged_with_the_new_value(): void
    {
        $hotel = PetHotel::factory()->create(['is_active' => true]);
        PetHotelPolicy::create(['hotel_id' => $hotel->id, 'check_in_time' => '14:00', 'check_out_time' => '12:00']);
        $this->lines = [];

        Livewire::test(EditHotel::class, ['record' => $hotel->getRouteKey()])
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $line = collect($this->logged('panel.updated'))->firstWhere('model', 'PetHotel');
        $this->assertSame($hotel->id, $line['key']);
        $this->assertContains('is_active', $line['changed']);
        $this->assertFalse($line['values']['is_active']);
    }

    public function test_cancelling_a_booking_is_logged_without_the_guest_notes(): void
    {
        $booking = Booking::factory()->create(['status' => 'pending', 'notes' => 'gate code 4321']);
        $this->lines = [];

        Livewire::test(ListBookings::class)->callTableAction('cancel', $booking);

        $line = collect($this->logged('panel.updated'))->firstWhere('model', 'Booking');
        $this->assertSame('cancelled', $line['values']['status']);
        $this->assertStringNotContainsString('4321', json_encode($line));
    }

    public function test_deleting_reviews_in_bulk_logs_each_one(): void
    {
        $reviews = Review::factory()->count(2)->create();
        $this->lines = [];

        Livewire::test(ListReviews::class)->callTableBulkAction('delete', $reviews);

        $keys = collect($this->logged('panel.deleted'))->where('model', 'Review')->pluck('key')->sort()->values()->all();
        $this->assertSame($reviews->pluck('id')->sort()->values()->all(), $keys);
    }

    public function test_changes_outside_the_panels_are_not_logged(): void
    {
        Filament::setCurrentPanel(null);
        $this->lines = [];

        $hotel = PetHotel::factory()->create();
        $hotel->update(['is_active' => false]);

        $this->assertSame([], $this->logged('panel.created'));
        $this->assertSame([], $this->logged('panel.updated'));
    }
}
