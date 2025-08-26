<?php
require_once '../app/bootstrap.php';

use App\Middleware\AuthMiddleware;

// Verificar se está logado
if (AuthMiddleware::check()) {
    redirect('/dashboard.php');
} else {
    redirect('/login.php');
}
?>

