
<?php
class Documento
{
    private $conn;
    private $table = 'documentos';

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function ler()
    {
        $query = "SELECT * FROM " . $this->table . " ORDER BY data_upload DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function filtrar($categorias = [], $tipos = [], $busca = '')
    {
        $sql = "SELECT * FROM " . $this->table . " WHERE 1=1";
        $params = [];

        if (!empty($categorias)) {
            $placeholders = implode(',', array_fill(0, count($categorias), '?'));
            $sql .= " AND categoria IN ($placeholders)";
            $params = array_merge($params, $categorias);
        }

        if (!empty($tipos)) {
            $placeholders = implode(',', array_fill(0, count($tipos), '?'));
            $sql .= " AND tipo IN ($placeholders)";
            $params = array_merge($params, $tipos);
        }

        if (!empty($busca)) {
            $sql .= " AND (titulo LIKE ? OR descricao LIKE ?)";
            $buscaParam = "%$busca%";
            $params[] = $buscaParam;
            $params[] = $buscaParam;
        }

        $sql .= " ORDER BY data_upload DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>