<?php
require_once '../config/database.php';
require_once '../models/Noticia.php';

session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$noticia = new Noticia($db);

// Configurações de upload
$uploadDir = '../uploads/noticias/';
if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);

$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$maxFileSize = 5 * 1024 * 1024; // 5MB

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Excluir notícia
if ($action == 'delete' && $id) {
    $stmt = $db->prepare("SELECT imagem_arquivo FROM noticias WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && $row['imagem_arquivo'] && file_exists($uploadDir . $row['imagem_arquivo'])) {
        unlink($uploadDir . $row['imagem_arquivo']);
    }

    $stmt = $db->prepare("DELETE FROM noticias WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: noticias.php?msg=deleted");
    exit;
}

// Adicionar/editar notícia
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = [
        'titulo' => $_POST['titulo'],
        'resumo' => $_POST['resumo'],
        'conteudo' => $_POST['conteudo'],
        'categoria' => $_POST['categoria'],
        'autor' => $_POST['autor'],
        'status' => $_POST['status'],
        'imagem_url' => $_POST['imagem_url'] ?? ''
    ];

    $imagemArquivo = null;
    if (isset($_FILES['imagem_arquivo']) && $_FILES['imagem_arquivo']['error'] == 0) {
        $file = $_FILES['imagem_arquivo'];
        $fileType = mime_content_type($file['tmp_name']);
        if (!in_array($fileType, $allowedTypes)) {
            die('Tipo de arquivo inválido');
        }
        if ($file['size'] > $maxFileSize) {
            die('Arquivo muito grande');
        }
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = uniqid() . '_' . time() . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
            $imagemArquivo = $fileName;
            if ($action == 'edit' && $id) {
                $stmt = $db->prepare("SELECT imagem_arquivo FROM noticias WHERE id = ?");
                $stmt->execute([$id]);
                $oldFile = $stmt->fetchColumn();
                if ($oldFile && file_exists($uploadDir . $oldFile)) {
                    unlink($uploadDir . $oldFile);
                }
            }
        }
    }

    if ($action == 'edit' && $id) {
        $query = "UPDATE noticias SET titulo=:titulo, resumo=:resumo, conteudo=:conteudo, categoria=:categoria, autor=:autor, status=:status";
        if ($imagemArquivo) $query .= ", imagem_arquivo=:imagem_arquivo";
        $query .= ", imagem_url=:imagem_url WHERE id=:id";
        $stmt = $db->prepare($query);
        $data['id'] = $id;
        if ($imagemArquivo) $data['imagem_arquivo'] = $imagemArquivo;
        $stmt->execute($data);
        $msg = 'updated';
    } else {
        $query = "INSERT INTO noticias (titulo,resumo,conteudo,categoria,autor,status,imagem_url";
        if ($imagemArquivo) $query .= ",imagem_arquivo";
        $query .= ") VALUES (:titulo,:resumo,:conteudo,:categoria,:autor,:status,:imagem_url";
        if ($imagemArquivo) $query .= ",:imagem_arquivo";
        $query .= ")";
        $stmt = $db->prepare($query);
        if ($imagemArquivo) $data['imagem_arquivo'] = $imagemArquivo;
        $stmt->execute($data);
        $id = $db->lastInsertId();
        $msg = 'added';
        $action = 'edit';
    }

    header("Location: noticias.php?action=edit&id=$id&msg=$msg");
    exit;
}

// Se editar
if ($action == 'edit' && $id) {
    $stmt = $db->prepare("SELECT * FROM noticias WHERE id=?");
    $stmt->execute([$id]);
    $noticia_edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Listar todas as notícias
$stmt = $db->query("SELECT * FROM noticias ORDER BY data_publicacao DESC");
$noticias = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="pt">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Notícias - Painel Administrativo</title>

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

        /* ===== Estilos da tabela ===== */
        .table-responsive {
            overflow-x: auto;
        }

        .table-hover tbody tr:hover {
            background-color: #f1f3f5;
        }

        .table-img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
        }

        .preview-img {
            max-width: 100%;
            max-height: 200px;
            border: 1px solid #ddd;
            padding: 5px;
            border-radius: 5px;
        }

        .badge {
            text-transform: capitalize;
            font-size: 0.85rem;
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
                <a class="nav-link active" href="noticias.php">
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
        </ul>
    </nav>

    <!-- Conteúdo principal -->
    <main class="main-content">
        <h1 class="h2 mb-4">Gerenciar Notícias</h1>

        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php
                if ($_GET['msg'] == 'added') echo 'Notícia adicionada com sucesso!';
                elseif ($_GET['msg'] == 'updated') echo 'Notícia atualizada com sucesso!';
                elseif ($_GET['msg'] == 'deleted') echo 'Notícia excluída com sucesso!';
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($action == 'list'): ?>
            <!-- Lista de Notícias -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title mb-0">Lista de Notícias</h5>
                        <a href="?action=add" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>Nova Notícia
                        </a>
                    </div>

                    <?php if (empty($noticias)): ?>
                        <div class="text-center text-muted py-5">
                            <i class="bi bi-newspaper fs-1"></i>
                            <p class="mt-3">Nenhuma notícia cadastrada.<br>Clique em "Nova Notícia" para começar.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Título</th>
                                        <th>Categoria</th>
                                        <th>Data</th>
                                        <th>Imagem</th>
                                        <th>Status</th>
                                        <th class="text-end">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($noticias as $n): ?>
                                        <tr>
                                            <td><?php echo $n['id']; ?></td>
                                            <td><?php echo htmlspecialchars($n['titulo']); ?></td>
                                            <td><span class="badge bg-info"><?php echo htmlspecialchars($n['categoria']); ?></span></td>
                                            <td><?php echo date('d/m/Y', strtotime($n['data_publicacao'])); ?></td>
                                            <td>
                                                <?php if (!empty($n['imagem_arquivo'])): ?>
                                                    <img src="../uploads/noticias/<?php echo htmlspecialchars($n['imagem_arquivo']); ?>" class="table-img">
                                                <?php elseif (!empty($n['imagem_url'])): ?>
                                                    <img src="<?php echo htmlspecialchars($n['imagem_url']); ?>" class="table-img">
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Sem imagem</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $n['status'] == 'publicado' ? 'success' : 'warning'; ?>">
                                                    <?php echo $n['status']; ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <div class="btn-group" role="group">
                                                    <a href="?action=edit&id=<?php echo $n['id']; ?>"
                                                        class="btn btn-sm btn-outline-secondary"
                                                        data-bs-toggle="tooltip" title="Editar">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?action=delete&id=<?php echo $n['id']; ?>"
                                                        class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Tem certeza que deseja excluir esta notícia?')"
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
            <!-- Formulário para adicionar/editar notícia -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-4">
                        <?php echo $action == 'add' ? 'Adicionar Nova Notícia' : 'Editar Notícia'; ?>
                    </h5>

                    <form method="post" action="?action=<?php echo $action; ?><?php echo $id ? '&id=' . $id : ''; ?>" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="titulo" class="form-label">Título *</label>
                                    <input type="text" class="form-control" id="titulo" name="titulo"
                                        value="<?php echo htmlspecialchars($noticia_edit['titulo'] ?? ''); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label for="resumo" class="form-label">Resumo *</label>
                                    <textarea class="form-control" id="resumo" name="resumo" rows="3" required><?php echo htmlspecialchars($noticia_edit['resumo'] ?? ''); ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="conteudo" class="form-label">Conteúdo *</label>
                                    <textarea class="form-control" id="conteudo" name="conteudo" rows="10" required><?php echo htmlspecialchars($noticia_edit['conteudo'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="card border-0 shadow-sm mb-3">
                                    <div class="card-body">
                                        <h6 class="card-title">Informações da Notícia</h6>

                                        <div class="mb-3">
                                            <label for="categoria" class="form-label">Categoria *</label>
                                            <input type="text" class="form-control" id="categoria" name="categoria"
                                                value="<?php echo htmlspecialchars($noticia_edit['categoria'] ?? ''); ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label for="autor" class="form-label">Autor *</label>
                                            <input type="text" class="form-control" id="autor" name="autor"
                                                value="<?php echo htmlspecialchars($noticia_edit['autor'] ?? ''); ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label for="status" class="form-label">Status *</label>
                                            <select class="form-select" id="status" name="status">
                                                <option value="publicado" <?php echo isset($noticia_edit) && $noticia_edit['status'] == 'publicado' ? 'selected' : ''; ?>>Publicado</option>
                                                <option value="rascunho" <?php echo isset($noticia_edit) && $noticia_edit['status'] == 'rascunho' ? 'selected' : ''; ?>>Rascunho</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="card border-0 shadow-sm">
                                    <div class="card-body">
                                        <h6 class="card-title">Imagem</h6>

                                        <div class="mb-3">
                                            <label for="imagem_arquivo" class="form-label">
                                                <?php echo $action == 'add' ? 'Selecione uma imagem (opcional)' : 'Nova imagem (opcional)'; ?>
                                            </label>
                                            <input type="file" class="form-control" id="imagem_arquivo" name="imagem_arquivo"
                                                accept="image/jpeg,image/png,image/gif,image/webp">
                                            <div class="form-text">
                                                Formatos: JPG, PNG, GIF, WEBP. Tamanho máximo: 5MB.
                                            </div>
                                        </div>

                                        <?php if (isset($noticia_edit) && !empty($noticia_edit['imagem_arquivo'])): ?>
                                            <div class="mb-3">
                                                <label class="form-label">Imagem atual:</label>
                                                <div>
                                                    <img src="../uploads/noticias/<?php echo htmlspecialchars($noticia_edit['imagem_arquivo']); ?>" class="preview-img">
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <div class="mb-3">
                                            <label for="imagem_url" class="form-label">OU URL da imagem externa</label>
                                            <input type="url" class="form-control" id="imagem_url" name="imagem_url"
                                                value="<?php echo htmlspecialchars($noticia_edit['imagem_url'] ?? ''); ?>"
                                                placeholder="https://exemplo.com/imagem.jpg">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="noticias.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Voltar para a lista
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-2"></i>Salvar Notícia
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

        // Ativar tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Validação simples de tamanho de arquivo
        document.querySelector('form').addEventListener('submit', function(e) {
            const fileInput = document.getElementById('imagem_arquivo');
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
    </script>
</body>

</html>