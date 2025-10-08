#!/usr/bin/env python3

"""
create_survey_contacts.py

Script Python per integrare l'API Survey/Contacts con OAuth2 Client Credentials.

Requisiti:
    pip install requests

Utilizzo:
    1. Configura CLIENT_ID e CLIENT_SECRET qui sotto
    2. Esegui: python3 create_survey_contacts.py

Server-to-Server authentication usando OAuth2 Client Credentials Grant.
"""

import json
import sys
import requests

# ===== CONFIGURAZIONE =====
# ⚠️ IMPORTANTE: Sostituisci questi valori con le tue credenziali OAuth2
#
# Per ottenere le credenziali:
# 1. Esegui: php artisan migrate:fresh --seed
# 2. Le credenziali verranno mostrate nell'output del seeder
# 3. Oppure leggi il file: extras/.oauth-credentials (generato automaticamente)
#
# Esempio credenziali (da .oauth-credentials dopo il seeding):
# CLIENT_ID: 0199c296-68d8-710a-a65a-ff4d3e749e42
# CLIENT_SECRET: tT5KZn6xYm5sM87JWfQBNxEgruZjUZ5IE8qmW0Ks

CLIENT_ID = 'YOUR_CLIENT_ID_HERE'
CLIENT_SECRET = 'YOUR_CLIENT_SECRET_HERE'
BASE_URL = 'http://127.0.0.1:8000'

# Dati da inviare
SURVEY_ID = 1  # ID del survey (deve appartenere al client OAuth)
CONTACTS = [
    {
        'name': 'Mario Rossi',
        'email': 'mario.rossi@example.com',
        'phone': '+39 123 456 7890',
        'data': {
            'age': 35,
            'city': 'Milano'
        }
    },
    {
        'name': 'Luigi Verdi',
        'email': 'luigi.verdi@example.com',
        'phone': '+39 098 765 4321',
        'data': {
            'age': 28,
            'city': 'Roma'
        }
    },
    {
        'name': 'Anna Bianchi',
        'email': 'anna.bianchi@example.com',
        'data': {
            'age': 42,
            'city': 'Torino'
        }
    }
]

# ===== COLORI TERMINALE =====
class Colors:
    GREEN = '\033[32m'
    RED = '\033[31m'
    YELLOW = '\033[33m'
    BLUE = '\033[34m'
    RESET = '\033[0m'

def color(text: str, color_name: str) -> str:
    """Colora il testo per il terminale"""
    colors_map = {
        'green': Colors.GREEN,
        'red': Colors.RED,
        'yellow': Colors.YELLOW,
        'blue': Colors.BLUE,
    }
    color_code = colors_map.get(color_name, '')
    return f"{color_code}{text}{Colors.RESET}"

# ===== HTTP HELPERS =====

def http_post_form(url: str, data: dict) -> tuple[int, str]:
    """Esegue una richiesta POST con form-urlencoded"""
    response = requests.post(
        url,
        data=data,
        headers={'Accept': 'application/json'}
    )
    return response.status_code, response.text

def http_post_json(url: str, data: dict, token: str) -> tuple[int, str]:
    """Esegue una richiesta POST con JSON"""
    response = requests.post(
        url,
        json=data,
        headers={
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'Authorization': f'Bearer {token}'
        }
    )
    return response.status_code, response.text

# ===== MAIN =====

def main():
    try:
        # ===== STEP 1: OTTIENI TOKEN =====
        print(color('\n🔐 STEP 1: Ottenimento access token via Client Credentials\n', 'blue'))
        print('=' * 70)

        status, body = http_post_form(
            f'{BASE_URL}/oauth/token',
            {
                'grant_type': 'client_credentials',
                'client_id': CLIENT_ID,
                'client_secret': CLIENT_SECRET,
                'scope': ''
            }
        )

        if status != 200:
            print(color(f'❌ Errore HTTP {status}:\n', 'red'))
            print(body)
            sys.exit(1)

        token_data = json.loads(body)

        if 'access_token' not in token_data:
            print(color('❌ Risposta token inattesa:\n', 'red'))
            print(body)
            sys.exit(1)

        access_token = token_data['access_token']
        expires_in = token_data.get('expires_in', 'N/A')

        print(color('✅ Token ottenuto con successo!\n', 'green'))
        print(f'   Token Type: {token_data["token_type"]}')
        print(f'   Expires In: {expires_in} secondi')
        print(f'   Access Token: {access_token[:50]}...')

        # ===== STEP 2: INVIA CONTATTI =====
        print(color('\n📝 STEP 2: Creazione contatti per il survey\n', 'blue'))
        print('=' * 70)
        print(f'Survey ID: {SURVEY_ID}')
        print(f'Numero contatti: {len(CONTACTS)}\n')

        status, body = http_post_json(
            f'{BASE_URL}/api/surveys/contacts',
            {
                'survey_id': SURVEY_ID,
                'contacts': CONTACTS
            },
            access_token
        )

        response_data = json.loads(body)

        if status == 201:
            print(color('✅ Contatti creati con successo!\n\n', 'green'))
            print('Risposta server:')
            print(json.dumps(response_data, indent=2, ensure_ascii=False))
        elif status == 403:
            print(color('⛔ Permesso negato (403)\n\n', 'red'))
            print('Il client autenticato non ha il permesso di creare contatti per questo survey.')
            print('Dettagli:')
            print(json.dumps(response_data, indent=2, ensure_ascii=False))
        elif status == 422:
            print(color('⚠️  Errore di validazione (422)\n\n', 'yellow'))
            print('I dati inviati non sono validi:')
            print(json.dumps(response_data, indent=2, ensure_ascii=False))
        elif status == 404:
            print(color('❌ Survey non trovato (404)\n\n', 'red'))
            print('Il survey_id specificato non esiste nel database.')
        else:
            print(color(f'❌ Errore HTTP {status}\n\n', 'red'))
            print(body)

        sys.exit(0 if status == 201 else 1)

    except requests.exceptions.RequestException as e:
        print(color(f'❌ Errore HTTP: {e}\n', 'red'))
        sys.exit(1)
    except Exception as e:
        print(color(f'❌ Errore: {e}\n', 'red'))
        sys.exit(1)

if __name__ == '__main__':
    main()
