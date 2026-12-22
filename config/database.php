<?php

return [

    'default' => 'sqlite',

    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => true,
            'busy_timeout' => 5000,
            // Take the write lock at the start of a transaction, so that what
            // the transaction reads is still true when it writes.
            'transaction_mode' => 'IMMEDIATE',
        ],
    ],

];
