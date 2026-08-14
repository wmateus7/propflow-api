<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->group('api/v1', static function ($routes) {
    //====================CLIENTES======================================

    $routes->get('clientes/(:num)', 'Api\V1\ClienteController::show/$1');
    //não está na lista de exercício mas para deixar mais completa
    $routes->get('clientes', 'Api\V1\ClienteController::index');
    $routes->post('clientes', 'Api\V1\ClienteController::create');

    //===================AUDITORIA======================================
    $routes->post('propostas', 'Api\V1\PropostaController::create');
    $routes->get('propostas', 'Api\V1\PropostaController::index');
    $routes->get('propostas/(:num)', 'Api\V1\PropostaController::show/$1');
    $routes->get('propostas/(:num)/auditoria', 'Api\V1\PropostaController::auditoria/$1');
    $routes->patch('propostas/(:num)', 'Api\V1\PropostaController::update/$1');
    $routes->post('propostas/(:num)/submit', 'Api\V1\PropostaController::submit/$1');
    $routes->post('propostas/(:num)/approve', 'Api\V1\PropostaController::approve/$1');
    $routes->post('propostas/(:num)/reject', 'Api\V1\PropostaController::reject/$1');
    $routes->post('propostas/(:num)/cancel', 'Api\V1\PropostaController::cancel/$1');
    $routes->delete('propostas/(:num)','Api\V1\PropostaController::delete/$1');


});
