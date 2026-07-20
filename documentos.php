<?php
require_once "header.php";
require_once 'config/database.php';
require_once 'models/Documento.php';

$database = new Database();
$db = $database->getConnection();
$documento = new Documento($db);
$categoria = isset($_GET['categoria']) ? $_GET['categoria'] : '';
$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$busca = isset($_GET['busca']) ? $_GET['busca'] : '';
$documentos = $documento->filtrar($categoria, $tipo, $busca);
$stmtCat = $db->query("SELECT DISTINCT categoria FROM documentos ORDER BY categoria");
$categorias = $stmtCat->fetchAll(PDO::FETCH_COLUMN);
?>

<!doctype html>
<html lang="pt">
<!-- Página de Documentos -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h1 class="section-title mb-3">Documentos Oficiais</h1>
            <p class="text-muted">Acesse e faça download dos documentos úteis do Governo do Distrito</p>
        </div>

        <div class="row">
            <div class="col-lg-3 mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title mb-3">Filtrar Documentos</h5>

                        <form id="filtroForm" method="GET" action="documentos.php">
                            <div class="mb-4">
                                <input type="text" class="form-control" name="busca" placeholder="Buscar documento..." value="<?php echo htmlspecialchars($busca); ?>">
                            </div>
                            <div class="mb-4">
                                <h6 class="mb-3">Categorias</h6>
                                <?php foreach ($categorias as $cat): ?>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" name="categoria[]" value="<?php echo htmlspecialchars($cat); ?>" id="cat_<?php echo md5($cat); ?>" <?php echo in_array($cat, (array)$categoria) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="cat_<?php echo md5($cat); ?>">
                                            <?php echo htmlspecialchars($cat); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="mb-3">
                                <h6 class="mb-3">Tipo de Arquivo</h6>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="tipo[]" value="PDF" id="type_pdf" <?php echo in_array('PDF', (array)$tipo) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="type_pdf">
                                        <i class="bi bi-file-pdf text-danger"></i> PDF
                                    </label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="tipo[]" value="Word" id="type_word" <?php echo in_array('Word', (array)$tipo) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="type_word">
                                        <i class="bi bi-file-word text-primary"></i> Word
                                    </label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="tipo[]" value="Excel" id="type_excel" <?php echo in_array('Excel', (array)$tipo) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="type_excel">
                                        <i class="bi bi-file-excel text-success"></i> Excel
                                    </label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="tipo[]" value="Outro" id="type_outro" <?php echo in_array('Outro', (array)$tipo) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="type_outro">
                                        <i class="bi bi-file-earmark"></i> Outro
                                    </label>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">Aplicar Filtros</button>
                            <a href="documentos.php" class="btn btn-outline-secondary w-100 mt-2">Limpar Filtros</a>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Lista de Documentos -->
            <div class="col-lg-9">
                <?php if (count($documentos) > 0): ?>
                    <div class="row" id="documentos-container">
                        <?php foreach ($documentos as $doc): ?>
                            <div class="col-md-6 col-lg-4 mb-4 documento-item" data-categoria="<?php echo htmlspecialchars($doc['categoria']); ?>" data-tipo="<?php echo htmlspecialchars($doc['tipo']); ?>">
                                <div class="card border-0 shadow-sm h-100">
                                    <div class="card-body">
                                        <div class="d-flex align-items-start mb-3">
                                            <div class="me-3">
                                                <?php
                                                $icon = 'bi-file-earmark';
                                                $cor = '';
                                                switch ($doc['tipo']) {
                                                    case 'PDF':
                                                        $icon = 'bi-file-pdf';
                                                        $cor = 'text-danger';
                                                        break;
                                                    case 'Word':
                                                        $icon = 'bi-file-word';
                                                        $cor = 'text-primary';
                                                        break;
                                                    case 'Excel':
                                                        $icon = 'bi-file-excel';
                                                        $cor = 'text-success';
                                                        break;
                                                }
                                                ?>
                                                <i class="bi <?php echo $icon . ' ' . $cor; ?> fs-1"></i>
                                            </div>
                                            <div>
                                                <h6 class="card-title mb-1"><?php echo htmlspecialchars($doc['titulo']); ?></h6>
                                                <small class="text-muted d-block mb-2">
                                                    <?php echo htmlspecialchars(substr($doc['descricao'], 0, 60)); ?>...
                                                </small>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="text-muted">
                                                        <i class="bi bi-calendar3 me-1"></i>
                                                        <?php echo date('d/m/Y', strtotime($doc['data_upload'])); ?>
                                                    </small>
                                                    <small class="text-muted">
                                                        <i class="bi bi-download me-1"></i>
                                                        <?php echo $doc['downloads']; ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent border-top-0 pt-0">
                                        <a href="download.php?id=<?php echo $doc['id']; ?>" class="btn btn-primary w-100">
                                            <i class="bi bi-download me-2"></i>Download
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-folder-x fs-1 text-muted mb-3"></i>
                        <h5>Nenhum documento disponível</h5>
                        <p class="text-muted">Volte em breve para novos documentos.</p>
                        <a href="index.php" class="btn btn-primary mt-3">
                            <i class="bi bi-arrow-left me-2"></i>Voltar à página inicial
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    <?php require_once "footer.php" ?>
</footer>

<button id="backToTop" class="btn btn-primary rounded-circle position-fixed bottom-0 end-0 m-3 d-none">
    <i class="bi bi-arrow-up"></i>
</button>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/main.js"></script>
<script src="js/documentos.js"></script>
</body>

</html>