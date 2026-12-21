<?php

declare(strict_types=1);

return [
    'default' => 'local',

    'disks' => [
        // Tidak ada berkas unggahan; penyimpanan lokal tidak dilayani lewat web.
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => false,
        ],
    ],
];
