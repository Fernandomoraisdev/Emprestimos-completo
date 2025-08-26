<?php
require_once '../app/bootstrap.php';

use App\Middleware\AuthMiddleware;

// Fazer logout
AuthMiddleware::logout();

// Redirecionar para a página de login
redirect('/login.php');
?>

