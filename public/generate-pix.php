<?php
require_once '../app/bootstrap.php';

use App\Models\Loan;
use App\Services\PixService;
use App\Middleware\AuthMiddleware;

AuthMiddleware::requireAuth();

$loanModel = new Loan();
$pixService = new PixService();

$error = '';
$qrCodeData = null;

// Parâmetros
$loanId = (int)($_GET['loan_id'] ?? 0);
$type = sanitize($_GET['type'] ?? '');
$customAmount = (float)($_GET['amount'] ?? 0);

$loan = null;
$amount = 0;
$description = '';

if ($loanId) {
    $loan = $loanModel->findById($loanId);
    if (!$loan) {
        redirect('/loans.php');
    }
    
    if ($type === 'juros') {
        $amount = $loan['amount'] * ($loan['interest_rate'] / 100);
        $description = "Juros - {$loan['client_name']}";
    } elseif ($type === 'total') {
        $amount = $loan['total_amount_due'];
        $description = "Quitacao - {$loan['client_name']}";
    } else {
        $error = 'Tipo de pagamento inválido.';
    }
} elseif ($customAmount > 0) {
    $amount = $customAmount;
    $description = 'Pagamento PIX';
} else {
    $error = 'Parâmetros inválidos.';
}

// Gerar QR Code se não houver erro
if (!$error && $amount > 0) {
    try {
        $qrCodeData = $pixService->generateQrCode($amount, $description);
    } catch (Exception $e) {
        $error = 'Erro ao gerar QR Code: ' . $e->getMessage();
    }
}

$currentUser = AuthMiddleware::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code PIX - <?= Config::getAppName() ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include '../app/views/partials/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>QR Code PIX</h1>
            <a href="<?= $loan ? "/loan-payment.php?id={$loan['id']}" : "/dashboard.php" ?>" class="btn btn-outline">
                <i class="icon-arrow-left"></i> Voltar
            </a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?= $error ?>
            </div>
        <?php else: ?>
            <div class="pix-container">
                <!-- Informações do Pagamento -->
                <div class="payment-info-card">
                    <h3>Informações do Pagamento</h3>
                    
                    <?php if ($loan): ?>
                        <div class="info-list">
                            <div class="info-item">
                                <strong>Cliente:</strong>
                                <span><?= htmlspecialchars($loan['client_name']) ?></span>
                            </div>
                            
                            <div class="info-item">
                                <strong>Tipo:</strong>
                                <span><?= $type === 'juros' ? 'Pagamento de Juros' : 'Quitação Total' ?></span>
                            </div>
                            
                            <?php if ($type === 'juros'): ?>
                                <div class="info-item">
                                    <strong>Valor Original:</strong>
                                    <span><?= formatCurrency($loan['amount']) ?></span>
                                </div>
                                
                                <div class="info-item">
                                    <strong>Taxa de Juros:</strong>
                                    <span><?= $loan['interest_rate'] ?>%</span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($loan['delay_days'] > 0): ?>
                                <div class="info-item warning">
                                    <strong>Dias de Atraso:</strong>
                                    <span><?= $loan['delay_days'] ?> dias</span>
                                </div>
                                
                                <div class="info-item warning">
                                    <strong>Multa:</strong>
                                    <span><?= formatCurrency($loan['fine_amount']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="payment-amount">
                        <strong>Valor a Pagar:</strong>
                        <span class="amount-value"><?= formatCurrency($amount) ?></span>
                    </div>
                </div>
                
                <!-- QR Code -->
                <div class="qr-code-card">
                    <h3>QR Code PIX</h3>
                    
                    <div class="qr-code-display">
                        <img src="<?= $qrCodeData['qr_code_data'] ?>" alt="QR Code PIX" class="qr-code-image">
                    </div>
                    
                    <div class="qr-code-info">
                        <p><strong>Chave PIX:</strong> <?= Config::getPixKeyCpf() ?></p>
                        <p><strong>Beneficiário:</strong> <?= Config::getPixRecipientName() ?></p>
                        <p><strong>Valor:</strong> <?= formatCurrency($amount) ?></p>
                    </div>
                    
                    <div class="qr-code-actions">
                        <button onclick="copyPixCode()" class="btn btn-primary">
                            <i class="icon-copy"></i> Copiar Código PIX
                        </button>
                        <button onclick="downloadQrCode()" class="btn btn-secondary">
                            <i class="icon-download"></i> Baixar QR Code
                        </button>
                        <button onclick="printQrCode()" class="btn btn-outline">
                            <i class="icon-printer"></i> Imprimir
                        </button>
                    </div>
                </div>
                
                <!-- Código PIX -->
                <div class="pix-code-card">
                    <h3>Código PIX (Copia e Cola)</h3>
                    <div class="pix-code-container">
                        <textarea id="pixCode" readonly class="pix-code-text"><?= $qrCodeData['payload'] ?></textarea>
                    </div>
                    <p class="pix-code-help">
                        <small>
                            <i class="icon-info"></i>
                            O cliente pode copiar este código e colar no aplicativo do banco para fazer o pagamento PIX.
                        </small>
                    </p>
                </div>
                
                <!-- Instruções -->
                <div class="instructions-card">
                    <h3>Como usar</h3>
                    <ol class="instructions-list">
                        <li>Mostre o QR Code para o cliente escanear com o aplicativo do banco</li>
                        <li>Ou envie o código PIX (copia e cola) para o cliente</li>
                        <li>Após o pagamento, registre o pagamento no sistema</li>
                        <li>O QR Code é válido por tempo indeterminado</li>
                    </ol>
                    
                    <?php if ($loan): ?>
                        <div class="post-payment-action">
                            <a href="loan-payment.php?id=<?= $loan['id'] ?>" class="btn btn-success">
                                <i class="icon-check"></i> Registrar Pagamento Recebido
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="js/app.js"></script>
    <script>
        function copyPixCode() {
            const pixCode = document.getElementById('pixCode');
            pixCode.select();
            pixCode.setSelectionRange(0, 99999); // Para mobile
            
            try {
                document.execCommand('copy');
                showNotification('Código PIX copiado para a área de transferência!', 'success');
            } catch (err) {
                showNotification('Erro ao copiar código PIX', 'error');
            }
        }
        
        function downloadQrCode() {
            const qrCodeImg = document.querySelector('.qr-code-image');
            const link = document.createElement('a');
            link.download = 'qr-code-pix-<?= $amount ?>.png';
            link.href = qrCodeImg.src;
            link.click();
        }
        
        function printQrCode() {
            const printWindow = window.open('', '_blank');
            const qrCodeImg = document.querySelector('.qr-code-image');
            const pixCode = document.getElementById('pixCode').value;
            
            printWindow.document.write(`
                <html>
                <head>
                    <title>QR Code PIX - <?= formatCurrency($amount) ?></title>
                    <style>
                        body { font-family: Arial, sans-serif; text-align: center; padding: 20px; }
                        .qr-code { margin: 20px 0; }
                        .info { margin: 10px 0; }
                        .pix-code { font-family: monospace; font-size: 12px; word-break: break-all; margin: 20px 0; padding: 10px; border: 1px solid #ccc; }
                    </style>
                </head>
                <body>
                    <h2><?= Config::getAppName() ?></h2>
                    <h3>QR Code PIX - <?= formatCurrency($amount) ?></h3>
                    <?php if ($loan): ?>
                        <p><strong>Cliente:</strong> <?= htmlspecialchars($loan['client_name']) ?></p>
                        <p><strong>Tipo:</strong> <?= $type === 'juros' ? 'Pagamento de Juros' : 'Quitação Total' ?></p>
                    <?php endif; ?>
                    <div class="qr-code">
                        <img src="${qrCodeImg.src}" alt="QR Code PIX">
                    </div>
                    <div class="info">
                        <p><strong>Chave PIX:</strong> <?= Config::getPixKeyCpf() ?></p>
                        <p><strong>Beneficiário:</strong> <?= Config::getPixRecipientName() ?></p>
                        <p><strong>Valor:</strong> <?= formatCurrency($amount) ?></p>
                    </div>
                    <div class="pix-code">
                        <strong>Código PIX (Copia e Cola):</strong><br>
                        ${pixCode}
                    </div>
                </body>
                </html>
            `);
            
            printWindow.document.close();
            printWindow.print();
        }
        
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type}`;
            notification.textContent = message;
            notification.style.position = 'fixed';
            notification.style.top = '20px';
            notification.style.right = '20px';
            notification.style.zIndex = '9999';
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
    </script>
</body>
</html>

