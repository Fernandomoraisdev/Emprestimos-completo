<?php
require_once '../app/bootstrap.php';

use App\Models\Client;
use App\Middleware\AuthMiddleware;

AuthMiddleware::requireAuth();

$clientModel = new Client();
$error = '';
$success = '';
$client = null;

// Verificar se é edição
$isEdit = isset($_GET['id']) && !empty($_GET['id']);
$clientId = $isEdit ? (int)$_GET['id'] : null;

if ($isEdit) {
    $client = $clientModel->findById($clientId);
    if (!$client) {
        redirect('/clients.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'full_name' => sanitize($_POST['full_name'] ?? ''),
        'phone' => sanitize($_POST['phone'] ?? ''),
        'address' => sanitize($_POST['address'] ?? ''),
        'referrer_name' => sanitize($_POST['referrer_name'] ?? ''),
        'notes' => sanitize($_POST['notes'] ?? '')
    ];
    
    // Validação
    if (empty($data['full_name'])) {
        $error = 'O nome completo é obrigatório.';
    } elseif (empty($data['phone'])) {
        $error = 'O telefone é obrigatório.';
    } elseif (empty($data['address'])) {
        $error = 'O endereço é obrigatório.';
    } else {
        try {
            if ($isEdit) {
                $result = $clientModel->update($clientId, $data);
                $success = 'Cliente atualizado com sucesso!';
            } else {
                $result = $clientModel->create($data);
                $success = 'Cliente cadastrado com sucesso!';
            }
            
            if ($result) {
                // Redirecionar após 2 segundos
                header("refresh:2;url=/clients.php");
            } else {
                $error = 'Erro ao salvar cliente. Tente novamente.';
            }
        } catch (Exception $e) {
            $error = 'Erro ao salvar cliente: ' . $e->getMessage();
        }
    }
}

$currentUser = AuthMiddleware::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Editar' : 'Cadastrar' ?> Cliente - <?= Config::getAppName() ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include '../app/views/partials/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><?= $isEdit ? 'Editar' : 'Cadastrar' ?> Cliente</h1>
            <a href="clients.php" class="btn btn-outline">
                <i class="icon-arrow-left"></i> Voltar
            </a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?= $error ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= $success ?>
                <br><small>Redirecionando para a lista de clientes...</small>
            </div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" class="client-form">
                <div class="form-section">
                    <h3>Dados Pessoais</h3>
                    
                    <div class="form-group">
                        <label for="full_name">Nome Completo *</label>
                        <input 
                            type="text" 
                            id="full_name" 
                            name="full_name" 
                            value="<?= htmlspecialchars($client['full_name'] ?? $data['full_name'] ?? '') ?>"
                            required
                            maxlength="255"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Telefone *</label>
                        <input 
                            type="tel" 
                            id="phone" 
                            name="phone" 
                            value="<?= htmlspecialchars($client['phone'] ?? $data['phone'] ?? '') ?>"
                            required
                            maxlength="20"
                            placeholder="(11) 99999-9999"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Endereço Completo *</label>
                        <textarea 
                            id="address" 
                            name="address" 
                            required
                            rows="3"
                            placeholder="Rua, número, bairro, cidade, CEP"
                        ><?= htmlspecialchars($client['address'] ?? $data['address'] ?? '') ?></textarea>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Informações Adicionais</h3>
                    
                    <div class="form-group">
                        <label for="referrer_name">Nome de Quem Indicou</label>
                        <input 
                            type="text" 
                            id="referrer_name" 
                            name="referrer_name" 
                            value="<?= htmlspecialchars($client['referrer_name'] ?? $data['referrer_name'] ?? '') ?>"
                            maxlength="255"
                            placeholder="Opcional"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Observações</label>
                        <textarea 
                            id="notes" 
                            name="notes" 
                            rows="4"
                            placeholder="Anotações sobre o cliente (opcional)"
                        ><?= htmlspecialchars($client['notes'] ?? $data['notes'] ?? '') ?></textarea>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-save"></i>
                        <?= $isEdit ? 'Atualizar' : 'Cadastrar' ?> Cliente
                    </button>
                    <a href="clients.php" class="btn btn-outline">
                        Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="js/app.js"></script>
    <script>
        // Máscara para telefone
        document.getElementById('phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 11) {
                value = value.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
            } else if (value.length >= 7) {
                value = value.replace(/(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3');
            } else if (value.length >= 3) {
                value = value.replace(/(\d{2})(\d{0,5})/, '($1) $2');
            }
            e.target.value = value;
        });
    </script>
</body>
</html>

