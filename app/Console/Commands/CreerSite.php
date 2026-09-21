<?php

namespace App\Console\Commands;

use App\Models\Site;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('site:creer {nom : Domaine du site, ex. devisassurancedecennale.fr, ou localhost:3000 en développement}')]
#[Description('Donne un token à un site et l\'affiche, une seule fois')]
class CreerSite extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $nom = $this->argument('nom');
        $site = Site::query()->where('nom', $nom)->first();

        // Relancée sur un site existant, la commande remplace son token : c'est
        // le chemin si un token fuit.
        if ($site !== null && ! $this->confirm("« {$nom} » a déjà un token. Le remplacer ? L'ancien cessera aussitôt de fonctionner.")) {
            return self::FAILURE;
        }

        $token = Site::genererToken();
        Site::query()->updateOrCreate(['nom' => $nom], ['token_hash' => Site::hacherToken($token)]);

        // Seule l'empreinte est stockée : c'est le seul moment où le token est lisible.
        $this->info("Token de « {$nom} » :");
        $this->newLine();
        $this->line("  LEADS_API_CLE={$token}");
        $this->newLine();
        $this->warn('Copiez-le maintenant dans le .env du site : il ne sera plus jamais affiché.');

        return self::SUCCESS;
    }
}
