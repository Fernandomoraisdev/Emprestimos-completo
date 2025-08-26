<?php
require_once '../app/bootstrap.php';

use App\Models\Client;
use App\Middleware\AuthMiddleware;

AuthMiddleware::requireAuth();

$clientModel = new Client();

// Parâmetros de busca e paginação
$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Buscar clientes
$clients = $clientModel->getAll($search, $limit, $offset);
$totalClients = $clientModel->getCount($search);
$totalPages = ceil($totalClients / $limit);

$currentUser = AuthMiddleware::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes - <?= Config::getAppName() ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include '../app/views/partials/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Gerenciar Clientes</h1>
            <a href="client-form.php" class="btn btn-primary">
                <i class="icon-plus"></i> Novo Cliente
            </a>
        </div>
        
        <div class="search-section">
            <form method="GET" class="search-form">
                <div class="search-group">
                    <input 
                        type="text" 
                        name="search" 
                        placeholder="Buscar por nome ou telefone..."
                        value="<?= htmlspecialchars($search) ?>"
                        class="search-input"
                    >
                    <button type="submit" class="btn btn-secondary">
                        <i class="icon-search"></i> Buscar
                    </button>
                    <?php if ($search): ?>
                        <a href="clients.php" class="btn btn-outline">
                            <i class="icon-x"></i> Limpar
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <?php if (empty($clients)): ?>
            <div class="empty-state">
                <i class="icon-users"></i>
                <h3>Nenhum cliente encontrado</h3>
                <p>
                    <?php if ($search): ?>
                        Não foram encontrados clientes com o termo "<?= htmlspecialchars($search) ?>".
                    <?php else: ?>
                        Comece cadastrando seu primeiro cliente.
                    <?php endif; ?>
                </p>
                <a href="client-form.php" class="btn btn-primary">
                    <i class="icon-plus"></i> Cadastrar Cliente
                </a>
            </div>
        <?php else: ?>
            <div class="clients-grid">
                <?php foreach ($clients as $client): ?>
                    <div class="client-card">
                        <div class="client-header">
                            <h3><?= htmlspecialchars($client['full_name']) ?></h3>
                            <div class="client-actions">
                                <a href="client-details.php?id=<?= $client['id'] ?>" class="btn btn-sm btn-outline" title="Ver Detalhes">
                                    <i class="icon-eye"></i>
                                </a>
                                <a href="client-form.php?id=<?= $client['id'] ?>" class="btn btn-sm btn-secondary" title="Editar">
                                    <i class="icon-edit"></i>
                                </a>
                                <a href="loan-form.php?client_id=<?= $client['id'] ?>" class="btn btn-sm btn-primary" title="Novo Empréstimo">
                                    <i class="icon-plus"></i>
                                </a>
                            </div>
                        </div>
                        
                        <div class="client-info">
                            <div class="info-item">
                                <i class="icon-phone"></i>
                                <span><?= htmlspecialchars($client['phone']) ?></span>
                            </div>
                            
                            <div class="info-item">
                                <i class="icon-map-pin"></i>
                                <span><?= htmlspecialchars(substr($client['address'], 0, 50)) ?><?= strlen($client['address']) > 50 ? '...' : '' ?></span>
                            </div>
                            
                            <?php if ($client['referrer_name']): ?>
                                <div class="info-item">
                                    <i class="icon-user-check"></i>
                                    <span>Indicado por: <?= htmlspecialchars($client['referrer_name']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="client-stats">
                            <div class="stat">
                                <span class="stat-label">Empréstimos</span>
                                <span class="stat-value"><?= $client['total_loans'] ?></span>
                            </div>
                            <div class="stat">
                                <span class="stat-label">Total Emprestado</span>
                                <span class="stat-value"><?= formatCurrency($client['total_borrowed']) ?></span>
                            </div>
                            <div class="stat">
                                <span class="stat-label">Em Aberto</span>
                                <span class="stat-value text-warning"><?= formatCurrency($client['total_pending']) ?></span>
                            </div>
                        </div>
                        
                        <div class="client-footer">
                            <small class="text-muted">
                                Cadastrado em <?= formatDate($client['created_at']) ?>
                            </small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="btn btn-outline">
                            <i class="icon-chevron-left"></i> Anterior
                        </a>
                    <?php endif; ?>
                    
                    <span class="pagination-info">
                        Página <?= $page ?> de <?= $totalPages ?> (<?= $totalClients ?> clientes)
                    </span>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="btn btn-outline">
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

