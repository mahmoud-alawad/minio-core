<?php

return [

    'title' => 'Moduli',

    'create' => 'Nuovo modulo',

    'edit' => 'Modifica modulo',

    'view_form' => 'Visualizza modulo',

    'fields' => [

        'title' => 'Titolo',

        'key' => 'Chiave',

        'description' => 'Descrizione',

        'success_message' => 'Messaggio di conferma',

        'notify_email' => 'Email di notifica',

        'subject' => 'Oggetto email',

        'status' => 'Stato',

        'submissions' => 'Invii',

        'created_at' => 'Creato il',
    ],

    'placeholders' => [

        'title' => 'es. Modulo di contatto',

        'key' => 'modulo_contatti',

        'description' => 'A cosa serve questo modulo...',

        'success_message' => 'Grazie, il tuo messaggio è stato inviato.',

        'notify_email' => 'email@example.com',

        'subject' => 'Nuovo invio modulo: modulo_contatti',
    ],

    'descriptions' => [

        'key' => 'Segmento URL pubblico mostrato ai visitatori. Solo lettere minuscole, numeri, trattini e underscore.',

        'success_message' => 'Mostrato al visitatore dopo un invio riuscito. Lascia vuoto per mantenere il messaggio predefinito.',

        'notify_email' => 'Ricevi una email per ogni nuovo invio. Separa più indirizzi con la virgola. Gli indirizzi non vengono mai mostrati nel modulo pubblico.',

        'subject' => 'Oggetto della email di notifica. Lascia vuoto per usare un oggetto predefinito dal titolo.',

        'status' => 'I moduli "Attivo" sono visibili sul sito pubblico e accettano invii; quelli "Bozza" sono nascosti.',
    ],

    'status' => [

        'draft' => 'Bozza',

        'active' => 'Attivo',
    ],

    'submissions' => [

        'title' => 'Invii',

        'show' => 'Dettaglio invio',

        'manage' => 'Gestisci invii',

        'export' => 'Esporta CSV',

        'count' => 'invii',

        'submitted_at' => 'Inviato il',

        'ip' => 'Indirizzo IP',

        'user_agent' => 'User agent',

        'no_fields' => 'Questo modulo non ha ancora campi.',

        'empty' => 'Nessun invio.',

        'deleted' => 'Invio eliminato con successo.',

        'bulk_deleted' => 'Invii eliminati con successo.',
    ],

    'emails' => [

        'subject' => 'Nuovo invio modulo: :title',
    ],

    'public' => [

        'submit' => 'Invia',

        'select' => 'Seleziona...',

        'success' => 'Grazie! Il tuo invio è stato ricevuto.',
    ],

    'builder' => [
        'title' => 'Campi del form',
        'hint' => 'Aggiungi i campi ora, oppure più tardi dalla pagina di modifica. Condizioni e altre impostazioni sono disponibili dopo il salvataggio.',
        'empty' => 'Nessun campo. Scegli un campo comune qui sotto o aggiungine uno tuo.',
        'quick_add' => 'Aggiunta rapida',
        'add_field' => 'Aggiungi campo',
        'untitled' => 'Nuovo campo',
        'options_hint' => 'Un\'opzione per riga, come valore oppure valore|Etichetta.',
        'duplicate_name' => 'Due campi hanno la stessa chiave.',
        'more' => 'Più opzioni',
        'less' => 'Meno opzioni',
        'key_auto' => 'Generata dall\'etichetta',
        'presets_name' => 'Nome',
        'presets_email' => 'Email',
        'presets_phone' => 'Telefono',
        'presets_message' => 'Messaggio',
        'presets_consent' => 'Consenso privacy',
        'remove' => 'Rimuovi campo',
        'required' => 'Obbligatorio',
    ],

    'field' => [

        'title' => 'Campi',

        'add' => 'Aggiungi campo',

        'create' => 'Nuovo campo',

        'edit' => 'Modifica campo',

        'empty' => 'Nessun campo in questo modulo.',
        'tabs' => [

            'details' => 'Dettagli',

            'settings' => 'Impostazioni',

        ],

        'fields' => [

            'name' => 'Nome (chiave)',

            'label' => 'Etichetta',

            'type' => 'Tipo',

            'placeholder' => 'Segnaposto',

            'description' => 'Descrizione',

            'options' => 'Opzioni',

            'required' => 'Obbligatorio',

            'width' => 'Larghezza',

            'class' => 'Classe CSS',

            'conditions' => 'Condizioni',

        ],

        'placeholders' => [

            'name' => 'cognome',

            'label' => 'Cognome',

            'options' => "valore|Etichetta\naltro_valore|Altra etichetta",
        ],

        'descriptions' => [

            'name' => 'Chiave usata per inviare il valore. Solo lettere minuscole, numeri e underscore.',

            'options' => 'Usato solo dai tipi select, radio e checkbox. Una opzione per riga, formato valore|Etichetta.',

            'width' => 'Larghezza del campo nel modulo (100% = riga intera).',

            'placeholder' => 'Testo mostrato dentro il campo. I campi nascosti inviano questo testo come valore.',

            'class' => 'Classi CSS extra aggiunte al contenitore del campo nel modulo pubblico.',

            'conditions' => 'Mostra questo campo solo quando le regole qui sotto corrispondono. Lascia vuoto per mostrarlo sempre.',
        ],

        'operators' => [

            'equals' => 'è uguale a',

            'not_equals' => 'non è uguale a',

            'contains' => 'contiene',

            'empty' => 'è vuoto',

            'not_empty' => 'non è vuoto',
        ],

        'types' => [

            'text' => 'Testo',

            'textarea' => 'Area di testo',

            'number' => 'Numero',

            'email' => 'Email',

            'url' => 'URL',

            'tel' => 'Telefono',

            'date' => 'Data',

            'select' => 'Menu a tendina',

            'radio' => 'Pulsanti radio',

            'checkbox' => 'Caselle di spunta',

            'consent' => 'Consenso',

            'file' => 'File',

            'hidden' => 'Nascosto',
        ],

        'created' => 'Campo creato con successo.',

        'updated' => 'Campo aggiornato con successo.',

        'deleted' => 'Campo eliminato con successo.',

        'confirm_delete' => 'Sei sicuro di voler eliminare questo campo?',
    ],

];
