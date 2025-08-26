<?php
require_once '../app/bootstrap.php';

use App\Models\Loan;
use App\Models\Client;
use App\Middleware\AuthMiddleware;

AuthMiddleware::requireAuth();

$loanModel = new Loan();
$clientModel = new Client();

// Obter resumo financeiro
$financialSummary = $loanModel->getFinancialSummary();

// Obter empréstimos em atraso
$overdueLoans = $loanModel->getOverdueLoans();

// Obter empréstimos que vencem hoje
$loansDueToday = $loanModel->getLoansDueToday();

// Obter estatísticas de clientes
$totalClients = $clientModel->getCount();

$currentUser = AuthMiddleware::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= Config::getAppName() ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include '../app/views/partials/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Dashboard Financeiro</h1>
            <div class="header-actions">
                <button onclick="refreshDashboard()" class="btn btn-outline">
                    <i class="icon-refresh-cw"></i> Atualizar
                </button>
                <a href="loan-form.php" class="btn btn-primary">
                    <i class="icon-plus"></i> Novo Empréstimo
                </a>
            </div>
        </div>
        
        <!-- Métricas Principais -->
        <div class="metrics-grid">
            <div class="metric-card primary">
                <div class="metric-icon">
                    <i class="icon-dollar-sign"></i>
                </div>
                <div class="metric-content">
                    <h3>Total Emprestado</h3>
                    <div class="metric-value"><?= formatCurrency($financialSummary['total_lent']) ?></div>
                    <div class="metric-subtitle"><?= $financialSummary['total_loans'] ?> empréstimos</div>
                </div>
            </div>
            
            <div class="metric-card success">
                <div class="metric-icon">
                    <i class="icon-trending-up"></i>
                </div>
                <div class="metric-content">
                    <h3>Total com Juros</h3>
                    <div class="metric-value"><?= formatCurrency($financialSummary['total_with_interest']) ?></div>
                    <div class="metric-subtitle">Valor total previsto</div>
                </div>
            </div>
            
            <div class="metric-card warning">
                <div class="metric-icon">
                    <i class="icon-clock"></i>
                </div>
                <div class="metric-content">
                    <h3>Total a Receber</h3>
                    <div class="metric-value"><?= formatCurrency($financialSummary['total_to_receive']) ?></div>
                    <div class="metric-subtitle">Em aberto + multas</div>
                </div>
            </div>
            
            <div class="metric-card info">
                <div class="metric-icon">
                    <i class="icon-users"></i>
                </div>
                <div class="metric-content">
                    <h3>Clientes Ativos</h3>
                    <div class="metric-value"><?= $totalClients ?></div>
                    <div class="metric-subtitle">Total cadastrados</div>
                </div>
            </div>
        </div>
        
        <!-- Detalhamento Financeiro -->
        <div class="financial-details">
            <div class="detail-card">
                <h3>Resumo de Pagamentos</h3>
                <div class="detail-grid">
                    <div class="detail-item">
                        <span class="detail-label">Quitados:</span>
                        <span class="detail-value success"><?= formatCurrency($financialSummary['total_paid']) ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Juros Pagos:</span>
                        <span class="detail-value info"><?= formatCurrency($financialSummary['total_interest_paid']) ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Em Aberto:</span>
                        <span class="detail-value warning"><?= formatCurrency($financialSummary['total_pending']) ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Multas:</span>
                        <span class="detail-value danger"><?= formatCurrency($financialSummary['total_fines']) ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Alertas e Notificações -->
        <div class="alerts-section">
            <?php if (!empty($overdueLoans)): ?>
                <div class="alert-card danger">
                    <div class="alert-header">
                        <i class="icon-alert-triangle"></i>
                        <h3>Empréstimos em Atraso (<?= count($overdueLoans) ?>)</h3>
                    </div>
                    <div class="alert-content">
                        <?php foreach (array_slice($overdueLoans, 0, 5) as $loan): ?>
                            <div class="alert-item">
                                <strong><?= htmlspecialchars($loan['client_name']) ?></strong>
                                - <?= formatCurrency($loan['total_amount_due']) ?>
                                (<?= $loan['delay_days'] ?> dias de atraso)
                                <a href="loan-payment.php?id=<?= $loan['id'] ?>" class="btn btn-sm btn-success">
                                    Registrar Pagamento
                                </a>
                            </div>
                        <?php endforeach; ?>
                        <?php if (count($overdueLoans) > 5): ?>
                            <div class="alert-footer">
                                <a href="loans.php?overdue=1" class="btn btn-outline">
                                    Ver todos os <?= count($overdueLoans) ?> empréstimos em atraso
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($loansDueToday)): ?>
                <div class="alert-card warning">
                    <div class="alert-header">
                        <i class="icon-calendar"></i>
                        <h3>Vencem Hoje (<?= count($loansDueToday) ?>)</h3>
                    </div>
                    <div class="alert-content">
                        <?php foreach ($loansDueToday as $loan): ?>
                            <div class="alert-item">
                                <strong><?= htmlspecialchars($loan['client_name']) ?></strong>
                                - <?= formatCurrency($loan['amount_with_interest']) ?>
                                <a href="loan-payment.php?id=<?= $loan['id'] ?>" class="btn btn-sm btn-primary">
                                    Registrar Pagamento
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (empty($overdueLoans) && empty($loansDueToday)): ?>
                <div class="alert-card success">
                    <div class="alert-header">
                        <i class="icon-check-circle"></i>
                        <h3>Tudo em Dia!</h3>
                    </div>
                    <div class="alert-content">
                        <p>Não há empréstimos em atraso ou vencendo hoje.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Ações Rápidas -->
        <div class="quick-actions">
            <h3>Ações Rápidas</h3>
            <div class="actions-grid">
                <a href="client-form.php" class="action-card">
                    <i class="icon-user-plus"></i>
                    <h4>Cadastrar Cliente</h4>
                    <p>Adicionar novo cliente ao sistema</p>
                </a>
                
                <a href="loan-form.php" class="action-card">
                    <i class="icon-credit-card"></i>
                    <h4>Novo Empréstimo</h4>
                    <p>Cadastrar empréstimo para cliente</p>
                </a>
                
                <a href="loans.php?status=em_aberto" class="action-card">
                    <i class="icon-list"></i>
                    <h4>Empréstimos Ativos</h4>
                    <p>Ver todos os empréstimos em aberto</p>
                </a>
                
                <a href="reports.php" class="action-card">
                    <i class="icon-bar-chart"></i>
                    <h4>Relatórios</h4>
                    <p>Gerar relatórios financeiros</p>
                </a>
            </div>
        </div>
    </div>
    
    <script src="js/app.js"></script>
    <script>
        function refreshDashboard() {
            location.reload();
        }
        
        // Auto-refresh a cada 5 minutos
        setInterval(refreshDashboard, 300000);
        
        // Mostrar última atualização
        document.addEventListener('DOMContentLoaded', function() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('pt-BR');
            
            // Adicionar timestamp na página
            const timestamp = document.createElement('div');
            timestamp.className = 'last-update';
            timestamp.innerHTML = `<small>Última atualização: ${timeString}</small>`;
            document.querySelector('.page-header').appendChild(timestamp);
        });
    </script>
</body>
</html>

