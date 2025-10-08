#!/usr/bin/env node

/**
 * create_survey_contacts.js
 *
 * Script Node.js per integrare l'API Survey/Contacts con OAuth2 Client Credentials.
 *
 * Requisiti:
 * - Node.js 18+
 *
 * Utilizzo:
 * 1. Configura CLIENT_ID e CLIENT_SECRET qui sotto
 * 2. Esegui: node create_survey_contacts.js
 *
 * Server-to-Server authentication usando OAuth2 Client Credentials Grant.
 */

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

const CLIENT_ID = 'YOUR_CLIENT_ID_HERE';
const CLIENT_SECRET = 'YOUR_CLIENT_SECRET_HERE';
const BASE_URL = 'http://127.0.0.1:8000';

// Dati da inviare
const SURVEY_ID = 1; // ID del survey (deve appartenere al client OAuth)
const CONTACTS = [
    {
        name: 'Mario Rossi',
        email: 'mario.rossi@example.com',
        phone: '+39 123 456 7890',
        data: {
            age: 35,
            city: 'Milano'
        }
    },
    {
        name: 'Luigi Verdi',
        email: 'luigi.verdi@example.com',
        phone: '+39 098 765 4321',
        data: {
            age: 28,
            city: 'Roma'
        }
    },
    {
        name: 'Anna Bianchi',
        email: 'anna.bianchi@example.com',
        data: {
            age: 42,
            city: 'Torino'
        }
    }
];

// ===== COLORI TERMINALE =====
const colors = {
    green: '\x1b[32m',
    red: '\x1b[31m',
    yellow: '\x1b[33m',
    blue: '\x1b[34m',
    reset: '\x1b[0m'
};

function color(text, colorName) {
    return `${colors[colorName] || ''}${text}${colors.reset}`;
}

// ===== HTTP HELPERS =====

/**
 * Esegue una richiesta HTTP POST con form-urlencoded
 */
async function httpPostForm(url, data) {
    const params = new URLSearchParams(data);

    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: params.toString()
    });

    const text = await response.text();
    return { status: response.status, body: text };
}

/**
 * Esegue una richiesta HTTP POST con JSON
 */
async function httpPostJson(url, data, token) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify(data)
    });

    const text = await response.text();
    return { status: response.status, body: text };
}

// ===== MAIN =====

async function main() {
    try {
        // ===== STEP 1: OTTIENI TOKEN =====
        console.log(color('\n🔐 STEP 1: Ottenimento access token via Client Credentials\n', 'blue'));
        console.log('='.repeat(70));

        const tokenResponse = await httpPostForm(
            `${BASE_URL}/oauth/token`,
            {
                grant_type: 'client_credentials',
                client_id: CLIENT_ID,
                client_secret: CLIENT_SECRET,
                scope: ''
            }
        );

        if (tokenResponse.status !== 200) {
            console.log(color(`❌ Errore HTTP ${tokenResponse.status}:\n`, 'red'));
            console.log(tokenResponse.body);
            process.exit(1);
        }

        const tokenData = JSON.parse(tokenResponse.body);

        if (!tokenData.access_token) {
            console.log(color('❌ Risposta token inattesa:\n', 'red'));
            console.log(tokenResponse.body);
            process.exit(1);
        }

        const accessToken = tokenData.access_token;
        const expiresIn = tokenData.expires_in || 'N/A';

        console.log(color('✅ Token ottenuto con successo!\n', 'green'));
        console.log(`   Token Type: ${tokenData.token_type}`);
        console.log(`   Expires In: ${expiresIn} secondi`);
        console.log(`   Access Token: ${accessToken.substring(0, 50)}...`);

        // ===== STEP 2: INVIA CONTATTI =====
        console.log(color('\n📝 STEP 2: Creazione contatti per il survey\n', 'blue'));
        console.log('='.repeat(70));
        console.log(`Survey ID: ${SURVEY_ID}`);
        console.log(`Numero contatti: ${CONTACTS.length}\n`);

        const contactsResponse = await httpPostJson(
            `${BASE_URL}/api/surveys/contacts`,
            {
                survey_id: SURVEY_ID,
                contacts: CONTACTS
            },
            accessToken
        );

        const responseData = JSON.parse(contactsResponse.body);

        if (contactsResponse.status === 201) {
            console.log(color('✅ Contatti creati con successo!\n\n', 'green'));
            console.log('Risposta server:');
            console.log(JSON.stringify(responseData, null, 2));
        } else if (contactsResponse.status === 403) {
            console.log(color('⛔ Permesso negato (403)\n\n', 'red'));
            console.log('Il client autenticato non ha il permesso di creare contatti per questo survey.');
            console.log('Dettagli:');
            console.log(JSON.stringify(responseData, null, 2));
        } else if (contactsResponse.status === 422) {
            console.log(color('⚠️  Errore di validazione (422)\n\n', 'yellow'));
            console.log('I dati inviati non sono validi:');
            console.log(JSON.stringify(responseData, null, 2));
        } else if (contactsResponse.status === 404) {
            console.log(color('❌ Survey non trovato (404)\n\n', 'red'));
            console.log('Il survey_id specificato non esiste nel database.');
        } else {
            console.log(color(`❌ Errore HTTP ${contactsResponse.status}\n\n`, 'red'));
            console.log(contactsResponse.body);
        }

        process.exit(contactsResponse.status === 201 ? 0 : 1);

    } catch (error) {
        console.log(color(`❌ Errore: ${error.message}\n`, 'red'));
        process.exit(1);
    }
}

// Esegui script
main();
