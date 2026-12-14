<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'licencias:admin {email} {--name=Administrador} {--password=}';

    protected $description = 'Crea un usuario del gestor de licencias, o le cambia la contraseña si ya existe';

    public function handle(): int
    {
        $password = $this->option('password') ?: Str::password(16, symbols: false);

        $user = User::updateOrCreate(
            ['email' => strtolower($this->argument('email'))],
            ['name' => $this->option('name'), 'password' => Hash::make($password), 'email_verified_at' => now()],
        );

        $this->info(($user->wasRecentlyCreated ? 'Usuario creado: ' : 'Contraseña cambiada: ').$user->email);
        if (! $this->option('password')) {
            $this->line('Contraseña: '.$password);
        }

        return self::SUCCESS;
    }
}
