#!/usr/bin/env node

/**
 * setup-dev.js - Setup Completo Ambiente Sviluppo (Node.js Version)
 *
 * Equivalente Node.js di setup-dev.sh
 * Esegue: database reset + migrations + seeders + Passport keys
 *
 * Usage:
 *     node setup-dev.js
 */

const { execSync, spawn } = require('child_process');
const fs = require('fs');
const path = require('path');

// ===== COLORS =====

const COLORS = {
    GREEN: '\x1b[0;32m',
    BLUE: '\x1b[0;34m',
    YELLOW: '\x1b[1;33m',
    RED: '\x1b[0;31m',
    NC: '\x1b[0m'
};

// ===== UTILITIES =====

function print(message, color = '') {
    process.stdout.write(`${COLORS[color] || ''}${message}${COLORS.NC}`);
}

function printHeader(message) {
    print(`\n${message}\n`, 'BLUE');
}

function printSuccess(message) {
    print(`${message}\n`, 'GREEN');
}

function printError(message) {
    print(`${message}\n`, 'RED');
}

function printWarning(message) {
    print(`${message}\n`, 'YELLOW');
}

function runCommand(cmd, description, silent = false) {
    try {
        const result = execSync(cmd, {
            encoding: 'utf8',
            stdio: silent ? 'pipe' : 'inherit'
        });
        return { success: true, output: result };
    } catch (error) {
        return { success: false, output: error.message };
    }
}

// ===== SETUP STEPS =====

function checkDependencies() {
    printHeader('📦 Step 1/6: Verifica dipendenze...');

    const dependencies = [
        { cmd: 'php', name: 'PHP 8.3+' },
        { cmd: 'composer', name: 'Composer' },
        { cmd: 'node', name: 'Node.js 18+' }
    ];

    let allOk = true;
    for (const { cmd, name } of dependencies) {
        const result = runCommand(`which ${cmd}`, `Check ${name}`, true);
        if (!result.success) {
            printError(`❌ ${name} non trovato. Installalo prima di continuare.`);
            allOk = false;
        }
    }

    if (allOk) {
        printSuccess('✅ Tutte le dipendenze soddisfatte\n');
    }
    return allOk;
}

function installComposerDeps() {
    const vendorPath = path.join(process.cwd(), 'vendor');

    if (!fs.existsSync(vendorPath)) {
        printHeader('📦 Step 2/6: Installazione dipendenze Composer...');
        const result = runCommand(
            'composer install --no-interaction --prefer-dist',
            'Composer install'
        );
        if (!result.success) {
            printError('❌ Errore installazione dipendenze');
            return false;
        }
        printSuccess('✅ Dipendenze installate\n');
    } else {
        printHeader('📦 Step 2/6: Dipendenze già installate\n');
    }

    return true;
}

function setupEnv() {
    const envFile = path.join(process.cwd(), '.env');

    if (!fs.existsSync(envFile)) {
        printHeader('⚙️  Step 3/6: Configurazione .env...');

        // Copy .env.example
        const result1 = runCommand('cp .env.example .env', 'Copy .env', true);
        // Generate key
        const result2 = runCommand('php artisan key:generate --ansi', 'Generate key');

        if (!result1.success || !result2.success) {
            printError('❌ Errore configurazione .env');
            return false;
        }
        printSuccess('✅ File .env configurato\n');
    } else {
        printHeader('⚙️  Step 3/6: File .env già esistente\n');
    }

    return true;
}

function resetDatabase() {
    printHeader('🗄️  Step 4/6: Reset database e popolamento dati...');
    printWarning('   Questo cancellerà tutti i dati esistenti!\n');

    // Create SQLite databases
    const dbFiles = ['database/database.sqlite', 'database/testing.sqlite'];
    dbFiles.forEach(file => {
        const fullPath = path.join(process.cwd(), file);
        if (!fs.existsSync(fullPath)) {
            fs.writeFileSync(fullPath, '');
        }
    });

    // Run migrations + seeders
    const result = runCommand(
        'php artisan migrate:fresh --seed --force',
        'Database reset'
    );

    if (!result.success) {
        printError('❌ Errore reset database');
        return false;
    }

    printSuccess('✅ Database popolato con successo\n');
    return true;
}

function generatePassportKeys() {
    printHeader('🔐 Step 5/6: Generazione chiavi Passport...');

    const result = runCommand(
        'php artisan passport:keys --force',
        'Passport keys'
    );

    if (!result.success) {
        printError('❌ Errore generazione chiavi');
        return false;
    }

    printSuccess('✅ Chiavi Passport generate\n');
    return true;
}

function verifyCredentials() {
    printHeader('🔑 Step 6/6: Verifica credenziali OAuth...');

    const credFile = path.join(process.cwd(), 'extras/.oauth-credentials');
    if (fs.existsSync(credFile)) {
        printSuccess('✅ Credenziali OAuth generate:');
        const content = fs.readFileSync(credFile, 'utf8');
        content.split('\n').forEach(line => {
            if (line.trim() && !line.startsWith('#')) {
                print(`   ${line}\n`);
            }
        });
        print('\n');
    } else {
        printError('❌ File extras/.oauth-credentials non trovato');
        return false;
    }

    return true;
}

function showSummary() {
    print('\n', 'BLUE');
    print('╔═══════════════════════════════════════════════════════════════╗\n', 'BLUE');
    print('║                                                               ║\n', 'BLUE');
    print('║   ✅ SETUP COMPLETATO CON SUCCESSO!                           ║\n', 'BLUE');
    print('║                                                               ║\n', 'BLUE');
    print('╚═══════════════════════════════════════════════════════════════╝\n', 'BLUE');
    print('\n');

    printSuccess('📊 Database popolato con:');

    // Execute tinker to get counts
    const tinkerCmd = `echo 'Users: ' . App\\Models\\User::count() . PHP_EOL . 'Customers: ' . App\\Models\\Customer::count() . PHP_EOL . 'Surveys: ' . App\\Models\\Survey::count() . PHP_EOL;`;
    const result = runCommand(
        `php artisan tinker --execute "${tinkerCmd}"`,
        'Get counts',
        true
    );

    if (result.success) {
        result.output.split('\n').forEach(line => {
            if (line.trim()) {
                print(`   ${line}\n`);
            }
        });
    }

    print('\n');
    printHeader('🚀 Prossimi passi:');
    print('\n');
    printWarning('1. Avvia il server Laravel:');
    printSuccess('   php artisan serve\n');
    print('\n');
    printWarning('2. In un altro terminale, testa l\'API:');
    printSuccess('   php extras/create_survey_contacts.php');
    printSuccess('   node extras/create_survey_contacts.js');
    printSuccess('   python3 extras/create_survey_contacts.py\n');
    print('\n');
    printWarning('3. Per sviluppo completo:');
    printSuccess('   composer dev\n');
    print('\n');
    printHeader('📚 Documentazione:');
    printSuccess('   docs/README.md - Panoramica progetto');
    printSuccess('   docs/INSTALLATION.md - Guida completa\n');
    print('\n');
    printSuccess('Buon lavoro! 🎉\n');
}

// ===== MAIN =====

async function main() {
    print('\n', 'BLUE');
    print('╔═══════════════════════════════════════════════════════════════╗\n', 'BLUE');
    print('║                                                               ║\n', 'BLUE');
    print('║   🚀 SETUP AMBIENTE SVILUPPO - PassportTest                   ║\n', 'BLUE');
    print('║   Node.js Version                                             ║\n', 'BLUE');
    print('║                                                               ║\n', 'BLUE');
    print('╚═══════════════════════════════════════════════════════════════╝\n', 'BLUE');
    print('\n');

    const steps = [
        checkDependencies,
        installComposerDeps,
        setupEnv,
        resetDatabase,
        generatePassportKeys,
        verifyCredentials
    ];

    for (const step of steps) {
        if (!step()) {
            printError('\n❌ Setup fallito!');
            process.exit(1);
        }
    }

    showSummary();
}

main();
