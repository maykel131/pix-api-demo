<?php

return [
    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            // A API não serve arquivos, então as rotas /storage ficam desligadas.
            'serve' => false,
        ],
    ],
];
