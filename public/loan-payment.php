<?php
require_once '../app/bootstrap.php';

use App\Models\Loan;
use App\Middleware\AuthMiddleware;

AuthMiddleware::requireAuth();

$loanModel = new Loan();
$error = '';
$success = '';

$loanId = (int)($_GET['id'] ?? 0);
if (!$loanId) {
    redirect('/loans.php');
}

$loan = $loanModel->findById($loanId);
if (!$loan || $loan['status'] !== 'em_aberto') {
    redirect('/loans.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentType = sanitize($_POST['payment_type'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    if (empty($paymentType) || !in_array($paymentType, ['juros', 'total'])) {
        $error = 'Selecione o tipo de pagamento.';
    } else {
        $amount = $paymentType === 'juros' 
            ? ($loan['amount'] * ($loan['interest_rate'] / 100))
            : $loan['total_amount_due'];
        
        try {
            $result = $loanModel->markPayment($loanId, $paymentType, $amount, $notes);
            
            if ($result) {
                $success = 'Pagamento registrado com sucesso!';
                // Redirecionar após 2 segundos
                header("refresh:2;url=/loan-details.php?id=$loanId");
            } else {
                $error = 'Erro ao registrar pagamento. Tente novamente.';
            }
        } catch (Exception $e) {
            $error = 'Erro ao registrar pagamento: ' . $e->getMessage();
        }
    }
}

$currentUser = AuthMiddleware::getCurrentUser();
$interestAmount = $loan['amount'] * ($loan['interest_rate'] / 100);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Pagamento - <?= Config::getAppName() ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include '../app/views/partials/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Registrar Pagamento</h1>
            <a href="loan-details.php?id=<?= $loan['id'] ?>" class="btn btn-outline">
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
        
        <div class="payment-container">
            <!-- Informações do Empréstimo -->
            <div class="loan-info-card">
                <h3>Informações do Empréstimo</h3>
                
                <div class="loan-details">
                    <div class="detail-item">
                        <strong>Cliente:</strong>
                        <span><?= htmlspecialchars($loan['client_name']) ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Valor Original:</strong>
                        <span><?= formatCurrency($loan['amount']) ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Taxa de Juros:</strong>
                        <span><?= $loan['interest_rate'] ?>%</span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Valor com Juros:</strong>
                        <span><?= formatCurrency($loan['amount_with_interest']) ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Data de Vencimento:</strong>
                        <span><?= formatDate($loan['due_date']) ?></span>
                    </div>
                    
                    <?php if ($loan['delay_days'] > 0): ?>
                        <div class="detail-item warning">
                            <strong>Dias de Atraso:</strong>
                            <span><?= $loan['delay_days'] ?> dias</span>
                        </div>
                        
                        <div class="detail-item warning">
                            <strong>Multa por Atraso:</strong>
                            <span><?= formatCurrency($loan['fine_amount']) ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="detail-item highlight">
                        <strong>Total a Pagar:</strong>
                        <span><?= formatCurrency($loan['total_amount_due']) ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Formulário de Pagamento -->
            <div class="payment-form-card">
                <h3>Registrar Pagamento</h3>
                
                <form method="POST" class="payment-form">
                    <div class="payment-options">
                        <div class="payment-option">
                            <label class="payment-option-label">
                                <input type="radio" name="payment_type" value="juros" required>
                                <div class="payment-option-content">
                                    <h4>Pagamento Apenas dos Juros</h4>
                                    <div class="payment-amount"><?= formatCurrency($interestAmount) ?></div>
                                    <p>O cliente pagará apenas os juros, mantendo o empréstimo ativo.</p>
                                </div>
                            </label>
                        </div>
                        
                        <div class="payment-option">
                            <label class="payment-option-label">
                                <input type="radio" name="payment_type" value="total" required>
                                <div class="payment-option-content">
                                    <h4>Quitação Total</h4>
                                    <div class="payment-amount"><?= formatCurrency($loan['total_amount_due']) ?></div>
                                    <p>O cliente quitará completamente o empréstimo<?= $loan['fine_amount'] > 0 ? ' (incluindo multas)' : '' ?>.</p>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Observações (opcional)</label>
                        <textarea 
                            id="notes" 
                            name="notes" 
                            rows="3"
                            placeholder="Adicione observações sobre o pagamento..."
                        ><?= htmlspecialchars($notes ?? '') ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success">
                            <i class="icon-check"></i>
                            Confirmar Pagamento
                        </button>
                        <a href="loan-details.php?id=<?= $loan['id'] ?>" class="btn btn-outline">
                            Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- QR Code PIX -->
        <div class="pix-section">
            <h3>Pagamento via PIX</h3>
            <p>Gere um QR Code PIX para facilitar o pagamento do cliente:</p>
            
            <div class="pix-buttons">
                <a href="generate-pix.php?loan_id=<?= $loan['id'] ?>&type=juros" class="btn btn-secondary">
                    <i class="icon-qr-code"></i>
                    QR Code - Juros (<?= formatCurrency($interestAmount) ?>)
                </a>
                <a href="generate-pix.php?loan_id=<?= $loan['id'] ?>&type=total" class="btn btn-primary">
                    <i class="icon-qr-code"></i>
                    QR Code - Total (<?= formatCurrency($loan['total_amount_due']) ?>)
                </a>
            </div>
        </div>
    </div>
    
    <script src="js/app.js"></script>
    <script>
        // Destacar opção selecionada
        document.querySelectorAll('input[name="payment_type"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.querySelectorAll('.payment-option').forEach(option => {
                    option.classList.remove('selected');
                });
                
                if (this.checked) {
                    this.closest('.payment-option').classList.add('selected');
                }
            });
        });
    </script>
</body>
</html>

