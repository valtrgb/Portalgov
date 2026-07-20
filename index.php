<?php
require_once 'config/database.php';
require_once 'models/Noticia.php';
require_once 'models/Documento.php';
require_once 'header.php';

$database = new Database();
$db = $database->getConnection();
$noticia = new Noticia($db);
$documento = new Documento($db);
$stmtNoticias = $noticia->lerRecentes(6);
$noticiasRecentes = $stmtNoticias->fetchAll(PDO::FETCH_ASSOC);
$queryCategorias = "SELECT categoria, COUNT(*) as total 
                    FROM noticias 
                    WHERE status = 'publicado' 
                    GROUP BY categoria 
                    ORDER BY total DESC";
$stmtCategorias = $db->prepare($queryCategorias);
$stmtCategorias->execute();
$categorias = $stmtCategorias->fetchAll(PDO::FETCH_ASSOC);
$stmtDocs = $documento->ler();
$todosDocumentos = $stmtDocs->fetchAll(PDO::FETCH_ASSOC);
$documentosRecentes = array_slice($todosDocumentos, 0, 5);

function getImagemUrl($noticiaItem){
    if (!empty($noticiaItem['imagem_arquivo'])) {
        $filePath = 'uploads/noticias/' . $noticiaItem['imagem_arquivo'];
        if (file_exists($filePath)) {
            return $filePath;
        }
    }

    if (!empty($noticiaItem['imagem_url'])) {
        return $noticiaItem['imagem_url'];
    }

    return 'images/default-news.jpg';
}
?>

<html>
<section id="home" class="hero-section">
    <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
        </div>

        <div class="carousel-inner">
            <div class="carousel-item active">
                <img src="images/slide/paisagem-namaacha.jpeg" class="d-block w-100" alt="Namaacha">
                <div class="carousel-caption">
                    <h1 class="display-4 fw-bold">Distrito de Namaacha</h1>
                    <p class="lead">Terra das águas quentes e belezas naturais</p>
                    <a href="#about" class="btn btn-primary btn-lg mt-3">Conhecer Mais</a>
                </div>
            </div>

            <div class="carousel-item">
                <img src="images/slide/Namaacha2.jpg" class="d-block w-100" alt="Governo ao Serviço">
                <div class="carousel-caption">
                    <h1 class="display-4 fw-bold">Governo ao Serviço do Cidadão</h1>
                    <p class="lead">Promovendo desenvolvimento e bem-estar</p>
                    <a href="#services" class="btn btn-primary btn-lg mt-3">Nossos Serviços</a>
                </div>
            </div>

            <div class="carousel-item">
                <img src="images/slide/agricultura.jpg" class="d-block w-100" alt="Desenvolvimento">
                <div class="carousel-caption">
                    <h1 class="display-4 fw-bold">Desenvolvimento Sustentável</h1>
                    <p class="lead">Investindo na agricultura e turismo</p>
                    <a href="#projects" class="btn btn-primary btn-lg mt-3">Ver Projectos</a>
                </div>
            </div>
        </div>

        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>
    </div>
</section>

<!-- Services Section -->
<section id="services" class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title mb-3">Serviços ao Cidadão</h2>
            <p class="text-muted">Acesso rápido aos principais serviços prestados pelo Governo do Distrito</p>
        </div>

        <div class="row g-4">
            <div class="col-md-3 col-sm-6">
                <div class="service-card text-center p-4 h-100">
                    <div class="service-icon mb-3">
                        <i class="bi bi-person-badge fs-1 text-primary"></i>
                    </div>
                    <h5>Registo e Identificação</h5>
                    <p class="text-muted small">Documentação pessoal e registo civil</p>
                    <a href="https://utente.srn.gov.mz/utente/homecl" class="btn btn-outline-primary btn-sm">Aceder</a>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="service-card text-center p-4 h-100">
                    <div class="service-icon mb-3">
                        <i class="bi bi-building fs-1 text-primary"></i>
                    </div>
                    <h5>Licenciamento e Permissões</h5>
                    <p class="text-muted small">Licenças comerciais e construção</p>
                    <a href="https://www.bau.gov.mz/licenciamento-eregisto-de-actividades-economicas-2/#" class="btn btn-outline-primary btn-sm">Aceder</a>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="service-card text-center p-4 h-100">
                    <div class="service-icon mb-3">
                        <i class="bi bi-heart-pulse fs-1 text-primary"></i>
                    </div>
                    <h5>Serviços de Saúde</h5>
                    <p class="text-muted small">Informações e serviços de saúde pública</p>
                    <a href="#" class="btn btn-outline-primary btn-sm">Aceder</a>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="service-card text-center p-4 h-100">
                    <div class="service-icon mb-3">
                        <i class="bi bi-mortarboard fs-1 text-primary"></i>
                    </div>
                    <h5>Educação e Formação</h5>
                    <p class="text-muted small">Informações sobre educação no distrito</p>
                    <a href="#" class="btn btn-outline-primary btn-sm">Aceder</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section id="about" class="py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <img src="images/avatar/mapa de Namaacha.png" class="img-fluid rounded shadow" alt="Mapa de Namaacha">
            </div>
            <div class="col-lg-6">
                <h2 class="mb-4">Sobre Namaacha</h2>
                <p class="lead mb-4">O Distrito de Namaacha está localizado na província de Maputo, conhecido pelas suas termas de águas quentes e belezas naturais.</p>
                <p>Faz fronteira com a Suazilândia e a África do Sul, sendo uma região estratégica para o desenvolvimento económico regional.</p>

                <div class="row mt-4">
                    <div class="col-md-6 mb-4">
                        <div class="stats-box p-3 text-center border rounded">
                            <h3 class="display-6 text-primary mb-0">2</h3>
                            <p class="mb-0">Postos Administrativos</p>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="stats-box p-3 text-center border rounded">
                            <h3 class="display-6 text-primary mb-0">65,000+</h3>
                            <p class="mb-0">Habitantes</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Administrator Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-4 mb-4 mb-lg-0">
                <div class="position-relative">
                    <img src="images/avatar/Administrador.jpg" class="img-fluid rounded shadow" alt="Administrador">
                    <div class="position-absolute bottom-0 start-0 bg-primary text-white px-3 py-1 rounded-end">
                        <i class="bi bi-award me-2"></i>Administrador
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <h2 class="mb-1">Carlos Matsinhe</h2>
                <p class="text-muted mb-4">Administrador do Distrito de Namaacha</p>
                <p class="mb-4">O Administrador do Distrito de Namaacha tem como missão garantir a implementação das políticas do Governo a nível distrital, coordenando as actividades dos diversos sectores para promover o desenvolvimento integrado do distrito.</p>

                <div class="social-links">
                    <a href="#" class="btn btn-outline-primary me-2">
                        <i class="bi bi-twitter"></i>
                    </a>
                    <a href="#" class="btn btn-outline-primary me-2">
                        <i class="bi bi-facebook"></i>
                    </a>
                    <a href="#" class="btn btn-outline-primary">
                        <i class="bi bi-instagram"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Projects Section -->
<section id="projects" class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title mb-3">Projectos em Destaque</h2>
            <p class="text-muted">Conheça os principais projectos em desenvolvimento no nosso distrito</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <img src="images/causes/african-woman-pouring-water-recipient-outdoors.jpg" class="card-img-top" alt="Água">
                    <div class="card-body">
                        <span class="badge bg-primary mb-2">Em Execução</span>
                        <h5 class="card-title">Abastecimento de Água</h5>
                        <p class="card-text">Expansão da rede de abastecimento de água potável às comunidades rurais.</p>

                        <div class="progress mb-3">
                            <div class="progress-bar" style="width: 75%">75%</div>
                        </div>

                        <div class="d-flex justify-content-between small text-muted">
                            <span>Executado: 75%</span>
                            <span>Meta: 12 comunidades</span>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent border-top-0">
                        <a href="#" class="btn btn-primary w-100">Saber mais</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <img src="images/causes/reabilitacao.jpeg" class="card-img-top" alt="Estradas">
                    <div class="card-body">
                        <span class="badge bg-primary mb-2">Em Execução</span>
                        <h5 class="card-title">Reabilitação de Estradas</h5>
                        <p class="card-text">Melhoria da rede viária para facilitar o acesso a serviços e mercados.</p>

                        <div class="progress mb-3">
                            <div class="progress-bar" style="width: 50%">50%</div>
                        </div>

                        <div class="d-flex justify-content-between small text-muted">
                            <span>Executado: 50%</span>
                            <span>Meta: 45 km</span>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent border-top-0">
                        <a href="#" class="btn btn-primary w-100">Saber mais</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <img src="images/causes/EDM.jpg" class="card-img-top" alt="Energia">
                    <div class="card-body">
                        <span class="badge bg-primary mb-2">Em Execução</span>
                        <h5 class="card-title">Electrificação Rural</h5>
                        <p class="card-text">Expansão da rede eléctrica para comunidades ainda não servidas.</p>

                        <div class="progress mb-3">
                            <div class="progress-bar" style="width: 30%">30%</div>
                        </div>

                        <div class="d-flex justify-content-between small text-muted">
                            <span>Executado: 30%</span>
                            <span>Meta: 8 localidades</span>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent border-top-0">
                        <a href="#" class="btn btn-primary w-100">Saber mais</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Contact Section -->
<section id="contact" class="py-5 bg-primary text-white">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <h2 class="mb-4">Participação Cidadã</h2>
                <p>A sua opinião é importante para o desenvolvimento do nosso distrito. Partilhe as suas sugestões e preocupações.</p>

                <?php
                // Mostrar mensagens de sucesso/erro
                if (isset($_GET['sucesso_sugestao'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>
                        <strong>Sugestão enviada com sucesso!</strong> Obrigado pela sua contribuição.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php
                endif;

                if (isset($_SESSION['form_errors']) && !empty($_SESSION['form_errors'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <strong>Erro ao enviar sugestão:</strong>
                        <ul class="mb-0">
                            <?php foreach ($_SESSION['form_errors'] as $erro): ?>
                                <li><?php echo htmlspecialchars($erro); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php
                    unset($_SESSION['form_errors']);
                endif;
                ?>
            </div>
            <div class="col-lg-6">
                <form class="bg-white p-4 rounded contact-form" method="POST" action="enviar_sugestao.php">
                    <h4 class="text-dark mb-4">Envie a sua sugestão</h4>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <input type="text" class="form-control" name="nome"
                                placeholder="Seu nome" required
                                value="<?php echo isset($_SESSION['form_data']['nome']) ? htmlspecialchars($_SESSION['form_data']['nome']) : ''; ?>">
                        </div>
                        <div class="col-md-6">
                            <input type="email" class="form-control" name="email"
                                placeholder="Seu email" required
                                value="<?php echo isset($_SESSION['form_data']['email']) ? htmlspecialchars($_SESSION['form_data']['email']) : ''; ?>">
                        </div>
                        <div class="col-12">
                            <input type="text" class="form-control" name="assunto"
                                placeholder="Assunto" required
                                value="<?php echo isset($_SESSION['form_data']['assunto']) ? htmlspecialchars($_SESSION['form_data']['assunto']) : ''; ?>">
                        </div>
                        <div class="col-12">
                            <textarea class="form-control" name="mensagem" rows="4"
                                placeholder="Sua mensagem" required><?php echo isset($_SESSION['form_data']['mensagem']) ? htmlspecialchars($_SESSION['form_data']['mensagem']) : ''; ?></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-send me-2"></i>Enviar Sugestão
                            </button>
                        </div>
                    </div>
                    <p class="text-muted small mt-3 mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        Sua sugestão será analisada pela administração e poderá ser respondida.
                    </p>
                </form>
                <?php unset($_SESSION['form_data']); ?>
            </div>
        </div>
    </div>
</section>

<!-- News Section (DINÂMICA) -->
<section id="news" class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title mb-3">Notícias e Comunicados</h2>
            <p class="text-muted">Fique actualizado com as últimas novidades do nosso distrito</p>
        </div>

        <div class="row">
            <div class="col-lg-8 mb-4 mb-lg-0">
                <?php if (count($noticiasRecentes) > 0): ?>
                    <div class="row news-grid">
                        <?php foreach ($noticiasRecentes as $noticiaItem): ?>
                            <div class="col-lg-6 col-md-6 mb-4">
                                <div class="news-card">
                                    <div class="news-image-container">
                                        <img src="<?php echo getImagemUrl($noticiaItem); ?>"
                                            class="news-image"
                                            style="width: 100%; height: 200px; object-fit: cover;"
                                            alt="<?php echo htmlspecialchars($noticiaItem['titulo']); ?>">
                                        <img src="<?php echo getImagemUrl($noticiaItem); ?>"
                                            class="news-image"
                                            alt="<?php echo htmlspecialchars($noticiaItem['titulo']); ?>">
                                        <div class="news-category-badge">
                                            <?php echo htmlspecialchars($noticiaItem['categoria']); ?>
                                        </div>
                                    </div>
                                    <div class="news-content">
                                        <h5 class="news-title">
                                            <?php
                                            $titulo = htmlspecialchars($noticiaItem['titulo']);
                                            echo strlen($titulo) > 60 ? substr($titulo, 0, 60) . '...' : $titulo;
                                            ?>
                                        </h5>
                                        <div class="news-meta">
                                            <i class="bi bi-calendar3 me-1"></i>
                                            <?php echo date('d/m/Y', strtotime($noticiaItem['data_publicacao'])); ?>
                                        </div>
                                        <p class="news-excerpt">
                                            <?php
                                            $resumo = strip_tags($noticiaItem['resumo']);
                                            echo strlen($resumo) > 120 ? substr($resumo, 0, 120) . '...' : $resumo;
                                            ?>
                                        </p>
                                        <div class="news-read-more">
                                            <a href="noticia.php?id=<?php echo $noticiaItem['id']; ?>"
                                                class="btn btn-sm btn-outline-primary">
                                                Ler mais <i class="bi bi-arrow-right ms-1"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Link para ver todas as notícias -->
                    <div class="text-center mt-4">
                        <a href="noticia.php" class="btn btn-primary">
                            <i class="bi bi-newspaper me-2"></i> Ver Todas as Notícias
                        </a>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info text-center">
                        <i class="bi bi-info-circle me-2"></i>
                        Nenhuma notícia publicada ainda.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="sidebar-sticky">
                    <!-- Categorias -->
                    <div class="sidebar-section">
                        <h5 class="sidebar-title">Categorias</h5>
                        <div class="category-list">
                            <?php foreach ($categorias as $categoria): ?>
                                <a href="categoria.php?cat=<?php echo urlencode($categoria['categoria']); ?>"
                                    class="category-item">
                                    <span><?php echo htmlspecialchars($categoria['categoria']); ?></span>
                                    <span class="badge bg-primary rounded-pill"><?php echo $categoria['total']; ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Documentos Recentes -->
                    <div class="sidebar-section">
                        <h5 class="sidebar-title">Documentos Recentes</h5>
                        <div class="document-list">
                            <?php foreach ($documentosRecentes as $doc): ?>
                                <a href="download.php?id=<?php echo $doc['id']; ?>"
                                    class="document-item">
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-file-earmark-text me-2 text-primary"></i>
                                        <small><?php
                                                $titulo = htmlspecialchars($doc['titulo']);
                                                echo strlen($titulo) > 35 ? substr($titulo, 0, 35) . '...' : $titulo;
                                                ?></small>
                                    </div>
                                    <small class="text-muted">
                                        <?php echo date('d/m', strtotime($doc['data_upload'])); ?>
                                    </small>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <a href="documentos.php" class="btn btn-outline-primary btn-sm mt-3 w-100">
                            <i class="bi bi-folder me-1"></i> Ver todos os documentos
                        </a>
                    </div>

                    <!-- Newsletter -->
                    <div class="sidebar-section newsletter-box">
                        <h5 class="text-white">Receba Notícias</h5>
                        <p class="text-white-80 small">Inscreva-se para receber as últimas notícias por email.</p>
                        <div class="input-group">
                            <input type="email" class="form-control form-control-sm" placeholder="Seu email">
                            <button class="btn btn-light btn-sm" type="button">
                                <i class="bi bi-envelope"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    <?php
    require_once 'footer.php'; ?>
</footer>


<!-- Back to top button -->
<button id="backToTop" class="btn btn-primary rounded-circle position-fixed bottom-0 end-0 m-3 d-none">
    <i class="bi bi-arrow-up"></i>
</button>

<!-- JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/main.js"></script>
</body>

</html>