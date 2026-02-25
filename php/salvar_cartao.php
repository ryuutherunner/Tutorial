<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'conexao.php';
file_put_contents('debug_log.txt', print_r($_SESSION, true) . "\n\n" . file_get_contents('php://input'));


// Verifica se o cliente está autenticado
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'cliente') {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado']);
    exit;
}

$cliente_id = $_SESSION['user_id'];

// Lê os dados JSON do corpo da requisição
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
    exit;
}

// Sanitiza e valida dados recebidos
$cardNumber = preg_replace('/\D/', '', $data['cardNumber'] ?? '');
$month = $data['month'] ?? '';
$year = $data['year'] ?? '';
$name = trim($data['name'] ?? '');

if (strlen($cardNumber) !== 16 || !is_numeric($cardNumber)) {
    echo json_encode(['success' => false, 'message' => 'Número do cartão inválido']);
    exit;
}

if (!is_numeric($month) || $month < 1 || $month > 12) {
    echo json_encode(['success' => false, 'message' => 'Mês inválido']);
    exit;
}

if (!is_numeric($year) || strlen($year) !== 4) {
    echo json_encode(['success' => false, 'message' => 'Ano inválido']);
    exit;
}

// Cria token simulado e extrai últimos 4 dígitos
$token = bin2hex(random_bytes(16));
$last4 = substr($cardNumber, -4);
$validade = sprintf('%04d-%02d-01', $year, $month);

// Conexão com banco
try {
   

    // Insere cartão no banco
    $stmt = $conn->prepare("INSERT INTO cartoes_pagamento_simulado 
    (cliente_codigo, token, ultimos_digitos, nome_impresso, data_validade, criado_em)
    VALUES (:cliente_codigo, :token, :ultimos_digitos, :nome_impresso, :data_validade, NOW())");

$stmt->execute([
    ':cliente_codigo' => $cliente_id,
    ':token' => $token,
    ':ultimos_digitos' => $last4,
    ':nome_impresso' => $name,
    ':data_validade' => $validade
]);

    echo json_encode(['success' => true, 'token' => $token]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erro no banco de dados: ' . $e->getMessage()]);
}
