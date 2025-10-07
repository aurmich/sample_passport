<?php

/**
 * get_token.php
 *
 * Ottiene un access token da Laravel Passport usando Client Credentials Grant.
 */

declare(strict_types=1);

// Configurazione hardcoded richiesta
$clientId = '0199ba89-7437-709b-9c00-aa86a6c6e592';
$clientSecret = 'Urgp4Tb2t4M19WMg0eJI7CSfkZNs6in6JavBbLKv';
$baseUrl = 'http://127.0.0.1:8000';

$url = rtrim($baseUrl, '/').'/oauth/token';

$data = [
    'grant_type' => 'client_credentials',
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'scope' => '', // opzionale
];

$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($data),
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
    ],
]);

$response = curl_exec($ch);

if (curl_errno($ch)) {
    echo 'Errore CURL: '.curl_error($ch).PHP_EOL;
    exit(1);
}

$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    echo "Errore HTTP {$httpCode}:\n{$response}\n";
    exit(1);
}

$result = json_decode($response, true);

if (! is_array($result) || ! isset($result['access_token'])) {
    echo "Risposta inattesa:\n{$response}\n";
    exit(1);
}

echo "✅ Token ottenuto con successo:\n";
echo 'Access Token: '.$result['access_token']."\n";
echo 'Token Type:   '.$result['token_type']."\n";
echo 'Expires In:   '.$result['expires_in']." secondi\n";
