<?php

namespace App\Support;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envoi d'emails tolérant aux pannes : une erreur SMTP est journalisée
 * mais ne doit jamais faire échouer une requête dont l'action métier a
 * déjà réussi (commande enregistrée, compte créé, statut changé).
 */
final class SafeMail
{
    public static function send(string $to, Mailable $mail, string $context): bool
    {
        try {
            Mail::to($to)->send($mail);

            return true;
        } catch (Throwable $exception) {
            Log::error('Échec de l\'envoi d\'un email : '.$context, [
                'to' => $to,
                'mailable' => $mail::class,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
