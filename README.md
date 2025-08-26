# 🧾 Sistema de Empréstimos Pessoais

Sistema completo para gestão de empréstimos pessoais desenvolvido em PHP com tema escuro moderno, incluindo cálculos automáticos de juros e multas, geração de QR Code PIX e painel financeiro em tempo real.

## 🚀 Características Principais

- ✅ **Interface Moderna:** Tema escuro profissional e responsivo
- ✅ **Gestão Completa:** Clientes, empréstimos e pagamentos
- ✅ **Cálculos Automáticos:** Juros de 40% e multa de R$ 10/dia
- ✅ **QR Code PIX:** Geração automática com chave CPF
- ✅ **Dashboard:** Métricas financeiras em tempo real
- ✅ **Segurança:** Autenticação e criptografia de senhas

## 📋 Requisitos do Sistema

- PHP 8.1 ou superior
- Extensões PHP: PDO, SQLite, GD, cURL, mbstring
- Composer (gerenciador de dependências)
- Servidor web (Apache, Nginx ou PHP built-in)

## 🔧 Instalação

### 1. Clonar/Baixar o Projeto
```bash
# Se usando Git
git clone <url-do-repositorio>
cd sistema-emprestimos

# Ou extrair o arquivo ZIP baixado
```

### 2. Instalar Dependências
```bash
composer install
```

### 3. Configurar Permissões
```bash
# Linux/Mac
chmod 777 database/
chmod 666 database/emprestimos.db

# Windows - definir permissões de escrita na pasta database/
```

### 4. Configurar Ambiente (Opcional)
Edite o arquivo `.env` para personalizar as configurações:
```env
# Configurações do Banco de Dados
DB_TYPE=sqlite
DB_PATH=/caminho/absoluto/para/database/emprestimos.db

# Configurações da Aplicação
APP_NAME="Sistema de Empréstimos Pessoais"
APP_URL="http://localhost:8000"

# Configurações PIX
PIX_KEY_CPF="127.042.587-08"
PIX_RECIPIENT_NAME="Seu Nome ou Empresa"
```

### 5. Iniciar o Servidor

#### Opção A: Servidor PHP Built-in (Desenvolvimento)
```bash
cd public
php -S localhost:8000
```

#### Opção B: Apache/Nginx (Produção)
- Configure o DocumentRoot para a pasta `public/`
- Certifique-se de que o mod_rewrite está habilitado

## 🎯 Acesso ao Sistema

### Credenciais Padrão
- **URL:** http://localhost:8000
- **Usuário:** `admin`
- **Senha:** `admin123`

### Primeiro Acesso
1. Acesse http://localhost:8000
2. Faça login com as credenciais padrão
3. O sistema redirecionará para o dashboard
4. Comece cadastrando clientes e empréstimos

## 📊 Funcionalidades

### 🔐 Login e Segurança
- Autenticação segura com sessões
- Senhas criptografadas
- Proteção contra acesso não autorizado

### 👥 Gestão de Clientes
- Cadastro completo de clientes
- Edição e exclusão de registros
- Histórico de empréstimos por cliente
- Campo opcional para indicação

### 💰 Sistema de Empréstimos
- Cadastro de empréstimos com cálculo automático
- Juros fixos de 40% sobre o valor
- Multa diária de R$ 10,00 por atraso
- Status: Em aberto / Juros pagos / Quitado
- Atualização automática de valores em atraso

### 📈 Painel Financeiro
- Total emprestado (soma de todos os empréstimos)
- Total a receber com juros incluídos
- Total a receber (somente juros)
- Total previsto para hoje (vencimentos + atrasados)
- Métricas atualizadas em tempo real

### 📱 QR Code PIX
- Geração automática de QR Code PIX
- Chave CPF: 127.042.587-08
- Valor configurado dinamicamente
- Opções: visualizar, copiar, baixar, imprimir
- Integração com pagamentos de juros e quitação

## 🎨 Interface

### Tema Escuro
- Design moderno e profissional
- Cores: tons de azul escuro com acentos em verde aqua
- Animações e transições suaves
- Ícones intuitivos

### Responsividade
- Layout adaptável para desktop, tablet e mobile
- Menu responsivo
- Formulários otimizados para touch
- Tabelas com scroll horizontal

## 🗂️ Estrutura do Projeto

```
sistema-emprestimos/
├── app/
│   ├── Config/
│   │   ├── Config.php          # Configurações gerais
│   │   └── Database.php        # Configuração do banco
│   ├── Models/
│   │   ├── User.php           # Model de usuário
│   │   ├── Client.php         # Model de cliente
│   │   └── Loan.php           # Model de empréstimo
│   ├── Middleware/
│   │   └── AuthMiddleware.php # Middleware de autenticação
│   ├── Services/
│   │   └── PixService.php     # Serviço de geração PIX
│   └── views/
│       └── partials/
│           └── header.php     # Cabeçalho comum
├── database/
│   └── emprestimos.db         # Banco SQLite
├── public/
│   ├── css/
│   │   └── style.css          # Estilos do tema escuro
│   ├── js/
│   │   └── app.js             # JavaScript principal
│   ├── index.php              # Página inicial
│   ├── login.php              # Página de login
│   ├── dashboard.php          # Dashboard principal
│   ├── clients.php            # Listagem de clientes
│   ├── client-form.php        # Formulário de cliente
│   ├── client-details.php     # Detalhes do cliente
│   ├── loans.php              # Listagem de empréstimos
│   ├── loan-form.php          # Formulário de empréstimo
│   ├── loan-payment.php       # Pagamento de empréstimo
│   └── generate-pix.php       # Geração de QR Code PIX
├── vendor/                    # Dependências Composer
├── .env                       # Configurações de ambiente
├── composer.json              # Dependências do projeto
├── README.md                  # Este arquivo
└── DEMONSTRACAO.md           # Documentação de demonstração
```

## 🔧 Configurações Avançadas

### Personalização do PIX
Edite o arquivo `.env`:
```env
PIX_KEY_CPF="seu-cpf-aqui"
PIX_RECIPIENT_NAME="Seu Nome"
```

### Configuração de Juros e Multas
Edite o arquivo `app/Models/Loan.php` para alterar:
- Taxa de juros (padrão: 40%)
- Valor da multa diária (padrão: R$ 10,00)
- Prazo de vencimento (padrão: 30 dias)

### Banco de Dados
O sistema usa SQLite por padrão, mas pode ser configurado para MySQL editando o arquivo `.env` e `app/Config/Database.php`.

## 🐛 Solução de Problemas

### Erro de Permissão no Banco
```bash
chmod 777 database/
chmod 666 database/emprestimos.db
```

### Erro "Class not found"
```bash
composer dump-autoload
```

### Erro de Dependências
```bash
composer install --no-dev
```

### QR Code não aparece
Verifique se a extensão GD do PHP está instalada:
```bash
php -m | grep -i gd
```

## 📝 Changelog

### Versão 1.0.0
- ✅ Sistema completo implementado
- ✅ Todas as funcionalidades solicitadas
- ✅ Tema escuro profissional
- ✅ QR Code PIX integrado
- ✅ Dashboard em tempo real
- ✅ Segurança implementada

## 🤝 Suporte

Para suporte técnico ou dúvidas sobre o sistema:

1. Verifique a documentação em `DEMONSTRACAO.md`
2. Consulte os logs de erro do PHP
3. Verifique as permissões de arquivo
4. Confirme que todas as dependências estão instaladas

## 📄 Licença

Este projeto foi desenvolvido como sistema personalizado. Todos os direitos reservados.

---

**Sistema de Empréstimos Pessoais v1.0.0**  
Desenvolvido com ❤️ em PHP

