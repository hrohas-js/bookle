#!/bin/bash

# Скрипт для переключения между окружениями
# Использование: bash switch-env.sh [development|staging|production]

set -e

ENV_TYPE="${1:-development}"

# Проверяем что указано правильное окружение
if [[ ! "$ENV_TYPE" =~ ^(development|staging|production)$ ]]; then
    echo "❌ Ошибка: Неверное окружение!"
    echo ""
    echo "Использование: bash switch-env.sh [development|staging|production]"
    echo ""
    echo "Примеры:"
    echo "  bash switch-env.sh development"
    echo "  bash switch-env.sh staging"
    echo "  bash switch-env.sh production"
    exit 1
fi

# Путь к .env файлам
THEME_DIR="$(cd "$(dirname "$0")" && pwd)"
ENV_FILE="${THEME_DIR}/.env"
ENV_TARGET="${THEME_DIR}/.env.${ENV_TYPE}"

# Проверяем существование целевого файла
if [ ! -f "$ENV_TARGET" ]; then
    echo "❌ Файл окружения не найден: $ENV_TARGET"
    echo ""
    echo "Доступные окружения:"
    ls -1 "${THEME_DIR}"/.env.* 2>/dev/null | sed 's/.*\.env\./  - /' || echo "  (нет файлов окружения)"
    exit 1
fi

# Создаем резервную копию текущего .env
if [ -f "$ENV_FILE" ]; then
    BACKUP_FILE="${ENV_FILE}.backup.$(date +%Y%m%d_%H%M%S)"
    cp "$ENV_FILE" "$BACKUP_FILE"
    echo "📦 Создана резервная копия: $(basename $BACKUP_FILE)"
fi

# Копируем целевой файл в .env
cp "$ENV_TARGET" "$ENV_FILE"

echo ""
echo "✅ Окружение переключено на: $ENV_TYPE"
echo ""
echo "📋 Текущие настройки:"
echo "   APP_ENV: $(grep '^APP_ENV=' "$ENV_FILE" | cut -d'=' -f2)"
echo "   WP_DEBUG: $(grep '^WP_DEBUG=' "$ENV_FILE" | cut -d'=' -f2)"
echo "   DISALLOW_FILE_EDIT: $(grep '^DISALLOW_FILE_EDIT=' "$ENV_FILE" | cut -d'=' -f2)"
echo "   MINIFY_ASSETS: $(grep '^MINIFY_ASSETS=' "$ENV_FILE" | cut -d'=' -f2)"
echo ""
echo "⚠️  ВАЖНО:"
echo "   1. Проверьте настройки в .env файле"
echo "   2. Обновите WP_HOME и WP_SITEURL если нужно"
echo "   3. Для production убедитесь что все настройки безопасности включены"
echo "   4. Перезапустите сервер если нужно"
echo ""

