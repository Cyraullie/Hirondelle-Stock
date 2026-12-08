<?php

namespace App\Console\Commands;

use App\Actions\Teams\CreateTeam;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    use PasswordValidationRules, ProfileValidationRules;

    protected $signature = 'app:create-admin';

    protected $description = 'Crée un compte administrateur';

    public function handle(CreateTeam $createTeam): int
    {
        $this->info('Création du compte administrateur');

        $data = [
            'name' => $this->ask('Nom'),
            'email' => $this->ask('Adresse e-mail'),
            'password' => $this->secret('Mot de passe'),
            'password_confirmation' => $this->secret('Confirmer le mot de passe'),
        ];

        $validator = Validator::make($data, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($validator, $createTeam) {
            $validated = $validator->validated();

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'email_verified_at' => now(),
                'is_admin' => true,
            ]);

            $createTeam->handle(
                $user,
                $user->name."'s Team",
                isPersonal: true,
            );
        });

        $this->newLine();
        $this->info('Compte administrateur créé avec succès !');

        return self::SUCCESS;
    }
}
