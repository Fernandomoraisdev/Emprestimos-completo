<?php

namespace App\Config;

use Dotenv\Dotenv;

class Config
{
    private static $loaded = false;
    
    public static function load()
    {
        if (!self::$loaded) {
            $dotenv = Dotenv::createImmutable(__DIR__ . '/../../');
            $dotenv->load();
            
            // Iniciar sessão
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            self::$loaded = true;
        }
    }
    
    public static function get($key, $default = null)
    {
        return $_ENV[$key] ?? $default;
    }
    
    public static function getAppName()
    {
        return self::get('APP_NAME', 'Sistema de Empréstimos');
    }
    
    public static function getInterestRate()
    {
        return (float) self::get('INTEREST_RATE', 40);
    }
    
    public static function getDailyFine()
    {
        return (float) self::get('DAILY_FINE', 10.00);
    }
    
    public static function getDefaultLoanTermDays()
    {
        return (int) self::get('DEFAULT_LOAN_TERM_DAYS', 30);
    }
    
    public static function getPixKeyCpf()
    {
        return self::get('PIX_KEY_CPF', '127.042.587-08');
    }
    
    public static function getPixRecipientName()
    {
        return self::get('PIX_RECIPIENT_NAME', 'Sistema de Empréstimos');
    }
    
    public static function isDebug()
    {
        return self::get('APP_DEBUG', 'false') === 'true';
    }
}

