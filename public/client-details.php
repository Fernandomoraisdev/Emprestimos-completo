<?php
require_once '../app/bootstrap.php';

use App\Models\Client;
use App\Middleware\AuthMiddleware;

AuthMiddleware::requireAuth();

$clientModel = new Client();

$clientId = (int)($_GET['id'] ?? 0);
if (!$clientId) {
    redirect('/clients.php');
}

$client = $clientModel->getClientWithLoans($clientId);
if (!$client) {
    redirect('/clients.php');
}

$summary = $clientModel->getClientSummary($clientId);
$currentUser = AuthMiddleware::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($client['full_name']) ?> - <?= Config::getAppName() ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include '../app/views/partials/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><?= htmlspecialchars($client['full_name']) ?></h1>
            <div class="header-actions">
                <a href="client-form.php?id=<?= $client['id'] ?>" class="btn btn-secondary">
                    <i class="icon-edit"></i> Editar
                </a>
                <a href="loan-form.php?client_id=<?= $client['id'] ?>" class="btn btn-primary">
                    <i class="icon-plus"></i> Novo Empréstimo
                </a>
                <a href="clients.php" class="btn btn-outline">
                    <i class="icon-arrow-left"></i> Voltar
                </a>
            </div>
        </div>
        
        <div class="client-details-grid">
            <!-- Informações do Cliente -->
            <div class="client-info-card">
                <h3>Informações Pessoais</h3>
                
                <div class="info-list">
                    <div class="info-item">
                        <strong>Telefone:</strong>
                        <span><?= htmlspecialchars($client['phone']) ?></span>
                    </div>
                    
                    <div class="info-item">
                        <strong>Endereço:</strong>
                        <span><?= htmlspecialchars($client['address']) ?></span>
                    </div>
                    
                    <?php if ($client['referrer_name']): ?>
                        <div class="info-item">
                            <strong>Indicado por:</strong>
                            <span><?= htmlspecialchars($client['referrer_name']) ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($client['notes']): ?>
                        <div class="info-item">
                            <strong>Observações:</strong>
                            <span><?= nl2br(htmlspecialchars($client['notes'])) ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="info-item">
                        <strong>Cadastrado em:</strong>
                        <span><?= formatDate($client['created_at']) ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Resumo Financeiro -->
            <div class="financial-summary-card">
                <h3>Resumo Financeiro</h3>
                
                <div class="summary-stats">
                    <div class="stat-card">
                        <div class="stat-value"><?= $summary['total_loans'] ?></div>
                        <div class="stat-label">Empréstimos</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-value"><?= formatCurrency($summary['total_borrowed']) ?></div>
                        <div class="stat-label">Total Emprestado</div>
                    </div>
                    
                    <div class="stat-card warning">
                        <div class="stat-value"><?= formatCurrency($summary['total_pending']) ?></div>
                        <div class="stat-label">Em Aberto</div>
                    </div>
                    
                    <div class="stat-card success">
                        <div class="stat-value"><?= formatCurrency($summary['total_paid']) ?></div>
                        <div class="stat-label">Quitado</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Histórico de Empréstimos -->
        <div class="loans-history">
            <div class="section-header">
                <h3>Histórico de Empréstimos</h3>
                <a href="loan-form.php?client_id=<?= $client['id'] ?>" class="btn btn-primary btn-sm">
                    <i class="icon-plus"></i> Novo Empréstimo
                </a>
            </div>
            
            <?php if (empty($client['loans'])): ?>
                <div class="empty-state">
                    <i class="icon-credit-card"></i>
                    <h4>Nenhum empréstimo encontrado</h4>
                    <p>Este cliente ainda não possui empréstimos cadastrados.</p>
                    <a href="loan-form.php?client_id=<?= $client['id'] ?>" class="btn btn-primary">
                        <i class="icon-plus"></i> Cadastrar Primeiro Empréstimo
                    </a>
                </div>
            <?php else: ?>
                <div class="loans-table-container">
                    <table class="loans-table">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Valor</th>
                                <th>Com Juros</th>
                                <th>Vencimento</th>
                                <th>Multa</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($client['loans'] as $loan): ?>
                                <?php
                                $isOverdue = $loan['due_date'] < date('Y-m-d') && $loan['status'] === 'em_aberto';
                                $delayDays = $isOverdue ? calculateDelayDays($loan['due_date']) : 0;
                                ?>
                                <tr class="<?= $isOverdue ? 'overdue' : '' ?>">
                                    <td><?= formatDate($loan['loan_date']) ?></td>
                                    <td><?= formatCurrency($loan['amount']) ?></td>
                                    <td><?= formatCurrency($loan['amount_with_interest']) ?></td>
                                    <td>
                                        <?= formatDate($loan['due_date']) ?>
                                        <?php if ($isOverdue): ?>
                                            <br><small class="text-danger"><?= $delayDays ?> dias de atraso</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= $loan['fine_amount'] > 0 ? formatCurrency($loan['fine_amount']) : '-' ?>
                                    </td>
                                    <td class="font-weight-bold">
                                        <?= formatCurrency($loan['total_amount_due']) ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= $loan['status'] ?>">
                                            <?= ucfirst(str_replace('_', ' ', $loan['status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($loan['status'] === 'em_aberto'): ?>
                                            <a href="loan-payment.php?id=<?= $loan['id'] ?>" class="btn btn-sm btn-success" title="Registrar Pagamento">
                                                <i class="icon-dollar-sign"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="loan-details.php?id=<?= $loan['id'] ?>" class="btn btn-sm btn-outline" title="Ver Detalhes">
                                            <i class="icon-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="js/app.js"></script>
</body>
</html>

