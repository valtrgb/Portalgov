<?php
require_once '../config/database.php';

session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? $_GET['id'] : null;

if ($action == 'delete' && $id) {
    $query = "DELETE FROM categorias_noticias WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$id]);
    header('Location: categorias.php?msg=deleted');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = $_POST['nome'];
    $slug = strtolower(str_replace(' ', '-', $nome));

    if ($action == 'edit' && $id) {
        $query = "UPDATE categorias_noticias SET nome = :nome, slug = :slug WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->execute(['nome' => $nome, 'slug' => $slug, 'id' => $id]);
        $msg = 'updated';
    } else {
        $query = "INSERT INTO categorias_noticias (nome, slug) VALUES (:nome, :slug)";
        $stmt = $db->prepare($query);
        $stmt->execute(['nome' => $nome, 'slug' => $slug]);
        $msg = 'added';
        $id = $db->lastInsertId();
        $action = 'edit';
    }

    header("Location: categorias.php?action=edit&id=$id&msg=$msg");
    exit;
}

// Se for edição, buscar categoria
if ($action == 'edit' && $id) {
    $stmt = $db->prepare("SELECT * FROM categorias_noticias WHERE id = ?");
    $stmt->execute([$id]);
    $categoria_edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Listar categorias
$stmt = $db->query("SELECT * FROM categorias_noticias ORDER BY nome");
$categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="pt">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Categorias - Painel Administrativo</title>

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
            transition: margin-left 0.3s ease;
        }

        /* ===== Badges e outros ajustes ===== */
        .badge-category {
            font-size: 0.9em;
            padding: 0.5em 1em;
        }

        /* ===== Responsividade ===== */
        @media (max-width: 768px) {
            .sidebar {
                left: -250px;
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
    </style>
</head>

<body>
    <!-- Navbar fixa -->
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

    <!-- Sidebar fixa -->
    <nav class="sidebar" id="sidebarMenu">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="index.php">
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
                <a class="nav-link active" href="categorias.php">
                    <i class="bi bi-tags me-2"></i>Categorias
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="sugestoes.php">
                    <i class="bi bi-chat-left-text me-2"></i>Sugestões
                </a>
            </li>
        </ul>
    </nav>

    <!-- Conteúdo principal -->
    <main class="main-content">
        <h1 class="h2 mb-4">Gerenciar Categorias</h1>

        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] == 'added'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Categoria adicionada com sucesso!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'updated'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Categoria atualizada com sucesso!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'deleted'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Categoria excluída com sucesso!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($action == 'list'): ?>
            <!-- Lista de Categorias -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title mb-0">Lista de Categorias</h5>
                        <a href="?action=add" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>Nova Categoria
                        </a>
                    </div>

                    <?php if (empty($categorias)): ?>
                        <div class="text-center text-muted py-5">
                            <i class="bi bi-tag fs-1"></i>
                            <p class="mt-3">Nenhuma categoria cadastrada.<br>Clique em "Nova Categoria" para começar.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nome</th>
                                        <th>Slug</th>
                                        <th>Total de Notícias</th>
                                        <th class="text-end">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categorias as $categoria):
                                        // Contar notícias nesta categoria
                                        $stmt_count = $db->prepare("SELECT COUNT(*) as total FROM noticias WHERE categoria = ?");
                                        $stmt_count->execute([$categoria['nome']]);
                                        $count = $stmt_count->fetch(PDO::FETCH_ASSOC)['total'];
                                    ?>
                                        <tr>
                                            <td class="fw-semibold"><?php echo $categoria['id']; ?></td>
                                            <td>
                                                <span class="badge bg-info badge-category me-2"><?php echo htmlspecialchars($categoria['nome']); ?></span>
                                            </td>
                                            <td>
                                                <code><?php echo htmlspecialchars($categoria['slug']); ?></code>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo $count; ?> notícias</span>
                                            </td>
                                            <td class="text-end">
                                                <div class="btn-group" role="group">
                                                    <a href="?action=edit&id=<?php echo $categoria['id']; ?>"
                                                        class="btn btn-sm btn-outline-secondary"
                                                        data-bs-toggle="tooltip" title="Editar">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?action=delete&id=<?php echo $categoria['id']; ?>"
                                                        class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Tem certeza que deseja excluir esta categoria?\nNotícias associadas NÃO serão excluídas.')"
                                                        data-bs-toggle="tooltip" title="Excluir">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <!-- Formulário para adicionar/editar categoria -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-4">
                        <?php echo $action == 'add' ? 'Adicionar Nova Categoria' : 'Editar Categoria'; ?>
                    </h5>

                    <form method="post" action="?action=<?php echo $action; ?><?php echo $id ? '&id=' . $id : ''; ?>">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nome" class="form-label">Nome da Categoria *</label>
                                    <input type="text" class="form-control" id="nome" name="nome"
                                        value="<?php echo isset($categoria_edit) ? htmlspecialchars($categoria_edit['nome']) : ''; ?>"
                                        required
                                        placeholder="Ex: Política, Educação, Saúde">
                                    <div class="form-text">
                                        O nome será exibido em menus e filtros.
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Slug (URL) *</label>
                                    <input type="text" class="form-control" id="slug"
                                        value="<?php echo isset($categoria_edit) ? htmlspecialchars($categoria_edit['slug']) : ''; ?>"
                                        disabled readonly>
                                    <div class="form-text">
                                        O slug será gerado automaticamente a partir do nome.<br>
                                        Ex: "Política" → "politica"
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if (isset($categoria_edit)): ?>
                            <div class="alert alert-info mt-3">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-info-circle me-2"></i>
                                    <div>
                                        <strong>Informação:</strong> Esta categoria é usada em
                                        <span class="badge bg-primary"><?php
                                                                        $stmt_count = $db->prepare("SELECT COUNT(*) as total FROM noticias WHERE categoria = ?");
                                                                        $stmt_count->execute([$categoria_edit['nome']]);
                                                                        $count = $stmt_count->fetch(PDO::FETCH_ASSOC)['total'];
                                                                        echo $count;
                                                                        ?></span>
                                        notícia(s).
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="categorias.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Voltar para a lista
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-2"></i>Salvar Categoria
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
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

        // Fechar sidebar ao clicar em um link (mobile)
        const sidebarLinks = document.querySelectorAll('.sidebar .nav-link');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    sidebarMenu.classList.remove('show');
                }
            });
        });

        // Gerar slug automaticamente a partir do nome (campo editável)
        const nomeInput = document.getElementById('nome');
        const slugField = document.getElementById('slug');

        if (nomeInput && slugField) {
            nomeInput.addEventListener('input', function(e) {
                const nome = e.target.value;
                const slug = nome.toLowerCase()
                    .replace(/ /g, '-')
                    .replace(/[^a-z0-9-]/g, '')
                    .replace(/-+/g, '-')
                    .replace(/^-|-$/g, '');
                slugField.value = slug;
            });
        }

        // Ativar tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    </script>
</body>

</html>