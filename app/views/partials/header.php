<?php
use App\Config\Config;
use App\Middleware\AuthMiddleware;

$currentUser = AuthMiddleware::getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<header class="main-header">
    <div class="header-container">
        <div class="header-left">
            <a href="/dashboard.php" class="logo">
                <i class="icon-credit-card"></i>
                <?= Config::getAppName() ?>
            </a>
        </div>
        
        <nav class="main-nav">
            <a href="/dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <i class="icon-home"></i>
                Dashboard
            </a>
            <a href="/clients.php" class="nav-link <?= in_array($currentPage, ['clients', 'client-form', 'client-details']) ? 'active' : '' ?>">
                <i class="icon-users"></i>
                Clientes
            </a>
            <a href="/loans.php" class="nav-link <?= in_array($currentPage, ['loans', 'loan-form', 'loan-details', 'loan-payment']) ? 'active' : '' ?>">
                <i class="icon-credit-card"></i>
                Empréstimos
            </a>
            <a href="/reports.php" class="nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
                <i class="icon-bar-chart"></i>
                Relatórios
            </a>
        </nav>
        
        <div class="header-right">
            <div class="user-menu">
                <button class="user-button" onclick="toggleUserMenu()">
                    <i class="icon-user"></i>
                    <?= htmlspecialchars($currentUser['username']) ?>
                    <i class="icon-chevron-down"></i>
                </button>
                <div class="user-dropdown" id="userDropdown">
                    <a href="/profile.php" class="dropdown-item">
                        <i class="icon-settings"></i>
                        Perfil
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="/logout.php" class="dropdown-item">
                        <i class="icon-log-out"></i>
                        Sair
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
function toggleUserMenu() {
    const dropdown = document.getElementById('userDropdown');
    dropdown.classList.toggle('show');
}

// Fechar dropdown ao clicar fora
document.addEventListener('click', function(event) {
    const userMenu = document.querySelector('.user-menu');
    const dropdown = document.getElementById('userDropdown');
    
    if (!userMenu.contains(event.target)) {
        dropdown.classList.remove('show');
    }
});
</script>

