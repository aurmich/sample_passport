#!/usr/bin/env python3

"""
setup-dev.py - Setup Completo Ambiente Sviluppo (Python Version)

Equivalente Python di setup-dev.sh
Esegue: database reset + migrations + seeders + Passport keys

Usage:
    python3 setup-dev.py
"""

import subprocess
import sys
from pathlib import Path
from typing import List, Tuple


class Colors:
    """ANSI colors for terminal output"""
    GREEN = '\033[0;32m'
    BLUE = '\033[0;34m'
    YELLOW = '\033[1;33m'
    RED = '\033[0;31m'
    NC = '\033[0m'  # No Color


def run_command(cmd: List[str], description: str, check: bool = True) -> Tuple[int, str]:
    """Execute shell command and return status"""
    try:
        result = subprocess.run(
            cmd,
            check=check,
            capture_output=True,
            text=True
        )
        return result.returncode, result.stdout + result.stderr
    except subprocess.CalledProcessError as e:
        return e.returncode, e.stderr


def print_header(message: str) -> None:
    """Print colored header"""
    print(f"\n{Colors.BLUE}{message}{Colors.NC}")


def print_success(message: str) -> None:
    """Print success message"""
    print(f"{Colors.GREEN}{message}{Colors.NC}")


def print_error(message: str) -> None:
    """Print error message"""
    print(f"{Colors.RED}{message}{Colors.NC}")


def print_warning(message: str) -> None:
    """Print warning message"""
    print(f"{Colors.YELLOW}{message}{Colors.NC}")


def check_dependencies() -> bool:
    """Verify required dependencies"""
    print_header("📦 Step 1/6: Verifica dipendenze...")

    dependencies = [
        ('php', 'PHP 8.3+'),
        ('composer', 'Composer'),
        ('node', 'Node.js 18+')
    ]

    all_ok = True
    for cmd, name in dependencies:
        code, _ = run_command(['which', cmd], f"Check {name}", check=False)
        if code != 0:
            print_error(f"❌ {name} non trovato. Installalo prima di continuare.")
            all_ok = False

    if all_ok:
        print_success("✅ Tutte le dipendenze soddisfatte\n")
    return all_ok


def install_composer_deps() -> bool:
    """Install Composer dependencies if needed"""
    vendor_path = Path('vendor')

    if not vendor_path.exists():
        print_header("📦 Step 2/6: Installazione dipendenze Composer...")
        code, output = run_command(
            ['composer', 'install', '--no-interaction', '--prefer-dist'],
            "Composer install"
        )
        if code != 0:
            print_error("❌ Errore installazione dipendenze")
            return False
        print_success("✅ Dipendenze installate\n")
    else:
        print_header("📦 Step 2/6: Dipendenze già installate\n")

    return True


def setup_env() -> bool:
    """Setup .env file"""
    env_file = Path('.env')

    if not env_file.exists():
        print_header("⚙️  Step 3/6: Configurazione .env...")

        # Copy .env.example
        code1, _ = run_command(['cp', '.env.example', '.env'], "Copy .env")
        # Generate key
        code2, _ = run_command(['php', 'artisan', 'key:generate', '--ansi'], "Generate key")

        if code1 != 0 or code2 != 0:
            print_error("❌ Errore configurazione .env")
            return False
        print_success("✅ File .env configurato\n")
    else:
        print_header("⚙️  Step 3/6: File .env già esistente\n")

    return True


def reset_database() -> bool:
    """Reset database + migrations + seeders"""
    print_header("🗄️  Step 4/6: Reset database e popolamento dati...")
    print_warning("   Questo cancellerà tutti i dati esistenti!\n")

    # Create SQLite databases
    db_files = ['database/database.sqlite', 'database/testing.sqlite']
    for db_file in db_files:
        Path(db_file).touch()

    # Run migrations + seeders
    code, output = run_command(
        ['php', 'artisan', 'migrate:fresh', '--seed', '--force'],
        "Database reset"
    )

    if code != 0:
        print_error("❌ Errore reset database")
        print(output)
        return False

    print_success("✅ Database popolato con successo\n")
    return True


def generate_passport_keys() -> bool:
    """Generate Passport encryption keys"""
    print_header("🔐 Step 5/6: Generazione chiavi Passport...")

    code, _ = run_command(
        ['php', 'artisan', 'passport:keys', '--force'],
        "Passport keys"
    )

    if code != 0:
        print_error("❌ Errore generazione chiavi")
        return False

    print_success("✅ Chiavi Passport generate\n")
    return True


def verify_credentials() -> bool:
    """Verify OAuth credentials file"""
    print_header("🔑 Step 6/6: Verifica credenziali OAuth...")

    cred_file = Path('extras/.oauth-credentials')
    if cred_file.exists():
        print_success("✅ Credenziali OAuth generate:")
        with open(cred_file, 'r') as f:
            for line in f:
                if line.strip() and not line.startswith('#'):
                    print(f"   {line.strip()}")
        print()
    else:
        print_error("❌ File extras/.oauth-credentials non trovato")
        return False

    return True


def show_summary() -> None:
    """Show final summary"""
    print(f"\n{Colors.BLUE}")
    print("╔═══════════════════════════════════════════════════════════════╗")
    print("║                                                               ║")
    print("║   ✅ SETUP COMPLETATO CON SUCCESSO!                           ║")
    print("║                                                               ║")
    print("╚═══════════════════════════════════════════════════════════════╝")
    print(f"{Colors.NC}\n")

    print(f"{Colors.GREEN}📊 Database popolato con:{Colors.NC}")

    # Execute tinker to get counts
    tinker_cmd = "echo 'Users: ' . App\\Models\\User::count() . PHP_EOL . 'Customers: ' . App\\Models\\Customer::count() . PHP_EOL . 'Surveys: ' . App\\Models\\Survey::count() . PHP_EOL;"
    code, output = run_command(
        ['php', 'artisan', 'tinker', '--execute', tinker_cmd],
        "Get counts",
        check=False
    )

    if code == 0:
        for line in output.split('\n'):
            if line.strip():
                print(f"   {line}")

    print(f"\n{Colors.BLUE}🚀 Prossimi passi:{Colors.NC}\n")
    print(f"{Colors.YELLOW}1. Avvia il server Laravel:{Colors.NC}")
    print(f"   {Colors.GREEN}php artisan serve{Colors.NC}\n")
    print(f"{Colors.YELLOW}2. In un altro terminale, testa l'API:{Colors.NC}")
    print(f"   {Colors.GREEN}php extras/create_survey_contacts.php{Colors.NC}")
    print(f"   {Colors.GREEN}node extras/create_survey_contacts.js{Colors.NC}")
    print(f"   {Colors.GREEN}python3 extras/create_survey_contacts.py{Colors.NC}\n")
    print(f"{Colors.YELLOW}3. Per sviluppo completo:{Colors.NC}")
    print(f"   {Colors.GREEN}composer dev{Colors.NC}\n")
    print(f"{Colors.BLUE}📚 Documentazione:{Colors.NC}")
    print(f"   {Colors.GREEN}docs/README.md{Colors.NC} - Panoramica progetto")
    print(f"   {Colors.GREEN}docs/INSTALLATION.md{Colors.NC} - Guida completa\n")
    print(f"{Colors.GREEN}Buon lavoro! 🎉{Colors.NC}\n")


def main() -> int:
    """Main entry point"""
    print(f"{Colors.BLUE}")
    print("╔═══════════════════════════════════════════════════════════════╗")
    print("║                                                               ║")
    print("║   🚀 SETUP AMBIENTE SVILUPPO - PassportTest                   ║")
    print("║   Python Version                                              ║")
    print("║                                                               ║")
    print("╚═══════════════════════════════════════════════════════════════╝")
    print(f"{Colors.NC}\n")

    steps = [
        check_dependencies,
        install_composer_deps,
        setup_env,
        reset_database,
        generate_passport_keys,
        verify_credentials
    ]

    for step in steps:
        if not step():
            print_error("\n❌ Setup fallito!")
            return 1

    show_summary()
    return 0


if __name__ == '__main__':
    sys.exit(main())
