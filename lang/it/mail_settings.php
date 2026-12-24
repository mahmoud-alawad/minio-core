<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Impostazioni email
    |--------------------------------------------------------------------------
    */

    'title' => 'Impostazioni email',

    'description' => 'Configura come l\'applicazione invia le email in uscita.',

    /*
    |--------------------------------------------------------------------------
    | Trasporto
    |--------------------------------------------------------------------------
    */

    'transport' => 'Trasporto',

    'mailer' => 'Servizio',

    'mailer_help' => 'Il driver usato per inviare le email. SMTP è la scelta più comune.',

    'encryption' => 'Crittografia',

    'encryption_none' => 'Nessuna',

    'host' => 'Host',

    'port' => 'Porta',

    'username' => 'Nome utente',

    'password' => 'Password',

    'password_placeholder' => 'Inserisci la password SMTP',

    'password_help' => 'Lascia vuoto per mantenere la password precedentemente salvata.',

    'timeout' => 'Timeout (secondi)',

    /*
    |--------------------------------------------------------------------------
    | Mittente
    |--------------------------------------------------------------------------
    */

    'sender' => 'Mittente',

    'from_address' => 'Indirizzo mittente',

    'from_name' => 'Nome mittente',

    /*
    |--------------------------------------------------------------------------
    | Test
    |--------------------------------------------------------------------------
    */

    'test' => 'Test connessione',

    'test_help' => 'Invia un\'email di prova al tuo indirizzo (:email) per verificare che la configurazione funzioni.',

    'send_test' => 'Invia email di prova',

    'test_email_subject' => 'Email di prova da :app',

    'test_email_body' => 'Questa è un\'email di prova inviata dal pannello di amministrazione di :app per confermare che le impostazioni email funzionino correttamente.',

    'test_email_sent' => 'Email di prova inviata correttamente a :email.',

];
