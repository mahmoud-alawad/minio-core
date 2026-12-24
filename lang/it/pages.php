<?php

return [
    'trash' => [
        'title' => 'Cestino',
        'link' => 'Cestino',
        'empty' => 'Il cestino è vuoto.',
        'restore' => 'Ripristina',
        'forever' => 'Elimina definitivamente',
        'deleted_at' => 'Eliminata',
        'confirm' => 'Eliminare definitivamente questa pagina? L\'operazione non è reversibile.',
        'restored' => 'Pagina ripristinata.',
    ],

    'import' => [
        'button' => 'Importa',
        'export' => 'Esporta',
        'done' => 'Importate {created} pagine, saltate {skipped}.',
        'invalid' => 'Il file non è un export di pagine valido.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Page
    |--------------------------------------------------------------------------
    */

    'title' => 'Pagine',

    'description' => 'Gestisci le pagine del sito.',

    'create' => 'Nuova pagina',

    'edit' => 'Modifica pagina',

    'show' => 'Dettaglio pagina',

    /*
    |--------------------------------------------------------------------------
    | Fields
    |--------------------------------------------------------------------------
    */

    'fields' => [

        'title' => 'Titolo',

        'slug' => 'Slug',

        'description' => 'Contenuto',

        'content' => 'Contenuto',

        'content_mode_rich_text' => 'Testo formattato',

        'content_mode_blocks' => 'Blocchi',

        'content_mode_builder' => 'Page builder',

        'builder_load_failed' => 'Impossibile caricare il page builder. Esegui "npm install" nel package Minio, rifai la build e ricarica la pagina.',

        'preview_notice' => 'Anteprima della pagina salvata (stato: :status). Solo gli editor possono vederla.',

        'builder_fullscreen' => 'Schermo intero',

        'builder_exit_fullscreen' => 'Esci da schermo intero',

        'content_rich_text' => 'Testo',

        'content_blocks_description' => 'Componi la pagina con blocchi riusabili e traducibili.',

        'content_add_block' => 'Aggiungi blocco',

        'content_no_block_types' => 'Nessun tipo di blocco definito. Creane uno in Impostazioni > Tipi di blocco.',

        'thumbnail' => 'Immagine',

        'meta_title' => 'Meta title',

        'meta_description' => 'Meta description',

        'meta_keywords' => 'Meta keywords',

        'canonical_url' => 'URL canonico',

        'robots' => 'Robots',

        'parent' => 'Pagina genitore',

        'status' => 'Stato',

        'unpublish_at' => 'Fine pubblicazione',
        'published_at' => 'Pubblicata il',

        'created_at' => 'Creata il',

        'updated_at' => 'Aggiornata il',
    ],

    /*
    |--------------------------------------------------------------------------
    | Placeholders
    |--------------------------------------------------------------------------
    */

    'placeholders' => [

        'title' => 'Titolo pagina',

        'slug' => 'chi-siamo',

        'description' => 'Contenuto della pagina...',

        'thumbnail' => 'Immagine della pagina',

        'meta_title' => 'Titolo SEO',

        'meta_description' => 'Descrizione SEO (massimo 160 caratteri)',

        'meta_keywords' => 'parola1, parola2, parola3',

        'canonical_url' => 'https://example.com/chi-siamo',
    ],

    /*
    |--------------------------------------------------------------------------
    | Descriptions
    |--------------------------------------------------------------------------
    */

    'descriptions' => [

        'status' => 'Le pagine pubblicate sono visibili a tutti, le bozze non sono visibili, le private sono raggiungibili solo tramite link diretto.',

        'unpublish_at' => 'Facoltativa. La pagina scompare dal sito a questa data e ora.',
        'published_at' => 'Se vuota e lo stato è "Pubblicata", viene impostata automaticamente ad ora.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Status
    |--------------------------------------------------------------------------
    */

    'status' => [

        'draft' => 'Bozza',

        'published' => 'Pubblicata',

        'in_review' => 'In revisione',
        'private' => 'Privata',
    ],

    /*
    |--------------------------------------------------------------------------
    | Robots
    |--------------------------------------------------------------------------
    */

    'robots' => [

        'index_follow' => 'Index, Follow',

        'index_nofollow' => 'Index, No Follow',

        'noindex_follow' => 'No Index, Follow',

        'noindex_nofollow' => 'No Index, No Follow',
    ],

    /*
    |--------------------------------------------------------------------------
    | Messages
    |--------------------------------------------------------------------------
    */

    'created' => 'Pagina creata correttamente.',

    'updated' => 'Pagina aggiornata correttamente.',

    'deleted' => 'Pagina eliminata correttamente.',

    'confirm_delete' => 'Sei sicuro di voler eliminare questa pagina?',

    'empty' => 'Nessuna pagina trovata.',

    'search' => 'Cerca pagina...',

    'draft' => [
        'found' => 'È stata trovata una bozza non pubblicata, salvata il',
        'restore' => 'Ripristina bozza',
        'discard' => 'Scarta',
        'save' => 'Salva bozza',
        'autosaved' => 'Bozza salvata automaticamente',
        'live_preview' => 'Anteprima live',
        'saved' => 'Bozza salvata',
        'discarded' => 'Bozza scartata',
    ],

    'versions' => [
        'title' => 'Versioni',
        'empty' => 'Nessuna versione.',
        'current' => 'Attuale',
        'restore' => 'Ripristina questa versione',
        'confirm' => 'La pagina tornerà a questa versione. Lo stato attuale resta nella cronologia.',
        'restored' => 'Versione ripristinata',
        'restored_summary' => 'Ripristinata la versione #:id',
    ],
];
