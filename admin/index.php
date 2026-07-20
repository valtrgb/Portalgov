<?php
require_once '../config/database.php';
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Contagem de notícias
$stmt = $db->query("SELECT COUNT(*) as total FROM noticias");
$noticias_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Contagem de documentos
$stmt = $db->query("SELECT COUNT(*) as total FROM documentos");
$documentos_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total de downloads
$stmt = $db->query("SELECT SUM(downloads) as total FROM documentos");
$downloads_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?: 0;

// Estatísticas das sugestões
$query = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN lida = 0 THEN 1 ELSE 0 END) as nao_lidas,
            SUM(CASE WHEN respondida = 1 THEN 1 ELSE 0 END) as respondidas
          FROM sugestoes";
$stmt = $db->prepare($query);
$stmt->execute();
$sugestoes_stats = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$sugestoes_stats) {
    $sugestoes_stats = ['total' => 0, 'nao_lidas' => 0, 'respondidas' => 0];
}
?>
<!doctype html>
<html lang="pt">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo - Governo de Namaacha</title>

    <!-- Bootstrap & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        /* ===== Navbar fixa ===== */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1030;
        }

        /* ===== Sidebar fixa ===== */
        .sidebar {
            position: fixed;
            top: 56px;
            /* altura da navbar */
            bottom: 0;
            left: 0;
            width: 250px;
            padding-top: 1rem;
            overflow-y: auto;
            background-color: #f8f9fa;
            border-right: 1px solid #dee2e6;
            transition: all 0.3s ease;
        }

        .sidebar .nav-link {
            color: #333;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: #e9ecef;
            border-radius: 0.375rem;
        }

        /* ===== Conteúdo principal ===== */
        .main-content {
            margin-left: 250px;
            padding: 80px 2rem 2rem 2rem;
            /* topo + padding */
            transition: margin-left 0.3s ease;
        }

        /* ===== Cards ===== */
        .card {
            border-radius: 0.75rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.12);
        }

        .card .bi {
            font-size: 2.2rem;
        }

        .card-body h6 {
            font-size: 0.9rem;
        }

        .card-body h3 {
            font-size: 1.5rem;
            margin-bottom: 0;
        }

        /* ===== Tabelas ===== */
        .table-responsive {
            overflow-x: auto;
        }

        .table-hover tbody tr:hover {
            background-color: #f1f3f5;
            cursor: pointer;
        }

        /* ===== Botões ===== */
        .btn-primary {
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background-color: #0056b3;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        /* ===== Badge ===== */
        .badge {
            text-transform: capitalize;
            font-size: 0.85rem;
        }

        /* ===== Responsividade ===== */
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                top: 56px;
                left: -250px;
                /* escondido por padrão em mobile */
                width: 250px;
                transition: left 0.3s ease;
                z-index: 1020;
            }

            .sidebar.show {
                left: 0;
            }

            .main-content {
                margin-left: 0;
                padding: 80px 1rem 2rem 1rem;
            }

            #sidebarCollapse {
                display: inline-block;
            }
        }

        @media (min-width: 769px) {
            #sidebarCollapse {
                display: none;
            }
        }

        /* ===== Animação dos cards ===== */
        .card {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.6s forwards;
        }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ===== Ajuste para o botão de toggle no mobile ===== */
        .navbar .btn-outline-light {
            border-color: rgba(255, 255, 255, 0.5);
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-dark bg-dark sticky-top">
        <div class="container-fluid d-flex justify-content-between">
            <div>
                <button class="btn btn-outline-light" type="button" id="sidebarCollapse">
                    <i class="bi bi-list"></i>
                </button>
                <span class="navbar-brand ms-2"><i class="bi bi-gear me-2"></i>Painel Administrativo</span>
            </div>
            <a href="logout.php" class="btn btn-outline-light">
                <i class="bi bi-box-arrow-right me-2"></i>Sair
            </a>
        </div>
    </nav>

    <!-- Sidebar -->
    <nav class="sidebar" id="sidebarMenu">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="index.php">
                    <i class="bi bi-speedometer2 me-2"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="noticias.php">
                    <i class="bi bi-newspaper me-2"></i>Notícias
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="documentos.php">
                    <i class="bi bi-files me-2"></i>Documentos
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="cargos.php">
                    <i class="bi bi-diagram-2 me-2"></i>Estrutura
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="categorias.php">
                    <i class="bi bi-tags me-2"></i>Categorias
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="sugestoes.php">
                    <i class="bi bi-chat-left-text me-2"></i>Sugestões
                </a>
            </li>
            <!-- Se quiser adicionar mais links, insira aqui -->
        </ul>
    </nav>

    <!-- Conteúdo principal -->
    <main class="main-content">
        <h1 class="h2 mb-4">Dashboard</h1>

        <div class="row">
            <!-- Cards -->
            <div class="col-md-3 mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-muted">Notícias</h6>
                            <h3 class="mb-0"><?php echo $noticias_count; ?></h3>
                        </div>
                        <i class="bi bi-newspaper fs-1 text-primary"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-muted">Documentos</h6>
                            <h3 class="mb-0"><?php echo $documentos_count; ?></h3>
                        </div>
                        <i class="bi bi-files fs-1 text-success"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-muted">Downloads</h6>
                            <h3 class="mb-0"><?php echo $downloads_count; ?></h3>
                        </div>
                        <i class="bi bi-download fs-1 text-warning"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-4">
                <div class="card border-0 shadow-sm bg-primary text-white">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Total Sugestões</h6>
                            <h3 class="mb-0"><?php echo $sugestoes_stats['total']; ?></h3>
                        </div>
                        <i class="bi bi-chat-left-text fs-1"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-4">
                <div class="card border-0 shadow-sm bg-danger text-white">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Não Lidas</h6>
                            <h3 class="mb-0"><?php echo $sugestoes_stats['nao_lidas']; ?></h3>
                        </div>
                        <i class="bi bi-envelope fs-1"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-4">
                <div class="card border-0 shadow-sm bg-success text-white">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Respondidas</h6>
                            <h3 class="mb-0"><?php echo $sugestoes_stats['respondidas']; ?></h3>
                        </div>
                        <i class="bi bi-check-circle fs-1"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notícias recentes -->
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white border-0">
                <h5 class="mb-0">Notícias Recentes</h5>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Título</th>
                            <th>Categoria</th>
                            <th>Data</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $db->query("SELECT * FROM noticias ORDER BY data_publicacao DESC LIMIT 5");
                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['titulo']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['categoria']) . "</td>";
                            echo "<td>" . date('d/m/Y', strtotime($row['data_publicacao'])) . "</td>";
                            echo "<td><span class='badge bg-" . ($row['status'] == 'publicado' ? 'success' : 'warning') . "'>" . $row['status'] . "</span></td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
                <a href="noticias.php?action=add" class="btn btn-primary mt-2">
                    <i class="bi bi-plus-circle me-2"></i>Nova Notícia
                </a>
            </div>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Toggle sidebar mobile
        const sidebarCollapse = document.getElementById('sidebarCollapse');
        const sidebarMenu = document.getElementById('sidebarMenu');

        sidebarCollapse.addEventListener('click', () => {
            sidebarMenu.classList.toggle('show');
        });

        // Fechar sidebar ao clicar em um link (opcional, para mobile)
        const sidebarLinks = document.querySelectorAll('.sidebar .nav-link');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    sidebarMenu.classList.remove('show');
                }
            });
        });
    </script>
</body>

</html>