<?php
require_once 'config/database.php';
require_once "header.php";

$database = new Database();
$db = $database->getConnection();
$query = "SELECT * FROM cargos ORDER BY nivel, ordem";
$stmt = $db->prepare($query);
$stmt->execute();
$cargos = $stmt->fetchAll(PDO::FETCH_ASSOC);
$organograma = [];
foreach ($cargos as $cargo) {
    $organograma[$cargo['nivel']][] = $cargo;
}
?>

<style>
    .organograma {
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
    }

    .nivel {
        display: flex;
        justify-content: center;
        gap: 40px;
        position: relative;
        flex-wrap: wrap;
        margin-bottom: 60px;
    }

    .cargo {
        background: white;
        padding: 20px;
        width: 180px;
        text-align: center;
        border-radius: 10px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        position: relative;
        animation: fadeInUp .6s ease;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .foto-cargo {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        object-fit: cover;
        margin-bottom: 10px;
        border: 2px solid #ccc;
    }

    .linha-vertical {
        width: 2px;
        background: #555;
        position: absolute;
        top: 0;
        bottom: 0;
        left: 50%;
    }

    .linha-horizontal {
        height: 2px;
        background: #555;
        position: absolute;
        top: 50%;
        left: 0;
        right: 0;
    }

    .cargo {
        background: white;
        padding: 20px;
        width: 180px;
        text-align: center;
        border-radius: 10px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        position: relative;
        animation: fadeInUp .6s ease;
        transition: all 0.3s ease;
    }

    .cargo:hover {
        transform: translateY(-10px);
        box-shadow: 0 12px 25px rgba(0, 0, 0, 0.25);
    }

    .cargo:hover .foto-cargo {
        transform: scale(1.1);
        transition: transform 0.3s ease;
    }
</style>

<section class="container py-5">
    <h2 class="text-center mb-5">Organograma do Governo do Distrito de Namaacha</h2>
    <div class="organograma">
        <div class="nivel" id="nivel-1">
            <?php foreach ($organograma[1] ?? [] as $cargo): ?>
                <div class="cargo">
                    <img src="uploads/cargos/<?php echo $cargo['foto']; ?>" class="foto-cargo" onerror="this.src='images/avatar/avatar.png'">
                    <h5><?php echo $cargo['nome']; ?></h5>
                    <p><?php echo $cargo['pessoa']; ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <div style="width:2px; height:50px; background:#555; margin:0 auto;"></div>
        <div class="nivel" id="nivel-2">
            <?php foreach ($organograma[2] ?? [] as $cargo): ?>
                <div class="cargo">
                    <img src="uploads/cargos/<?php echo $cargo['foto']; ?>" class="foto-cargo" onerror="this.src='images/avatar/avatar.png'">
                    <h5><?php echo $cargo['nome']; ?></h5>
                    <p><?php echo $cargo['pessoa']; ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <div style="display:flex; justify-content:center; margin-bottom:20px;">
            <div style="width:2px; background:#555;"></div>
        </div>
        <div class="nivel" id="nivel-3">
            <?php
            $nivel3 = $organograma[3] ?? [];
            foreach ($nivel3 as $cargo):
            ?>
                <div class="cargo">
                    <img src="uploads/cargos/<?php echo $cargo['foto']; ?>" class="foto-cargo" onerror="this.src='images/avatar/avatar.png'">
                    <h5><?php echo $cargo['nome']; ?></h5>
                    <p><?php echo $cargo['pessoa']; ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <div style="width:2px; height:50px; background:#555; margin:0 auto;"></div>
        <div class="nivel" id="nivel-4">
            <?php foreach ($organograma[4] ?? [] as $cargo): ?>
                <div class="cargo">
                    <img src="uploads/cargos/<?php echo $cargo['foto']; ?>" class="foto-cargo" onerror="this.src='images/avatar/avatar.png'">
                    <h5><?php echo $cargo['nome']; ?></h5>
                    <p><?php echo $cargo['pessoa']; ?></p>
                </div>
            <?php endforeach; ?>
        </div>

    </div>
</section>
</div> 

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm p-4 text-center">
                <i class="bi bi-diagram-3 fs-1 text-primary mb-3"></i>
                <h4 class="mb-3">Estrutura do Governo do Distrito de Namaacha</h4>
                <p class="text-muted">
                    O governo do distrito é liderado pelo <strong>Administrador</strong>, seguido pelo <strong>Secretário Permanente</strong>, que coordena as áreas administrativas.
                    Os <strong>Diretores e Comandante</strong> gerenciam setores específicos (Educação, Saúde, Agricultura, Polícia, etc.), enquanto os <strong>Chefes de Posto</strong> representam o governo nas localidades, assegurando a execução das políticas públicas e o atendimento às comunidades.
                </p>
                <hr class="my-3">
                <p class="small text-muted mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Este organograma reflete a hierarquia atual do governo distrital. Para mais informações, contacte-nos através dos canais oficiais.
                </p>
            </div>
        </div>
    </div>
</div>
</html>
<?php require_once "footer.php"; ?>