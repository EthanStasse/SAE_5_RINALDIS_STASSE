<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Crée un jeton d'API utilisateur (Sanctum) et l'affiche UNE seule fois :
 * la base n'en garde que l'empreinte SHA-256.
 *
 * Refusé pour un compte désactivé, sans Jardin, ou administrateur sans double
 * authentification (EF-D-08 : même exigence que sur le site).
 */
class CreerJetonApi extends Command
{
    protected $signature = 'api:jeton
        {email : Adresse e-mail du compte}
        {--nom=api : Nom du jeton, pour le reconnaître et le révoquer}';

    protected $description = "Crée un jeton d'accès à l'API utilisateurs (/api/v1) et l'affiche une seule fois";

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $nom = trim((string) $this->option('nom'));

        if ($nom === '' || mb_strlen($nom) > 255) {
            $this->error('Le nom du jeton doit contenir entre 1 et 255 caractères.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error("Aucun compte n'a l'adresse {$email}.");

            return self::FAILURE;
        }

        if (! $user->actif) {
            $this->error('Ce compte est désactivé : aucun jeton ne peut lui être donné.');

            return self::FAILURE;
        }

        if ($user->structureIds()->isEmpty()) {
            $this->error("Ce compte n'est rattaché à aucun Jardin.");

            return self::FAILURE;
        }

        if ($user->estAdministrateur() && ! $user->hasEnabledTwoFactorAuthentication()) {
            $this->error("Ce compte est administrateur : il doit d'abord activer la double authentification sur le site.");

            return self::FAILURE;
        }

        $jeton = $user->createToken($nom);
        $expiration = config('sanctum.expiration');

        $this->info("Jeton « {$nom} » créé pour {$user->email}.");
        $this->line('Copiez-le maintenant : il ne sera plus jamais affiché.');
        $this->newLine();
        $this->line($jeton->plainTextToken);
        $this->newLine();

        if (is_numeric($expiration) && (int) $expiration > 0) {
            $this->line('Expire le '.now()->addMinutes((int) $expiration)->timezone('Europe/Paris')->format('d/m/Y à H\hi').'.');
        }

        return self::SUCCESS;
    }
}
