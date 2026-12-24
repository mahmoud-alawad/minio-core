<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mail settings
    |--------------------------------------------------------------------------
    */

    'title' => 'Mail settings',

    'description' => 'Configure how the application sends outbound email.',

    /*
    |--------------------------------------------------------------------------
    | Transport
    |--------------------------------------------------------------------------
    */

    'transport' => 'Transport',

    'mailer' => 'Mailer',

    'mailer_help' => 'The driver used to deliver email. SMTP is the most common choice.',

    'encryption' => 'Encryption',

    'encryption_none' => 'None',

    'host' => 'Host',

    'port' => 'Port',

    'username' => 'Username',

    'password' => 'Password',

    'password_placeholder' => 'Enter the SMTP password',

    'password_help' => 'Leave blank to keep the previously saved password.',

    'timeout' => 'Timeout (seconds)',

    /*
    |--------------------------------------------------------------------------
    | Sender
    |--------------------------------------------------------------------------
    */

    'sender' => 'Sender',

    'from_address' => 'From address',

    'from_name' => 'From name',

    /*
    |--------------------------------------------------------------------------
    | Test
    |--------------------------------------------------------------------------
    */

    'test' => 'Test connection',

    'test_help' => 'Send a test email to your address (:email) to verify that the configuration works.',

    'send_test' => 'Send test email',

    'test_email_subject' => 'Test email from :app',

    'test_email_body' => 'This is a test email sent from the :app admin panel to confirm that your mail settings are working correctly.',

    'test_email_sent' => 'Test email sent successfully to :email.',

];
