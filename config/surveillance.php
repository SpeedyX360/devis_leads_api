<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Destinataires des alertes
    |--------------------------------------------------------------------------
    |
    | Qui prévenir quand un site ne répond pas : adresses séparées par des
    | virgules. Vide, les pannes ne sont que journalisées.
    |
    */

    'destinataires' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('SURVEILLANCE_DESTINATAIRES', '')),
    ))),

];
