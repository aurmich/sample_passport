#!/bin/bash
# Script di installazione PCOV per code coverage

echo "🐄 Super Mucca Coverage Installer 🐄"
echo "===================================="
echo ""
echo "Installing PCOV extension for PHP 8.3..."

sudo apt-get update
sudo apt-get install -y php8.3-pcov

echo ""
echo "Verifying installation..."
php -m | grep pcov

if [ $? -eq 0 ]; then
    echo ""
    echo "✅ PCOV installed successfully!"
    echo ""
    echo "You can now run:"
    echo "  composer coverage        # Full HTML report"
    echo "  composer coverage:text   # Terminal report"
    echo "  composer coverage:check  # Verify 100% coverage"
else
    echo ""
    echo "❌ PCOV installation failed!"
    exit 1
fi
