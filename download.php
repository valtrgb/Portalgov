
<?php
require_once 'config/database.php';
require_once 'models/Documento.php';

$database = new Database();
$db = $database->getConnection();
$documento = new Documento($db);

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $query = "SELECT * FROM documentos WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$id]);
    $documentoInfo = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($documentoInfo) {
        $documento->IncrementarDownloads($id);
        $filepath = 'uploads/documents/' . $documentoInfo['arquivo_url'];

        if (file_exists($filepath)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($documentoInfo['titulo'] . '.' . pathinfo($filepath, PATHINFO_EXTENSION)) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filepath));

            flush();
            readfile($filepath);
            exit;
        } else {
            echo "Arquivo não encontrado.";
        }
    } else {
        echo "Documento não encontrado.";
    }
} else {
    echo "ID do documento não especificado.";
}
?>