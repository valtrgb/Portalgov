<?php
require_once '../config/database.php';

session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Criar diretório de uploads se não existir
$uploadDir = '../uploads/cargos/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Processar formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $nome = $_POST['nome'];
        $pessoa = $_POST['pessoa'];
        $descricao = $_POST['descricao'];
        $nivel = $_POST['nivel'];
        $ordem = $_POST['ordem'];

        // Upload da foto
        $foto = '';
        if (!empty($_FILES['foto']['name'])) {
            $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $foto = time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $foto);
        }

        $query = "INSERT INTO cargos (nome, pessoa, descricao, foto, nivel, ordem) 
                  VALUES (:nome, :pessoa, :descricao, :foto, :nivel, :ordem)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':nome' => $nome,
            ':pessoa' => $pessoa,
            ':descricao' => $descricao,
            ':foto' => $foto,
            ':nivel' => $nivel,
            ':ordem' => $ordem
        ]);

        header('Location: cargos.php?msg=added');
        exit;
    }

    if ($action === 'edit') {
        $id = $_POST['id'];
        $nome = $_POST['nome'];
        $pessoa = $_POST['pessoa'];
        $descricao = $_POST['descricao'];
        $nivel = $_POST['nivel'];
        $ordem = $_POST['ordem'];
        $old_foto = $_POST['old_foto'];

        // Atualizar foto se enviada
        $foto = $old_foto;
        if (!empty($_FILES['foto']['name'])) {
            // Apagar foto antiga
            if (!empty($old_foto) && file_exists($uploadDir . $old_foto)) {
                unlink($uploadDir . $old_foto);
            }
            $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $foto = time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $foto);
        }

        $query = "UPDATE cargos SET nome=:nome, pessoa=:pessoa, descricao=:descricao, foto=:foto, nivel=:nivel, ordem=:ordem WHERE id=:id";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':nome' => $nome,
            ':pessoa' => $pessoa,
            ':descricao' => $descricao,
            ':foto' => $foto,
            ':nivel' => $nivel,
            ':ordem' => $ordem,
            ':id' => $id
        ]);

        header('Location: cargos.php?msg=updated');
        exit;
    }
}

// Processar exclusão via GET
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    // Buscar foto para apagar
    $stmt = $db->prepare("SELECT foto FROM cargos WHERE id = ?");
    $stmt->execute([$id]);
    $cargo = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($cargo && !empty($cargo['foto']) && file_exists($uploadDir . $cargo['foto'])) {
        unlink($uploadDir . $cargo['foto']);
    }

    $stmt = $db->prepare("DELETE FROM cargos WHERE id = ?");
    $stmt->execute([$id]);

    header('Location: cargos.php?msg=deleted');
    exit;
}

// Buscar todos os cargos
$query = "SELECT * FROM cargos ORDER BY nivel, ordem";
$stmt = $db->prepare($query);
$stmt->execute();
$cargos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Cargos - Painel Administrativo</title>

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

        /* ===== Estilo da tabela e cards ===== */
        .foto-thumb {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .table td,
        .table th {
            vertical-align: middle;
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
                <a class="nav-link active" href="cargos.php">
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
        </ul>
    </nav>

    <!-- Conteúdo principal -->
    <main class="main-content">
        <h1 class="h2 mb-4">Gerenciar Estrutura Organizacional</h1>

        <!-- Mensagens de feedback -->
        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] == 'added'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Cargo adicionado com sucesso!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'updated'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Cargo atualizado com sucesso!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'deleted'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Cargo excluído com sucesso!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Card da lista de cargos -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title mb-0">Lista de Cargos</h5>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                        <i class="bi bi-plus-circle me-2"></i>Novo Cargo
                    </button>
                </div>

                <?php if (empty($cargos)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-diagram-2 fs-1"></i>
                        <p class="mt-3">Nenhum cargo cadastrado.<br>Clique em "Novo Cargo" para começar.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Foto</th>
                                    <th>Cargo</th>
                                    <th>Pessoa</th>
                                    <th>Nível</th>
                                    <th>Ordem</th>
                                    <th class="text-end">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cargos as $cargo): ?>
                                    <tr>
                                        <td><?= $cargo['id'] ?></td>
                                        <td>
                                            <?php if (!empty($cargo['foto'])): ?>
                                                <img src="../uploads/cargos/<?= htmlspecialchars($cargo['foto']) ?>" class="foto-thumb" alt="Foto">
                                            <?php else: ?>
                                                <i class="bi bi-person-circle fs-2 text-secondary"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?= htmlspecialchars($cargo['nome']) ?></strong></td>
                                        <td><?= htmlspecialchars($cargo['pessoa']) ?></td>
                                        <td>
                                            <?php
                                            $nivel_nome = [
                                                1 => 'Administrador',
                                                2 => 'Secretário Permanente',
                                                3 => 'Diretores / Comandante',
                                                4 => 'Chefes de Posto'
                                            ];
                                            echo $nivel_nome[$cargo['nivel']] ?? $cargo['nivel'];
                                            ?>
                                        </td>
                                        <td><?= $cargo['ordem'] ?></td>
                                        <td class="text-end">
                                            <div class="btn-group" role="group">
                                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $cargo['id'] ?>" data-bs-toggle="tooltip" title="Editar">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <a href="?delete=<?= $cargo['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Tem certeza que deseja excluir este cargo?')" data-bs-toggle="tooltip" title="Excluir">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Modal Editar (para cada cargo) -->
                                    <div class="modal fade" id="editModal<?= $cargo['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <form method="POST" enctype="multipart/form-data">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Editar Cargo</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <input type="hidden" name="action" value="edit">
                                                        <input type="hidden" name="id" value="<?= $cargo['id'] ?>">
                                                        <input type="hidden" name="old_foto" value="<?= $cargo['foto'] ?>">

                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Nome do Cargo *</label>
                                                                    <input type="text" name="nome" class="form-control" value="<?= htmlspecialchars($cargo['nome']) ?>" required>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Nome da Pessoa *</label>
                                                                    <input type="text" name="pessoa" class="form-control" value="<?= htmlspecialchars($cargo['pessoa']) ?>" required>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label">Descrição (opcional)</label>
                                                            <textarea name="descricao" class="form-control" rows="2"><?= htmlspecialchars($cargo['descricao']) ?></textarea>
                                                        </div>

                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Nível *</label>
                                                                    <select name="nivel" class="form-select" required>
                                                                        <option value="1" <?= $cargo['nivel'] == 1 ? 'selected' : '' ?>>Administrador</option>
                                                                        <option value="2" <?= $cargo['nivel'] == 2 ? 'selected' : '' ?>>Secretário Permanente</option>
                                                                        <option value="3" <?= $cargo['nivel'] == 3 ? 'selected' : '' ?>>Diretores / Comandante</option>
                                                                        <option value="4" <?= $cargo['nivel'] == 4 ? 'selected' : '' ?>>Chefes de Posto</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Ordem *</label>
                                                                    <input type="number" name="ordem" class="form-control" value="<?= $cargo['ordem'] ?>" required>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label">Foto (opcional)</label>
                                                            <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/gif">
                                                            <?php if (!empty($cargo['foto'])): ?>
                                                                <div class="mt-2 d-flex align-items-center">
                                                                    <img src="../uploads/cargos/<?= htmlspecialchars($cargo['foto']) ?>" class="foto-thumb me-2" alt="Foto atual">
                                                                    <span class="text-muted small">Foto atual (deixe em branco para manter)</span>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                        <button type="submit" class="btn btn-primary">Salvar alterações</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Modal Adicionar -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title">Adicionar Novo Cargo</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nome do Cargo *</label>
                                    <input type="text" name="nome" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nome da Pessoa *</label>
                                    <input type="text" name="pessoa" class="form-control" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Descrição (opcional)</label>
                            <textarea name="descricao" class="form-control" rows="2"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nível *</label>
                                    <select name="nivel" class="form-select" required>
                                        <option value="1">Administrador</option>
                                        <option value="2">Secretário Permanente</option>
                                        <option value="3">Diretores / Comandante</option>
                                        <option value="4">Chefes de Posto</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Ordem *</label>
                                    <input type="number" name="ordem" class="form-control" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Foto (opcional)</label>
                            <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/gif">
                            <div class="form-text">Formatos permitidos: JPG, PNG, GIF. Tamanho máximo: 5MB.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar cargo</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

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

        // Ativar tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Validação simples de tamanho de arquivo (imagem)
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const fileInput = this.querySelector('input[type="file"]');
                if (fileInput && fileInput.files.length > 0) {
                    const file = fileInput.files[0];
                    const maxSize = 5 * 1024 * 1024; // 5MB
                    if (file.size > maxSize) {
                        e.preventDefault();
                        alert('A imagem é muito grande. O tamanho máximo permitido é 5MB.');
                        return false;
                    }
                }
            });
        });
    </script>
</body>

</html>