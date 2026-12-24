<?php

return [

   'paths' => ['api/*'],

    'allowed_methods' => ['*'],

   'allowed_origins' => [
    'http://localhost:5173',
    'https://skillswap-frontend-ob4m.onrender.com',
],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
