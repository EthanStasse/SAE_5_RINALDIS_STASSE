<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Révoque les jetons d'API d'un compte : celui qui porte le nom donné, ou
 * tous ses jetons sans --nom. Un jeton révoqué répond 401 immédiatement.
 */
class RevoquerJetonApi extends Command
{
    protected $signature = 'api:revoquer-jeton
        {email : Adresse e-mail du compte}
        {--nom= : Nom du jeton à révoquer (sans cette option : tous les jetons du compte)}';

    protected $description = "Révoque un jeton (ou tous les jetons) d'API d'un compte";

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $nom = $this->option('nom');

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error("Aucun compte n'a l'adresse {$email}.");

            return self::FAILURE;
        }

        $jetons = $user->tokens();

        if (is_string($nom) && $nom !== '') {
            $jetons->where('name', $nom);
        }

        $nombre = $jetons->delete();

        if ($nombre === 0) {
            $this->warn('Aucun jeton à révoquer.');

            return self::FAILURE;
        }

        $this->info("{$nombre} jeton(s) révoqué(s) pour {$user->email}.");

        return self::SUCCESS;
    }
}
