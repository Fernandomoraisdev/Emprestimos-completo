<?php
require_once '../app/bootstrap.php';

use App\Models\User;
use App\Middleware\AuthMiddleware;
use App\Config\Config;

// Se já estiver logado, redirecionar para o dashboard
if (AuthMiddleware::check()) {
    redirect('/dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameOrEmail = sanitize($_POST['username_email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($usernameOrEmail) || empty($password)) {
        $error = 'Por favor, preencha todos os campos.';
    } else {
        $userModel = new User();
        $user = $userModel->authenticate($usernameOrEmail, $password);
        
        if ($user) {
            AuthMiddleware::login($user['id'], $user['username'], $user['email']);
            redirect('/dashboard.php');
        } else {
            $error = 'Credenciais inválidas. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= Config::getAppName() ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1><?= Config::getAppName() ?></h1>
                <p>Faça login para acessar o sistema</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?= $error ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= $success ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="username_email">E-mail ou Usuário</label>
                    <input 
                        type="text" 
                        id="username_email" 
                        name="username_email" 
                        value="<?= htmlspecialchars($usernameOrEmail ?? '') ?>"
                        required
                        autocomplete="username"
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">Senha</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required
                        autocomplete="current-password"
                    >
                </div>
                
                <button type="submit" class="btn btn-primary btn-login">
                    Entrar
                </button>
            </form>
            
            <div class="login-footer">
                <p>Usuário padrão: <strong>admin</strong></p>
                <p>Senha padrão: <strong>admin123</strong></p>
            </div>
        </div>
    </div>
</body>
</html>

