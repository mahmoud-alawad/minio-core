<?php

return [

    'title' => 'Campi personalizzati',

    'description' =>
    'Crea gruppi di campi personalizzati e assegnali a tutte le pagine o a una pagina specifica.',

    'create' =>
    'Nuovo gruppo di campi',

    'edit' =>
    'Modifica gruppo di campi',

    'fields' => [

        'title' =>
        'Titolo',

        'key' =>
        'Chiave',

        'description' =>
        'Descrizione',

        'model' =>
        'Modello',

        'location_type' =>
        'Applica a',

        'location_id' =>
        'Pagina specifica',

        'created_at' =>
        'Creato il',
    ],

    'placeholders' => [

        'title' =>
        'Es. Campi contatti',

        'key' =>
        'campi_contatti',

        'description' =>
        'A cosa serve questo gruppo di campi...',
    ],

    'descriptions' => [

        'key' =>
        'Identificativo univoco usato per salvare i valori. Solo lettere minuscole, numeri e underscore.',

        'location_id' =>
        'Obbligatoria solo se "Applica a" è impostato su "Una pagina specifica".',
    ],

    'location' => [

        'all' =>
        'Tutte le pagine',

        'record' =>
        'Una pagina specifica',
    ],

    'models' => [

        'pages' =>
        'Pagine',
    ],

    'created' =>
    'Gruppo di campi creato correttamente.',

    'updated' =>
    'Gruppo di campi aggiornato correttamente.',

    'deleted' =>
    'Gruppo di campi eliminato correttamente.',

    'confirm_delete' =>
    'Sei sicuro di voler eliminare questo gruppo di campi? Verranno eliminati anche tutti i suoi campi.',

    'empty' =>
    'Nessun gruppo di campi trovato.',

    'search' =>
    'Cerca gruppo di campi...',

    /*
    |--------------------------------------------------------------------------
    | Fields (nested under a field group)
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
        'Nessun campo in questo gruppo.',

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
            'hero_title',

            'label' =>
            'Titolo hero',

            'options' =>
            "valore|Etichetta\naltro_valore|Altra etichetta",
        ],

        'descriptions' => [

            'name' =>
            'Chiave usata per salvare il valore. Solo lettere minuscole, numeri e underscore.',

            'options' =>
            'Solo per il tipo "Select". Una riga per opzione, formato valore|Etichetta.',

            'translatable' =>
            'Se attivo, il campo avrà un valore diverso per ogni lingua del sito.',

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
