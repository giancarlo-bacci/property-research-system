<?php
/**
 * API para Adicionar Notas - Property Research System
 * POST /api/add_note.php - Adiciona uma nova nota a uma propriedade
 */

// Headers para API JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Tratar preflight OPTIONS para CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Incluir conexão com banco
try {
    require_once 'db.php';
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Erro de conexão com banco de dados',
        'code' => 'DATABASE_CONNECTION_ERROR'
    ]);
    exit;
}

// Verificar se é requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'error' => true,
        'message' => 'Método não permitido. Use POST.',
        'code' => 'METHOD_NOT_ALLOWED',
        'allowed_methods' => ['POST']
    ]);
    exit;
}

// Obter dados da requisição
$input = null;
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

if (strpos($contentType, 'application/json') !== false) {
    // Dados enviados como JSON
    $rawInput = file_get_contents('php://input');
    $input = json_decode($rawInput, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode([
            'error' => true,
            'message' => 'JSON inválido',
            'code' => 'INVALID_JSON',
            'json_error' => json_last_error_msg()
        ]);
        exit;
    }
} else {
    // Dados enviados como form-data
    $input = $_POST;
}

// Validar parâmetros obrigatórios
$propertyId = $input['property_id'] ?? null;
$note = $input['note'] ?? null;

if (!$propertyId) {
    http_response_code(400);
    echo json_encode([
        'error' => true,
        'message' => 'Parâmetro "property_id" é obrigatório',
        'code' => 'MISSING_PROPERTY_ID'
    ]);
    exit;
}

if (!$note) {
    http_response_code(400);
    echo json_encode([
        'error' => true,
        'message' => 'Parâmetro "note" é obrigatório e não pode estar vazio',
        'code' => 'MISSING_NOTE'
    ]);
    exit;
}

// Validar property_id
if (!ctype_digit((string)$propertyId)) {
    http_response_code(400);
    echo json_encode([
        'error' => true,
        'message' => 'property_id deve ser um número válido',
        'code' => 'INVALID_PROPERTY_ID',
        'provided' => $propertyId
    ]);
    exit;
}

$propertyId = (int)$propertyId;

// Validar nota
$note = trim($note);
if (empty($note)) {
    http_response_code(400);
    echo json_encode([
        'error' => true,
        'message' => 'A nota não pode estar vazia',
        'code' => 'EMPTY_NOTE'
    ]);
    exit;
}

if (strlen($note) > 1000) {
    http_response_code(400);
    echo json_encode([
        'error' => true,
        'message' => 'A nota deve ter no máximo 1000 caracteres',
        'code' => 'NOTE_TOO_LONG',
        'max_length' => 1000,
        'provided_length' => strlen($note)
    ]);
    exit;
}

try {
    // Verificar se a propriedade existe
    $property = getPropertyById($pdo, $propertyId);
    
    if (!$property) {
        http_response_code(404);
        echo json_encode([
            'error' => true,
            'message' => 'Propriedade não encontrada',
            'code' => 'PROPERTY_NOT_FOUND',
            'property_id' => $propertyId
        ]);
        exit;
    }
    
    // Adicionar a nota
    $noteId = addPropertyNote($pdo, $propertyId, $note);
    
    // Buscar a nota inserida para retornar dados completos
    $stmt = executeQuery($pdo, "SELECT * FROM notes WHERE id = ?", [$noteId]);
    $insertedNote = $stmt->fetch();
    
    // Preparar resposta de sucesso
    $response = [
        'success' => true,
        'message' => 'Nota adicionada com sucesso',
        'note' => [
            'id' => (int)$insertedNote['id'],
            'property_id' => (int)$insertedNote['property_id'],
            'note' => $insertedNote['note'],
            'created_at' => $insertedNote['created_at'],
            'created_at_formatted' => date('d/m/Y H:i:s', strtotime($insertedNote['created_at']))
        ],
        'property' => [
            'id' => (int)$property['id'],
            'name' => $property['name'],
            'address' => $property['address']
        ],
        'links' => [
            'property_api' => '/api/property.php?id=' . $propertyId,
            'property_map' => '/public/map.html?id=' . $propertyId
        ],
        'generated_at' => date('c'), // ISO 8601 format
        'api_version' => '1.0'
    ];
    
    // Retornar resposta de sucesso
    http_response_code(201); // Created
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    // Log do erro
    error_log("Erro na API add_note.php: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Erro interno do servidor',
        'code' => 'INTERNAL_ERROR',
        'debug' => $e->getMessage()
    ]);
}

// Função para debugar a API
if (isset($_GET['debug']) && $_GET['debug'] === 'info') {
    http_response_code(200);
    echo json_encode([
        'api' => 'add_note.php',
        'version' => '1.0',
        'description' => 'API para adicionar notas a propriedades',
        'usage' => [
            'endpoint' => '/api/add_note.php',
            'method' => 'POST',
            'required_params' => ['property_id', 'note'],
            'content_types' => ['application/json', 'application/x-www-form-urlencoded']
        ],
        'request_examples' => [
            'json' => [
                'Content-Type' => 'application/json',
                'body' => '{"property_id": 1, "note": "Esta é uma nota de teste"}'
            ],
            'form_data' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
                'body' => 'property_id=1&note=Esta é uma nota de teste'
            ]
        ],
        'response_format' => [
            'success' => true,
            'message' => 'string',
            'note' => [
                'id' => 'int',
                'property_id' => 'int',
                'note' => 'string',
                'created_at' => 'datetime',
                'created_at_formatted' => 'string'
            ],
            'property' => [
                'id' => 'int',
                'name' => 'string',
                'address' => 'string'
            ],
            'links' => [
                'property_api' => 'string',
                'property_map' => 'string'
            ]
        ],
        'validation' => [
            'property_id' => 'Deve ser um número inteiro válido',
            'note' => 'Deve ser uma string não vazia com máximo 1000 caracteres'
        ],
        'errors' => [
            '400' => 'Parâmetros inválidos ou ausentes',
            '404' => 'Propriedade não encontrada',
            '405' => 'Método não permitido (usar POST)',
            '500' => 'Erro interno do servidor'
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}
?>