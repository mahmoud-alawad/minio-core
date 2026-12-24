<?php

return [

    'title' => 'Menu',
    'description' => 'Gestisci i menu di navigazione del sito.',
    'create' => 'Nuovo menu',
    'edit' => 'Modifica menu',
    'manage' => 'Builder',
    'builder_description' => 'Trascina e rilascia per organizzare gli elementi del menu.',

    'empty' => 'Nessun menu trovato.',
    'empty_items' => 'Nessun elemento nel menu. Clicca "Aggiungi elemento" per iniziare.',
    'confirm_delete' => 'Sei sicuro di voler eliminare questo menu e tutti i suoi elementi?',

    'fields' => [
        'name' => 'Nome',
        'slug' => 'Slug',
        'location' => 'Posizione',
        'items' => 'Elementi',
        'created_at' => 'Creato il',
    ],

    'placeholders' => [
        'name' => 'Navigazione principale',
        'slug' => 'navigazione-principale',
    ],

    'locations' => [
        'header' => 'Header',
        'footer' => 'Footer',
    ],

    'builder' => [
        'draft' => 'Bozza',
        'active' => 'Attiva',
        'settings' => 'Impostazioni menu',
        'structure' => 'Struttura del menu',
        'drag_handle' => 'Trascina per riordinare',
        'expand' => 'Espandi',
        'collapse' => 'Comprimi',
        'expand_all' => 'Espandi tutto',
        'collapse_all' => 'Comprimi tutto',
        'move_up' => 'Sposta su',
        'move_down' => 'Sposta giù',
        'indent' => 'Rendi sotto-voce',
        'outdent' => 'Sposta di un livello',
        'empty_hint' => 'Aggiungi pagine o link dal pannello per costruire il menu.',
        'add_items' => 'Aggiungi voci',
        'add_to_menu' => 'Aggiungi al menu',
        'add_selected' => 'Aggiungi :count al menu',
        'already_in_menu' => 'Già presente in questo menu',
        'select_all' => 'Seleziona tutto',
        'added' => ':count voci aggiunte',
        'confirm_delete_children' => 'Questa voce e tutte le sue sotto-voci verranno rimosse.',
        'drag_hint' => 'Trascina la maniglia per riordinare. Rilascia al centro di una voce per renderla sotto-voce.',
        'add_item' => 'Aggiungi elemento',
        'add_from' => 'Aggiungi :type',
        'add_url' => 'Aggiungi URL',
        'search_placeholder' => 'Cerca :type...',
        'no_results' => 'Nessun risultato',
        'edit_item' => 'Modifica elemento',
        'delete_item' => 'Rimuovi',
        'label' => 'Etichetta',
        'type' => 'Tipo',
        'url' => 'URL',
        'target' => 'Destinazione',
        'linked_item' => 'Elemento collegato',
        'save' => 'Salva modifiche',
        'saving' => 'Salvataggio...',
        'saved' => 'Salvato',
        'no_items' => 'Nessun elemento in questo menu.',
        'url_type' => 'URL personalizzato',
        'inactive' => 'Inattivo',
        'same_tab' => 'Stessa scheda',
        'new_tab' => 'Nuova scheda',

        // Un'etichetta per ogni modello registrato in Minio\Support\MenuItemTypes.
        'types' => [
            'page' => 'Pagina',
        ],
    ],

    'tab' => 'Impostazioni Menu',
];
