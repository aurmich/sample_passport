<?php

/**
 * create_survey_contacts.php
 *
 * File unificato per:
 * 1. Ottenere access token via Client Credentials Grant
 * 2. Inviare survey_id e array contacts
 * 3. Il controller verifica la policy (se il client può aggiornare quel survey)
 * 4. Crea i contatti per il survey
 */

declare(strict_types=1);

// ===== CONFIGURAZIONE =====
// ⚠️ IMPORTANTE: Sostituisci questi valori con le tue credenziali OAuth2
//
// Per ottenere le credenziali:
// 1. Esegui: php artisan migrate:fresh --seed
// 2. Le credenziali verranno mostrate nell'output del seeder
// 3. Oppure leggi il file: extras/.oauth-credentials (generato automaticamente)
//
// Esempio credenziali (da .oauth-credentials dopo il seeding):
// CLIENT_ID: 0199c296-68d8-710a-a65a-ff4d3e749e42
// CLIENT_SECRET: tT5KZn6xYm5sM87JWfQBNxEgruZjUZ5IE8qmW0Ks

$clientId = 'YOUR_CLIENT_ID_HERE';
$clientSecret = 'YOUR_CLIENT_SECRET_HERE';
$baseUrl = 'http://127.0.0.1:8000';

// Dati da inviare
$surveyId = 1; // ID del survey (deve appartenere al client OAuth)
$contacts = [
    [
        'name' => 'Mario Rossi',
        'email' => 'mario.rossi@example.com',
        'phone' => '+39 123 456 7890',
        'data' => [
            'age' => 35,
            'city' => 'Milano',
        ],
    ],
    [
        'name' => 'Luigi Verdi',
        'email' => 'luigi.verdi@example.com',
        'phone' => '+39 098 765 4321',
        'data' => [
            'age' => 28,
            'city' => 'Roma',
        ],
    ],
    [
        'name' => 'Anna Bianchi',
        'email' => 'anna.bianchi@example.com',
        'data' => [
            'age' => 42,
            'city' => 'Torino',
        ],
    ],
];

// ===== FUNZIONI HELPER =====

/**
 * Esegue una richiesta POST con form-urlencoded.
 *
 * @param  array<string, string>  $data
 *
 * @return array{0: int, 1: string}
 */
function http_post_form(string $url, array $data): array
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
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException("CURL error: {$error}");
    }

    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [$code, $response];
}

/**
 * Esegue una richiesta POST con JSON.
 *
 * @param  array<string, mixed>  $data
 *
 * @return array{0: int, 1: string}
 */
function http_post_json(string $url, array $data, string $token): array
{
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Bearer '.$token,
        ],
    ]);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException("CURL error: {$error}");
    }

    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [$code, $response];
}

/**
 * Colora il testo per il terminale.
 */
function color(string $text, string $color): string
{
    $colors = [
        'green' => "\033[32m",
        'red' => "\033[31m",
        'yellow' => "\033[33m",
        'blue' => "\033[34m",
        'reset' => "\033[0m",
    ];

    return ($colors[$color] ?? '').$text.$colors['reset'];
}

// ===== STEP 1: OTTIENI TOKEN =====
echo color("\n🔐 STEP 1: Ottenimento access token via Client Credentials\n", 'blue');
echo str_repeat('=', 70)."\n";

try {
    [$code, $response] = http_post_form(
        rtrim($baseUrl, '/').'/oauth/token',
        [
            'grant_type' => 'client_credentials',
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'scope' => '',
        ]
    );

    if ($code !== 200) {
        echo color("❌ Errore HTTP {$code}:\n", 'red');
        echo $response."\n";
        exit(1);
    }

    $tokenData = json_decode($response, true);

    if (! is_array($tokenData) || ! isset($tokenData['access_token'])) {
        echo color("❌ Risposta token inattesa:\n", 'red');
        echo $response."\n";
        exit(1);
    }

    $accessToken = $tokenData['access_token'];
    $expiresIn = $tokenData['expires_in'] ?? 'N/A';

    echo color("✅ Token ottenuto con successo!\n", 'green');
    echo "   Token Type: {$tokenData['token_type']}\n";
    echo "   Expires In: {$expiresIn} secondi\n";
    echo '   Access Token: '.substr($accessToken, 0, 50)."...\n";
} catch (Exception $e) {
    echo color("❌ Errore: {$e->getMessage()}\n", 'red');
    exit(1);
}

// ===== STEP 2: INVIA CONTATTI PER IL SURVEY =====
echo color("\n📝 STEP 2: Creazione contatti per il survey\n", 'blue');
echo str_repeat('=', 70)."\n";
echo "Survey ID: {$surveyId}\n";
echo 'Numero contatti: '.count($contacts)."\n\n";

try {
    [$code, $response] = http_post_json(
        rtrim($baseUrl, '/').'/api/surveys/contacts',
        [
            'survey_id' => $surveyId,
            'contacts' => $contacts,
        ],
        $accessToken
    );

    $responseData = json_decode($response, true);

    if ($code === 201) {
        echo color("✅ Contatti creati con successo!\n\n", 'green');
        echo "Risposta server:\n";
        echo json_encode($responseData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
    } elseif ($code === 403) {
        echo color("⛔ Permesso negato (403)\n\n", 'red');
        echo "Il client autenticato non ha il permesso di creare contatti per questo survey.\n";
        echo "Dettagli:\n";
        echo json_encode($responseData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
    } elseif ($code === 422) {
        echo color("⚠️  Errore di validazione (422)\n\n", 'yellow');
        echo "I dati inviati non sono validi:\n";
        echo json_encode($responseData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
    } elseif ($code === 404) {
        echo color("❌ Survey non trovato (404)\n\n", 'red');
        echo "Il survey_id specificato non esiste nel database.\n";
    } else {
        echo color("❌ Errore HTTP {$code}\n\n", 'red');
        echo $response."\n";
    }

    exit($code === 201 ? 0 : 1);
} catch (Exception $e) {
    echo color("❌ Errore: {$e->getMessage()}\n", 'red');
    exit(1);
}
