# ⚙️ Настройка wp-config.php для работы с .env

## 📋 Обзор

WordPress не читает `.env` файлы автоматически. Чтобы использовать переменные окружения из `.env` в `wp-config.php`, нужно загрузить их **ДО** определения `ABSPATH`.

## 🚀 Вариант 1: Использование wp-config.env.php (Рекомендуется)

### Шаг 1: Скопируйте файл

Скопируйте `wp-config.env.php` из темы в корень WordPress:

```bash
# Из корня WordPress
cp wp-content/themes/bookle/wp-config.env.php ./wp-config.env.php
```

### Шаг 2: Добавьте в начало wp-config.php

Откройте `wp-config.php` и добавьте в **самое начало** файла (ПЕРЕД определением `ABSPATH`):

```php
<?php
/**
 * Load .env file from theme directory
 * This must be loaded BEFORE ABSPATH is defined!
 */
require_once __DIR__ . '/wp-config.env.php';

// ... остальной код wp-config.php
```

### Шаг 3: Используйте переменные в wp-config.php

Теперь вы можете использовать переменные из `.env`:

```php
// Отладка
define( 'WP_DEBUG', wp_env( 'WP_DEBUG', false ) );
define( 'WP_DEBUG_LOG', wp_env( 'WP_DEBUG_LOG', false ) );
define( 'WP_DEBUG_DISPLAY', wp_env( 'WP_DEBUG_DISPLAY', false ) );
define( 'SCRIPT_DEBUG', wp_env( 'SCRIPT_DEBUG', false ) );

// Безопасность
define( 'DISALLOW_FILE_EDIT', wp_env( 'DISALLOW_FILE_EDIT', false ) );
define( 'WP_AUTO_UPDATE_CORE', wp_env( 'WP_AUTO_UPDATE_CORE', false ) );

// Кэширование
define( 'WP_CACHE', wp_env( 'WP_CACHE', false ) );

// URL (если нужно переопределить)
if ( wp_env( 'WP_HOME' ) ) {
    define( 'WP_HOME', wp_env( 'WP_HOME' ) );
}
if ( wp_env( 'WP_SITEURL' ) ) {
    define( 'WP_SITEURL', wp_env( 'WP_SITEURL' ) );
}
```

### Полный пример wp-config.php

```php
<?php
/**
 * Load .env file from theme directory
 */
require_once __DIR__ . '/wp-config.env.php';

/**
 * WordPress базовые настройки
 */
define( 'DB_NAME', 'database_name_here' );
define( 'DB_USER', 'username_here' );
define( 'DB_PASSWORD', 'password_here' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

/**
 * Настройки из .env файла
 */
define( 'WP_DEBUG', wp_env( 'WP_DEBUG', false ) );
define( 'WP_DEBUG_LOG', wp_env( 'WP_DEBUG_LOG', false ) );
define( 'WP_DEBUG_DISPLAY', wp_env( 'WP_DEBUG_DISPLAY', false ) );
define( 'SCRIPT_DEBUG', wp_env( 'SCRIPT_DEBUG', false ) );
define( 'DISALLOW_FILE_EDIT', wp_env( 'DISALLOW_FILE_EDIT', false ) );
define( 'WP_CACHE', wp_env( 'WP_CACHE', false ) );

/**
 * Секретные ключи WordPress
 * Генерируйте на: https://api.wordpress.org/secret-key/1.1/salt/
 */
define( 'AUTH_KEY',         'put your unique phrase here' );
define( 'SECURE_AUTH_KEY',  'put your unique phrase here' );
// ... остальные ключи

/**
 * Префикс таблиц БД
 */
$table_prefix = 'wp_';

/**
 * Абсолютный путь к директории WordPress
 */
if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/' );
}

/**
 * Подключаем настройки WordPress
 */
require_once ABSPATH . 'wp-settings.php';
```

---

## 🔧 Вариант 2: Прямая интеграция в wp-config.php

Если вы не хотите использовать отдельный файл, можете добавить код напрямую в `wp-config.php`:

```php
<?php
/**
 * Load .env file from theme
 */
$theme_env_file = __DIR__ . '/wp-content/themes/bookle/.env';

if ( file_exists( $theme_env_file ) ) {
    $composer_autoload = __DIR__ . '/wp-content/themes/bookle/vendor/autoload.php';
    
    if ( file_exists( $composer_autoload ) ) {
        require_once $composer_autoload;
        
        if ( class_exists( '\Dotenv\Dotenv' ) ) {
            try {
                $dotenv = \Dotenv\Dotenv::createImmutable( 
                    dirname( $theme_env_file ), 
                    '.env' 
                );
                $dotenv->load();
            } catch ( Exception $e ) {
                // Игнорируем ошибки
            }
        }
    }
}

// Вспомогательная функция
if ( ! function_exists( 'wp_env' ) ) {
    function wp_env( $key, $default = null ) {
        $value = getenv( $key );
        if ( false === $value ) {
            $value = isset( $_ENV[ $key ] ) ? $_ENV[ $key ] : $default;
        }
        if ( is_string( $value ) ) {
            $lower = strtolower( $value );
            if ( 'true' === $lower ) return true;
            if ( 'false' === $lower ) return false;
        }
        return $value !== false ? $value : $default;
    }
}

// ... остальной код wp-config.php
```

---

## ⚠️ Важные замечания

### 1. Порядок загрузки критичен!

`.env` должен загружаться **ДО** определения `ABSPATH`:

```php
// ✅ ПРАВИЛЬНО
require_once __DIR__ . '/wp-config.env.php';
define( 'ABSPATH', __DIR__ . '/' );

// ❌ НЕПРАВИЛЬНО
define( 'ABSPATH', __DIR__ . '/' );
require_once __DIR__ . '/wp-config.env.php'; // Слишком поздно!
```

### 2. Безопасность

- `.env` файл должен быть в `.gitignore`
- Не храните пароли БД в `.env` (они должны быть в `wp-config.php`)
- Используйте `.env` для настроек темы, не для критичных данных WordPress

### 3. Проверка работы

Добавьте временно в `wp-config.php` для проверки:

```php
// ТОЛЬКО ДЛЯ ПРОВЕРКИ! Удалите после тестирования!
if ( wp_env( 'WP_DEBUG' ) ) {
    error_log( 'WP_DEBUG from .env: ' . wp_env( 'WP_DEBUG' ) );
    error_log( 'APP_ENV: ' . wp_env( 'APP_ENV' ) );
}
```

---

## 🐛 Отладка

### Проблема: Переменные не загружаются

1. **Проверьте путь к .env:**
   ```php
   $env_file = __DIR__ . '/wp-content/themes/bookle/.env';
   var_dump( file_exists( $env_file ) ); // Должно быть true
   ```

2. **Проверьте Composer autoload:**
   ```php
   $autoload = __DIR__ . '/wp-content/themes/bookle/vendor/autoload.php';
   var_dump( file_exists( $autoload ) ); // Должно быть true
   ```

3. **Проверьте права доступа:**
   ```bash
   ls -la wp-content/themes/bookle/.env
   # Должен быть доступен для чтения
   ```

4. **Проверьте синтаксис .env:**
   - Нет пробелов вокруг `=`
   - Правильный формат: `KEY=value`
   - Комментарии начинаются с `#`

### Проблема: Ошибка "Class Dotenv not found"

Установите зависимости через Composer:

```bash
cd wp-content/themes/bookle
composer install
```

---

## 📝 Примеры использования

### Development окружение

`.env`:
```env
APP_ENV=development
WP_DEBUG=true
WP_DEBUG_LOG=true
WP_DEBUG_DISPLAY=true
```

`wp-config.php`:
```php
define( 'WP_DEBUG', wp_env( 'WP_DEBUG', false ) ); // true
```

### Production окружение

`.env`:
```env
APP_ENV=production
WP_DEBUG=false
WP_DEBUG_LOG=false
WP_DEBUG_DISPLAY=false
DISALLOW_FILE_EDIT=true
```

`wp-config.php`:
```php
define( 'WP_DEBUG', wp_env( 'WP_DEBUG', false ) ); // false
define( 'DISALLOW_FILE_EDIT', wp_env( 'DISALLOW_FILE_EDIT', false ) ); // true
```

---

## ✅ Чек-лист настройки

- [ ] Установлен `vlucas/phpdotenv` через Composer (`composer install`)
- [ ] Создан `.env` файл в теме
- [ ] Скопирован `wp-config.env.php` в корень WordPress
- [ ] Добавлен `require_once` в начало `wp-config.php`
- [ ] Используются переменные через `wp_env()` в `wp-config.php`
- [ ] Проверена работа на локальном окружении
- [ ] `.env` добавлен в `.gitignore`

---

**Последнее обновление:** 2024-12-19

