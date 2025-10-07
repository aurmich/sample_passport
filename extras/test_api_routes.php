<?php

/**
 * test_api_routes.php
 *
 * Script per testare le route API con Client Credentials Grant.
 * 1. Ottiene un access token usando client credentials
 * 2. Chiama /api/test e /api/test-client con il token
 * 3. Verifica che il client ID sia correttamente restituito
 */

declare(strict_types=1);

// Configurazione
$clientId = '0199ba89-7437-709b-9c00-aa86a6c6e592';
$clientSecret = 'Urgp4Tb2t4M19WMg0eJI7CSfkZNs6in6JavBbLKv';
$baseUrl = 'http://127.0.0.1:8000';

echo "========================================\n";
echo "Test API Routes con Client Credentials\n";
echo "========================================\n\n";

// STEP 1: Ottieni il token
echo "📍 STEP 1: Richiesta access token...\n";
$tokenUrl = rtrim($baseUrl, '/').'/oauth/token';

$tokenData = [
    'grant_type' => 'client_credentials',
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'scope' => '',
];

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $tokenUrl,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($tokenData),
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
    ],
]);

$response = curl_exec($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    echo "❌ Errore HTTP {$httpCode} durante richiesta token:\n{$response}\n";
    exit(1);
}

$tokenResult = json_decode($response, true);
if (! is_array($tokenResult) || ! isset($tokenResult['access_token'])) {
    echo "❌ Risposta token inattesa:\n{$response}\n";
    exit(1);
}

$accessToken = $tokenResult['access_token'];
echo "✅ Token ottenuto con successo\n";
echo '   Token: '.substr($accessToken, 0, 20)."...\n";
echo '   Expires in: '.$tokenResult['expires_in']." secondi\n\n";

// STEP 2: Testa /api/test
echo "📍 STEP 2: Test endpoint /api/test (middleware: auth:api)...\n";
$testUrl = rtrim($baseUrl, '/').'/api/test';

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $testUrl,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
        'Authorization: Bearer '.$accessToken,
    ],
]);

$response = curl_exec($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "   HTTP Status: {$httpCode}\n";
if ($httpCode !== 200) {
    echo "❌ Errore nella chiamata:\n{$response}\n\n";
} else {
    $result = json_decode($response, true);
    echo "✅ Risposta ricevuta:\n";
    echo '   '.json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";

    if (isset($result['client']['id'])) {
        echo '✅ Client ID trovato: '.$result['client']['id']."\n\n";
    } else {
        echo "⚠️  Client ID non presente nella risposta\n\n";
    }
}

// STEP 3: Testa /api/test-client
echo "📍 STEP 3: Test endpoint /api/test-client (middleware: client)...\n";
$testClientUrl = rtrim($baseUrl, '/').'/api/test-client';

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $testClientUrl,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
        'Authorization: Bearer '.$accessToken,
    ],
]);

$response = curl_exec($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "   HTTP Status: {$httpCode}\n";
if ($httpCode !== 200) {
    echo "❌ Errore nella chiamata:\n{$response}\n\n";
} else {
    $result = json_decode($response, true);
    echo "✅ Risposta ricevuta:\n";
    echo '   '.json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";

    if (isset($result['client']['id'])) {
        echo '✅ Client ID trovato: '.$result['client']['id']."\n\n";
    } else {
        echo "⚠️  Client ID non presente nella risposta\n\n";
    }
}

echo "========================================\n";
echo "✅ Test completato\n";
echo "========================================\n";
