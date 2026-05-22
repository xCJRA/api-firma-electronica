<?php
// config/docusign.php

return [
    'integration_key' => env('DOCUSIGN_INTEGRATION_KEY'),
    'account_id'      => env('DOCUSIGN_ACCOUNT_ID'),
    'user_id'         => env('DOCUSIGN_USER_ID'),
    'base_uri'        => env('DOCUSIGN_BASE_URI', 'https://demo.docusign.net/restapi'),
    'auth_server'     => env('DOCUSIGN_AUTH_SERVER', 'https://account-d.docusign.com'),
    'private_key_path'=> env('DOCUSIGN_PRIVATE_KEY_PATH', 'docusign/llaves/private.key'),
    'token_expiration'=> env('DOCUSIGN_TOKEN_EXPIRATION', 3600),
];
