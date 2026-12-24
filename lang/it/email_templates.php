<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Email template
    |--------------------------------------------------------------------------
    */

    'title' => 'Template email',

    'description' => 'Gestisci i template email transazionali.',

    'create' => 'Nuovo template',

    'edit' => 'Modifica template',

    'show' => 'Dettaglio template',

    /*
    |--------------------------------------------------------------------------
    | Fields
    |--------------------------------------------------------------------------
    */

    'fields' => [

        'key' => 'Chiave',

        'description' => 'Descrizione',

        'subject' => 'Oggetto',

        'body' => 'Corpo',

        'from_name' => 'Nome mittente',

        'active' => 'Attivo',

        'created_at' => 'Creato il',

        'updated_at' => 'Aggiornato il',
    ],

    /*
    |--------------------------------------------------------------------------
    | Placeholders
    |--------------------------------------------------------------------------
    */

    'placeholders' => [

        'key' => 'welcome',

        'description' => 'Nota interna (es. "Inviata alla registrazione")',

        'subject' => 'Benvenuto {{ $name }}!',

        'body' => '<h1>Contenuto del messaggio</h1>',
    ],

    /*
    |--------------------------------------------------------------------------
    | Messages
    |--------------------------------------------------------------------------
    */

    'created' => 'Template creato correttamente.',

    'updated' => 'Template aggiornato correttamente.',

    'deleted' => 'Template eliminato correttamente.',

    'confirm_delete' => 'Sei sicuro di voler eliminare questo template?',

    'empty' => 'Nessun template trovato.',

    'search' => 'Cerca template...',

];
