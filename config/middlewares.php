<?php

return [
    // Middlewares globaux appliqués à toutes les requêtes
    'global' => [
        \App\Middlewares\CorsMiddleware::class,
        \App\Middlewares\JsonMiddleware::class,
    ],
    
    // Middlewares nommés qui peuvent être appliqués par route
    'route' => [
        'auth' => \App\Middlewares\AuthMiddleware::class,
        'admin' => \App\Middlewares\AdminMiddleware::class,
    ],
]; 