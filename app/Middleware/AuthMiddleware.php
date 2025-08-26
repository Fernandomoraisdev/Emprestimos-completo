<?php

namespace App\Middleware;

class AuthMiddleware
{
    public static function check()
    {
        if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            return false;
        }
        
        // Verificar se a sessão não expirou
        $sessionLifetime = $_ENV['SESSION_LIFETIME'] ?? 3600;
        if (isset($_SESSION['last_activity']) && 
            (time() - $_SESSION['last_activity'] > $sessionLifetime)) {
            self::logout();
            return false;
        }
        
        // Atualizar último acesso
        $_SESSION['last_activity'] = time();
        return true;
    }
    
    public static function requireAuth()
    {
        if (!self::check()) {
            header('Location: /login.php');
            exit;
        }
    }
    
    public static function login($userId, $username, $email)
    {
        $_SESSION['user_id'] = $userId;
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        $_SESSION['last_activity'] = time();
        
        // Regenerar ID da sessão para segurança
        session_regenerate_id(true);
    }
    
    public static function logout()
    {
        $_SESSION = array();
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    public static function getCurrentUser()
    {
        if (self::check()) {
            return [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'email' => $_SESSION['email']
            ];
        }
        return null;
    }
}

