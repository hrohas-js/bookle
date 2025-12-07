#!/bin/bash

# Скрипт для установки Composer с использованием PHP из MAMP
# Использование: bash install-composer.sh

set -e

echo "🔍 Поиск PHP в MAMP..."

# Находим последнюю версию PHP в MAMP
MAMP_PHP_PATH=""
for php_version in php8.3.14 php8.2.26 php8.1.31 php7.4.33; do
    if [ -f "/Applications/MAMP/bin/php/${php_version}/bin/php" ]; then
        MAMP_PHP_PATH="/Applications/MAMP/bin/php/${php_version}/bin/php"
        echo "✅ Найден PHP: ${MAMP_PHP_PATH}"
        break
    fi
done

# Если не нашли, пробуем через симлинк
if [ -z "$MAMP_PHP_PATH" ]; then
    if [ -f "/Applications/MAMP/bin/php/php" ]; then
        MAMP_PHP_PATH="/Applications/MAMP/bin/php/php"
        echo "✅ Найден PHP через симлинк: ${MAMP_PHP_PATH}"
    fi
fi

if [ -z "$MAMP_PHP_PATH" ]; then
    echo "❌ PHP не найден в MAMP!"
    echo "Попробуйте установить Composer через Homebrew:"
    echo "  brew install composer"
    exit 1
fi

# Проверяем версию PHP
echo ""
echo "📋 Версия PHP:"
$MAMP_PHP_PATH -v | head -1

echo ""
echo "📥 Скачивание Composer..."

# Переходим в директорию темы
cd "$(dirname "$0")"

# Скачиваем установщик Composer
$MAMP_PHP_PATH -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"

# Устанавлием Composer локально
echo ""
echo "⚙️  Установка Composer..."
$MAMP_PHP_PATH composer-setup.php

# Удаляем установщик
$MAMP_PHP_PATH -r "unlink('composer-setup.php');"

echo ""
echo "✅ Composer установлен локально!"
echo ""
echo "📦 Установка зависимостей темы..."
$MAMP_PHP_PATH composer.phar install

echo ""
echo "🎉 Готово!"
echo ""
echo "💡 Для использования Composer в будущем:"
echo "   $MAMP_PHP_PATH composer.phar install"
echo "   $MAMP_PHP_PATH composer.phar update"
echo ""
echo "   Или создайте алиас в ~/.zshrc:"
echo "   alias composer='$MAMP_PHP_PATH $(pwd)/composer.phar'"

