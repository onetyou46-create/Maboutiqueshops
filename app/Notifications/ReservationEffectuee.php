<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Reservation;

class ReservationEffectuee extends Notification
{
    use Queueable;

    public $reservation;

    public function __construct(Reservation $reservation)
    {
        $this->reservation = $reservation;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nouvelle réservation reçue')
            ->line('Une nouvelle réservation vient d\'être effectuée sur votre catalogue.')
            ->line('Client : ' . $this->reservation->client_name)
            ->line('Montant total : ' . number_format($this->reservation->total_price) . ' FCFA')
            ->action('Voir mes réservations', url('/dashboard/reservations'))
            ->line('Merci de traiter cette demande rapidement !');
    }
}
