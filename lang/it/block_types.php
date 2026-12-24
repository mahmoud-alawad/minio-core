<?php

return [

    'title' => 'Tipi di blocco',

    'description' =>
    'Crea tipi di blocco riusabili (Hero, CTA, FAQ...) da inserire nel builder a blocchi delle pagine.',

    'create' =>
    'Nuovo tipo di blocco',

    'edit' =>
    'Modifica tipo di blocco',

    'fields' => [

        'name' =>
        'Nome',

        'key' =>
        'Chiave',

        'description' =>
        'Descrizione',

        'created_at' =>
        'Creato il',
    ],

    'placeholders' => [

        'name' =>
        'Es. Hero',

        'key' =>
        'hero',

        'description' =>
        'A cosa serve questo blocco...',
    ],

    'descriptions' => [

        'key' =>
        'Identificativo univoco salvato nel contenuto della pagina. Solo lettere minuscole, numeri e underscore.',
    ],

    'created' =>
    'Tipo di blocco creato correttamente.',

    'updated' =>
    'Tipo di blocco aggiornato correttamente.',

    'deleted' =>
    'Tipo di blocco eliminato correttamente.',

    'confirm_delete' =>
    'Sei sicuro di voler eliminare questo tipo di blocco? Verranno eliminati anche tutti i suoi campi.',

    'empty' =>
    'Nessun tipo di blocco trovato.',

    'search' =>
    'Cerca tipo di blocco...',

    /*
    |--------------------------------------------------------------------------
    | Fields (nested under a block type)
    |--------------------------------------------------------------------------
    */

    'field' => [

        'title' =>
        'Campi',

        'add' =>
        'Aggiungi campo',

        'create' =>
        'Nuovo campo',

        'edit' =>
        'Modifica campo',

        'empty' =>
        'Nessun campo in questo tipo di blocco.',

        'fields' => [

            'name' =>
            'Nome (chiave)',

            'label' =>
            'Etichetta',

            'type' =>
            'Tipo',

            'placeholder' =>
            'Placeholder',

            'description' =>
            'Descrizione',

            'options' =>
            'Opzioni',

            'required' =>
            'Obbligatorio',

            'translatable' =>
            'Traducibile',

            'width' =>
            'Larghezza',
        ],

        'placeholders' => [

            'name' =>
            'title',

            'label' =>
            'Titolo',

            'options' =>
            "valore|Etichetta\naltro_valore|Altra etichetta",
        ],

        'descriptions' => [

            'name' =>
            'Chiave usata per salvare il valore. Solo lettere minuscole, numeri e underscore.',

            'options' =>
            'Solo per il tipo "Select". Una riga per opzione, formato valore|Etichetta.',

            'translatable' =>
            'Se attivo, il campo avrà un valore diverso per ogni lingua del sito. Non disponibile per il tipo "Immagine".',

            'width' =>
            'Larghezza del campo nel form (100% = riga intera).',
        ],

        'types' => [

            'text' =>
            'Testo',

            'textarea' =>
            'Area di testo',

            'number' =>
            'Numero',

            'email' =>
            'Email',

            'url' =>
            'URL',

            'date' =>
            'Data',

            'datetime' =>
            'Data e ora',

            'select' =>
            'Select',

            'toggle' =>
            'Interruttore',

            'image' =>
            'Immagine',

            'rich_text' =>
            'Testo formattato',
        ],

        'created' =>
        'Campo creato correttamente.',

        'updated' =>
        'Campo aggiornato correttamente.',

        'deleted' =>
        'Campo eliminato correttamente.',

        'confirm_delete' =>
        'Sei sicuro di voler eliminare questo campo?',
    ],

];
