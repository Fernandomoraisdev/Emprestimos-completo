<?php
require_once '../app/bootstrap.php';

use App\Models\Loan;
use App\Middleware\AuthMiddleware;

AuthMiddleware::requireAuth();

$loanModel = new Loan();

// Parâmetros de filtro e paginação
$filters = [
    'search' => sanitize($_GET['search'] ?? ''),
    'status' => sanitize($_GET['status'] ?? ''),
    'overdue' => isset($_GET['overdue']) ? true : false
];

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Buscar empréstimos
$loans = $loanModel->getAll($filters, $limit, $offset);
$totalLoans = $loanModel->getCount($filters);
$totalPages = ceil($totalLoans / $limit);

$currentUser = AuthMiddleware::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Empréstimos - <?= Config::getAppName() ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include '../app/views/partials/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Gerenciar Empréstimos</h1>
            <a href="loan-form.php" class="btn btn-primary">
                <i class="icon-plus"></i> Novo Empréstimo
            </a>
        </div>
        
        <div class="filters-section">
            <form method="GET" class="filters-form">
                <div class="filters-grid">
                    <div class="filter-group">
                        <input 
                            type="text" 
                            name="search" 
                            placeholder="Buscar por cliente..."
                            value="<?= htmlspecialchars($filters['search']) ?>"
                            class="filter-input"
                        >
                    </div>
                    
                    <div class="filter-group">
                        <select name="status" class="filter-select">
                            <option value="">Todos os status</option>
                            <option value="em_aberto" <?= $filters['status'] === 'em_aberto' ? 'selected' : '' ?>>Em Aberto</option>
                            <option value="juros_pagos" <?= $filters['status'] === 'juros_pagos' ? 'selected' : '' ?>>Juros Pagos</option>
                            <option value="quitado" <?= $filters['status'] === 'quitado' ? 'selected' : '' ?>>Quitado</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-checkbox">
                            <input type="checkbox" name="overdue" value="1" <?= $filters['overdue'] ? 'checked' : '' ?>>
                            Apenas em atraso
                        </label>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-secondary">
                            <i class="icon-search"></i> Filtrar
                        </button>
                        <a href="loans.php" class="btn btn-outline">
                            <i class="icon-x"></i> Limpar
                        </a>
                    </div>
                </div>
            </form>
        </div>
        
        <?php if (empty($loans)): ?>
            <div class="empty-state">
                <i class="icon-credit-card"></i>
                <h3>Nenhum empréstimo encontrado</h3>
                <p>
                    <?php if (array_filter($filters)): ?>
                        Não foram encontrados empréstimos com os filtros aplicados.
                    <?php else: ?>
                        Comece cadastrando seu primeiro empréstimo.
                    <?php endif; ?>
                </p>
                <a href="loan-form.php" class="btn btn-primary">
                    <i class="icon-plus"></i> Cadastrar Empréstimo
                </a>
            </div>
        <?php else: ?>
            <div class="loans-table-container">
                <table class="loans-table">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Valor</th>
                            <th>Com Juros</th>
                            <th>Data</th>
                            <th>Vencimento</th>
                            <th>Multa</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($loans as $loan): ?>
                            <?php
                            $isOverdue = $loan['delay_days'] > 0;
                            $statusClass = $loan['status'];
                            if ($isOverdue) $statusClass .= ' overdue';
                            ?>
                            <tr class="<?= $statusClass ?>">
                                <td>
                                    <div class="client-info">
                                        <strong><?= htmlspecialchars($loan['client_name']) ?></strong>
                                        <small><?= htmlspecialchars($loan['client_phone']) ?></small>
                                    </div>
                                </td>
                                <td><?= formatCurrency($loan['amount']) ?></td>
                                <td><?= formatCurrency($loan['amount_with_interest']) ?></td>
                                <td><?= formatDate($loan['loan_date']) ?></td>
                                <td>
                                    <?= formatDate($loan['due_date']) ?>
                                    <?php if ($isOverdue): ?>
                                        <br><small class="text-danger"><?= $loan['delay_days'] ?> dias de atraso</small>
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
                                    <div class="action-buttons">
                                        <?php if ($loan['status'] === 'em_aberto'): ?>
                                            <a href="loan-payment.php?id=<?= $loan['id'] ?>" class="btn btn-sm btn-success" title="Registrar Pagamento">
                                                <i class="icon-dollar-sign"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="loan-details.php?id=<?= $loan['id'] ?>" class="btn btn-sm btn-outline" title="Ver Detalhes">
                                            <i class="icon-eye"></i>
                                        </a>
                                        <a href="client-details.php?id=<?= $loan['client_id'] ?>" class="btn btn-sm btn-secondary" title="Ver Cliente">
                                            <i class="icon-user"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="btn btn-outline">
                            <i class="icon-chevron-left"></i> Anterior
                        </a>
                    <?php endif; ?>
                    
                    <span class="pagination-info">
                        Página <?= $page ?> de <?= $totalPages ?> (<?= $totalLoans ?> empréstimos)
                    </span>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="btn btn-outline">
                            Próxima <i class="icon-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <script src="js/app.js"></script>
</body>
</html>

