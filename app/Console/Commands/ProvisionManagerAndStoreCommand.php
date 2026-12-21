<?php

namespace App\Console\Commands;

use App\Models\BusinessDomainVersion;
use App\Models\Store;
use App\Models\User;
use App\Services\Users\ProvisionManagerAndStore;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProvisionManagerAndStoreCommand extends Command
{
    protected $signature = 'myshop:manager:provision';

    protected $description = 'Créer un nouveau compte de gérant avec sa boutique';

    public function handle(ProvisionManagerAndStore $provision): int
    {
        if (! $this->input->isInteractive()) {
            $this->error(
                'Cette commande doit être exécutée en mode interactif pour protéger la saisie du mot de passe.'
            );

            return self::FAILURE;
        }

        $versions = BusinessDomainVersion::query()
            ->where('status', BusinessDomainVersion::STATUS_PUBLISHED)
            ->where('is_default_for_new_stores', true)
            ->whereHas('domain', function ($query): void {
                $query->where('is_active', true);
            })
            ->with('domain')
            ->orderBy('business_domain_id')
            ->orderBy('version')
            ->get();

        if ($versions->isEmpty()) {
            $this->error(
                'Aucune version de domaine publiée et définie par défaut '.
                'n’est disponible pour créer une boutique.'
            );

            return self::FAILURE;
        }

        $versionLabels = [];
        foreach ($versions as $version) {
            $versionLabels[] = sprintf(
                '%s (%s) — version %s',
                $version->domain->name,
                $version->domain->code,
                $version->version,
            );
        }

        $selectedLabel = count($versionLabels) === 1
            ? $versionLabels[0]
            : $this->choice('Quel domaine/version sera utilisé pour la nouvelle boutique ?', $versionLabels);

        $selectedIndex = array_search($selectedLabel, $versionLabels, true);
        if ($selectedIndex === false) {
            $this->error('La version de domaine sélectionnée est invalide.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nom complet du gérant'));
        if ($name === '') {
            $this->error('Le nom du gérant est obligatoire.');

            return self::FAILURE;
        }

        $email = Str::lower(trim((string) $this->ask('Adresse e-mail')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Saisis une adresse e-mail valide.');

            return self::FAILURE;
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->error(
                'Un compte utilisateur existe déjà avec cette adresse e-mail. '.
                'Cette commande ne modifie pas les comptes existants.'
            );

            return self::FAILURE;
        }

        $password = (string) $this->secret('Mot de passe initial (12 caractères minimum)');
        $passwordConfirmation = (string) $this->secret('Confirmer le mot de passe initial');

        if (strlen($password) < 12) {
            $this->error('Le mot de passe doit contenir au moins 12 caractères.');

            return self::FAILURE;
        }

        if (! hash_equals($password, $passwordConfirmation)) {
            $this->error('Les deux saisies du mot de passe ne correspondent pas.');

            return self::FAILURE;
        }

        $storeName = trim((string) $this->ask('Nom de la boutique'));
        if ($storeName === '') {
            $this->error('Le nom de la boutique est obligatoire.');

            return self::FAILURE;
        }

        $suggestedSlug = Str::slug($storeName);
        $storeSlug = Str::slug(trim((string) $this->ask('Identifiant URL de la boutique', $suggestedSlug)));
        if ($storeSlug === '') {
            $this->error('L’identifiant URL de la boutique est obligatoire.');

            return self::FAILURE;
        }

        if (Store::query()->where('slug', $storeSlug)->exists()) {
            $this->error(
                'Cet identifiant URL est déjà utilisé. Relance la commande avec un identifiant différent.'
            );

            return self::FAILURE;
        }

        $description = trim((string) $this->ask('Description de la boutique (facultative)', ''));
        $currencyCode = strtoupper(trim((string) $this->ask('Devise (code ISO à 3 lettres)', 'XOF')));

        if (preg_match('/^[A-Z]{3}$/D', $currencyCode) !== 1) {
            $this->error('La devise doit être un code de trois lettres majuscules, par exemple XOF.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->table(
            ['Élément', 'Valeur'],
            [
                ['Gérant', $name],
                ['E-mail', $email],
                ['Boutique', $storeName],
                ['Identifiant', $storeSlug],
                ['Domaine', $selectedLabel],
                ['Devise', $currencyCode],
            ],
        );

        if (! $this->confirm('Créer le compte et la boutique avec ces informations ?', false)) {
            $this->warn('Opération annulée. Aucun compte ni boutique n’a été créé.');

            return self::SUCCESS;
        }

        try {
            $result = $provision->handle([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'business_domain_version_id' => $versions[$selectedIndex]->id,
                'store_name' => $storeName,
                'store_slug' => $storeSlug,
                'store_description' => $description !== '' ? $description : null,
                'currency_code' => $currencyCode,
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->error($message);
                }
            }

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Le compte du gérant et sa boutique ont été créés avec succès.');
        $this->line('Compte : '.$result['user']->email);
        $this->line('Boutique : '.$result['store']->name.' ('.$result['store']->slug.')');
        $this->line('Adhésion : manager actif');
        $this->warn('Le mot de passe initial n’a pas été affiché. Communique-le au gérant par un canal privé.');

        return self::SUCCESS;
    }
}
