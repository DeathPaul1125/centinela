<?php

return [

    // Producto para el que se emiten licencias (debe coincidir con el que envia el programa).
    'product' => env('LICENSE_PRODUCT', 'centinela'),

    // Clave privada Ed25519 del fabricante, en hexadecimal (64 caracteres).
    // Es la que genera `centinela-licgen keygen`. NUNCA se sube a un repositorio.
    'private_key' => env('LICENSE_PRIVATE_KEY'),

    // Alternativa: ruta a un archivo que contiene la clave privada en hexadecimal.
    // Debe estar fuera de la carpeta publica del hosting.
    'private_key_path' => env('LICENSE_PRIVATE_KEY_PATH'),

    // Dias que una instalacion sigue funcionando sin poder contactar a este servidor.
    'default_lease_days' => (int) env('LICENSE_DEFAULT_LEASE_DAYS', 14),

    // Peticiones por minuto y por IP que acepta la API de activacion/validacion.
    'api_rate_limit' => (int) env('LICENSE_API_RATE_LIMIT', 30),

];
