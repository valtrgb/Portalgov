<?php
require_once 'config/database.php';
require_once 'models/Noticia.php';
require_once 'models/Documento.php';
require_once 'header.php';


$database = new Database();
$db = $database->getConnection();
$noticia = new Noticia($db);

// Função auxiliar para imagem (igual à do index)
function getImagemUrl($noticiaItem)
{
    if (!empty($noticiaItem['imagem_arquivo']) && file_exists('uploads/noticias/' . $noticiaItem['imagem_arquivo'])) {
        return 'uploads/noticias/' . $noticiaItem['imagem_arquivo'];
    }
    if (!empty($noticiaItem['imagem_url'])) {
        return $noticiaItem['imagem_url'];
    }
    return 'images/default-news.jpg';
}

// ============================================
// ROTEAMENTO: DETALHE ou LISTAGEM
// ============================================
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    // --- MODO DETALHE ---
    $id = $_GET['id'];
    $stmt = $noticia->lerPorId($id);  // Presume que esse método existe
    $noticiaDetalhe = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$noticiaDetalhe) {
        header("Location: index.php");
        exit;
    }

    // Buscar outras notícias para sidebar
    $stmtOutras = $noticia->lerRecentes(5);
    $outrasNoticias = $stmtOutras->fetchAll(PDO::FETCH_ASSOC);

    // Buscar documentos recentes
    $documento = new Documento($db);
    $stmtDocs = $documento->ler();
    $documentos = $stmtDocs->fetchAll(PDO::FETCH_ASSOC);

    // Definir variável para controle do template
    $modo = 'detalhe';
} else {
    // --- MODO LISTAGEM ---
    $modo = 'listagem';
    // Buscar todas as notícias publicadas
    $stmt = $noticia->ler();
    $noticias = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Para a sidebar, também precisamos de documentos e categorias
    $documento = new Documento($db);
    $stmtDocs = $documento->ler();
    $documentos = $stmtDocs->fetchAll(PDO::FETCH_ASSOC);

    // Categorias (igual ao index)
    $queryCategorias = "SELECT categoria, COUNT(*) as total 
                        FROM noticias 
                        WHERE status = 'publicado' 
                        GROUP BY categoria 
                        ORDER BY total DESC";
    $stmtCategorias = $db->prepare($queryCategorias);
    $stmtCategorias->execute();
    $categorias = $stmtCategorias->fetchAll(PDO::FETCH_ASSOC);
}

// ============================================
// INÍCIO DO HTML (comum aos dois modos)
// ============================================
?>

<!doctype html>
<html lang="pt">

<body>
    <!-- Conteúdo principal -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mb-4 mb-lg-0">
                    <?php if ($modo === 'detalhe'): ?>
                        <article class="news-article">
                            <a href="noticia.php" class="btn btn-outline-primary mb-4">
                                <i class="bi bi-arrow-left me-2"></i>Voltar para listagem
                            </a>
                            <header class="mb-4">
                                <span class="badge bg-primary mb-3 px-3 py-2 fs-6">
                                    <?php echo htmlspecialchars($noticiaDetalhe['categoria']); ?>
                                </span>
                                <h1 class="fw-bold mb-3 display-5"><?php echo htmlspecialchars($noticiaDetalhe['titulo']); ?></h1>
                                <div class="d-flex flex-wrap align-items-center text-muted mb-4">
                                    <div class="d-flex align-items-center me-4 mb-2">
                                        <i class="bi bi-person-circle me-2"></i>
                                        <span class="fw-medium"><?php echo htmlspecialchars($noticiaDetalhe['autor'] ?? 'Administração'); ?></span>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi bi-calendar3 me-2"></i>
                                        <span class="fw-medium"><?php echo date('d/m/Y H:i', strtotime($noticiaDetalhe['data_publicacao'])); ?></span>
                                    </div>
                                </div>
                            </header>

                            <div class="mb-5">
                                <img src="<?php echo htmlspecialchars(getImagemUrl($noticiaDetalhe)); ?>" class="news-featured-image" alt="<?php echo htmlspecialchars($noticiaDetalhe['titulo']); ?>">
                            </div>

                            <?php if (!empty($noticiaDetalhe['resumo'])): ?>
                                <div class="alert alert-light border mb-4">
                                    <h5 class="alert-heading mb-2">Resumo</h5>
                                    <p class="mb-0"><?php echo htmlspecialchars($noticiaDetalhe['resumo']); ?></p>
                                </div>
                            <?php endif; ?>

                            <div class="news-content mb-5">
                                <?php
                                $conteudo = htmlspecialchars($noticiaDetalhe['conteudo']);
                                $conteudo = nl2br($conteudo);
                                $conteudo = preg_replace('/(<br\s*\/?>\s*){2,}/', '</p><p>', $conteudo);
                                echo '<p>' . $conteudo . '</p>';
                                ?>
                            </div>

                            <!-- Compartilhar -->
                            <div class="border-top pt-4 mt-4">
                                <h5 class="mb-3">Compartilhar esta notícia:</h5>
                                <div class="social-share d-flex flex-wrap gap-2">
                                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode("http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>&t=<?php echo urlencode($noticiaDetalhe['titulo']); ?>" class="btn btn-primary btn-sm" target="_blank"><i class="bi bi-facebook me-1"></i> Facebook</a>
                                    <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode("http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>&text=<?php echo urlencode($noticiaDetalhe['titulo']); ?>" class="btn btn-info btn-sm text-white" target="_blank"><i class="bi bi-twitter me-1"></i> Twitter</a>
                                    <a href="https://wa.me/?text=<?php echo urlencode($noticiaDetalhe['titulo'] . ' ' . "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" class="btn btn-success btn-sm" target="_blank"><i class="bi bi-whatsapp me-1"></i> WhatsApp</a>
                                    <a href="mailto:?subject=<?php echo urlencode($noticiaDetalhe['titulo']); ?>&body=<?php echo urlencode("Leia esta notícia: " . "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" class="btn btn-secondary btn-sm"><i class="bi bi-envelope me-1"></i> Email</a>
                                </div>
                            </div>
                        </article>

                    <?php else: ?>
                        <h1 class="mb-4">Todas as Notícias</h1>
                        <?php if (count($noticias) > 0): ?>
                            <div class="row">
                                <?php foreach ($noticias as $item): ?>
                                    <div class="col-md-6 mb-4">
                                        <div class="card news-card">
                                            <img src="<?php echo getImagemUrl($item); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($item['titulo']); ?>">
                                            <div class="card-body">
                                                <span class="badge bg-primary mb-2"><?php echo htmlspecialchars($item['categoria']); ?></span>
                                                <h5 class="card-title"><?php echo htmlspecialchars($item['titulo']); ?></h5>
                                                <p class="card-text text-muted small"><i class="bi bi-calendar3"></i> <?php echo date('d/m/Y', strtotime($item['data_publicacao'])); ?></p>
                                                <p class="card-text">
                                                    <?php
                                                    $resumo = strip_tags($item['resumo'] ?? $item['conteudo'] ?? '');
                                                    echo strlen($resumo) > 100 ? substr($resumo, 0, 100) . '...' : $resumo;
                                                    ?>
                                                </p>
                                                <a href="noticia.php?id=<?php echo $item['id']; ?>" class="btn btn-outline-primary btn-sm">Ler mais</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">Nenhuma notícia publicada no momento.</div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="col-lg-4">
                    <div class="sidebar-sticky">
                        <div class="sidebar-section mb-4">
                            <h5 class="sidebar-title mb-3">Documentos Recentes</h5>
                            <div class="document-list">
                                <?php foreach (array_slice($documentos, 0, 5) as $doc): ?>
                                    <a href="download.php?id=<?php echo $doc['id']; ?>" class="document-item d-flex align-items-center justify-content-between py-2">
                                        <div><i class="bi bi-file-earmark-pdf me-2 text-danger"></i> <?php echo htmlspecialchars(substr($doc['titulo'], 0, 30)) . (strlen($doc['titulo']) > 30 ? '...' : ''); ?></div>
                                        <small class="text-muted"><?php echo date('d/m', strtotime($doc['data_upload'])); ?></small>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                            <a href="documentos.php" class="btn btn-outline-primary btn-sm mt-3 w-100">Ver todos os documentos</a>
                        </div>

                        <?php if ($modo === 'listagem'): ?>
                            <div class="sidebar-section">
                                <h5 class="sidebar-title mb-3">Categorias</h5>
                                <div class="category-list">
                                    <?php foreach ($categorias as $categoria): ?>
                                        <a href="categoria.php?cat=<?php echo urlencode($categoria['categoria']); ?>" class="category-item d-flex justify-content-between py-2">
                                            <span><?php echo htmlspecialchars($categoria['categoria']); ?></span>
                                            <span class="badge bg-primary rounded-pill"><?php echo $categoria['total']; ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="sidebar-section mb-4">
                                <h5 class="sidebar-title mb-3">Outras Notícias</h5>
                                <div class="list-group">
                                    <?php
                                    $count = 0;
                                    foreach ($outrasNoticias as $outra):
                                        if ($outra['id'] != $noticiaDetalhe['id'] && $count < 3):
                                    ?>
                                            <a href="noticia.php?id=<?php echo $outra['id']; ?>" class="list-group-item list-group-item-action border-0 rounded mb-2 p-3">
                                                <div class="d-flex">
                                                    <img src="<?php echo getImagemUrl($outra); ?>" class="rounded me-3" style="width: 60px; height: 60px; object-fit: cover;">
                                                    <div>
                                                        <h6 class="mb-1"><?php echo htmlspecialchars(substr($outra['titulo'], 0, 50)) . (strlen($outra['titulo']) > 50 ? '...' : ''); ?></h6>
                                                        <small class="text-muted"><i class="bi bi-calendar3 me-1"></i> <?php echo date('d/m/Y', strtotime($outra['data_publicacao'])); ?></small>
                                                    </div>
                                                </div>
                                            </a>
                                    <?php
                                            $count++;
                                        endif;
                                    endforeach;
                                    ?>
                                </div>
                                <a href="noticia.php" class="btn btn-outline-primary btn-sm mt-3 w-100">Ver todas as notícias</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <?php require_once "footer.php"; ?>
    </footer>

    <button id="backToTop" class="btn btn-primary rounded-circle position-fixed bottom-0 end-0 m-3 d-none"><i class="bi bi-arrow-up"></i></button>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const backToTop = document.getElementById('backToTop');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 300) backToTop.classList.remove('d-none');
            else backToTop.classList.add('d-none');
        });
        backToTop.addEventListener('click', () => window.scrollTo({
            top: 0,
            behavior: 'smooth'
        }));
    </script>
</body>

</html>