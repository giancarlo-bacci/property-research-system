<?php
/**
 * Conexão com Banco de Dados - Property Research System
 * Configuração PDO para MySQL usando variáveis de ambiente do Docker
 */

// Configurações de banco usando variáveis de ambiente
$host = getenv('MYSQL_HOST') ?: 'db';
$dbname = getenv('MYSQL_DATABASE') ?: 'property_research';
$username = getenv('MYSQL_USER') ?: 'gis_user';
$password = getenv('MYSQL_PASSWORD') ?: 'gis_password';

// DSN para conexão MySQL
$dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";

// Opções PDO para segurança e performance
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
    PDO::ATTR_PERSISTENT         => true
];

try {
    // Criar conexão PDO
    $pdo = new PDO($dsn, $username, $password, $options);
    
    // Configurar timezone do MySQL para São Paulo
    $pdo->exec("SET time_zone = '-03:00'");
    
} catch (PDOException $e) {
    // Log do erro (em produção, usar log adequado)
    error_log("Erro de conexão com banco: " . $e->getMessage());
    
    // Resposta apropriada baseada no contexto
    if (php_sapi_name() === 'cli') {
        echo "Erro de conexão com banco de dados: " . $e->getMessage() . "\n";
        exit(1);
    } else {
        // Para requisições web, verificar se é API
        if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') === 0) {
            // Resposta JSON para APIs
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode([
                'error' => true,
                'message' => 'Erro interno do servidor - banco de dados indisponível',
                'code' => 'DATABASE_ERROR'
            ]);
        } else {
            // Página HTML para interface web
            echo '<!DOCTYPE html>
            <html lang="pt-BR">
            <head>
                <meta charset="UTF-8">
                <title>Erro de Conexão</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 40px; background: #f8f9fa; }
                    .error-container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                    .error-title { color: #dc3545; font-size: 2em; margin-bottom: 15px; }
                    .error-message { color: #495057; line-height: 1.6; }
                    .retry-btn { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; margin-top: 20px; cursor: pointer; }
                </style>
            </head>
            <body>
                <div class="error-container">
                    <div class="error-title">⚠️ Erro de Conexão</div>
                    <div class="error-message">
                        <p>Não foi possível conectar ao banco de dados.</p>
                        <p>Isso pode acontecer se:</p>
                        <ul>
                            <li>O container MySQL ainda está inicializando (aguarde alguns segundos)</li>
                            <li>Há um problema de configuração de rede</li>
                            <li>As credenciais do banco estão incorretas</li>
                        </ul>
                        <p><strong>Solução:</strong> Aguarde um momento e tente novamente.</p>
                    </div>
                    <button class="retry-btn" onclick="window.location.reload()">🔄 Tentar Novamente</button>
                </div>
            </body>
            </html>';
        }
        exit(1);
    }
}

/**
 * Função helper para executar queries com tratamento de erro
 * 
 * @param PDO $pdo Instância PDO
 * @param string $sql Query SQL
 * @param array $params Parâmetros para prepared statement
 * @return PDOStatement
 * @throws Exception
 */
function executeQuery(PDO $pdo, string $sql, array $params = []): PDOStatement
{
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Erro na query SQL: " . $e->getMessage() . " | SQL: " . $sql);
        throw new Exception("Erro na operação do banco de dados: " . $e->getMessage());
    }
}

/**
 * Função helper para buscar uma propriedade por ID
 * 
 * @param PDO $pdo Instância PDO
 * @param int $propertyId ID da propriedade
 * @return array|null Dados da propriedade ou null se não encontrada
 */
function getPropertyById(PDO $pdo, int $propertyId): ?array
{
    $stmt = executeQuery(
        $pdo,
        "SELECT * FROM properties WHERE id = ?",
        [$propertyId]
    );
    
    $property = $stmt->fetch();
    return $property ?: null;
}

/**
 * Função helper para buscar notas de uma propriedade
 * 
 * @param PDO $pdo Instância PDO
 * @param int $propertyId ID da propriedade
 * @return array Array de notas
 */
function getPropertyNotes(PDO $pdo, int $propertyId): array
{
    $stmt = executeQuery(
        $pdo,
        "SELECT id, note, created_at FROM notes WHERE property_id = ? ORDER BY created_at DESC",
        [$propertyId]
    );
    
    return $stmt->fetchAll();
}

/**
 * Função helper para adicionar uma nota a uma propriedade
 * 
 * @param PDO $pdo Instância PDO
 * @param int $propertyId ID da propriedade
 * @param string $note Texto da nota
 * @return int ID da nota inserida
 */
function addPropertyNote(PDO $pdo, int $propertyId, string $note): int
{
    // Verificar se a propriedade existe
    if (!getPropertyById($pdo, $propertyId)) {
        throw new Exception("Propriedade não encontrada.");
    }
    
    $stmt = executeQuery(
        $pdo,
        "INSERT INTO notes (property_id, note, created_at) VALUES (?, ?, NOW())",
        [$propertyId, $note]
    );
    
    return $pdo->lastInsertId();
}

/**
 * Função helper para listar todas as propriedades
 * 
 * @param PDO $pdo Instância PDO
 * @param int $limit Limite de resultados
 * @param int $offset Offset para paginação
 * @return array Array de propriedades
 */
function getAllProperties(PDO $pdo, int $limit = 50, int $offset = 0): array
{
    $stmt = executeQuery(
        $pdo,
        "SELECT id, name, address, latitude, longitude, created_at 
         FROM properties 
         ORDER BY created_at DESC 
         LIMIT ? OFFSET ?",
        [$limit, $offset]
    );
    
    return $stmt->fetchAll();
}

// Verificar se as tabelas existem e sugerir criação se necessário
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'properties'");
    if ($stmt->rowCount() === 0) {
        error_log("Aviso: Tabela 'properties' não existe. Execute o schema.sql para criar as tabelas.");
    }
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'notes'");
    if ($stmt->rowCount() === 0) {
        error_log("Aviso: Tabela 'notes' não existe. Execute o schema.sql para criar as tabelas.");
    }
} catch (PDOException $e) {
    // Ignorar erros de verificação de estrutura
}