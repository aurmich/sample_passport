#!/bin/bash

#
# setup-dev.sh - Setup completo ambiente sviluppo
#
# Questo script:
# 1. Resetta il database SQLite
# 2. Esegue le migrations
# 3. Popola il database con i seeders
# 4. Genera le chiavi Passport
# 5. Salva le credenziali OAuth in extras/.oauth-credentials
# 6. Avvia il server Laravel in background
#
# Utilizzo:
#   ./setup-dev.sh
#
# Dopo il setup, puoi testare l'API con:
#   node extras/create_survey_contacts.js
#

set -e  # Exit on error

# Colori
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

echo -e "${BLUE}"
echo "╔═══════════════════════════════════════════════════════════════╗"
echo "║                                                               ║"
echo "║   🚀 SETUP AMBIENTE SVILUPPO - PassportTest                   ║"
echo "║                                                               ║"
echo "╚═══════════════════════════════════════════════════════════════╝"
echo -e "${NC}\n"

# Step 1: Verifica dipendenze
echo -e "${BLUE}📦 Step 1/6: Verifica dipendenze...${NC}"
if ! command -v php &> /dev/null; then
    echo -e "${RED}❌ PHP non trovato. Installa PHP 8.3+${NC}"
    exit 1
fi

if ! command -v composer &> /dev/null; then
    echo -e "${RED}❌ Composer non trovato. Installa Composer${NC}"
    exit 1
fi

if ! command -v node &> /dev/null; then
    echo -e "${RED}❌ Node.js non trovato. Installa Node.js 18+${NC}"
    exit 1
fi

echo -e "${GREEN}✅ Tutte le dipendenze soddisfatte${NC}\n"

# Step 2: Installa dipendenze Composer (se necessario)
if [ ! -d "vendor" ]; then
    echo -e "${BLUE}📦 Step 2/6: Installazione dipendenze Composer...${NC}"
    composer install --no-interaction --prefer-dist
    echo -e "${GREEN}✅ Dipendenze installate${NC}\n"
else
    echo -e "${BLUE}📦 Step 2/6: Dipendenze già installate${NC}\n"
fi

# Step 3: Setup file .env
if [ ! -f ".env" ]; then
    echo -e "${BLUE}⚙️  Step 3/6: Configurazione .env...${NC}"
    cp .env.example .env
    php artisan key:generate --ansi
    echo -e "${GREEN}✅ File .env configurato${NC}\n"
else
    echo -e "${BLUE}⚙️  Step 3/6: File .env già esistente${NC}\n"
fi

# Step 4: Reset database + migrations + seeders
echo -e "${BLUE}🗄️  Step 4/6: Reset database e popolamento dati...${NC}"
echo -e "${YELLOW}   Questo cancellerà tutti i dati esistenti!${NC}\n"

# Crea database SQLite se non esiste
touch database/database.sqlite
touch database/testing.sqlite

# Reset database + seeders
php artisan migrate:fresh --seed --force

echo -e "${GREEN}✅ Database popolato con successo${NC}\n"

# Step 5: Genera chiavi Passport
echo -e "${BLUE}🔐 Step 5/6: Generazione chiavi Passport...${NC}"
php artisan passport:keys --force
echo -e "${GREEN}✅ Chiavi Passport generate${NC}\n"

# Step 6: Verifica credenziali OAuth
echo -e "${BLUE}🔑 Step 6/6: Verifica credenziali OAuth...${NC}"
if [ -f "extras/.oauth-credentials" ]; then
    echo -e "${GREEN}✅ Credenziali OAuth generate:${NC}"
    cat extras/.oauth-credentials | grep -E "CLIENT_ID|CLIENT_SECRET|BASE_URL"
    echo ""
else
    echo -e "${RED}❌ File extras/.oauth-credentials non trovato${NC}"
    exit 1
fi

# Riepilogo finale
echo -e "${BLUE}"
echo "╔═══════════════════════════════════════════════════════════════╗"
echo "║                                                               ║"
echo "║   ✅ SETUP COMPLETATO CON SUCCESSO!                           ║"
echo "║                                                               ║"
echo "╚═══════════════════════════════════════════════════════════════╝"
echo -e "${NC}\n"

echo -e "${GREEN}📊 Database popolato con:${NC}"
php artisan tinker --execute="
echo '   👤 Users: ' . App\Models\User::count() . PHP_EOL;
echo '   🏢 Customers: ' . App\Models\Customer::count() . PHP_EOL;
echo '   🔐 Client OAuth: ' . App\Models\Client::count() . PHP_EOL;
echo '   📋 Surveys: ' . App\Models\Survey::count() . PHP_EOL;
echo '   📝 Contacts: ' . App\Models\Contact::count() . PHP_EOL;
"

echo ""
echo -e "${BLUE}🚀 Prossimi passi:${NC}"
echo ""
echo -e "${YELLOW}1. Avvia il server Laravel:${NC}"
echo -e "   ${GREEN}php artisan serve${NC}"
echo ""
echo -e "${YELLOW}2. In un altro terminale, testa l'API:${NC}"
echo -e "   ${GREEN}node extras/create_survey_contacts.js${NC}"
echo ""
echo -e "${YELLOW}   Oppure con PHP:${NC}"
echo -e "   ${GREEN}php extras/create_survey_contacts.php${NC}"
echo ""
echo -e "${YELLOW}   Oppure con Python:${NC}"
echo -e "   ${GREEN}python3 extras/create_survey_contacts.py${NC}"
echo ""
echo -e "${YELLOW}3. Per sviluppo completo (server + queue + logs + vite):${NC}"
echo -e "   ${GREEN}composer dev${NC}"
echo ""
echo -e "${BLUE}📚 Documentazione:${NC}"
echo -e "   ${GREEN}docs/README.md${NC} - Panoramica progetto"
echo -e "   ${GREEN}docs/api-testing.md${NC} - Test API"
echo -e "   ${GREEN}docs/INSTALLATION.md${NC} - Guida completa"
echo ""
echo -e "${GREEN}Buon lavoro! 🎉${NC}\n"
