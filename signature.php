<?php
declare(strict_types=1);

// No mezclar HTML con JSON en errores.
define('NO_DEBUG_DISPLAY', true);

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/vendor/autoload.php');

require_login(); // Solo usuarios logueados pueden pedir la firma.

use Firebase\JWT\JWT;

header('Content-Type: application/json; charset=utf-8');

try {
    // Parámetros
    $meetingNumber = required_param('meetingNumber', PARAM_RAW_TRIMMED);
    $role          = required_param('role', PARAM_INT);

    // Config del plugin
    $sdkKey    = (string) get_config('mod_zoomforeducationv1', 'sdkkey');
    $sdkSecret = (string) get_config('mod_zoomforeducationv1', 'sdksecret');

    if ($sdkKey === '' || $sdkSecret === '') {
        throw new RuntimeException('Faltan sdkkey y/o sdksecret en la configuración.');
    }

    // Normalizar meeting number: solo dígitos
    $mn = preg_replace('/\D+/', '', $meetingNumber) ?? '';
    if ($mn === '') {
        throw new InvalidArgumentException('meetingNumber inválido');
    }

    // Payload según Zoom Meeting SDK
    $iat = time();
    $exp = $iat + 2 * 60 * 60; // 2 horas

    $payload = [
        'appKey'   => $sdkKey,
        'mn'       => $mn,
        'role'     => (int)$role,
        'iat'      => $iat,
        'exp'      => $exp,
        'tokenExp' => $exp,
    ];

    // Firmar (HS256)
    $signature = JWT::encode($payload, $sdkSecret, 'HS256');

    echo json_encode(['signature' => $signature], JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error'  => 'sign_error',
        'detail' => $e->getMessage(),
    ], JSON_UNESCAPED_SLASHES);
}
exit;
