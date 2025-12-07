# ⚡ Быстрое развертывание темы Bookle

Краткая инструкция для быстрого развертывания темы из Git.

## 🚀 Быстрый старт (3 шага)

### 1. Клонируйте тему

```bash
cd /path/to/wordpress/wp-content/themes/
git clone https://github.com/hrohas-js/bookle.git bookle
cd bookle
```

### 2. Установите зависимости

```bash
# PHP зависимости
composer install

# Frontend зависимости
npm install
```

### 3. Установите плагины автоматически

```bash
# Через скрипт (требует WP-CLI)
bash install-plugins.sh
```

Или вручную:
```bash
wp plugin install timber-library --activate
```

## 📋 Что установится автоматически

✅ **Timber** - установится автоматически  
⚠️ **ACF Pro** - нужно установить вручную (платный)  
⚠️ **Кастомные плагины** - нужно скопировать вручную:
- `curcor-framework`
- `wb-facet-filters`

## 🔧 Дополнительные шаги

### Настройка окружения

```bash
cp .env.example .env
bash switch-env.sh development
```

### Настройка wp-config.php

Добавьте в `wp-config.php`:
```php
if (file_exists(__DIR__ . '/wp-content/themes/bookle/wp-config.env.php')) {
    require_once __DIR__ . '/wp-content/themes/bookle/wp-config.env.php';
}
```

### Активация темы

```bash
wp theme activate bookle
```

Или через админку: `Внешний вид → Темы → Активировать bookle`

## 📚 Полная документация

См. [DEPLOYMENT.md](./docs/DEPLOYMENT.md) для подробных инструкций.

---

**Готово!** Тема развернута и готова к использованию.

