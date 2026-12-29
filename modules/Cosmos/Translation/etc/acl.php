<?php

return [
    'Cosmos_Backend::system' => ['children' => [
        'Cosmos_Translation::translations' => ['label' => 'Translations', 'sort' => 90],
    ]],
];
