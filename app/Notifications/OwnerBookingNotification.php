<?php

namespace App\Notifications;

use App\Enums\PetType;
use App\Filament\HotelOwner\Resources\BookingResource;
use App\Models\Booking;
use App\Support\Dates;
use App\Support\MailText;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Notifications\Notification as PanelNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a hotel's owners about something a guest did. Sent by email and as a
 * notification in the owner panel's bell, in Filament's database format so
 * the customer site can tell them apart (User::customerNotifications()).
 *
 * Not ShouldQueue: the job that sends it is the queued unit, so the job's
 * retry policy covers the mail send.
 */
abstract class OwnerBookingNotification extends Notification
{
    public function __construct(public Booking $booking) {}

    abstract protected function heading(): string;

    abstract protected function intro(): string;

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking;
        $mail = (new MailMessage)
            ->subject($this->heading().' — '.$booking->hotel->name)
            ->greeting('Hi '.$notifiable->name.',')
            ->line($this->intro())
            ->line('Guest: '.MailText::plain($booking->user->name))
            ->line('Pet: '.MailText::plain($this->petDescription()))
            ->line('Stay: '.$this->stayDescription())
            ->line('Total: '.Money::format($booking->total_price));

        if ($booking->notes) {
            $mail->line('Notes: '.MailText::plain($booking->notes));
        }

        return $mail->action('View booking', $this->bookingUrl());
    }

    public function toDatabase(object $notifiable): array
    {
        return PanelNotification::make()
            ->title($this->heading())
            ->body($this->booking->user->name.' · '.$this->petDescription().' · '.$this->stayDescription())
            ->actions([
                Action::make('view')
                    ->label('View booking')
                    ->url($this->bookingUrl())
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }

    protected function petDescription(): string
    {
        $pet = $this->booking->pet;

        return $pet->name.' ('.(PetType::tryFrom($pet->species)?->label() ?? $pet->species).')';
    }

    protected function stayDescription(): string
    {
        $booking = $this->booking;

        return $booking->check_in->format(Dates::DAY).' to '.$booking->check_out->format(Dates::DAY)
            .' ('.$booking->nightsText().')';
    }

    /**
     * The owner panel's bookings list with this booking's pop-up open.
     * Filament finds the record through the table's query, which only holds
     * the owner's own hotel.
     */
    protected function bookingUrl(): string
    {
        return BookingResource::getUrl('index', [
            'tableAction' => 'view',
            'tableActionRecord' => $this->booking->id,
        ], panel: 'hotel-owner');
    }
}
