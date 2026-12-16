<?php

return [
    'admin_reset_password' => [
        'label' => 'Administrator: reset password',
        'subject' => 'Reset your administration password',
        'template' => 'Cosmos_User::email/reset-password',
        'variables' => ['name', 'reset_url', 'minutes'],
        'required' => ['reset_url'],
    ],
];
