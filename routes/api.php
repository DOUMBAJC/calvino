<?php

/**
 * Routes API
 * Ce fichier contient toutes les routes pour l'API
 */

use App\Core\Application;
// use App\Core\Router;

// Récupérer le routeur de l'application
$router = Application::getInstance()->getRouter();

// Route de débug pour voir toutes les routes enregistrées
$router->get('/debug/routes', [function () use ($router) {
    $routes = $router->getRoutes();
    $routeList = [];

    foreach ($routes as $route) {
        $routeList[] = [
            'method' => $route->getMethod(),
            'path' => $route->getPath(),
            'controller' => $route->getController(),
            'action' => $route->getAction()
        ];
    }

    return [
        'total_routes' => count($routes),
        'routes' => $routeList
    ];
}]);

/**
 * Route de test pour vérifier si l'API répond
 */
$router->get('/', [function () {
    return [
        'status' => 'success',
        'message' => 'Bienvenue sur PharmaSys. L\'API de gestion de pharmacie'
    ];
}]);

$router->get('/calvino', [function (){
    return file_get_contents(__DIR__ . '/../resources/calvino.php');
}]);

/**
 * Routes d'authentification publiques
 */
$router->post('auth/login', 'AuthController@login');
$router->post('auth/refresh-token', 'AuthController@refreshToken');

/**
 * Routes protégées par authentification
 */
$router->group([
    'middleware' => 'auth'
], function () use ($router) {
    // Routes d'authentification protégées
    $router->post('/auth/logout', 'AuthController@logout');
    $router->get('/auth/profile', 'AuthController@profile');
    $router->put('/auth/profile', 'AuthController@updateProfile');
    $router->post('/auth/password', 'AuthController@changePassword');
    $router->post('/auth/force-change-password', 'AuthController@forceChangeDefaultPassword');
    
    // Routes pour la gestion des sessions
    $router->get('/auth/sessions', 'AuthController@sessions');
    $router->post('/auth/sessions/logout/{sessionId}', 'AuthController@logoutSession');
    $router->post('/auth/sessions/logout-others', 'AuthController@logoutOtherSessions');

    // Routes pour les notifications
    $router->get('/notifications', 'NotificationController@index');
    $router->get('/notifications/{id}', 'NotificationController@show');
    $router->put('/notifications/{id}/read', 'NotificationController@markAsRead');
    $router->put('/notifications/read-all', 'NotificationController@markAllAsRead');
    $router->delete('/notifications/{id}', 'NotificationController@destroy');
    $router->delete('/notifications', 'NotificationController@destroyAll');

    // Routes pour les utilisateurs (admin seulement)
    $router->group([
        'middleware' => 'admin'
    ], function () use ($router) {
        $router->get('/users', 'UserController@index');
        $router->get('/users/{id}', 'UserController@show');
        $router->post('/users', 'UserController@store');
        $router->put('/users/{id}', 'UserController@update');
        $router->delete('/users/{id}', 'UserController@destroy');
        $router->put('/users/{id}/status', 'UserController@toggleStatus');
        $router->post('/auth/register', 'AuthController@register');

        // Routes pour les journaux d'activité
        $router->get('/activity-logs', 'ActivityLogController@index');
        $router->get('/activity-logs/stats', 'ActivityLogController@stats');
        $router->get('/activity-logs/filter-options', 'ActivityLogController@filterOptions');
        $router->get('/activity-logs/export', 'ActivityLogController@export');
        $router->get('/activity-logs/download/{filename}', 'ActivityLogController@download');
        $router->get('/activity-logs/{id}', 'ActivityLogController@show');
    });

    // Routes pour les produits
    $router->get('/products', 'ProductController@index');
    $router->get('/products/{id}/sort', 'ProductController@sortByCategory');
    $router->get('/products/{id}', 'ProductController@show');
    $router->post('/products', 'ProductController@store');
    $router->put('/products/{id}', 'ProductController@update');
    $router->delete('/products/{id}', 'ProductController@destroy');

    // Routes pour les catégories
    $router->get('/categories', 'CategoryController@index');
    $router->get('/categories/icons', 'CategoryController@icons');
    $router->get('/categories/{id}', 'CategoryController@show');
    $router->post('/categories', 'CategoryController@store');
    $router->put('/categories/{id}', 'CategoryController@update');
    $router->delete('/categories/{id}', 'CategoryController@destroy');

    // Routes pour les fabricants ou fournisseurs
    $router->get('/manufacturers', 'ManufacturerController@index');
    $router->get('/manufacturers/{id}', 'ManufacturerController@show');
    $router->post('/manufacturers', 'ManufacturerController@store');
    $router->put('/manufacturers/{id}', 'ManufacturerController@update');
    $router->delete('/manufacturers/{id}', 'ManufacturerController@destroy');

    // Routes pour les clients
    $router->get('/customers', 'CustomerController@index');
    $router->get('/customers/{id}', 'CustomerController@show');
    $router->post('/customers', 'CustomerController@store');
    $router->put('/customers/{id}', 'CustomerController@update');
    $router->delete('/customers/{id}', 'CustomerController@destroy');

    // Routes pour les ventes
    $router->get('/sales', 'SaleController@index');
    $router->get('/sales/{id}', 'SaleController@show');
    $router->post('/sales', 'SaleController@store');
    $router->get('/sales/{id}/transactions', 'SaleController@getTransactions');
    $router->get('/sales/invoice/{id}', 'SaleController@generateInvoice');


    // Routes pour le tableau de bord
    $router->get('/dashboard/stats', 'DashboardController@stats');
    $router->get('/dashboard/sales-chart', 'DashboardController@salesChart');
    $router->get('/dashboard/products-chart', 'DashboardController@productsChart');
    $router->get('/dashboard/low-stock', 'DashboardController@lowStock');
    $router->get('/dashboard/monthly-sales', 'DashboardController@monthlySalesChart');
    $router->get('/dashboard/expired-products', 'DashboardController@expiredProducts');
    $router->get('/dashboard/todays-customers', 'DashboardController@todaysCustomers');
    $router->get('/dashboard/popular-categories', 'DashboardController@popularCategories');
    $router->get('/dashboard/recent-sales', 'DashboardController@recentSales');
    $router->get('/dashboard/notifications', 'DashboardController@notifications');
    $router->get('/dashboard/top-selling-products', 'DashboardController@topSellingProducts');
    $router->get('/dashboard/sales-chart/{period}', 'DashboardController@salesChartByPeriod');
    $router->get('/dashboard/recent-deliveries', 'DashboardController@recentDeliveries');
    $router->get('/dashboard/deliveries-chart/{period}', 'DashboardController@deliveriesChart');
    $router->get('/dashboard/top-manufacturers', 'DashboardController@topManufacturers');
});
