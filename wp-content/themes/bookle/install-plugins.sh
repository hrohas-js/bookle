#!/bin/bash

# ============================================
# Скрипт автоматической установки плагинов для темы Bookle
# ============================================

set -e

# Цвета для вывода
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Путь к директории темы
THEME_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
WP_ROOT="$(cd "$THEME_DIR/../../.." && pwd)"
PLUGINS_JSON="$THEME_DIR/plugins.json"

echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}Установка плагинов для темы Bookle${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""

# Проверка наличия WP-CLI
if ! command -v wp &> /dev/null; then
    echo -e "${RED}❌ WP-CLI не найден!${NC}"
    echo ""
    echo "Установите WP-CLI:"
    echo "  curl -O https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar"
    echo "  chmod +x wp-cli.phar"
    echo "  sudo mv wp-cli.phar /usr/local/bin/wp"
    echo ""
    echo "Или используйте PHP скрипт: php install-plugins.php"
    exit 1
fi

# Проверка, что мы в директории WordPress
if [ ! -f "$WP_ROOT/wp-config.php" ] && [ ! -f "$WP_ROOT/wp-config-sample.php" ]; then
    echo -e "${RED}❌ WordPress не найден в $WP_ROOT${NC}"
    echo "Убедитесь, что скрипт запускается из директории темы внутри WordPress"
    exit 1
fi

# Переход в корень WordPress
cd "$WP_ROOT"

echo -e "${GREEN}✓ WP-CLI найден${NC}"
echo -e "${GREEN}✓ WordPress найден в: $WP_ROOT${NC}"
echo ""

# Функция для установки плагина из WordPress.org
install_plugin_from_wp_org() {
    local slug=$1
    local name=$2
    
    echo -e "${BLUE}📦 Устанавливаю $name ($slug)...${NC}"
    
    if wp plugin is-installed "$slug" --allow-root 2>/dev/null; then
        echo -e "${YELLOW}  ⚠ Плагин уже установлен${NC}"
        if ! wp plugin is-active "$slug" --allow-root 2>/dev/null; then
            echo -e "${BLUE}  → Активирую...${NC}"
            wp plugin activate "$slug" --allow-root
            echo -e "${GREEN}  ✓ Активирован${NC}"
        else
            echo -e "${GREEN}  ✓ Уже активирован${NC}"
        fi
    else
        wp plugin install "$slug" --activate --allow-root
        echo -e "${GREEN}  ✓ Установлен и активирован${NC}"
    fi
    echo ""
}

# Функция для проверки плагина
check_plugin() {
    local slug=$1
    local name=$2
    local source=$3
    
    if wp plugin is-installed "$slug" --allow-root 2>/dev/null; then
        if wp plugin is-active "$slug" --allow-root 2>/dev/null; then
            echo -e "${GREEN}  ✓ $name установлен и активирован${NC}"
            return 0
        else
            echo -e "${YELLOW}  ⚠ $name установлен, но не активирован${NC}"
            return 1
        fi
    else
        echo -e "${RED}  ✗ $name не установлен${NC}"
        return 1
    fi
}

# Проверка наличия plugins.json
if [ ! -f "$PLUGINS_JSON" ]; then
    echo -e "${RED}❌ Файл plugins.json не найден!${NC}"
    exit 1
fi

# Парсинг JSON (требует jq или используем простой парсинг)
if command -v jq &> /dev/null; then
    # Используем jq для парсинга JSON
    echo -e "${BLUE}Установка обязательных плагинов...${NC}"
    echo ""
    
    # Обязательные плагины
    required_count=$(jq '.required | length' "$PLUGINS_JSON")
    for ((i=0; i<required_count; i++)); do
        slug=$(jq -r ".required[$i].slug" "$PLUGINS_JSON")
        name=$(jq -r ".required[$i].name" "$PLUGINS_JSON")
        source=$(jq -r ".required[$i].source" "$PLUGINS_JSON")
        
        if [ "$source" = "wordpress.org" ]; then
            install_plugin_from_wp_org "$slug" "$name"
        else
            echo -e "${YELLOW}⚠ $name требует ручной установки${NC}"
            echo -e "   См. документацию: $THEME_DIR/docs/REQUIRED-PLUGINS.md"
            echo ""
        fi
    done
    
    # Рекомендуемые плагины
    echo -e "${BLUE}Проверка рекомендуемых плагинов...${NC}"
    echo ""
    
    recommended_count=$(jq '.recommended | length' "$PLUGINS_JSON")
    for ((i=0; i<recommended_count; i++)); do
        slug=$(jq -r ".recommended[$i].slug" "$PLUGINS_JSON")
        name=$(jq -r ".recommended[$i].name" "$PLUGINS_JSON")
        source=$(jq -r ".recommended[$i].source" "$PLUGINS_JSON")
        required=$(jq -r ".recommended[$i].required" "$PLUGINS_JSON")
        
        if [ "$source" = "wordpress.org" ]; then
            if [ "$required" = "true" ]; then
                install_plugin_from_wp_org "$slug" "$name"
            else
                if ! check_plugin "$slug" "$name" "$source"; then
                    read -p "Установить $name? (y/n): " -n 1 -r
                    echo
                    if [[ $REPLY =~ ^[Yy]$ ]]; then
                        install_plugin_from_wp_org "$slug" "$name"
                    fi
                fi
            fi
        else
            check_plugin "$slug" "$name" "$source"
            if [ $? -ne 0 ] && [ "$required" = "true" ]; then
                echo -e "${YELLOW}  ⚠ Требуется ручная установка!${NC}"
                echo -e "     См. документацию: $THEME_DIR/docs/REQUIRED-PLUGINS.md"
            fi
        fi
        echo ""
    done
    
    # Кастомные плагины
    echo -e "${BLUE}Проверка кастомных плагинов...${NC}"
    echo ""
    
    custom_count=$(jq '.custom | length' "$PLUGINS_JSON")
    for ((i=0; i<custom_count; i++)); do
        slug=$(jq -r ".custom[$i].slug" "$PLUGINS_JSON")
        name=$(jq -r ".custom[$i].name" "$PLUGINS_JSON")
        
        check_plugin "$slug" "$name" "manual"
        if [ $? -ne 0 ]; then
            echo -e "${YELLOW}  ⚠ Кастомный плагин должен быть установлен вручную${NC}"
            echo -e "     Путь: wp-content/plugins/$slug/"
        fi
        echo ""
    done
    
else
    # Простой парсинг без jq (базовый вариант)
    echo -e "${YELLOW}⚠ jq не установлен, используем базовую установку${NC}"
    echo ""
    
    # Установка обязательных плагинов из WordPress.org
    install_plugin_from_wp_org "timber-library" "Timber"
    
    echo -e "${YELLOW}⚠ Для установки других плагинов установите jq:${NC}"
    echo "  macOS: brew install jq"
    echo "  Linux: sudo apt-get install jq"
    echo ""
fi

# Итоговая проверка
echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}Итоговая проверка плагинов${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""

# Проверка Timber (обязательный)
if check_plugin "timber-library" "Timber" "wordpress.org"; then
    echo ""
else
    echo -e "${RED}❌ Timber не установлен! Тема не будет работать.${NC}"
    echo ""
fi

# Проверка ACF Pro (обязательный, но платный)
if wp plugin is-installed "advanced-custom-fields-pro" --allow-root 2>/dev/null || wp plugin is-installed "advanced-custom-fields" --allow-root 2>/dev/null; then
    echo -e "${GREEN}  ✓ ACF установлен${NC}"
else
    echo -e "${RED}  ✗ ACF Pro не установлен (требуется ручная установка)${NC}"
    echo -e "${YELLOW}     См. $THEME_DIR/docs/REQUIRED-PLUGINS.md${NC}"
fi
echo ""

echo -e "${GREEN}========================================${NC}"
echo -e "${GREEN}Готово!${NC}"
echo -e "${GREEN}========================================${NC}"
echo ""
echo "Следующие шаги:"
echo "1. Установите ACF Pro вручную (если еще не установлен)"
echo "2. Установите кастомные плагины (curcor-framework, wb-facet-filters)"
echo "3. Активируйте тему в WordPress админке"
echo "4. Настройте ACF поля (если требуется)"
echo ""

