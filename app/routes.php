<?php
/** @var Router $router */

// Public / player
$router->get('/',                       'HomeController@index');
$router->get('/leaderboard',            'LeaderboardController@index');
$router->get('/register',               'AuthController@showRegister');
$router->post('/register',              'AuthController@register');
$router->get('/login',                  'AuthController@showLogin');
$router->post('/login',                 'AuthController@login');
$router->post('/logout',                'AuthController@logout');

$router->post('/predict/{id}',                 'PredictionController@save');
$router->get('/my-predictions',                'PredictionController@mine');
$router->post('/my-predictions/{id}/delete',   'PredictionController@delete');

$router->get('/profile',                'ProfileController@show');
$router->post('/profile',               'ProfileController@update');
$router->post('/profile/delete',        'ProfileController@destroy');

// JSON API
$router->get('/api/matches',            'ApiController@matches');
$router->get('/api/leaderboard',        'ApiController@leaderboard');
$router->post('/api/predict',           'ApiController@predict');

// Admin
$router->get('/admin',                          'AdminController@dashboard');
$router->get('/admin/matches/create',           'AdminController@createMatch');
$router->post('/admin/matches',                 'AdminController@storeMatch');
$router->get('/admin/matches/{id}/edit',        'AdminController@editMatch');
$router->post('/admin/matches/{id}',            'AdminController@updateMatch');
$router->post('/admin/matches/{id}/result',     'AdminController@saveResult');
$router->post('/admin/matches/{id}/delete',     'AdminController@deleteMatch');

$router->get('/admin/users',                    'AdminController@users');
$router->post('/admin/users/{id}/role',         'AdminController@changeRole');
$router->post('/admin/users/{id}/delete',       'AdminController@deleteUser');

$router->get('/admin/predictions',              'AdminController@predictions');
$router->post('/admin/predictions/{id}/delete', 'AdminController@deletePrediction');

$router->get('/admin/leaderboard',              'AdminController@leaderboard');
$router->post('/admin/leaderboard/recalculate', 'AdminController@recalculate');
$router->post('/admin/leaderboard/{id}/delete', 'AdminController@deleteBoardRow');
