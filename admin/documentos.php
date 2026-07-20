<?php
require_once '../config/database.php';
require_once '../models/Documento.php';

session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$documento = new Documento($db);

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? $_GET['id'] : null;

if ($action == 'delete' && $id) {
    // Antes de excluir, podemos querer remover o arquivo físico (opcional)
    $query = "SELECT arquivo_url FROM documentos WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$id]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);

    // Excluir do banco
    $deleteQuery = "DELETE FROM documentos WHERE id = ?";
    $deleteStmt = $db->prepare($deleteQuery);
    $deleteStmt->execute([$id]);

    // Excluir o arquivo (se existir)
    if ($doc && file_exists('../uploads/documents/' . $doc['arquivo_url'])) {
        unlink('../uploads/documents/' . $doc['arquivo_url']);
    }

    header('Location: documentos.php?msg=deleted');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Upload de arquivo
    $uploadDir = '../uploads/documents/';

    // Verificar se diretório existe, se não, criar
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Verificar permissões de escrita
    if (!is_writable($uploadDir)) {
        $error = "Diretório de upload não tem permissão de escrita. Verifique as permissões da pasta 'uploads/documents/'.";
    } else {
        $arquivo = $_FILES['arquivo'];

        if ($arquivo['error'] == 0) {
            // Sanitizar nome do arquivo
            $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($arquivo['name']));
            $uploadFile = $uploadDir . $fileName;

            // Verificar tipo de arquivo
            $allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
            $fileType = mime_content_type($arquivo['tmp_name']);

            if (!in_array($fileType, $allowedTypes)) {
                $error = "Tipo de arquivo não permitido. Apenas PDF, Word e Excel são aceitos.";
            } else {
                if (move_uploaded_file($arquivo['tmp_name'], $uploadFile)) {
                    $data = [
                        'titulo' => $_POST['titulo'],
                        'descricao' => $_POST['descricao'],
                        'arquivo_url' => $fileName,
                        'tipo' => $_POST['tipo'],
                        'categoria' => $_POST['categoria'],
                        'tamanho' => $arquivo['size']
                    ];

                    if ($action == 'edit' && $id) {
                        // Buscar o arquivo antigo para excluir
                        $queryOld = "SELECT arquivo_url FROM documentos WHERE id = ?";
                        $stmtOld = $db->prepare($queryOld);
                        $stmtOld->execute([$id]);
                        $oldFile = $stmtOld->fetch(PDO::FETCH_ASSOC);

                        // Atualizar documento
                        $query = "UPDATE documentos SET 
                                  titulo = :titulo, 
                                  descricao = :descricao, 
                                  arquivo_url = :arquivo_url, 
                                  tipo = :tipo, 
                                  categoria = :categoria, 
                                  tamanho = :tamanho 
                                  WHERE id = :id";
                        $stmt = $db->prepare($query);
                        $data['id'] = $id;
                        $stmt->execute($data);

                        // Excluir o arquivo antigo
                        if ($oldFile && file_exists($uploadDir . $oldFile['arquivo_url'])) {
                            unlink($uploadDir . $oldFile['arquivo_url']);
                        }

                        $msg = 'updated';
                    } else {
                        // Inserir novo documento
                        $query = "INSERT INTO documentos (titulo, descricao, arquivo_url, tipo, categoria, tamanho) 
                                  VALUES (:titulo, :descricao, :arquivo_url, :tipo, :categoria, :tamanho)";
                        $stmt = $db->prepare($query);
                        $stmt->execute($data);
                        $msg = 'added';
                        $id = $db->lastInsertId();
                        $action = 'edit';
                    }

                    header("Location: documentos.php?action=edit&id=$id&msg=$msg");
                    exit;
                } else {
                    $error = "Falha ao mover o arquivo. Verifique as permissões da pasta.";
                }
            }
        } else {
            $error = "Erro no upload do arquivo. Código: " . $arquivo['error'];
        }
    }
}

// Se for edição, buscar o documento
if ($action == 'edit' && $id) {
    $stmt = $db->prepare("SELECT * FROM documentos WHERE id = ?");
    $stmt->execute([$id]);
    $doc_edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Listar documentos
$stmt = $db->query("SELECT * FROM documentos ORDER BY data_upload DESC");
$documentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Função para formatar tamanho de arquivo
function formatFileSize($bytes)
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}
?>
<!doctype html>
<html lang="pt">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Documentos - Painel Administrativo</title>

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

        /* ===== Cards e elementos existentes ===== */
        .preview-img {
            max-width: 300px;
            max-height: 200px;
            margin-top: 10px;
            border-radius: 5px;
            border: 1px solid #ddd;
            padding: 5px;
        }

        .file-icon {
            font-size: 2rem;
        }

        .pdf-icon {
            color: #ff0000;
        }

        .word-icon {
            color: #2b579a;
        }

        .excel-icon {
            color: #217346;
        }

        /* ===== Responsividade ===== */
        @media (max-width: 768px) {
            .sidebar {
                left: -250px;
                /* escondido por padrão em mobile */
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
    <!-- Navbar fixa (igual ao index) -->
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

    <!-- Sidebar fixa (igual ao index) -->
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
                <a class="nav-link active" href="documentos.php">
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
        <h1 class="h2 mb-4">Gerenciar Documentos</h1>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Erro no Upload:</strong> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] == 'added'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Documento adicionado com sucesso!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'updated'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Documento atualizado com sucesso!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'deleted'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Documento excluído com sucesso!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($action == 'list'): ?>
            <!-- Lista de Documentos -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title mb-0">Lista de Documentos</h5>
                        <a href="?action=add" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>Novo Documento
                        </a>
                    </div>

                    <?php if (empty($documentos)): ?>
                        <div class="text-center text-muted py-5">
                            <i class="bi bi-folder-x fs-1"></i>
                            <p class="mt-3">Nenhum documento cadastrado.<br>Clique em "Novo Documento" para começar.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Título</th>
                                        <th>Categoria</th>
                                        <th>Tipo</th>
                                        <th>Tamanho</th>
                                        <th>Downloads</th>
                                        <th>Data</th>
                                        <th class="text-end">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($documentos as $doc): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if ($doc['tipo'] == 'PDF'): ?>
                                                        <i class="bi bi-filetype-pdf text-danger file-icon me-2"></i>
                                                    <?php elseif ($doc['tipo'] == 'Word'): ?>
                                                        <i class="bi bi-filetype-docx text-primary file-icon me-2"></i>
                                                    <?php elseif ($doc['tipo'] == 'Excel'): ?>
                                                        <i class="bi bi-filetype-xlsx text-success file-icon me-2"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-file-earmark file-icon me-2"></i>
                                                    <?php endif; ?>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($doc['titulo']); ?></strong>
                                                        <?php if (!empty($doc['descricao'])): ?>
                                                            <div class="text-muted small"><?php echo htmlspecialchars(substr($doc['descricao'], 0, 50)); ?>...</div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo htmlspecialchars($doc['categoria']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo htmlspecialchars($doc['tipo']); ?></span>
                                            </td>
                                            <td>
                                                <span class="text-muted"><?php echo formatFileSize($doc['tamanho']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning"><?php echo $doc['downloads']; ?></span>
                                            </td>
                                            <td>
                                                <span class="text-muted"><?php echo date('d/m/Y', strtotime($doc['data_upload'])); ?></span>
                                            </td>
                                            <td class="text-end">
                                                <div class="btn-group" role="group">
                                                    <a href="../uploads/documents/<?php echo $doc['arquivo_url']; ?>"
                                                        target="_blank" class="btn btn-sm btn-outline-primary"
                                                        data-bs-toggle="tooltip" title="Visualizar">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="?action=edit&id=<?php echo $doc['id']; ?>"
                                                        class="btn btn-sm btn-outline-secondary"
                                                        data-bs-toggle="tooltip" title="Editar">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?action=delete&id=<?php echo $doc['id']; ?>"
                                                        class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Tem certeza que deseja excluir este documento?')"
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
            <!-- Formulário para adicionar/editar documento -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-4">
                        <?php echo $action == 'add' ? 'Adicionar Novo Documento' : 'Editar Documento'; ?>
                    </h5>

                    <form method="post" action="?action=<?php echo $action; ?><?php echo $id ? '&id=' . $id : ''; ?>"
                        enctype="multipart/form-data" id="documentoForm">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="titulo" class="form-label">Título *</label>
                                    <input type="text" class="form-control" id="titulo" name="titulo"
                                        value="<?php echo isset($doc_edit) ? htmlspecialchars($doc_edit['titulo']) : ''; ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label for="descricao" class="form-label">Descrição</label>
                                    <textarea class="form-control" id="descricao" name="descricao" rows="3"><?php echo isset($doc_edit) ? htmlspecialchars($doc_edit['descricao']) : ''; ?></textarea>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="card border-0 shadow-sm mb-3">
                                    <div class="card-body">
                                        <h6 class="card-title">Informações do Documento</h6>

                                        <div class="mb-3">
                                            <label for="categoria" class="form-label">Categoria *</label>
                                            <input type="text" class="form-control" id="categoria" name="categoria"
                                                value="<?php echo isset($doc_edit) ? htmlspecialchars($doc_edit['categoria']) : ''; ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label for="tipo" class="form-label">Tipo *</label>
                                            <select class="form-select" id="tipo" name="tipo" required>
                                                <option value="PDF" <?php echo (isset($doc_edit) && $doc_edit['tipo'] == 'PDF') ? 'selected' : ''; ?>>PDF</option>
                                                <option value="Word" <?php echo (isset($doc_edit) && $doc_edit['tipo'] == 'Word') ? 'selected' : ''; ?>>Word</option>
                                                <option value="Excel" <?php echo (isset($doc_edit) && $doc_edit['tipo'] == 'Excel') ? 'selected' : ''; ?>>Excel</option>
                                                <option value="Outro" <?php echo (isset($doc_edit) && $doc_edit['tipo'] == 'Outro') ? 'selected' : ''; ?>>Outro</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="card border-0 shadow-sm">
                                    <div class="card-body">
                                        <h6 class="card-title">Arquivo</h6>

                                        <div class="mb-3">
                                            <label for="arquivo" class="form-label">
                                                <?php echo $action == 'add' ? 'Selecione o arquivo *' : 'Novo arquivo (opcional)'; ?>
                                            </label>
                                            <input type="file" class="form-control" id="arquivo" name="arquivo"
                                                <?php echo ($action == 'add') ? 'required' : ''; ?>
                                                accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            <div class="form-text">
                                                Tipos permitidos: PDF, Word (.doc, .docx), Excel (.xls, .xlsx)<br>
                                                Tamanho máximo: 10MB
                                            </div>
                                        </div>

                                        <?php if ($action == 'edit' && isset($doc_edit)): ?>
                                            <div class="alert alert-info mt-3">
                                                <div class="d-flex align-items-center">
                                                    <?php if ($doc_edit['tipo'] == 'PDF'): ?>
                                                        <i class="bi bi-filetype-pdf text-danger fs-4 me-3"></i>
                                                    <?php elseif ($doc_edit['tipo'] == 'Word'): ?>
                                                        <i class="bi bi-filetype-docx text-primary fs-4 me-3"></i>
                                                    <?php elseif ($doc_edit['tipo'] == 'Excel'): ?>
                                                        <i class="bi bi-filetype-xlsx text-success fs-4 me-3"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-file-earmark fs-4 me-3"></i>
                                                    <?php endif; ?>
                                                    <div>
                                                        <strong>Arquivo atual:</strong><br>
                                                        <?php echo htmlspecialchars($doc_edit['arquivo_url']); ?><br>
                                                        <small><?php echo formatFileSize($doc_edit['tamanho']); ?></small>
                                                    </div>
                                                </div>
                                                <div class="mt-2">
                                                    <a href="../uploads/documents/<?php echo $doc_edit['arquivo_url']; ?>"
                                                        target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye me-1"></i>Visualizar
                                                    </a>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="documentos.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Voltar para a lista
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-2"></i>Salvar Documento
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

        // Fechar sidebar ao clicar em um link (opcional, para mobile)
        const sidebarLinks = document.querySelectorAll('.sidebar .nav-link');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    sidebarMenu.classList.remove('show');
                }
            });
        });

        // Validação de tamanho de arquivo
        document.getElementById('documentoForm').addEventListener('submit', function(e) {
            const fileInput = document.getElementById('arquivo');
            const maxSize = 10 * 1024 * 1024; // 10MB

            if (fileInput.files.length > 0) {
                const file = fileInput.files[0];

                if (file.size > maxSize) {
                    e.preventDefault();
                    alert('O arquivo é muito grande. O tamanho máximo permitido é 10MB.');
                    return false;
                }

                // Verificar tipo de arquivo
                const allowedTypes = [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                ];

                if (!allowedTypes.includes(file.type)) {
                    e.preventDefault();
                    alert('Tipo de arquivo não permitido. Use apenas PDF, Word ou Excel.');
                    return false;
                }
            }
        });

        // Ativar tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    </script>
</body>

</html>