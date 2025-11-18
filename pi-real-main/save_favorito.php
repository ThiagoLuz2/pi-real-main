<?php
session_start();
require 'banco/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Usuário não autenticado']);
    exit;
}

$usuario_id = (int) $_SESSION['usuario_id'];
$nome_hotel = trim($_POST['nome_hotel'] ?? '');
$foto = trim($_POST['foto'] ?? '');

if ($nome_hotel === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Nome do hotel é obrigatório']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO favorito (usuario_id, nome_hotel, foto, criado_at) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$usuario_id, $nome_hotel, $foto]);
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao salvar favorito']);
}
?>