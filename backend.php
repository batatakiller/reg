<?php
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

define('LOG_FILE', __DIR__ . '/app.log');

function preprocessImage($inputPath, $outputPath)
{
    $img = imagecreatefromstring(file_get_contents($inputPath));
    if (!$img) {
        return false;
    }

    // Converter para tons de cinza
    imagefilter($img, IMG_FILTER_GRAYSCALE);

    // Aumentar o contraste
    imagefilter($img, IMG_FILTER_CONTRAST, -50); // valores negativos = aumenta o contraste

    // Aumentar brilho (opcional)
    imagefilter($img, IMG_FILTER_BRIGHTNESS, 20);

    // Redimensionar (se desejar aumentar a nitidez)
    $width = imagesx($img);
    $height = imagesy($img);
    $scaleFactor = 2; // aumenta a resolução

    $resized = imagecreatetruecolor($width * $scaleFactor, $height * $scaleFactor);
    imagecopyresampled($resized, $img, 0, 0, 0, 0, $width * $scaleFactor, $height * $scaleFactor, $width, $height);

    // Salvar a imagem tratada temporariamente
    imagejpeg($resized, $outputPath, 100);

    imagedestroy($img);
    imagedestroy($resized);

    return true;
}


function logMessage(string $msg): void
{
    file_put_contents(LOG_FILE, date('Y-m-d H:i:s') . " - {$msg}\n", FILE_APPEND);
}

function validateUpload(array $file): bool
{
    $allowedTypes = ['image/png', 'image/jpeg', 'image/bmp'];
    if (!isset($file['tmp_name'], $file['type'], $file['error'])) {
        return false;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    return in_array($mimeType, $allowedTypes, true);
}

function ocr_space(string $image_path, string $api_key): string
{
    $ext = strtolower(pathinfo($image_path, PATHINFO_EXTENSION));
    $mime = match ($ext) {
        'jpg', 'jpeg' => 'image/jpeg',
        'bmp' => 'image/bmp',
        default => 'image/png',
    };

    $file = curl_file_create($image_path, $mime, 'upload.' . $ext);
    $data = [
        'isOverlayRequired' => 'false',
        'apikey' => $api_key,
        'language' => 'por',
        'scale' => 'true',
        'OCREngine' => '2',
        'file' => $file,
    ];

    $ch = curl_init('https://api.ocr.space/parse/image');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $data,
    ]);
    $result = curl_exec($ch);

    if ($result === false) {
        logMessage('Erro curl OCR: ' . curl_error($ch));
        curl_close($ch);
        throw new RuntimeException('Falha na comunicação com OCR.space');
    }
    curl_close($ch);

    $json = json_decode($result, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        logMessage('Erro decodificando JSON OCR: ' . json_last_error_msg());
        throw new RuntimeException('Resposta OCR inválida');
    }

    return $json['ParsedResults'][0]['ParsedText'] ?? '';
}

function extract_iid(string $text): string
{
    if (preg_match_all('/\d{7}/', $text, $matches)) {
        return implode('', $matches[0]);
    }
    if (preg_match('/[A-Z0-9\-]{7,}/i', $text, $matches)) {
        return preg_replace('/[\s\-]+/', '', $matches[0]);
    }
    return '';
}

function query_pidkey_backup_api(string $iid, string $api_key): array
{
    $url = "https://pidkey.com/ajax/cidms_api?iids=" . urlencode($iid) . "&justforcheck=0&apikey=" . urlencode($api_key);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Accept: application/json, text/plain, */*',
        ],
    ]);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpcode !== 200) {
        logMessage("Erro API pidkey backup: HTTP $httpcode - $err");
        throw new RuntimeException('Erro ao conectar com API pidkey backup');
    }

    $data = json_decode($response, true);

    if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
        logMessage('API pidkey backup respondeu com sucesso');
        return $data;
    } else {
        logMessage('Resposta da API pidkey backup inválida: ' . $response);
        throw new RuntimeException('Resposta da API pidkey backup inválida');
    }
}

function query_cid_api(string $iid, string $token): array
{
    $url = "https://api.get-cid.com/api/getcid?token=" . urlencode($token) . "&iid=" . urlencode($iid);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpcode !== 200) {
        logMessage("Erro API Get-CID: HTTP $httpcode - $err");
        throw new RuntimeException('Erro ao conectar com a API externa');
    }

    $data = json_decode($response, true);

    if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
        return $data;
    } else {
        logMessage('Resposta da API Get-CID inválida ou inesperada: ' . $response);
        throw new RuntimeException('Resposta da API inválida ou inesperada');
    }
}

$ocr_api_key = defined('OCR_API_KEY') ? OCR_API_KEY : '';
$pidkey_api_key = defined('PIDKEY_API_KEY') ? PIDKEY_API_KEY : '';
$pidkey_api_key_khoatoantin = defined('PIDKEY_API_KEY_khoatoantin') ? PIDKEY_API_KEY_khoatoantin : '';

if (!$ocr_api_key || !$pidkey_api_key) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Chaves de API não configuradas']);
    exit;
}

try {
    if (isset($_GET['action']) && $_GET['action'] === 'ocr') {
        if (empty($_FILES['image'])) {
            throw new InvalidArgumentException('Arquivo de imagem não enviado');
        }
        if (!validateUpload($_FILES['image'])) {
            throw new InvalidArgumentException('Arquivo inválido ou formato não suportado');
        }

        $tmp_file = sys_get_temp_dir() . '/ocr_' . uniqid() . '.' . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $tmp_file)) {
            throw new RuntimeException('Falha ao mover arquivo temporário');
        }

        $ocr_text = ocr_space($tmp_file, $ocr_api_key);
        unlink($tmp_file);

        $iid = extract_iid($ocr_text);
        echo json_encode(['success' => true, 'iid' => $iid]);
        exit;
    }

    $iid = $_POST['iid'] ?? '';
    $iid = preg_replace('/\s+/', '', trim($iid));

    if (empty($iid)) {
        throw new InvalidArgumentException('ID de instalação não informado ou inválido');
    }

    // Tentar API primária (get-cid.com)
    $result = null;
    $api_primaria_sucesso = false;
    
    try {
        $result = query_cid_api($iid, $pidkey_api_key);
        $confirmationid = $result['cid'] ?? ($result['confirmationid'] ?? null);
        $status_msg = $result['status'] ?? ($result['result'] ?? '');
        
        // Verificar se o resultado é válido (não é 'failed')
        if (!empty($confirmationid) && stripos($status_msg, 'failed') === false && stripos($confirmationid, 'failed') === false) {
            $api_primaria_sucesso = true;
            logMessage('API primária (get-cid.com) respondeu com sucesso e retornou CID válido');
        } else {
            logMessage('API primária retornou resultado inválido/failed: ' . json_encode($result));
        }
    } catch (Throwable $e) {
        logMessage('API primária falhou: ' . $e->getMessage());
    }
    
    // Se API primária falhou ou retornou 'failed', tentar backup
    if (!$api_primaria_sucesso) {
        logMessage('Tentando API de backup (pidkey.com)...');
        
        if (empty($pidkey_api_key_khoatoantin)) {
            throw new RuntimeException('API primária retornou failed e chave de backup não configurada');
        }
        
        try {
            $result = query_pidkey_backup_api($iid, $pidkey_api_key_khoatoantin);
            logMessage('API de backup (pidkey.com) respondeu com sucesso');
        } catch (Throwable $e) {
            logMessage('API de backup também falhou: ' . $e->getMessage());
            throw new RuntimeException('Ambas as APIs falharam. Último erro: ' . $e->getMessage());
        }
    }

    // Mapeamento dos campos da nova API para manter compatibilidade com o frontend
    // A nova API geralmente retorna 'cid' ou 'confirmationid'
    $confirmationid = $result['cid'] ?? ($result['confirmationid'] ?? null);
    $status_msg = $result['status'] ?? ($result['result'] ?? 'Sem resultado');

    echo json_encode([
        'success' => true,
        'message' => 'Chave processada via nova API.',
        'iid_detected' => $iid,
        'result' => $confirmationid ?? $status_msg,
        'confirmationid' => $confirmationid,
        'raw' => $result,
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    logMessage('Erro geral: ' . $e->getMessage());
}
