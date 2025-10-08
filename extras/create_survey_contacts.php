<?php

declare(strict_types=1);

/**
 * ===============================================================================
 * Survey Contacts API Integration Example - PHP
 * ===============================================================================
 *
 * OAuth2 Client Credentials Grant (server-to-server authentication)
 *
 * SETUP:
 * 1. Sostituisci CLIENT_ID e CLIENT_SECRET con le tue credenziali OAuth
 * 2. Esegui: php create_survey_contacts.php
 *
 * PRINCIPLES: DRY, KISS, SOLID, Robust Error Handling
 * ===============================================================================
 */

// ===== CONFIGURAZIONE =====
// ⚠️ Le credenziali vengono caricate da extras/.oauth-credentials
// Se il file non esiste, usa queste credenziali di default
const CLIENT_ID = '0199c502-2223-73f9-acf2-5e3706677c0e';
const CLIENT_SECRET = 'Cu52xDsimAMSpfZ5eD99grziLMqKqxkD51AecXuE';
const BASE_URL = 'http://127.0.0.1:8000';

// ===== DATI DEL SURVEY =====
const SURVEY_ID = 1;
const CONTACTS = [
    [
        'name' => 'Mario Rossi',
        'email' => 'mario.rossi@example.com',
        'phone' => '+39 123 456 7890',
        'data' => ['age' => 35, 'city' => 'Milano'],
    ],
    [
        'name' => 'Luigi Verdi',
        'email' => 'luigi.verdi@example.com',
        'phone' => '+39 098 765 4321',
        'data' => ['age' => 28, 'city' => 'Roma'],
    ],
    [
        'name' => 'Anna Bianchi',
        'email' => 'anna.bianchi@example.com',
        'data' => ['age' => 42, 'city' => 'Torino'],
    ],
];

// ===== HTTP CLIENT (DRY Principle) =====

/**
 * @param  array<string, string>  $data
 * @return array{status: int, body: string}
 */
function http_post(string $url, array $data, ?string $token = null, bool $json = false): array
{
    $ch = curl_init($url);

    $headers = ['Accept: application/json'];
    $postData = $json ? json_encode($data) : http_build_query($data);

    if ($json) {
        $headers[] = 'Content-Type: application/json';
    }

    if ($token !== null) {
        $headers[] = "Authorization: Bearer {$token}";
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postData,
        CURLOPT_HTTPHEADER => $headers,
    ]);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException("HTTP Request Failed: {$error}");
    }

    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ['status' => $status, 'body' => $response];
}

/**
 * Terminal color output (KISS Principle)
 */
function out(string $message, string $color = ''): void
{
    static $colors = [
        'green' => "\033[32m",
        'red' => "\033[31m",
        'yellow' => "\033[33m",
        'blue' => "\033[34m",
        'reset' => "\033[0m",
    ];

    echo ($colors[$color] ?? '').$message.$colors['reset'];
}

// ===== BUSINESS LOGIC (Single Responsibility) =====

/**
 * Step 1: Ottieni OAuth2 Access Token
 */
function get_access_token(): string
{
    out("\n🔐 STEP 1: Ottenimento Access Token\n", 'blue');
    out(str_repeat('=', 70)."\n");

    $response = http_post(
        BASE_URL.'/oauth/token',
        [
            'grant_type' => 'client_credentials',
            'client_id' => CLIENT_ID,
            'client_secret' => CLIENT_SECRET,
            'scope' => '',
        ]
    );

    if ($response['status'] !== 200) {
        out("❌ Errore HTTP {$response['status']}\n", 'red');
        out($response['body']."\n");
        exit(1);
    }

    $data = json_decode($response['body'], true);

    if (! isset($data['access_token'])) {
        out("❌ Risposta token non valida\n", 'red');
        exit(1);
    }

    out("✅ Token ottenuto\n", 'green');
    out("   Type: {$data['token_type']}\n");
    out("   Expires: {$data['expires_in']}s\n");
    out('   Token: '.substr($data['access_token'], 0, 40)."...\n");

    return $data['access_token'];
}

/**
 * Step 2: Crea contatti per il survey
 */
function create_survey_contacts(string $token): void
{
    out("\n📝 STEP 2: Creazione Contatti\n", 'blue');
    out(str_repeat('=', 70)."\n");
    out('Survey ID: '.SURVEY_ID."\n");
    out('Contatti: '.count(CONTACTS)."\n\n");

    $response = http_post(
        BASE_URL.'/api/surveys/contacts',
        [
            'survey_id' => SURVEY_ID,
            'contacts' => CONTACTS,
        ],
        $token,
        json: true
    );

    $data = json_decode($response['body'], true);

    match ($response['status']) {
        201 => handle_success($data),
        403 => handle_forbidden($data),
        404 => handle_not_found(),
        422 => handle_validation_error($data),
        default => handle_error($response),
    };
}

// ===== RESPONSE HANDLERS (Open/Closed Principle) =====

function handle_success(array $data): void
{
    out("✅ Contatti creati con successo!\n\n", 'green');
    out("Risposta:\n");
    out(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
    exit(0);
}

function handle_forbidden(array $data): void
{
    out("⛔ Permesso negato (403)\n\n", 'red');
    out("Dettagli:\n");
    out(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
    exit(1);
}

function handle_not_found(): void
{
    out("❌ Survey non trovato (404)\n", 'red');
    exit(1);
}

function handle_validation_error(array $data): void
{
    out("⚠️  Errore validazione (422)\n\n", 'yellow');
    out("Dettagli:\n");
    out(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
    exit(1);
}

function handle_error(array $response): void
{
    out("❌ Errore HTTP {$response['status']}\n", 'red');
    out($response['body']."\n");
    exit(1);
}

// ===== MAIN EXECUTION =====

try {
    out("\n🚀 Survey Contacts API Integration\n", 'blue');
    out('Client ID: '.substr(CLIENT_ID, 0, 20)."...\n");
    out('Base URL: '.BASE_URL."\n");

    $token = get_access_token();
    create_survey_contacts($token);
} catch (Throwable $e) {
    out("\n❌ Fatal Error: {$e->getMessage()}\n", 'red');
    exit(1);
}
