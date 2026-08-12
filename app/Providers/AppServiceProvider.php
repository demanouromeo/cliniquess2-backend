<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(fn ($user) => $user->hasRole('super-admin') ? true : null);

        $buildResetUrl = fn ($notifiable, string $token) => rtrim(config('app.frontend_url'), '/').'/reset-password?token='.$token.'&email='.urlencode($notifiable->getEmailForPasswordReset());

        ResetPassword::createUrlUsing($buildResetUrl);

        ResetPassword::toMailUsing(function ($notifiable, string $token) use ($buildResetUrl) {
            return (new MailMessage)
                ->subject('Réinitialisation de mot de passe – Cliniques Sainte Sylvie')
                ->greeting('Bonjour,')
                ->line('Vous recevez cet e-mail car nous avons reçu une demande de réinitialisation de mot de passe.')
                ->action('Réinitialiser le mot de passe', $buildResetUrl($notifiable, $token))
                ->line('Ce lien expirera dans 60 minutes.')
                ->line("Si vous n'êtes pas à l'origine de cette demande, aucune action n'est requise.");
        });
    }
}
