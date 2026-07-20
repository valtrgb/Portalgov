<?php
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $assunto = trim($_POST['assunto'] ?? '');
    $mensagem = trim($_POST['mensagem'] ?? '');
    $erros = [];

    if (empty($nome)) {
        $erros[] = "O nome é obrigatório.";
    }

    if (empty($email)) {
        $erros[] = "O email é obrigatório.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = "Email inválido.";
    }

    if (empty($assunto)) {
        $erros[] = "O assunto é obrigatório.";
    }

    if (empty($mensagem)) {
        $erros[] = "A mensagem é obrigatória.";
    }

    if (empty($erros)) {
        try {
            $database = new Database();
            $db = $database->getConnection();

            $query = "INSERT INTO sugestoes (nome, email, assunto, mensagem) 
                      VALUES (:nome, :email, :assunto, :mensagem)";

            $stmt = $db->prepare($query);
            $stmt->bindParam(':nome', $nome);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':assunto', $assunto);
            $stmt->bindParam(':mensagem', $mensagem);

            if ($stmt->execute()) {
                $to = "rpdlnamaacha@gmail.com";
                $subject = "Nova sugestão no Portal: " . $assunto;
                $headers = "From: " . $email . "\r\n";
                $headers .= "Reply-To: " . $email . "\r\n";
                $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

                $email_body = "Nova sugestão recebida:\n\n";
                $email_body .= "Nome: " . $nome . "\n";
                $email_body .= "Email: " . $email . "\n";
                $email_body .= "Assunto: " . $assunto . "\n";
                $email_body .= "Mensagem:\n" . $mensagem . "\n\n";
                $email_body .= "Data: " . date('d/m/Y H:i:s');

                mail($to, $subject, $email_body, $headers);
                header('Location: index.php?sucesso_sugestao=1');
                exit;
            }
        } catch (PDOException $e) {
            $erros[] = "Erro ao salvar sugestão: " . $e->getMessage();
        }
    }

    session_start();
    $_SESSION['form_errors'] = $erros;
    $_SESSION['form_data'] = [
        'nome' => $nome,
        'email' => $email,
        'assunto' => $assunto,
        'mensagem' => $mensagem
    ];

    header('Location: index.php#contact');
    exit;
} else {
    header('Location: index.php');
    exit;
}
