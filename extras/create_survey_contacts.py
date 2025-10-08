#!/usr/bin/env python3

"""
===============================================================================
Survey Contacts API Integration Example - Python
===============================================================================

OAuth2 Client Credentials Grant (server-to-server authentication)

SETUP:
1. Install dependencies: pip install requests
2. Sostituisci CLIENT_ID e CLIENT_SECRET con le tue credenziali OAuth
3. Esegui: python3 create_survey_contacts.py

PRINCIPLES: DRY, KISS, SOLID, Robust Error Handling
===============================================================================
"""

import json
import sys
from typing import Dict, Any, Optional
import requests

# ===== CONFIGURAZIONE =====
# ⚠️ SOSTITUISCI CON LE TUE CREDENZIALI OAUTH2
# Credenziali aggiornate: 2025-10-08
CLIENT_ID = "0199c502-2223-73f9-acf2-5e3706677c0e"
CLIENT_SECRET = "Cu52xDsimAMSpfZ5eD99grziLMqKqxkD51AecXuE"
BASE_URL = "http://127.0.0.1:8000"
CONFIG = {
    'CLIENT_ID': CLIENT_ID,
    'CLIENT_SECRET': CLIENT_SECRET,
    'BASE_URL': BASE_URL,
    'SURVEY_ID': 1,
}

# ===== DATI DEL SURVEY =====
CONTACTS = [
    {
        'name': 'Mario Rossi',
        'email': 'mario.rossi@example.com',
        'phone': '+39 123 456 7890',
        'data': {'age': 35, 'city': 'Milano'}
    },
    {
        'name': 'Luigi Verdi',
        'email': 'luigi.verdi@example.com',
        'phone': '+39 098 765 4321',
        'data': {'age': 28, 'city': 'Roma'}
    },
    {
        'name': 'Anna Bianchi',
        'email': 'anna.bianchi@example.com',
        'data': {'age': 42, 'city': 'Torino'}
    }
]

# ===== HTTP CLIENT (DRY Principle) =====

class HttpResponse:
    """Response container (SOLID: Single Responsibility)"""
    def __init__(self, status: int, body: str):
        self.status = status
        self.body = body
        self.data = json.loads(body) if body else None


def http_post(
    url: str,
    data: Dict[str, Any],
    token: Optional[str] = None,
    is_json: bool = False
) -> HttpResponse:
    """
    Unified HTTP POST implementation (DRY Principle)
    """
    headers = {'Accept': 'application/json'}

    if is_json:
        headers['Content-Type'] = 'application/json'
        response = requests.post(url, json=data, headers={
            **headers,
            **({'Authorization': f'Bearer {token}'} if token else {})
        })
    else:
        response = requests.post(url, data=data, headers={
            **headers,
            **(({'Authorization': f'Bearer {token}'} if token else {}))
        })

    return HttpResponse(response.status_code, response.text)


# ===== TERMINAL OUTPUT (KISS Principle) =====

class Colors:
    GREEN = '\033[32m'
    RED = '\033[31m'
    YELLOW = '\033[33m'
    BLUE = '\033[34m'
    RESET = '\033[0m'


def out(message: str, color: str = '') -> None:
    """Print colored output"""
    colors_map = {
        'green': Colors.GREEN,
        'red': Colors.RED,
        'yellow': Colors.YELLOW,
        'blue': Colors.BLUE,
    }
    color_code = colors_map.get(color, '')
    print(f'{color_code}{message}{Colors.RESET}', end='')


# ===== BUSINESS LOGIC (Single Responsibility) =====

def get_access_token() -> str:
    """Step 1: Ottieni OAuth2 Access Token"""
    out('\n🔐 STEP 1: Ottenimento Access Token\n', 'blue')
    out('=' * 70 + '\n')

    response = http_post(
        f"{CONFIG['BASE_URL']}/oauth/token",
        {
            'grant_type': 'client_credentials',
            'client_id': CONFIG['CLIENT_ID'],
            'client_secret': CONFIG['CLIENT_SECRET'],
            'scope': ''
        }
    )

    if response.status != 200:
        out(f"❌ Errore HTTP {response.status}\n", 'red')
        out(response.body + '\n')
        sys.exit(1)

    if not response.data or 'access_token' not in response.data:
        out('❌ Risposta token non valida\n', 'red')
        sys.exit(1)

    out('✅ Token ottenuto\n', 'green')
    out(f"   Type: {response.data['token_type']}\n")
    out(f"   Expires: {response.data['expires_in']}s\n")
    out(f"   Token: {response.data['access_token'][:40]}...\n")

    return response.data['access_token']


def create_survey_contacts(token: str) -> None:
    """Step 2: Crea contatti per il survey"""
    out('\n📝 STEP 2: Creazione Contatti\n', 'blue')
    out('=' * 70 + '\n')
    out(f"Survey ID: {CONFIG['SURVEY_ID']}\n")
    out(f"Contatti: {len(CONTACTS)}\n\n")

    response = http_post(
        f"{CONFIG['BASE_URL']}/api/surveys/contacts",
        {
            'survey_id': CONFIG['SURVEY_ID'],
            'contacts': CONTACTS
        },
        token,
        is_json=True
    )

    # Response handlers (Open/Closed Principle)
    handlers = {
        201: lambda: handle_success(response.data),
        403: lambda: handle_forbidden(response.data),
        404: lambda: handle_not_found(),
        422: lambda: handle_validation_error(response.data),
    }

    handler = handlers.get(response.status, lambda: handle_error(response))
    handler()


# ===== RESPONSE HANDLERS (Open/Closed Principle) =====

def handle_success(data: Dict[str, Any]) -> None:
    out('✅ Contatti creati con successo!\n\n', 'green')
    out('Risposta:\n')
    out(json.dumps(data, indent=2, ensure_ascii=False) + '\n')
    sys.exit(0)


def handle_forbidden(data: Dict[str, Any]) -> None:
    out('⛔ Permesso negato (403)\n\n', 'red')
    out('Dettagli:\n')
    out(json.dumps(data, indent=2, ensure_ascii=False) + '\n')
    sys.exit(1)


def handle_not_found() -> None:
    out('❌ Survey non trovato (404)\n', 'red')
    sys.exit(1)


def handle_validation_error(data: Dict[str, Any]) -> None:
    out('⚠️  Errore validazione (422)\n\n', 'yellow')
    out('Dettagli:\n')
    out(json.dumps(data, indent=2, ensure_ascii=False) + '\n')
    sys.exit(1)


def handle_error(response: HttpResponse) -> None:
    out(f'❌ Errore HTTP {response.status}\n', 'red')
    out(response.body + '\n')
    sys.exit(1)


# ===== MAIN EXECUTION =====

def main() -> None:
    try:
        out('\n🚀 Survey Contacts API Integration\n', 'blue')
        out(f"Client ID: {CONFIG['CLIENT_ID'][:20]}...\n")
        out(f"Base URL: {CONFIG['BASE_URL']}\n")

        token = get_access_token()
        create_survey_contacts(token)
    except Exception as e:
        out(f'\n❌ Fatal Error: {e}\n', 'red')
        sys.exit(1)


if __name__ == '__main__':
    main()
