<?php
// Settings for the member area on MilesWeb. On the hosting this file is named config.local.php.
// Fill in only what is between the quotes. Use letters and digits in the passwords; a ' or \ would break this file.
return [
    // From the Databases page of the control panel
    'DB_HOST' => 'localhost',
    'DB_NAME' => '',
    'DB_USER' => '',
    'DB_PASS' => '',

    // The mailbox that sends the login codes, from the Emails page of the control panel
    'SMTP_HOST' => '',
    'SMTP_PORT' => '465',
    'SMTP_USER' => 'noreply@mpgstsa.org',
    'SMTP_PASS' => '',

    // Asked for once, on setup.php
    'SETUP_CODE' => '',

    // Do not change these
    'APP_ENV' => 'live',
    'APP_KEY' => '',
];
