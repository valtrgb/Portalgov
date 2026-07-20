<?php
session_start();
require_once '../config/database.php';

// Se já estiver logado, redireciona para o painel
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Conectar ao banco de dados
    $database = new Database();
    $db = $database->getConnection();

    // Verificar credenciais
    $query = "SELECT * FROM administradores WHERE username = :username";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        $hashed_password = hash('sha256', $password);
        if ($hashed_password === $admin['password_hash']) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_nome'] = $admin['nome'];
            $_SESSION['admin_nivel'] = $admin['nivel_acesso'];

            // Atualizar último login
            $updateQuery = "UPDATE administradores SET ultimo_login = NOW() WHERE id = :id";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->bindParam(':id', $admin['id']);
            $updateStmt->execute();

            header('Location: index.php');
            exit;
        } else {
            $error = 'Credenciais inválidas.';
        }
    } else {
        $error = 'Credenciais inválidas.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Painel Administrativo | Governo de Namaacha</title>

    <!-- CSS FILES -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --light-gray: #f8f9fa;
            --dark-gray: #343a40;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px;
        }

        .login-container {
            max-width: 450px;
            width: 100%;
            margin: 0 auto;
        }

        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            transition: transform 0.3s ease;
        }

        .login-card:hover {
            transform: translateY(-5px);
        }

        .login-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            padding: 40px 30px;
            text-align: center;
            color: white;
        }

        .logo-area {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .logo-area img {
            height: 60px;
            filter: brightness(0) invert(1);
        }

        .login-header h1 {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0;
        }

        .login-header p {
            font-size: 0.9rem;
            opacity: 0.9;
            margin: 5px 0 0 0;
        }

        .login-body {
            padding: 40px 30px;
        }

        .form-control {
            border: 2px solid #e3e6f0;
            border-radius: 10px;
            padding: 12px 20px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .input-group-text {
            background-color: white;
            border: 2px solid #e3e6f0;
            border-right: none;
        }

        .input-group .form-control {
            border-left: none;
        }

        .login-btn {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(52, 152, 219, 0.3);
        }

        .back-to-portal {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--secondary-color);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 8px 0;
        }

        .back-to-portal:hover {
            color: var(--primary-color);
            transform: translateX(-5px);
        }

        .error-message {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            color: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            font-weight: 500;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {

            0%,
            100% {
                transform: translateX(0);
            }

            25% {
                transform: translateX(-5px);
            }

            75% {
                transform: translateX(5px);
            }
        }

        .footer-info {
            text-align: center;
            color: white;
            margin-top: 30px;
            font-size: 0.85rem;
            opacity: 0.9;
        }

        .security-notice {
            font-size: 0.8rem;
            color: #666;
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .bi {
            vertical-align: middle;
        }

        @media (max-width: 576px) {
            .login-card {
                margin: 0 15px;
            }

            .login-header {
                padding: 30px 20px;
            }

            .login-body {
                padding: 30px 20px;
            }
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo-area">
                    <!-- Você pode adicionar uma imagem de logo aqui -->
                    <svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" fill="currentColor" class="bi bi-shield-lock" viewBox="0 0 16 16">
                        <path d="M5.338 1.59a61 61 0 0 0-2.837.856.48.48 0 0 0-.328.39c-.554 4.157.726 7.19 2.253 9.188a10.7 10.7 0 0 0 2.287 2.233c.346.244.652.42.893.533q.18.085.293.118a1 1 0 0 0 .101.025 1 1 0 0 0 .1-.025q.114-.034.294-.118c.24-.113.547-.29.893-.533a10.7 10.7 0 0 0 2.287-2.233c1.527-1.997 2.807-5.031 2.253-9.188a.48.48 0 0 0-.328-.39c-.651-.213-1.75-.56-2.837-.855C9.552 1.29 8.531 1.067 8 1.067c-.53 0-1.552.223-2.662.524zM5.072.56C6.157.265 7.31 0 8 0s1.843.265 2.928.56c1.11.3 2.229.655 2.887.87a1.54 1.54 0 0 1 1.044 1.262c.596 4.477-.787 7.795-2.465 9.99a11.8 11.8 0 0 1-2.517 2.453 7 7 0 0 1-1.048.625c-.28.132-.581.24-.829.24s-.548-.108-.829-.24a7 7 0 0 1-1.048-.625 11.8 11.8 0 0 1-2.517-2.453C1.928 10.487.545 7.169 1.141 2.692A1.54 1.54 0 0 1 2.185 1.43 63 63 0 0 1 5.072.56" />
                        <path d="M9.5 6.5a1.5 1.5 0 0 1-1 1.415l.385 1.99a.5.5 0 0 1-.491.595h-.788a.5.5 0 0 1-.49-.595l.384-1.99a1.5 1.5 0 1 1 2-1.415" />
                    </svg>
                    <div>
                        <h1>Painel Administrativo</h1>
                        <p>Governo do Distrito de Namaacha</p>
                    </div>
                </div>
            </div>

            <div class="login-body">
                <?php if ($error): ?>
                    <div class="error-message">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="">
                    <div class="mb-4">
                        <label for="username" class="form-label fw-semibold mb-2">Usuário</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-person-fill text-muted"></i>
                            </span>
                            <input type="text"
                                class="form-control"
                                id="username"
                                name="username"
                                required
                                placeholder="Digite seu nome de usuário">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold mb-2">Senha</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-lock-fill text-muted"></i>
                            </span>
                            <input type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                required
                                placeholder="Digite sua senha">
                        </div>
                    </div>

                    <div class="d-grid gap-2 mb-4">
                        <button type="submit" class="btn login-btn text-white">
                            <i class="bi bi-box-arrow-in-right me-2"></i>
                            Entrar no Painel
                        </button>
                    </div>

                    <div class="text-center mt-4">
                        <a href="../index.php" class="back-to-portal">
                            <i class="bi bi-arrow-left"></i>
                            Voltar ao Portal Público
                        </a>
                    </div>
                </form>

                <div class="security-notice">
                    <i class="bi bi-shield-check text-primary me-1"></i>
                    Acesso restrito ao pessoal autorizado. Todas as atividades são monitoradas.
                </div>
            </div>
        </div>

        <div class="footer-info">
            <p>© <?php echo date('Y'); ?> Governo do Distrito de Namaacha - Sistema de Gestão</p>
            <p class="mb-0">Desenvolvido por <strong>Valterio Novunga</strong></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Adicionar foco automático no campo de usuário
        document.addEventListener('DOMContentLoaded', function() {
                    document.getElementById('username').focus();

                    // Efeito de digitação no placeholder (opcional)
                    const usernameInput = document.getElementById('username');
                    const passwordInput = document.getElementById('password');

                    usernameInput.addEventListener('focus', function() {
                        this.parentElement.parentElement.classList.add('focused');
                    });

                    usernameInput.addEventListener('blur', function() {
                        if (!this.value) {
                            this.parentElement.parentElement.classList.remove('focused');
                        }
                    });

                    passwordInput.addEventListener('focus', function() {
                        this.parentElement.parentElement.classList.add('focused');
                    });

                    passwordInput.addEventListener('blur', function() {
                        if (!this.value) {
                            this.parentElement.parentElement.classList.remove('focused');
                        }
                    });
                    // Prevenir reenvio do formulário ao atualizar a página
                    if (window.history.replaceState) {
                        window.history.replaceState(null, null, window.location.href);
                    }

                    function togglePassword() {
                        const passwordInput = document.getElementById('password');
                        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                        passwordInput.setAttribute('type', type);
                    }
    </script>
</body>

</html>