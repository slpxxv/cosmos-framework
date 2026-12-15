<?php

return [
    'password_changed' => [
        'label' => 'Password was changed',
        'subject' => 'Your password was changed',
        'template' => 'Cosmos_Email::email/password-changed',
        'variables' => ['name'],
    ],
];
