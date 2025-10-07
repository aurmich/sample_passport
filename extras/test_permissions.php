<?php

/**
 * test_permissions.php
 *
 * Script per testare le route protette da Spatie Permission.
 * Testa tutte le route con permessi diversi e mostra i risultati.
 */

declare(strict_types=1);

// Configurazione
$clientId = '0199ba89-7437-709b-9c00-aa86a6c6e592';
$clientSecret = 'Urgp4Tb2t4M19WMg0eJI7CSfkZNs6in6JavBbLKv';
$baseUrl = 'http://127.0.0.1:8000';

echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║  Test Spatie Permission con Laravel Passport               ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo "\n";

// ===== STEP 1: Ottieni il token =====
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
    CURLOPT_HTTPHEADER => ['Accept: application/json'],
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
echo "✅ Token ottenuto\n";
echo '   Token: '.substr($accessToken, 0, 30)."...\n\n";

// ===== Helper function per chiamate API =====
function apiCall(string $method, string $url, string $token, array $data = []): array
{
    $ch = curl_init();

    $opts = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Authorization: Bearer '.$token,
        ],
    ];

    if ($method === 'POST' && ! empty($data)) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($data);
        $opts[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
    }

    curl_setopt_array($ch, $opts);
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'code' => $httpCode,
        'body' => json_decode($response, true) ?? $response,
    ];
}

// ===== STEP 2: Verifica permessi del client =====
echo "📍 STEP 2: Verifica permessi del client...\n";
$result = apiCall('GET', $baseUrl.'/api/permissions/check', $accessToken);

if ($result['code'] === 200) {
    echo "✅ Client: {$result['body']['client_name']}\n";
    echo '   Ruoli: '.implode(', ', $result['body']['roles'])."\n";
    echo '   Permessi: '.implode(', ', $result['body']['permissions'])."\n";
    echo "   Checks:\n";
    foreach ($result['body']['checks'] as $key => $value) {
        $icon = $value ? '✓' : '✗';
        echo "     {$icon} {$key}: ".($value ? 'true' : 'false')."\n";
    }
} else {
    echo "❌ Errore {$result['code']}\n";
}
echo "\n";

// ===== STEP 3: Test route con permission:api.read =====
echo "📍 STEP 3: Test GET /api/users (permission: api.read)...\n";
$result = apiCall('GET', $baseUrl.'/api/users', $accessToken);

if ($result['code'] === 200) {
    echo "✅ Accesso consentito ({$result['code']})\n";
    echo "   Client: {$result['body']['client']}\n";
    echo '   Users trovati: '.count($result['body']['users'])."\n";
} else {
    echo "❌ Accesso negato ({$result['code']})\n";
    if (isset($result['body']['message'])) {
        echo "   Errore: {$result['body']['message']}\n";
    }
}
echo "\n";

// ===== STEP 4: Test route con permission:api.write =====
echo "📍 STEP 4: Test POST /api/users (permission: api.write)...\n";
$result = apiCall('POST', $baseUrl.'/api/users', $accessToken, ['name' => 'Test User']);

if ($result['code'] === 200) {
    echo "✅ Accesso consentito ({$result['code']})\n";
    echo "   Message: {$result['body']['message']}\n";
    echo "   User ID: {$result['body']['user_id']}\n";
} else {
    echo "❌ Accesso negato ({$result['code']})\n";
    if (isset($result['body']['message'])) {
        echo "   Errore: {$result['body']['message']}\n";
    }
}
echo "\n";

// ===== STEP 5: Test route con permission:api.delete =====
echo "📍 STEP 5: Test DELETE /api/users/99 (permission: api.delete)...\n";
$result = apiCall('DELETE', $baseUrl.'/api/users/99', $accessToken);

if ($result['code'] === 200) {
    echo "✅ Accesso consentito ({$result['code']})\n";
    echo '   Deleted: '.($result['body']['deleted'] ? 'true' : 'false')."\n";
    echo "   User ID: {$result['body']['user_id']}\n";
} else {
    echo "❌ Accesso negato ({$result['code']})\n";
    if (isset($result['body']['message'])) {
        echo "   Errore: {$result['body']['message']}\n";
    }
}
echo "\n";

// ===== STEP 6: Test route con role:admin-client =====
echo "📍 STEP 6: Test GET /api/admin/stats (role: admin-client)...\n";
$result = apiCall('GET', $baseUrl.'/api/admin/stats', $accessToken);

if ($result['code'] === 200) {
    echo "✅ Accesso consentito ({$result['code']})\n";
    echo "   Client: {$result['body']['client']}\n";
    echo "   Stats:\n";
    foreach ($result['body']['stats'] as $key => $value) {
        echo "     • {$key}: {$value}\n";
    }
} else {
    echo "❌ Accesso negato ({$result['code']})\n";
    if (isset($result['body']['message'])) {
        echo "   Errore: {$result['body']['message']}\n";
    }
}
echo "\n";

// ===== Riepilogo =====
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║  Test completato                                           ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo "\n";
echo "💡 Note:\n";
echo "   • Il client ha ruolo 'admin-client' con tutti i permessi\n";
echo "   • Tutte le route dovrebbero essere accessibili\n";
echo "   • Per testare negazione accesso, crea un client con 'reader-client'\n";
echo "\n";
