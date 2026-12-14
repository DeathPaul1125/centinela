<?php

namespace App\Console\Commands;

use App\Services\LicenseSigner;
use Illuminate\Console\Command;

class CheckKey extends Command
{
    protected $signature = 'licencias:clave {--publica= : Clave publica que lleva el programa, para comparar}';

    protected $description = 'Comprueba la clave de firma y muestra la clave publica que le corresponde';

    public function handle(LicenseSigner $signer): int
    {
        $public = $signer->publicKeyHex();
        if ($public === null) {
            $this->error('No hay clave privada configurada o no es valida (LICENSE_PRIVATE_KEY o LICENSE_PRIVATE_KEY_PATH).');

            return self::FAILURE;
        }

        $this->line('Clave publica: '.$public);

        if ($expected = $this->option('publica')) {
            if (! hash_equals(strtolower(trim($expected)), $public)) {
                $this->error('NO coincide con la del programa: las licencias de este servidor serian rechazadas.');

                return self::FAILURE;
            }
            $this->info('Coincide con la del programa.');
        }

        return self::SUCCESS;
    }
}
