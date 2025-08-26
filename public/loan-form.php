<?php
require_once '../app/bootstrap.php';

use App\Models\Loan;
use App\Models\Client;
use App\Middleware\AuthMiddleware;

AuthMiddleware::requireAuth();

$loanModel = new Loan();
$clientModel = new Client();
$error = '';
$success = '';

// Verificar se foi especificado um cliente
$clientId = (int)($_GET['client_id'] ?? 0);
$selectedClient = null;

if ($clientId) {
    $selectedClient = $clientModel->findById($clientId);
    if (!$selectedClient) {
        redirect('/clients.php');
    }
}

// Buscar todos os clientes para o select
$allClients = $clientModel->getAll('', 1000, 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'client_id' => (int)($_POST['client_id'] ?? 0),
        'amount' => (float)($_POST['amount'] ?? 0),
        'loan_date' => sanitize($_POST['loan_date'] ?? date('Y-m-d'))
    ];
    
    // Validação
    if (empty($data['client_id'])) {
        $error = 'Selecione um cliente.';
    } elseif ($data['amount'] <= 0) {
        $error = 'O valor do empréstimo deve ser maior que zero.';
    } elseif (empty($data['loan_date'])) {
        $error = 'A data do empréstimo é obrigatória.';
    } else {
        try {
            $result = $loanModel->create($data);
            
            if ($result) {
                $success = 'Empréstimo cadastrado com sucesso!';
                // Redirecionar após 2 segundos
                $redirectUrl = $clientId ? "/client-details.php?id=$clientId" : "/loans.php";
                header("refresh:2;url=$redirectUrl");
            } else {
                $error = 'Erro ao cadastrar empréstimo. Tente novamente.';
            }
        } catch (Exception $e) {
            $error = 'Erro ao cadastrar empréstimo: ' . $e->getMessage();
        }
    }
}

$currentUser = AuthMiddleware::getCurrentUser();
$interestRate = Config::getInterestRate();
$defaultTermDays = Config::getDefaultLoanTermDays();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Empréstimo - <?= Config::getAppName() ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include '../app/views/partials/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Novo Empréstimo</h1>
            <a href="<?= $clientId ? "/client-details.php?id=$clientId" : "/loans.php" ?>" class="btn btn-outline">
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
                <br><small>Redirecionando...</small>
            </div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" class="loan-form" id="loanForm">
                <div class="form-section">
                    <h3>Dados do Empréstimo</h3>
                    
                    <div class="form-group">
                        <label for="client_id">Cliente *</label>
                        <select id="client_id" name="client_id" required <?= $selectedClient ? 'disabled' : '' ?>>
                            <option value="">Selecione um cliente</option>
                            <?php foreach ($allClients as $client): ?>
                                <option value="<?= $client['id'] ?>" <?= ($selectedClient && $client['id'] == $selectedClient['id']) || (!$selectedClient && $client['id'] == ($data['client_id'] ?? 0)) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($client['full_name']) ?> - <?= htmlspecialchars($client['phone']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($selectedClient): ?>
                            <input type="hidden" name="client_id" value="<?= $selectedClient['id'] ?>">
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="amount">Valor do Empréstimo *</label>
                        <input 
                            type="number" 
                            id="amount" 
                            name="amount" 
                            step="0.01" 
                            min="0.01"
                            value="<?= htmlspecialchars($data['amount'] ?? '') ?>"
                            required
                            placeholder="0,00"
                            onchange="calculateLoan()"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="loan_date">Data do Empréstimo *</label>
                        <input 
                            type="date" 
                            id="loan_date" 
                            name="loan_date" 
                            value="<?= htmlspecialchars($data['loan_date'] ?? date('Y-m-d')) ?>"
                            required
                            onchange="calculateLoan()"
                        >
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Cálculos Automáticos</h3>
                    
                    <div class="calculation-grid">
                        <div class="calc-item">
                            <label>Taxa de Juros</label>
                            <div class="calc-value"><?= $interestRate ?>%</div>
                        </div>
                        
                        <div class="calc-item">
                            <label>Prazo</label>
                            <div class="calc-value"><?= $defaultTermDays ?> dias</div>
                        </div>
                        
                        <div class="calc-item">
                            <label>Valor com Juros</label>
                            <div class="calc-value" id="amountWithInterest">R$ 0,00</div>
                        </div>
                        
                        <div class="calc-item">
                            <label>Data de Vencimento</label>
                            <div class="calc-value" id="dueDate">-</div>
                        </div>
                        
                        <div class="calc-item">
                            <label>Multa Diária (após vencimento)</label>
                            <div class="calc-value"><?= formatCurrency(Config::getDailyFine()) ?></div>
                        </div>
                        
                        <div class="calc-item highlight">
                            <label>Valor dos Juros</label>
                            <div class="calc-value" id="interestAmount">R$ 0,00</div>
                        </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-save"></i>
                        Cadastrar Empréstimo
                    </button>
                    <a href="<?= $clientId ? "/client-details.php?id=$clientId" : "/loans.php" ?>" class="btn btn-outline">
                        Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="js/app.js"></script>
    <script>
        const interestRate = <?= $interestRate ?>;
        const defaultTermDays = <?= $defaultTermDays ?>;
        
        function calculateLoan() {
            const amount = parseFloat(document.getElementById('amount').value) || 0;
            const loanDate = document.getElementById('loan_date').value;
            
            if (amount > 0) {
                const interestAmount = amount * (interestRate / 100);
                const amountWithInterest = amount + interestAmount;
                
                document.getElementById('interestAmount').textContent = formatCurrency(interestAmount);
                document.getElementById('amountWithInterest').textContent = formatCurrency(amountWithInterest);
            } else {
                document.getElementById('interestAmount').textContent = 'R$ 0,00';
                document.getElementById('amountWithInterest').textContent = 'R$ 0,00';
            }
            
            if (loanDate) {
                const loan = new Date(loanDate);
                const due = new Date(loan);
                due.setDate(due.getDate() + defaultTermDays);
                
                document.getElementById('dueDate').textContent = due.toLocaleDateString('pt-BR');
            } else {
                document.getElementById('dueDate').textContent = '-';
            }
        }
        
        function formatCurrency(value) {
            return new Intl.NumberFormat('pt-BR', {
                style: 'currency',
                currency: 'BRL'
            }).format(value);
        }
        
        // Calcular ao carregar a página
        document.addEventListener('DOMContentLoaded', calculateLoan);
    </script>
</body>
</html>

