#!/bin/bash

# Build script for Bookle Theme
# Использование:
#   bash build.sh [dev|production]
#   bash build.sh production  # для production build с минификацией

set -e

# Цвета для вывода
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Определяем окружение (по умолчанию production)
BUILD_ENV="${1:-production}"

echo ""
echo "🏗️  Bookle Theme Build Script"
echo "================================"
echo ""

# Переходим в директорию темы
cd "$(dirname "$0")"

# Проверяем окружение
if [ "$BUILD_ENV" = "production" ]; then
    echo -e "${GREEN}📦 Production Build${NC}"
    echo "   - Минификация CSS: ✅"
    echo "   - Минификация JS: ✅"
    echo "   - Source maps: ❌ (удалены)"
    echo "   - Оптимизация: ✅"
    echo ""
    
    # Проверяем что мы в production окружении
    if [ -f ".env" ]; then
        APP_ENV=$(grep '^APP_ENV=' .env | cut -d'=' -f2)
        if [ "$APP_ENV" != "production" ]; then
            echo -e "${YELLOW}⚠️  Внимание: APP_ENV=$APP_ENV, но запускается production build${NC}"
            echo "   Рекомендуется переключиться на production: bash switch-env.sh production"
            echo ""
        fi
    fi
    
    # Production build
    echo "📝 Компиляция SCSS с минификацией..."
    npm run compile:assets:prod
    
    echo ""
    echo "📝 Минификация JavaScript..."
    npm run minify:js:prod
    
    echo ""
    echo "🧹 Удаление source maps..."
    npm run clean:maps
    
    echo ""
    echo -e "${GREEN}✅ Production build завершен!${NC}"
    echo ""
    echo "📊 Результат:"
    echo "   - CSS минифицирован"
    echo "   - JavaScript минифицирован (theme.min.js)"
    echo "   - Source maps удалены"
    echo "   - Готово к деплою"
    
elif [ "$BUILD_ENV" = "dev" ] || [ "$BUILD_ENV" = "development" ]; then
    echo -e "${GREEN}🔧 Development Build${NC}"
    echo "   - Минификация CSS: ❌"
    echo "   - Source maps: ✅"
    echo "   - Оптимизация: ❌"
    echo ""
    
    # Development build
    echo "📝 Компиляция SCSS (development mode)..."
    npm run build
    
    echo ""
    echo -e "${GREEN}✅ Development build завершен!${NC}"
    echo ""
    echo "📊 Результат:"
    echo "   - CSS не минифицирован (для отладки)"
    echo "   - Source maps созданы"
    
else
    echo -e "${RED}❌ Ошибка: Неверное окружение!${NC}"
    echo ""
    echo "Использование:"
    echo "  bash build.sh [dev|production]"
    echo ""
    echo "Примеры:"
    echo "  bash build.sh production   # Production build с минификацией"
    echo "  bash build.sh dev          # Development build без минификации"
    exit 1
fi

echo ""
echo "📁 Файлы находятся в:"
echo "   - CSS: assets/css/"
echo "   - JS: js/"
echo ""

