<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/vendor/autoload.php';

require_once dirname(__DIR__).'/src/utils.php';

use App\Controllers\AuthController;
use App\Controllers\DefaultController;
use App\Controllers\LeaderboardController;
use App\Controllers\ProfileController;
use App\Controllers\SettingsController;
use App\Core\Env;
use App\Core\RememberMe;
use App\Core\Routing;

Env::load(dirname(__DIR__).'/.env');

(new RememberMe())->restore();

$routing = new Routing();

$routing->get('/', DefaultController::class, 'index');
$routing->get('/leaderboard', LeaderboardController::class, 'index');
$routing->get('/settings', SettingsController::class, 'index');
$routing->get('/login', AuthController::class, 'login');
$routing->post('/login', AuthController::class, 'login');
$routing->get('/register', AuthController::class, 'register');
$routing->post('/register', AuthController::class, 'register');
$routing->post('/logout', AuthController::class, 'logout');
$routing->get('/profile', ProfileController::class, 'index');
$routing->get('/profile/{username}', ProfileController::class, 'show');

$routeFound = $routing->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);

if (!$routeFound) {
    http_response_code(404);
    (new DefaultController())->notFound();
}
