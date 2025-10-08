#!/usr/bin/env node

/**
 * ===============================================================================
 * Survey Contacts API Integration Example - Node.js
 * ===============================================================================
 *
 * OAuth2 Client Credentials Grant (server-to-server authentication)
 *
 * SETUP:
 * 1. Sostituisci CLIENT_ID e CLIENT_SECRET con le tue credenziali OAuth
 * 2. Esegui: node create_survey_contacts.js
 *
 * REQUIREMENTS: Node.js 18+ (fetch nativo)
 * ===============================================================================
 */

// ===== CONFIGURAZIONE =====
// ⚠️ SOSTITUISCI CON LE TUE CREDENZIALI OAUTH2
const CLIENT_ID = '0199c502-2223-73f9-acf2-5e3706677c0e';
const CLIENT_SECRET = 'Cu52xDsimAMSpfZ5eD99grziLMqKqxkD51AecXuE';
const BASE_URL = 'http://127.0.0.1:8000';
const SURVEY_ID = 1;

const CONFIG = {
    CLIENT_ID,
    CLIENT_SECRET,
    BASE_URL,
    SURVEY_ID
};

// ===== DATI DEL SURVEY =====
const CONTACTS = [
    {
        name: 'Mario Rossi',
        email: 'mario.rossi@example.com',
        phone: '+39 123 456 7890',
        data: { age: 35, city: 'Milano' }
    },
    {
        name: 'Luigi Verdi',
        email: 'luigi.verdi@example.com',
        phone: '+39 098 765 4321',
        data: { age: 28, city: 'Roma' }
    },
    {
        name: 'Anna Bianchi',
        email: 'anna.bianchi@example.com',
        data: { age: 42, city: 'Torino' }
    }
];

// ===== HTTP CLIENT (DRY Principle) =====

/**
 * HTTP POST Request (unified implementation)
 */
async function httpPost(url, data, token = null, isJson = false) {
    const headers = { 'Accept': 'application/json' };
    let body;

    if (isJson) {
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify(data);
    } else {
        headers['Content-Type'] = 'application/x-www-form-urlencoded';
        body = new URLSearchParams(data).toString();
    }

    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    const response = await fetch(url, {
        method: 'POST',
        headers,
        body
    });

    const text = await response.text();

    return {
        status: response.status,
        body: text,
        data: text ? JSON.parse(text) : null
    };
}

// ===== TERMINAL OUTPUT (KISS Principle) =====

const COLORS = {
    green: '\x1b[32m',
    red: '\x1b[31m',
    yellow: '\x1b[33m',
    blue: '\x1b[34m',
    reset: '\x1b[0m'
};

function out(message, color = '') {
    process.stdout.write(`${COLORS[color] || ''}${message}${COLORS.reset}`);
}

// ===== BUSINESS LOGIC (Single Responsibility) =====

/**
 * Step 1: Ottieni OAuth2 Access Token
 */
async function getAccessToken() {
    out('\n🔐 STEP 1: Ottenimento Access Token\n', 'blue');
    out('='.repeat(70) + '\n');

    const response = await httpPost(
        `${CONFIG.BASE_URL}/oauth/token`,
        {
            grant_type: 'client_credentials',
            client_id: CONFIG.CLIENT_ID,
            client_secret: CONFIG.CLIENT_SECRET,
            scope: ''
        }
    );

    if (response.status !== 200) {
        out(`❌ Errore HTTP ${response.status}\n`, 'red');
        out(response.body + '\n');
        process.exit(1);
    }

    if (!response.data?.access_token) {
        out('❌ Risposta token non valida\n', 'red');
        process.exit(1);
    }

    out('✅ Token ottenuto\n', 'green');
    out(`   Type: ${response.data.token_type}\n`);
    out(`   Expires: ${response.data.expires_in}s\n`);
    out(`   Token: ${response.data.access_token.substring(0, 40)}...\n`);

    return response.data.access_token;
}

/**
 * Step 2: Crea contatti per il survey
 */
async function createSurveyContacts(token) {
    out('\n📝 STEP 2: Creazione Contatti\n', 'blue');
    out('='.repeat(70) + '\n');
    out(`Survey ID: ${CONFIG.SURVEY_ID}\n`);
    out(`Contatti: ${CONTACTS.length}\n\n`);

    const response = await httpPost(
        `${CONFIG.BASE_URL}/api/surveys/contacts`,
        {
            survey_id: CONFIG.SURVEY_ID,
            contacts: CONTACTS
        },
        token,
        true
    );

    // Response handlers (Open/Closed Principle)
    const handlers = {
        201: () => handleSuccess(response.data),
        403: () => handleForbidden(response.data),
        404: () => handleNotFound(),
        422: () => handleValidationError(response.data),
        default: () => handleError(response)
    };

    (handlers[response.status] || handlers.default)();
}

// ===== RESPONSE HANDLERS (Open/Closed Principle) =====

function handleSuccess(data) {
    out('✅ Contatti creati con successo!\n\n', 'green');
    out('Risposta:\n');
    out(JSON.stringify(data, null, 2) + '\n');
    process.exit(0);
}

function handleForbidden(data) {
    out('⛔ Permesso negato (403)\n\n', 'red');
    out('Dettagli:\n');
    out(JSON.stringify(data, null, 2) + '\n');
    process.exit(1);
}

function handleNotFound() {
    out('❌ Survey non trovato (404)\n', 'red');
    process.exit(1);
}

function handleValidationError(data) {
    out('⚠️  Errore validazione (422)\n\n', 'yellow');
    out('Dettagli:\n');
    out(JSON.stringify(data, null, 2) + '\n');
    process.exit(1);
}

function handleError(response) {
    out(`❌ Errore HTTP ${response.status}\n`, 'red');
    out(response.body + '\n');
    process.exit(1);
}

// ===== MAIN EXECUTION =====

async function main() {
    try {
        out('\n🚀 Survey Contacts API Integration\n', 'blue');
        out(`Client ID: ${CONFIG.CLIENT_ID.substring(0, 20)}...\n`);
        out(`Base URL: ${CONFIG.BASE_URL}\n`);

        const token = await getAccessToken();
        await createSurveyContacts(token);
    } catch (error) {
        out(`\n❌ Fatal Error: ${error.message}\n`, 'red');
        process.exit(1);
    }
}

// Execute
main();
