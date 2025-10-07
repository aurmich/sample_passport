<?php

/**
 * call_api.php
 *
 * Ottiene un access token via Client Credentials e chiama GET /api/test-client con Bearer token.
 */

declare(strict_types=1);

$clientId = '0199ba89-7437-709b-9c00-aa86a6c6e592';
$clientSecret = 'Urgp4Tb2t4M19WMg0eJI7CSfkZNs6in6JavBbLKv';
$baseUrl = 'http://127.0.0.1:8000';

function http_post_json(string $url, array $data): array
{
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($data),
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        throw new RuntimeException('CURL error: '.curl_error($ch));
    }
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [$code, $response];
}

function http_get_json(string $url, string $token): array
{
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Authorization: Bearer '.$token,
        ],
    ]);
    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        throw new RuntimeException('CURL error: '.curl_error($ch));
    }
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [$code, $response];
}

// 1) Ottiene token
[$code, $resp] = http_post_json(rtrim($baseUrl, '/').'/oauth/token', [
    'grant_type' => 'client_credentials',
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'scope' => '',
]);
if ($code !== 200) {
    fwrite(STDERR, "Errore ottenendo token ({$code}):\n{$resp}\n");
    exit(1);
}
$payload = json_decode($resp, true);
if (! is_array($payload) || ! isset($payload['access_token'])) {
    fwrite(STDERR, "Risposta token inattesa:\n{$resp}\n");
    exit(1);
}
$token = $payload['access_token'];

echo "Token OK. Ora chiamo /api/test-client...\n";

// 2) Chiama /api/test-client
[$code2, $resp2] = http_get_json(rtrim($baseUrl, '/').'/api/test-client', $token);

echo "HTTP {$code2}\n";
echo $resp2."\n";
