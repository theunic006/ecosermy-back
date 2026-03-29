<?php

return [

    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root'   => storage_path('app/private'),
            'serve'  => true,
            'throw'  => false,
        ],

        'public' => [
            'driver'     => 'local',
            'root'       => storage_path('app/public'),
            'url'        => env('APP_URL') . '/storage',
            'visibility' => 'public',
            'throw'      => false,
        ],

        // Disco para documentos de empleados (PDF, DNI, CV, etc.)
        // Mapeado al volumen ./documentos:/var/www/documentos en docker-compose
        'documentos' => [
            'driver'     => 'local',
            'root'       => env('DOCUMENTOS_PATH', '/var/www/documentos'),
            'visibility' => 'private',
            'throw'      => true,
        ],

        // Disco para contratos firmados escaneados
        // Mapeado al volumen ./contratos:/var/www/contratos en docker-compose
        'contratos' => [
            'driver'     => 'local',
            'root'       => env('CONTRATOS_PATH', '/var/www/contratos'),
            'visibility' => 'private',
            'throw'      => true,
        ],

    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
