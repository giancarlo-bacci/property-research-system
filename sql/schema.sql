-- Schema para o projeto Property Research System
-- Sistema de pesquisa de propriedades com funcionalidades GIS

-- Criar banco de dados se não existir
CREATE DATABASE IF NOT EXISTS property_research;
USE property_research;

-- Tabela principal de propriedades
CREATE TABLE IF NOT EXISTS properties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    address TEXT NOT NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    extra_field TEXT COMMENT 'Campo adicional para dados enriquecidos da API (confidence score, zoning, etc.)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Índices para melhorar performance em consultas geográficas
    INDEX idx_coordinates (latitude, longitude),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de notas associadas às propriedades
CREATE TABLE IF NOT EXISTS notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    property_id INT NOT NULL,
    note TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Chave estrangeira para propriedades
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    
    -- Índice para melhorar performance nas consultas
    INDEX idx_property_id (property_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inserir dados de exemplo para teste
INSERT INTO properties (name, address, latitude, longitude, extra_field) VALUES 
('Propriedade Exemplo', 'Av. Paulista, 1000 - São Paulo, SP', -23.5618515, -46.6566639, '{"confidence": 0.95, "type": "commercial"}'),
('Residência Teste', 'Rua das Flores, 123 - Rio de Janeiro, RJ', -22.9068467, -43.1728965, '{"confidence": 0.88, "type": "residential"}');

INSERT INTO notes (property_id, note) VALUES 
(1, 'Propriedade localizada em área comercial movimentada'),
(1, 'Próximo ao metrô e facilidades de transporte'),
(2, 'Área residencial tranquila com boa infraestrutura'),
(2, 'Potencial para valorização imobiliária');

-- Criar usuário específico para a aplicação (caso não exista)
-- CREATE USER IF NOT EXISTS 'gis_user'@'%' IDENTIFIED BY 'gis_password';
-- GRANT ALL PRIVILEGES ON property_research.* TO 'gis_user'@'%';
-- FLUSH PRIVILEGES;

-- Confirmar criação das tabelas
SHOW TABLES;