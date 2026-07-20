
<?php
class Noticia
{
    private $conn;
    private $table = "noticias";

    public $id;
    public $titulo;
    public $conteudo;
    public $resumo;
    public $categoria;
    public $imagem_url;
    public $autor;
    public $data_publicacao;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Ler todas as notícias
    public function ler()
    {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE status = 'publicado' 
                  ORDER BY data_publicacao DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    // Ler notícia por ID
    public function lerPorId($id)
    {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE id = ? AND status = 'publicado'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();

        return $stmt;
    }

    // Ler notícias recentes (limite)
    public function lerRecentes($limite = 5)
    {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE status = 'publicado' 
                  ORDER BY data_publicacao DESC 
                  LIMIT ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $limite, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }
}
?>