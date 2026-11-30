<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class MakeAdmin extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:make-admin {email : E-mail du compte à rendre administrateur}';

    /**
     * @var string
     */
    protected $description = 'Donne le rôle administrateur à un compte (et le crée s\'il n\'existe pas)';

    public function handle(): int
    {
        // Le rôle administrateur et sa permission doivent exister (seeder rejouable)
        $this->callSilent('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);

        $email = $this->argument('email');
        $user = User::where('email', $email)->first();

        if ($user === null) {
            $name = $this->ask('Nom du nouveau compte');
            $password = $this->secret('Mot de passe du nouveau compte (8 à 48 caractères)');

            $validator = Validator::make(['name' => $name, 'email' => $email, 'password' => $password], [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'password' => ['required', 'string', Password::default(), 'max:48'],
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $this->error($message);
                }

                return self::FAILURE;
            }

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
            ]);
        }

        $user->assignRole('administrateur');

        $this->info("{$email} est administrateur.");

        return self::SUCCESS;
    }
}
