#!/bin/bash
# Quick Quality Check Script

echo "=== 🔍 QUICK QUALITY CHECK ==="
echo ""

echo "✅ Tests..."
php artisan test --compact | tail -4
echo ""

echo "✅ Style..."
./vendor/bin/pint --test 2>&1 | tail -2
echo ""

echo "✅ Syntax..."
./vendor/bin/parallel-lint app tests routes 2>&1 | tail -2
echo ""

echo "✅ Security..."
composer audit 2>&1 | tail -2
echo ""

echo "=== ✅ QUALITY CHECK COMPLETE ==="
