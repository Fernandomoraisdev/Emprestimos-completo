<?php

// Carregar autoloader do Composer
require_once __DIR__ . '/../vendor/autoload.php';

// Carregar configurações
use App\Config\Config;
use App\Config\Database;

// Inicializar configurações
Config::load();

// Inicializar banco de dados
Database::getInstance();

// Definir timezone
date_default_timezone_set('America/Sao_Paulo');

// Função auxiliar para redirecionamento
function redirect($url) {
    header("Location: $url");
    exit;
}

// Função auxiliar para verificar autenticação
function isAuthenticated() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Função auxiliar para requerer autenticação
function requireAuth() {
    if (!isAuthenticated()) {
        redirect('/login.php');
    }
}

// Função auxiliar para formatar moeda
function formatCurrency($value) {
    return 'R$ ' . number_format($value, 2, ',', '.');
}

// Função auxiliar para formatar data
function formatDate($date) {
    if (empty($date)) return '';
    $carbonDate = \Carbon\Carbon::parse($date);
    return $carbonDate->format('d/m/Y');
}

// Função auxiliar para calcular dias de atraso
function calculateDelayDays($dueDate) {
    $due = \Carbon\Carbon::parse($dueDate);
    $now = \Carbon\Carbon::now();
    
    if ($now->gt($due)) {
        return $now->diffInDays($due);
    }
    
    return 0;
}

// Função auxiliar para sanitizar entrada
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

