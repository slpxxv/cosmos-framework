<?php

return [
    'Cosmos_Backend::system' => ['children' => [
        'Cosmos_Email::templates' => ['label' => 'E-mail templates', 'sort' => 80],
    ]],
];
