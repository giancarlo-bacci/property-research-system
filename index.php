<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Variáveis para o formulário
$message = '';
$messageType = '';
$property = null;
$osm_url = "https://nominatim.openstreetmap.org";

// Processar submissão do formulário
if ($_POST && isset($_POST['property_name'], $_POST['address'])) {
    try {
        
        require_once 'api/db.php';
        
        $propertyName = trim($_POST['property_name']);
        $address = trim($_POST['address']);
        
        if (empty($propertyName) || empty($address)) {
            throw new Exception('Nome da propriedade e endereço são obrigatórios.');
        }
        
        $geocodeUrl = $osm_url."/search?q=" . urlencode($address) . "&format=json&limit=1&addressdetails=1";
        
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => [
                    'User-Agent: Property-Research-System/1.0'
                ],
                'timeout' => 10
            ]
        ]);
        
        $response = file_get_contents($geocodeUrl, false, $context);
        
        if ($response === false) {
            throw new Exception('Erro ao consultar API de geolocalização.');
        }
        
        $data = json_decode($response, true);
        
        if (empty($data)) {
            throw new Exception('Endereço não encontrado. Tente um endereço mais específico.');
        }
        
        $location = $data[0];
        $latitude = (float)$location['lat'];
        $longitude = (float)$location['lon'];
        
        // Extrair dados adicionais
        $extraData = [
            'display_name' => $location['display_name'] ?? '',
            'confidence' => round((float)$location['importance'] ?? 0, 2),
            'place_id' => $location['place_id'] ?? '',
            'osm_type' => $location['osm_type'] ?? '',
            'category' => $location['category'] ?? 'unknown',
            'type' => $location['type'] ?? 'unknown'
        ];
        
        // Inserir no banco de dados
        $stmt = $pdo->prepare("INSERT INTO properties (name, address, latitude, longitude, extra_field, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $propertyName,
            $address,
            $latitude,
            $longitude,
            json_encode($extraData)
        ]);
        
        $propertyId = $pdo->lastInsertId();
        
        // Buscar dados inseridos
        $stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ?");
        $stmt->execute([$propertyId]);
        $property = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $message = 'Propriedade cadastrada com sucesso!';
        $messageType = 'success';
        
    } catch (Exception $e) {
        $message = 'Erro: ' . $e->getMessage();
        $messageType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Research System - Cadastro de Propriedades</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container { 
            max-width: 800px; 
            margin: 0 auto; 
            background: white; 
            border-radius: 12px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #2c5aa0 0%, #1f4788 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 { font-size: 2.2em; margin-bottom: 8px; }
        .header p { opacity: 0.9; font-size: 1.1em; }
        
        .content { padding: 40px; }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 1.1em;
        }
        
        input[type="text"] {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
            width: 100%;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
        }
        
        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .result-card {
            background: #f8f9fc;
            border: 1px solid #e3e6f0;
            border-radius: 8px;
            padding: 25px;
            margin-top: 25px;
        }
        
        .result-title {
            font-size: 1.3em;
            font-weight: 600;
            margin-bottom: 15px;
            color: #2c5aa0;
        }
        
        .result-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .result-table th,
        .result-table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        
        .result-table th {
            font-weight: 600;
            color: #495057;
            background: #f1f3f4;
            width: 30%;
        }
        
        .map-btn {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            display: inline-block;
            transition: transform 0.2s;
            margin-right: 10px;
        }
        
        .map-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
            text-decoration: none;
            color: white;
        }
        
        .new-btn {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            display: inline-block;
            transition: transform 0.2s;
        }
        
        .new-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.4);
            text-decoration: none;
            color: white;
        }
        
        .footer {
            text-align: center;
            padding: 30px;
            background: #f8f9fc;
            color: #6c757d;
            font-size: 0.9em;
        }
        
        .coordinates {
            font-family: 'Courier New', monospace;
            background: #e9ecef;
            padding: 5px 8px;
            border-radius: 4px;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Property Research System</h1>
            <p>Sistema de Pesquisa e Cadastro de Propriedades com Geolocalização</p>
        </div>
        
        <div class="content">
            <?php if ($message): ?>
                <div class="alert <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($property): ?>
                <div class="result-card">
                    <div class="result-title">Propriedade Cadastrada!</div>
                    <table class="result-table">
                        <tr>
                            <th>ID</th>
                            <td>#<?= $property['id'] ?></td>
                        </tr>
                        <tr>
                            <th>Nome</th>
                            <td><?= htmlspecialchars($property['name']) ?></td>
                        </tr>
                        <tr>
                            <th>Endereço</th>
                            <td><?= htmlspecialchars($property['address']) ?></td>
                        </tr>
                        <tr>
                            <th>Coordenadas</th>
                            <td>
                                <span class="coordinates">
                                    Lat: <?= number_format($property['latitude'], 6) ?>,
                                    Lng: <?= number_format($property['longitude'], 6) ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th>Cadastrado em</th>
                            <td><?= date('d/m/Y H:i:s', strtotime($property['created_at'])) ?></td>
                        </tr>
                    </table>
                    
                    <div>
                        <a href="/public/map.html?id=<?= $property['id'] ?>" class="map-btn">
                            Ver no Mapa
                        </a>
                        <a href="/" class="new-btn">
                            Nova Propriedade
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="property_name">Nome da Propriedade</label>
                        <input 
                            type="text" 
                            id="property_name" 
                            name="property_name" 
                            placeholder="Ex: Apartamento Centro, Casa Praia, Escritório Corporativo..."
                            value="<?= htmlspecialchars($_POST['property_name'] ?? '') ?>"
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Endereço Completo</label>
                        <input 
                            type="text" 
                            id="address" 
                            name="address" 
                            placeholder="Ex: Av. Paulista, 1000 - Bela Vista, São Paulo - SP"
                            value="<?= htmlspecialchars($_POST['address'] ?? '') ?>"
                            required
                        >
                        <small style="color: #6c757d; font-size: 0.9em; margin-top: 5px; display: block;">
                            Utilize endereços completos para melhor precisão na geolocalização
                        </small>
                    </div>
                    
                    <button type="submit" class="btn">
                        Buscar e Cadastrar Propriedade
                    </button>
                </form>
                
                <div style="margin-top: 30px; padding: 20px; background: #e7f3ff; border-radius: 8px; border-left: 4px solid #007bff;">
                    <h3 style="margin-bottom: 10px; color: #007bff;">Como funciona:</h3>
                    <ul style="margin-left: 20px; color: #495057;">
                        <li>Digite o nome e endereço da propriedade</li>
                        <li>O sistema consulta APIs de geolocalização automaticamente</li>
                        <li>Coordenadas e dados adicionais são extraídos e salvos</li>
                        <li>Visualize a propriedade no mapa interativo</li>
                        <li>Adicione notas e observações sobre cada propriedade</li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="footer">
            <p><strong>Property Research System</strong> - Giancarlo Bacci</p>
            <p>Docker • PHP 8.2 • MySQL 8.0 • Apache • OpenStreetMap • Leaflet</p>
        </div>
    </div>
</body>
</html>