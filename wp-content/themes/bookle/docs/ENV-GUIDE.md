# 🔧 Руководство по использованию переменных окружения

## 📋 Содержание
- [Введение](#введение)
- [Быстрый старт](#быстрый-старт)
- [Структура .env файла](#структура-env-файла)
- [Использование в коде](#использование-в-коде)
- [Настройка для разных окружений](#настройка-для-разных-окружений)
- [Безопасность](#безопасность)

---

## 🚀 Введение

Файл `.env` позволяет управлять настройками темы для разных окружений (development, staging, production) без изменения кода.

**Важно:** WordPress не читает `.env` файлы автоматически (в отличие от Laravel или Nuxt). Для работы с `.env` используется библиотека `vlucas/phpdotenv`.

### Преимущества:
- ✅ Разные настройки для разных окружений
- ✅ Безопасное хранение чувствительных данных (API ключи)
- ✅ Легкое переключение между окружениями
- ✅ Не нужно изменять код при деплое
- ✅ Использование стандартной библиотеки Dotenv

---

## ⚡ Быстрый старт

### 1. Создайте .env файл

```bash
# Скопируйте шаблон
cp .env.example .env

# Отредактируйте под ваше окружение
nano .env
```

### 2. Настройте переменные

Откройте `.env` и настройте значения под ваше окружение:

```env
# Для локальной разработки
APP_ENV=development
WP_DEBUG=true
WP_DEBUG_LOG=true
WP_DEBUG_DISPLAY=true

# Для production
APP_ENV=production
WP_DEBUG=false
WP_DEBUG_LOG=false
WP_DEBUG_DISPLAY=false
```

### 3. Установите зависимости

```bash
# Установите Composer зависимости (включая vlucas/phpdotenv)
cd wp-content/themes/bookle
composer install
```

### 4. Настройте wp-config.php (для WordPress констант)

**ВАЖНО:** Для использования переменных в `wp-config.php` (WP_DEBUG, DISALLOW_FILE_EDIT и т.д.) нужно загрузить `.env` **ДО** определения `ABSPATH`.

См. подробную инструкцию в [WP-CONFIG-SETUP.md](./WP-CONFIG-SETUP.md)

Краткая версия:
```php
// В начале wp-config.php (ПЕРЕД ABSPATH)
require_once __DIR__ . '/wp-config.env.php';

// Затем используйте переменные
define( 'WP_DEBUG', wp_env( 'WP_DEBUG', false ) );
```

### 5. Файл автоматически загружается в теме

Переменные окружения автоматически загружаются при загрузке темы через `inc/env-loader.php` (используется библиотека Dotenv).

---

## 📁 Структура .env файла

### Основные разделы:

```env
# Окружение
APP_ENV=development

# Отладка
WP_DEBUG=true
WP_DEBUG_LOG=true
WP_DEBUG_DISPLAY=true
SCRIPT_DEBUG=true

# Безопасность
DISALLOW_FILE_EDIT=false
WP_AUTO_UPDATE_CORE=false

# URL
WP_HOME=http://localhost:8888
WP_SITEURL=http://localhost:8888

# CDN
CDN_URL=

# Кэширование
WP_CACHE=false

# Разработка
ENABLE_SOURCE_MAPS=true
MINIFY_ASSETS=false

# Email для форм
# В development: автоматически используется hrohas@gmail.com
# В production: используется email администратора сайта
# Можно переопределить через FORM_EMAIL
# FORM_EMAIL=hrohas@gmail.com

# Отладка мега-меню
# URL для тестирования мега-меню в режиме отладки
# Добавьте ?debug_megamenu=1 к URL для включения debug режима
MEGA_MENU_DEBUG_URL=http://localhost:8888/?debug_megamenu=1
```

### Формат записи:

```env
# Комментарии начинаются с #
KEY=value

# Булевы значения (без кавычек)
WP_DEBUG=true
WP_DEBUG=false

# Строковые значения (без кавычек)
APP_ENV=development
WP_HOME=http://localhost:8888

# Пустые значения
CDN_URL=
```

---

## 💻 Использование в коде

### Получение переменных окружения

```php
// Получить значение переменной
$debug = bookle_env( 'WP_DEBUG', false );

// С значением по умолчанию
$api_key = bookle_env( 'GOOGLE_MAPS_API_KEY', '' );

// Проверка окружения
if ( bookle_is_development() ) {
    // Код только для development
}

if ( bookle_is_production() ) {
    // Код только для production
}

// Проверка конкретного окружения
if ( bookle_is_env( 'staging' ) ) {
    // Код для staging
}
```

### Примеры использования

#### 1. Условная загрузка скриптов

```php
function bookle_scripts() {
    // Source maps только в development
    if ( bookle_is_development() && bookle_env( 'ENABLE_SOURCE_MAPS', true ) ) {
        // Загрузить версию с source maps
    } else {
        // Загрузить минифицированную версию
    }
}
```

#### 2. Настройка CDN

```php
function bookle_get_asset_url( $path ) {
    $cdn_url = bookle_env( 'CDN_URL', '' );
    
    if ( ! empty( $cdn_url ) && bookle_is_production() ) {
        return trailingslashit( $cdn_url ) . $path;
    }
    
    return get_template_directory_uri() . '/' . $path;
}
```

#### 3. Логирование

```php
if ( bookle_env( 'ENABLE_FILE_LOGGING', false ) ) {
    $log_file = get_template_directory() . '/' . bookle_env( 'LOG_FILE_PATH', 'logs/theme.log' );
    error_log( 'Message', 3, $log_file );
}
```

#### 4. API ключи

```php
$ga_tracking_id = bookle_env( 'GA_TRACKING_ID', '' );
if ( ! empty( $ga_tracking_id ) ) {
    // Добавить Google Analytics
}
```

---

## 🌍 Настройка для разных окружений

### Development (локальная разработка)

```env
APP_ENV=development
WP_DEBUG=true
WP_DEBUG_LOG=true
WP_DEBUG_DISPLAY=true
SCRIPT_DEBUG=true
DISALLOW_FILE_EDIT=false
ENABLE_SOURCE_MAPS=true
MINIFY_ASSETS=false
SHOW_QUERY_MONITOR=true

# Email для форм (опционально)
# По умолчанию в development используется hrohas@gmail.com
# Можно переопределить:
# FORM_EMAIL=hrohas@gmail.com
```

### Staging (тестовый сервер)

```env
APP_ENV=staging
WP_DEBUG=true
WP_DEBUG_LOG=true
WP_DEBUG_DISPLAY=false
SCRIPT_DEBUG=false
DISALLOW_FILE_EDIT=true
ENABLE_SOURCE_MAPS=false
MINIFY_ASSETS=true
WP_CACHE=true
```

### Production (продакшн)

```env
APP_ENV=production
WP_DEBUG=false
WP_DEBUG_LOG=false
WP_DEBUG_DISPLAY=false
SCRIPT_DEBUG=false
DISALLOW_FILE_EDIT=true
WP_AUTO_UPDATE_CORE=false
ENABLE_SOURCE_MAPS=false
MINIFY_ASSETS=true
WP_CACHE=true
CDN_URL=https://cdn.example.com

# Email для форм
# В production автоматически используется email администратора сайта
# Можно переопределить:
# FORM_EMAIL=admin@example.com
```

---

## 🔐 Безопасность

### ⚠️ ВАЖНО:

1. **`.env` файл НЕ должен попадать в Git!**
   - Убедитесь, что `.env` в `.gitignore`
   - Используйте `.env.example` как шаблон

2. **Не храните пароли в `.env`**
   - Пароли БД должны быть в `wp-config.php`
   - `.env` для настроек темы, не WordPress

3. **Разные `.env` для разных окружений**
   - Создайте отдельные файлы:
     - `.env.development`
     - `.env.staging`
     - `.env.production`

4. **Права доступа**
   ```bash
   chmod 600 .env  # Только владелец может читать/писать
   ```

### Защита .env файла

Добавьте в `.htaccess` (в корне WordPress, не в теме):

```apache
# Защита .env файлов
<FilesMatch "^\.env">
    Order allow,deny
    Deny from all
</FilesMatch>
```

---

## 📝 Доступные функции

### `bookle_env( $key, $default = null )`
Получить значение переменной окружения.

**Параметры:**
- `$key` (string) - Ключ переменной
- `$default` (mixed) - Значение по умолчанию

**Возвращает:** Значение переменной или значение по умолчанию

**Пример:**
```php
$debug = bookle_env( 'WP_DEBUG', false );
```

### `bookle_get_form_email()`
Получить email адрес для отправки форм (контактная форма, подписка на новости).

**Логика работы:**
1. Если установлена переменная `FORM_EMAIL` в `.env` - используется она
2. Если `APP_ENV=development` или `APP_ENV=dev` - автоматически используется `hrohas@gmail.com`
3. В production - используется email администратора сайта (`get_option('admin_email')`)

**Возвращает:** (string) Email адрес для отправки форм

**Пример использования:**
```php
$to = bookle_get_form_email();
wp_mail( $to, $subject, $message );
```

**Настройка в .env:**
```env
# Development - автоматически hrohas@gmail.com
APP_ENV=development

# Production - автоматически admin_email
APP_ENV=production

# Или переопределить вручную
FORM_EMAIL=custom@example.com
```
```

---

### `bookle_is_env( $env )`
Проверить, является ли текущее окружение указанным.

**Параметры:**
- `$env` (string) - Окружение для проверки

**Возвращает:** `true` если совпадает, иначе `false`

**Пример:**
```php
if ( bookle_is_env( 'development' ) ) {
    // Код для development
}
```

---

### `bookle_is_production()`
Проверить, является ли окружение production.

**Возвращает:** `true` если production, иначе `false`

**Пример:**
```php
if ( bookle_is_production() ) {
    // Код только для production
}
```

---

### `bookle_is_development()`
Проверить, является ли окружение development.

**Возвращает:** `true` если development, иначе `false`

---

### `bookle_is_staging()`
Проверить, является ли окружение staging.

**Возвращает:** `true` если staging, иначе `false`

---

## 🐛 Отладка

### Проверка загрузки переменных

```php
// В functions.php или где-то в коде
if ( bookle_is_development() ) {
    add_action( 'admin_notices', function() {
        $env = bookle_env( 'APP_ENV', 'not set' );
        echo '<div class="notice notice-info"><p>Current environment: ' . esc_html( $env ) . '</p></div>';
    } );
}
```

### Проверка всех переменных

```php
// Только для development!
if ( bookle_is_development() ) {
    echo '<pre>';
    print_r( $_ENV );
    echo '</pre>';
}
```

---

## 📚 Дополнительные ресурсы

- [WordPress Debug](https://wordpress.org/support/article/debugging-in-wordpress/)
- [Environment Variables Best Practices](https://12factor.net/config)
- [.env файлы в PHP](https://www.php.net/manual/en/function.getenv.php)

---

## ❓ FAQ

### Q: Где должен находиться .env файл?
**A:** В корне темы, рядом с `functions.php`.

### Q: Нужно ли создавать .env на production?
**A:** Да, но с другими значениями (см. раздел "Production").

### Q: Можно ли использовать .env для паролей БД?
**A:** Не рекомендуется. Пароли БД должны быть в `wp-config.php`.

### Q: Как переключиться между окружениями?
**A:** Измените значение `APP_ENV` в `.env` файле.

### Q: Что делать если .env не загружается?
**A:** 
1. Проверьте, что файл существует
2. Проверьте права доступа
3. Проверьте синтаксис (нет пробелов вокруг `=`)
4. Проверьте, что `inc/env-loader.php` подключен в `functions.php`

---

**Последнее обновление:** 2024-12-19

