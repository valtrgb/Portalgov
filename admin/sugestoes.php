<?php
require_once '../config/database.php';

session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Processar ações
$acao = $_GET['acao'] ?? '';
$id = $_GET['id'] ?? 0;

if ($acao == 'marcar_lida' && $id) {
    $query = "UPDATE sugestoes SET lida = 1 WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    header('Location: sugestoes.php?msg=lida');
    exit;
}

if ($acao == 'marcar_nao_lida' && $id) {
    $query = "UPDATE sugestoes SET lida = 0 WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    header('Location: sugestoes.php?msg=nao_lida');
    exit;
}

if ($acao == 'excluir' && $id) {
    $query = "DELETE FROM sugestoes WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    header('Location: sugestoes.php?msg=excluida');
    exit;
}

if ($acao == 'responder' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    $resposta = $_POST['resposta'];

    // Buscar dados da sugestão para obter o e-mail e nome do usuário
    $query = "SELECT nome, email, assunto FROM sugestoes WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $sugestao = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($sugestao) {
        // Atualizar no banco de dados
        $update = "UPDATE sugestoes SET respondida = 1, resposta = :resposta, data_resposta = NOW(), lida = 1 WHERE id = :id";
        $stmtUpdate = $db->prepare($update);
        $stmtUpdate->bindParam(':id', $id);
        $stmtUpdate->bindParam(':resposta', $resposta);

        if ($stmtUpdate->execute()) {
            // Enviar e-mail para o usuário
            $to = $sugestao['email'];
            $subject = "Resposta à sua sugestão: " . $sugestao['assunto'];
            $message = "Olá " . $sugestao['nome'] . ",\n\n";
            $message .= "Recebemos a sua sugestão com o assunto: \"" . $sugestao['assunto'] . "\".\n";
            $message .= "Agradecemos pelo seu contato. Segue abaixo a nossa resposta:\n\n";
            $message .= $resposta . "\n\n";
            $message .= "Atenciosamente,\nEquipe do Governo de Namaacha";

            $headers = "From: nao-responder@namaacha.gov.mz\r\n";
            $headers .= "Reply-To: contato@namaacha.gov.mz\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion();

            if (mail($to, $subject, $message, $headers)) {
                header('Location: sugestoes.php?msg=respondida');
            } else {
                // Se falhar, ainda salvamos a resposta, mas avisamos
                header('Location: sugestoes.php?msg=respondida_sem_email');
            }
        } else {
            header('Location: sugestoes.php?msg=erro_resposta');
        }
    } else {
        header('Location: sugestoes.php?msg=sugestao_nao_encontrada');
    }
    exit;
}

// Buscar sugestões
$filtro = $_GET['filtro'] ?? 'todas';
$query = "SELECT * FROM sugestoes ";

switch ($filtro) {
    case 'nao_lidas':
        $query .= "WHERE lida = 0 ";
        break;
    case 'respondidas':
        $query .= "WHERE respondida = 1 ";
        break;
    case 'nao_respondidas':
        $query .= "WHERE respondida = 0 ";
        break;
    default:
        $query .= "";
}

$query .= "ORDER BY data_envio DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$sugestoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Contadores
$query_total = "SELECT COUNT(*) as total FROM sugestoes";
$query_nao_lidas = "SELECT COUNT(*) as total FROM sugestoes WHERE lida = 0";
$query_respondidas = "SELECT COUNT(*) as total FROM sugestoes WHERE respondida = 1";

$stmt_total = $db->prepare($query_total);
$stmt_total->execute();
$total = $stmt_total->fetchColumn();

$stmt_nao_lidas = $db->prepare($query_nao_lidas);
$stmt_nao_lidas->execute();
$nao_lidas = $stmt_nao_lidas->fetchColumn();

$stmt_respondidas = $db->prepare($query_respondidas);
$stmt_respondidas->execute();
$respondidas = $stmt_respondidas->fetchColumn();
?>
<!doctype html>
<html lang="pt">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Sugestões - Painel Administrativo</title>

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

        /* ===== Estilos específicos da página ===== */
        .sugestao-nao-lida {
            border-left: 4px solid #dc3545;
        }

        .sugestao-respondida {
            border-left: 4px solid #198754;
        }

        .message-preview {
            max-height: 100px;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
        }

        .modal-lg {
            max-width: 800px;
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
                <a class="nav-link" href="categorias.php">
                    <i class="bi bi-tags me-2"></i>Categorias
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="sugestoes.php">
                    <i class="bi bi-chat-left-text me-2"></i>Sugestões
                    <?php if ($nao_lidas > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-2"><?php echo $nao_lidas; ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Conteúdo principal -->
    <main class="main-content">
        <h1 class="h2 mb-4">Gerenciar Sugestões</h1>

        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] == 'lida'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Sugestão marcada como lida!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'nao_lida'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Sugestão marcada como não lida!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'respondida'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Resposta enviada com sucesso (e-mail enviado)!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'respondida_sem_email'): ?>
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    Resposta salva, mas o e-mail não pôde ser enviado. Verifique as configurações de e-mail.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'erro_resposta'): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    Erro ao salvar a resposta. Tente novamente.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'sugestao_nao_encontrada'): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    Sugestão não encontrada.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'excluida'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Sugestão excluída com sucesso!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Cards de Estatísticas -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="card-title text-muted">Total Sugestões</h6>
                                <h3 class="mb-0"><?php echo $total; ?></h3>
                            </div>
                            <div class="align-self-center">
                                <i class="bi bi-chat-left-text fs-1 text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-3">
                <div class="card border-0 shadow-sm bg-danger text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="card-title">Não Lidas</h6>
                                <h3 class="mb-0"><?php echo $nao_lidas; ?></h3>
                            </div>
                            <div class="align-self-center">
                                <i class="bi bi-envelope fs-1"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-3">
                <div class="card border-0 shadow-sm bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="card-title">Respondidas</h6>
                                <h3 class="mb-0"><?php echo $respondidas; ?></h3>
                            </div>
                            <div class="align-self-center">
                                <i class="bi bi-check-circle fs-1"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Filtrar Sugestões</h5>
                    <div class="btn-group" role="group">
                        <a href="sugestoes.php?filtro=todas"
                            class="btn btn-outline-secondary <?php echo $filtro == 'todas' ? 'active' : ''; ?>">
                            Todas
                        </a>
                        <a href="sugestoes.php?filtro=nao_lidas"
                            class="btn btn-outline-danger <?php echo $filtro == 'nao_lidas' ? 'active' : ''; ?>">
                            Não Lidas
                        </a>
                        <a href="sugestoes.php?filtro=respondidas"
                            class="btn btn-outline-success <?php echo $filtro == 'respondidas' ? 'active' : ''; ?>">
                            Respondidas
                        </a>
                        <a href="sugestoes.php?filtro=nao_respondidas"
                            class="btn btn-outline-warning <?php echo $filtro == 'nao_respondidas' ? 'active' : ''; ?>">
                            Não Respondidas
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lista de Sugestões -->
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-4">
                    <?php
                    switch ($filtro) {
                        case 'nao_lidas':
                            echo 'Sugestões Não Lidas';
                            break;
                        case 'respondidas':
                            echo 'Sugestões Respondidas';
                            break;
                        case 'nao_respondidas':
                            echo 'Sugestões Não Respondidas';
                            break;
                        default:
                            echo 'Todas as Sugestões';
                    }
                    ?>
                </h5>

                <?php if (empty($sugestoes)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-envelope-check fs-1"></i>
                        <p class="mt-3">Nenhuma sugestão encontrada.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($sugestoes as $sugestao): ?>
                            <div class="list-group-item list-group-item-action border-0 mb-3 shadow-sm 
                                        <?php echo $sugestao['lida'] ? '' : 'sugestao-nao-lida'; ?>
                                        <?php echo $sugestao['respondida'] ? 'sugestao-respondida' : ''; ?>">
                                <div class="d-flex w-100 justify-content-between">
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="mb-1">
                                                    <?php if (!$sugestao['lida']): ?>
                                                        <span class="badge bg-danger me-2">NOVA</span>
                                                    <?php endif; ?>
                                                    <?php echo htmlspecialchars($sugestao['assunto']); ?>
                                                </h6>
                                                <small class="text-muted">
                                                    <i class="bi bi-person me-1"></i><?php echo htmlspecialchars($sugestao['nome']); ?>
                                                    • <i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($sugestao['email']); ?>
                                                    • <i class="bi bi-clock me-1"></i><?php echo date('d/m/Y H:i', strtotime($sugestao['data_envio'])); ?>
                                                </small>
                                            </div>
                                            <div class="d-flex flex-column align-items-end">
                                                <div class="mb-2">
                                                    <?php if ($sugestao['respondida']): ?>
                                                        <span class="badge bg-success">Respondida</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning">Aguardando</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-outline-primary"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#verSugestaoModal"
                                                        data-id="<?php echo $sugestao['id']; ?>"
                                                        data-nome="<?php echo htmlspecialchars($sugestao['nome']); ?>"
                                                        data-email="<?php echo htmlspecialchars($sugestao['email']); ?>"
                                                        data-assunto="<?php echo htmlspecialchars($sugestao['assunto']); ?>"
                                                        data-mensagem="<?php echo htmlspecialchars($sugestao['mensagem']); ?>"
                                                        data-data="<?php echo date('d/m/Y H:i', strtotime($sugestao['data_envio'])); ?>"
                                                        data-lida="<?php echo $sugestao['lida']; ?>"
                                                        data-respondida="<?php echo $sugestao['respondida']; ?>"
                                                        data-resposta="<?php echo htmlspecialchars($sugestao['resposta'] ?? ''); ?>">
                                                        <i class="bi bi-eye"></i>
                                                    </button>

                                                    <?php if ($sugestao['lida']): ?>
                                                        <a href="?acao=marcar_nao_lida&id=<?php echo $sugestao['id']; ?>"
                                                            class="btn btn-outline-warning"
                                                            data-bs-toggle="tooltip" title="Marcar como não lida">
                                                            <i class="bi bi-envelope"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="?acao=marcar_lida&id=<?php echo $sugestao['id']; ?>"
                                                            class="btn btn-outline-success"
                                                            data-bs-toggle="tooltip" title="Marcar como lida">
                                                            <i class="bi bi-envelope-check"></i>
                                                        </a>
                                                    <?php endif; ?>

                                                    <?php if (!$sugestao['respondida']): ?>
                                                        <button type="button" class="btn btn-outline-info"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#responderModal"
                                                            data-id="<?php echo $sugestao['id']; ?>"
                                                            data-email="<?php echo htmlspecialchars($sugestao['email']); ?>"
                                                            data-assunto="<?php echo htmlspecialchars($sugestao['assunto']); ?>">
                                                            <i class="bi bi-reply"></i>
                                                        </button>
                                                    <?php endif; ?>

                                                    <a href="?acao=excluir&id=<?php echo $sugestao['id']; ?>"
                                                        class="btn btn-outline-danger"
                                                        onclick="return confirm('Tem certeza que deseja excluir esta sugestão?')"
                                                        data-bs-toggle="tooltip" title="Excluir">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="message-preview text-muted">
                                            <?php echo htmlspecialchars($sugestao['mensagem']); ?>
                                        </div>

                                        <?php if ($sugestao['respondida'] && !empty($sugestao['resposta'])): ?>
                                            <div class="mt-3 p-3 bg-success bg-opacity-10 rounded">
                                                <strong><i class="bi bi-reply-fill me-2"></i>Resposta:</strong>
                                                <p class="mb-0 mt-1"><?php echo nl2br(htmlspecialchars($sugestao['resposta'])); ?></p>
                                                <small class="text-muted">
                                                    Respondida em: <?php echo date('d/m/Y H:i', strtotime($sugestao['data_resposta'])); ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Modal para visualizar sugestão -->
    <div class="modal fade" id="verSugestaoModal" tabindex="-1" aria-labelledby="verSugestaoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="verSugestaoModalLabel">Detalhes da Sugestão</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body">
                                    <h6 class="card-title text-muted">Informações do Remetente</h6>
                                    <p class="mb-2"><strong>Nome:</strong> <span id="modalNome"></span></p>
                                    <p class="mb-2"><strong>Email:</strong> <span id="modalEmail"></span></p>
                                    <p class="mb-0"><strong>Data:</strong> <span id="modalData"></span></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body">
                                    <h6 class="card-title text-muted">Status</h6>
                                    <div id="modalStatus"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body">
                            <h6 class="card-title text-muted">Assunto</h6>
                            <h5 id="modalAssunto" class="mb-0"></h5>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body">
                            <h6 class="card-title text-muted">Mensagem</h6>
                            <div id="modalMensagem" class="p-3 bg-light rounded"></div>
                        </div>
                    </div>

                    <div id="respostaContainer" class="card border-success shadow-sm mb-4" style="display: none;">
                        <div class="card-body">
                            <h6 class="card-title text-success">
                                <i class="bi bi-reply-fill me-2"></i>Resposta da Administração
                            </h6>
                            <div id="modalResposta" class="p-3 bg-success bg-opacity-10 rounded"></div>
                            <small class="text-muted mt-2 d-block">
                                <i class="bi bi-clock me-1"></i>Respondida em: <span id="modalDataResposta"></span>
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para responder sugestão -->
    <div class="modal fade" id="responderModal" tabindex="-1" aria-labelledby="responderModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="sugestoes.php">
                    <input type="hidden" name="acao" value="responder">
                    <input type="hidden" name="id" id="respostaId">

                    <div class="modal-header">
                        <h5 class="modal-title" id="responderModalLabel">Responder Sugestão</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-body">
                                <p class="mb-2"><strong>Remetente:</strong> <span id="respostaEmail"></span></p>
                                <p class="mb-0"><strong>Assunto Original:</strong> <span id="respostaAssunto"></span></p>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="resposta" class="form-label">Resposta *</label>
                            <textarea class="form-control" id="resposta" name="resposta" rows="8" required
                                placeholder="Digite sua resposta aqui..."></textarea>
                            <div class="form-text">
                                Esta resposta será enviada por email para o remetente e salva no sistema.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send me-2"></i>Enviar Resposta
                        </button>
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

        // Modal para visualizar sugestão
        const verSugestaoModal = document.getElementById('verSugestaoModal');
        if (verSugestaoModal) {
            verSugestaoModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;

                document.getElementById('modalNome').textContent = button.getAttribute('data-nome');
                document.getElementById('modalEmail').textContent = button.getAttribute('data-email');
                document.getElementById('modalAssunto').textContent = button.getAttribute('data-assunto');
                document.getElementById('modalMensagem').textContent = button.getAttribute('data-mensagem');
                document.getElementById('modalData').textContent = button.getAttribute('data-data');

                // Status
                let statusHTML = '';
                if (button.getAttribute('data-lida') === '1') {
                    statusHTML += '<span class="badge bg-success me-2"><i class="bi bi-check-circle me-1"></i>Lida</span>';
                } else {
                    statusHTML += '<span class="badge bg-danger me-2"><i class="bi bi-envelope me-1"></i>Não lida</span>';
                }

                if (button.getAttribute('data-respondida') === '1') {
                    statusHTML += '<span class="badge bg-info"><i class="bi bi-reply me-1"></i>Respondida</span>';
                } else {
                    statusHTML += '<span class="badge bg-warning"><i class="bi bi-clock me-1"></i>Não respondida</span>';
                }

                document.getElementById('modalStatus').innerHTML = statusHTML;

                // Resposta
                const resposta = button.getAttribute('data-resposta');
                const respostaContainer = document.getElementById('respostaContainer');

                if (resposta && resposta.trim() !== '') {
                    respostaContainer.style.display = 'block';
                    document.getElementById('modalResposta').textContent = resposta;
                    // Para data da resposta (poderíamos adicionar um atributo, mas não temos no botão)
                } else {
                    respostaContainer.style.display = 'none';
                }
            });
        }

        // Modal para responder
        const responderModal = document.getElementById('responderModal');
        if (responderModal) {
            responderModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;

                document.getElementById('respostaId').value = button.getAttribute('data-id');
                document.getElementById('respostaEmail').innerText = button.getAttribute('data-email');
                document.getElementById('respostaAssunto').innerText = button.getAttribute('data-assunto');

                // Focar no textarea
                setTimeout(() => {
                    document.getElementById('resposta').focus();
                }, 500);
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