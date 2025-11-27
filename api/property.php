<?php
/**
 * API de Propriedades - Property Research System
 * GET /api/property.php?id={id} - Retorna dados da propriedade e suas notas
 */

// Headers para API JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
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

// Verificar se é requisição GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'error' => true,
        'message' => 'Método não permitido. Use GET.',
        'code' => 'METHOD_NOT_ALLOWED'
    ]);
    exit;
}

// Validar parâmetro ID
$propertyId = $_GET['id'] ?? null;

if (!$propertyId) {
    http_response_code(400);
    echo json_encode([
        'error' => true,
        'message' => 'Parâmetro "id" é obrigatório',
        'code' => 'MISSING_PARAMETER',
        'example' => '/api/property.php?id=1'
    ]);
    exit;
}

// Validar se ID é um número
if (!ctype_digit($propertyId)) {
    http_response_code(400);
    echo json_encode([
        'error' => true,
        'message' => 'ID deve ser um número válido',
        'code' => 'INVALID_PARAMETER',
        'provided' => $propertyId
    ]);
    exit;
}

$propertyId = (int)$propertyId;

try {
    // Buscar propriedade
    $property = getPropertyById($pdo, $propertyId);
    
    if (!$property) {
        http_response_code(404);
        echo json_encode([
            'error' => true,
            'message' => 'Propriedade não encontrada',
            'code' => 'PROPERTY_NOT_FOUND',
            'id' => $propertyId
        ]);
        exit;
    }
    
    // Buscar notas da propriedade
    $notes = getPropertyNotes($pdo, $propertyId);
    
    // Processar dados extras (JSON)
    $extraData = null;
    if (!empty($property['extra_field'])) {
        $extraData = json_decode($property['extra_field'], true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $extraData = ['raw' => $property['extra_field']];
        }
    }
    
    // Formatar datas
    $property['created_at_formatted'] = date('d/m/Y H:i:s', strtotime($property['created_at']));
    
    // Formatar notas com datas
    $formattedNotes = array_map(function($note) {
        return [
            'id' => (int)$note['id'],
            'note' => $note['note'],
            'created_at' => $note['created_at'],
            'created_at_formatted' => date('d/m/Y H:i:s', strtotime($note['created_at']))
        ];
    }, $notes);
    
    // Preparar resposta
    $response = [
        'success' => true,
        'property' => [
            'id' => (int)$property['id'],
            'name' => $property['name'],
            'address' => $property['address'],
            'latitude' => (float)$property['latitude'],
            'longitude' => (float)$property['longitude'],
            'extra_data' => $extraData,
            'created_at' => $property['created_at'],
            'created_at_formatted' => $property['created_at_formatted'],
            'updated_at' => $property['updated_at'] ?? null
        ],
        'notes' => $formattedNotes,
        'stats' => [
            'notes_count' => count($notes),
            'coordinates' => [
                'latitude' => (float)$property['latitude'],
                'longitude' => (float)$property['longitude']
            ]
        ],
        'generated_at' => date('c'), // ISO 8601 format
        'api_version' => '1.0'
    ];
    
    // Adicionar informações de geolocalização se disponíveis
    if ($extraData) {
        $geoInfo = [];
        if (isset($extraData['display_name'])) {
            $geoInfo['display_name'] = $extraData['display_name'];
        }
        if (isset($extraData['confidence'])) {
            $geoInfo['confidence'] = $extraData['confidence'];
        }
        if (isset($extraData['category'], $extraData['type'])) {
            $geoInfo['place_type'] = $extraData['category'] . '/' . $extraData['type'];
        }
        
        if (!empty($geoInfo)) {
            $response['property']['geo_info'] = $geoInfo;
        }
    }
    
    // Retornar resposta JSON
    http_response_code(200);
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    // Log do erro
    error_log("Erro na API property.php: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Erro interno do servidor',
        'code' => 'INTERNAL_ERROR',
        'debug' => $e->getMessage() // Em produção, remover essa linha
    ]);
}

// Função para debug/teste da API
if (isset($_GET['debug']) && $_GET['debug'] === 'info') {
    http_response_code(200);
    echo json_encode([
        'api' => 'property.php',
        'version' => '1.0',
        'description' => 'API para buscar dados de propriedades e suas notas',
        'usage' => [
            'endpoint' => '/api/property.php',
            'method' => 'GET',
            'required_params' => ['id'],
            'example' => '/api/property.php?id=1'
        ],
        'response_format' => [
            'success' => true,
            'property' => [
                'id' => 'int',
                'name' => 'string',
                'address' => 'string',
                'latitude' => 'float',
                'longitude' => 'float',
                'extra_data' => 'object|null',
                'created_at' => 'datetime',
                'created_at_formatted' => 'string'
            ],
            'notes' => [
                [
                    'id' => 'int',
                    'note' => 'string',
                    'created_at' => 'datetime',
                    'created_at_formatted' => 'string'
                ]
            ],
            'stats' => [
                'notes_count' => 'int',
                'coordinates' => ['latitude' => 'float', 'longitude' => 'float']
            ]
        ],
        'errors' => [
            '400' => 'Parâmetros inválidos',
            '404' => 'Propriedade não encontrada',
            '500' => 'Erro interno do servidor'
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}
?>