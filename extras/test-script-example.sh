#!/bin/bash

# Script di esempio per testare tutti e 3 gli script di integrazione
# Questo file mostra come configurare e testare gli script

echo "📋 Test Script Integration - Multi-Language"
echo "============================================="
echo ""

# Leggi credenziali dal file generato
if [ ! -f ".oauth-credentials" ]; then
    echo "❌ File .oauth-credentials non trovato"
    echo "💡 Esegui: php artisan migrate:fresh --seed"
    exit 1
fi

# Parse credenziali
CLIENT_ID=$(grep "CLIENT_ID=" .oauth-credentials | cut -d'=' -f2)
CLIENT_SECRET=$(grep "CLIENT_SECRET=" .oauth-credentials | cut -d'=' -f2)

echo "🔑 Credenziali caricate:"
echo "   CLIENT_ID: $CLIENT_ID"
echo "   CLIENT_SECRET: ${CLIENT_SECRET:0:20}..."
echo ""

# Crea script temporanei con credenziali configurate
echo "📝 Configurazione script temporanei..."

# PHP
sed "s/YOUR_CLIENT_ID_HERE/$CLIENT_ID/g" create_survey_contacts.php | \
sed "s/YOUR_CLIENT_SECRET_HERE/$CLIENT_SECRET/g" > /tmp/test_survey_php.php

# JavaScript
sed "s/YOUR_CLIENT_ID_HERE/$CLIENT_ID/g" create_survey_contacts.js | \
sed "s/YOUR_CLIENT_SECRET_HERE/$CLIENT_SECRET/g" > /tmp/test_survey_js.js

# Python
sed "s/YOUR_CLIENT_ID_HERE/$CLIENT_ID/g" create_survey_contacts.py | \
sed "s/YOUR_CLIENT_SECRET_HERE/$CLIENT_SECRET/g" > /tmp/test_survey_py.py

chmod +x /tmp/test_survey_*.{php,js,py}

echo ""
echo "🧪 Test 1/3: PHP"
echo "─────────────────────────────────────────"
php /tmp/test_survey_php.php
PHP_EXIT=$?

echo ""
echo ""
echo "🧪 Test 2/3: JavaScript (Node.js)"
echo "─────────────────────────────────────────"
node /tmp/test_survey_js.js
JS_EXIT=$?

echo ""
echo ""
echo "🧪 Test 3/3: Python"
echo "─────────────────────────────────────────"
if command -v python3 &> /dev/null; then
    python3 /tmp/test_survey_py.py
    PY_EXIT=$?
else
    echo "⚠️  Python 3 non trovato, salto test"
    PY_EXIT=0
fi

# Riepilogo
echo ""
echo ""
echo "📊 RIEPILOGO TEST"
echo "═══════════════════════════════════════════"
echo "PHP:        $([ $PHP_EXIT -eq 0 ] && echo '✅ PASS' || echo '❌ FAIL')"
echo "JavaScript: $([ $JS_EXIT -eq 0 ] && echo '✅ PASS' || echo '❌ FAIL')"
echo "Python:     $([ $PY_EXIT -eq 0 ] && echo '✅ PASS' || echo '❌ FAIL')"
echo ""

# Cleanup
rm -f /tmp/test_survey_*.{php,js,py}

exit $(( PHP_EXIT + JS_EXIT + PY_EXIT ))
