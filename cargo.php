<?php
require_once 'config/database.php';
require_once 'header.php';

if (!isset($_GET['id'])) {
    echo "<div class='alert alert-danger'>Cargo não especificado.</div>";
    require_once 'footer.php';
    exit;
}

$id = $_GET['id'];

$database = new Database();
$db = $database->getConnection();

$query = "SELECT * FROM cargos WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(":id", $id);
$stmt->execute();

$cargo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cargo) {
    echo "<div class='alert alert-warning'>Cargo não encontrado.</div>";
    require_once 'footer.php';
    exit;
}
?>

<style>
    .cargo-detalhe-container {
        display: flex;
        justify-content: center;
        padding: 50px 15px;
    }

    .cargo-detalhe {
        max-width: 500px;
        text-align: center;
        background: #fff;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .cargo-detalhe:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 25px rgba(0, 0, 0, 0.25);
    }

    .cargo-detalhe img {
        border-radius: 50%;
        width: 200px;
        height: 200px;
        object-fit: cover;
        margin-bottom: 20px;
        transition: transform 0.3s ease;
    }

    .cargo-detalhe img:hover {
        transform: scale(1.05);
    }

    .cargo-detalhe h2 {
        font-size: 1.8rem;
        margin-bottom: 5px;
        color: #333;
    }

    .cargo-detalhe h4 {
        font-size: 1.2rem;
        color: #007bff;
        margin-bottom: 15px;
    }

    .cargo-detalhe p {
        font-size: 1rem;
        color: #555;
        line-height: 1.6;
    }

    @media (max-width: 576px) {
        .cargo-detalhe img {
            width: 150px;
            height: 150px;
        }
    }
</style>

<section class="cargo-detalhe-container">
    <div class="cargo-detalhe">
        <img src="uploads/cargos/<?php echo htmlspecialchars($cargo['foto']); ?>"
            onerror="this.src='images/avatar/avatar.png'"
            alt="<?php echo htmlspecialchars($cargo['pessoa']); ?>">

        <h2><?php echo htmlspecialchars($cargo['pessoa']); ?></h2>
        <h4><?php echo htmlspecialchars($cargo['nome']); ?></h4>
        <p><?php echo nl2br(htmlspecialchars($cargo['descricao'])); ?></p>
    </div>
</section>

<?php require_once 'footer.php'; ?>