<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | En producción detrás de AWS ALB, definir TRUSTED_PROXIES=* en .env
    | para que $request->ip() registre la IP real del comprador en lugar de
    | la IP interna del balanceador.
    |
    */
    'proxies' => env('TRUSTED_PROXIES'),

];
