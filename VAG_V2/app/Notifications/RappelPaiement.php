<?php

namespace App\Notifications;

use App\Models\Inscription;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RappelPaiement extends Notification
{
    public function __construct(
        public int $total,
        public int $paye,
        public int $reste,
        public ?\Carbon\Carbon $dateLimite,
    ) {
    }

    public static function pour(Inscription $inscription): self
    {
        return new self(
            $inscription->montant_total,
            $inscription->total_paye,
            $inscription->reste_a_payer,
            $inscription->date_limite,
        );
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $fmt = fn (int $n) => number_format($n, 0, ',', ' ') . ' FCFA';
        $retard = $this->dateLimite && $this->dateLimite->copy()->endOfDay()->isPast();

        $mail = (new MailMessage)
            ->subject($retard ? 'Paiement en retard : solde de votre inscription' : 'Rappel : solde de votre inscription')
            ->greeting("Bonjour {$notifiable->prenoms},")
            ->line("Total de vos parcours : {$fmt($this->total)}")
            ->line("Déjà réglé : {$fmt($this->paye)}")
            ->line("Reste à payer : {$fmt($this->reste)}");

        if ($this->dateLimite) {
            $mail->line($retard
                ? "La date limite de solde ({$this->dateLimite->format('d/m/Y')}) est dépassée. Merci de régulariser au plus vite."
                : "Le solde doit être réglé au plus tard le {$this->dateLimite->format('d/m/Y')}.");
        }

        return $mail->line('Merci de vous rapprocher de l’administration pour effectuer votre prochain versement.');
    }
}
