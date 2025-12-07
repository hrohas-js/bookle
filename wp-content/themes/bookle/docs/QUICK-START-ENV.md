# ✅ Быстрый старт: Переменные окружения

## 🎉 Установка завершена!

Все зависимости установлены, включая `vlucas/phpdotenv`.

---

## 📋 Следующие шаги

### 1. Настройте .env файл

```bash
cd /Applications/MAMP/htdocs/wp-content/themes/bookle

# Если .env еще не создан, скопируйте шаблон
cp .env.example .env

# Отредактируйте под ваше окружение
nano .env  # или используйте ваш редактор
```

### 2. Настройте wp-config.php (опционально, но рекомендуется)

Для использования переменных в WordPress константах (WP_DEBUG, DISALLOW_FILE_EDIT и т.д.):

```bash
# Скопируйте файл в корень WordPress
cd /Applications/MAMP/htdocs  # корень WordPress
cp wp-content/themes/bookle/wp-config.env.php ./wp-config.env.php
```

Затем откройте `wp-config.php` и добавьте в **самое начало** (ПЕРЕД ABSPATH):

```php
<?php
/**
 * Load .env file from theme directory
 */
require_once __DIR__ . '/wp-config.env.php';

// ... остальной код wp-config.php
```

Используйте переменные:

```php
define( 'WP_DEBUG', wp_env( 'WP_DEBUG', false ) );
define( 'WP_DEBUG_LOG', wp_env( 'WP_DEBUG_LOG', false ) );
define( 'DISALLOW_FILE_EDIT', wp_env( 'DISALLOW_FILE_EDIT', false ) );
```

Подробнее: [WP-CONFIG-SETUP.md](./WP-CONFIG-SETUP.md)

### 3. Используйте в коде темы

Переменные окружения уже работают в коде темы:

```php
// В functions.php или других файлах темы

// Получить переменную
$debug = bookle_env( 'WP_DEBUG', false );

// Проверка окружения
if ( bookle_is_development() ) {
    // Код только для development
}

if ( bookle_is_production() ) {
    // Код только для production
}

// Использование CDN
$cdn_url = bookle_env( 'CDN_URL', '' );
if ( ! empty( $cdn_url ) ) {
    // Использовать CDN
}
```

---

## 🔧 Использование Composer в будущем

Для установки/обновления зависимостей используйте:

```bash
cd /Applications/MAMP/htdocs/wp-content/themes/bookle

# Используйте локальный Composer
/Applications/MAMP/bin/php/php8.3.14/bin/php composer.phar install
/Applications/MAMP/bin/php/php8.3.14/bin/php composer.phar update

# Или создайте алиас в ~/.zshrc для удобства:
alias composer-local='/Applications/MAMP/bin/php/php8.3.14/bin/php /Applications/MAMP/htdocs/wp-content/themes/bookle/composer.phar'
```

---

## ✅ Проверка работы

Добавьте временно в `functions.php` для проверки:

```php
// Только для development!
if ( bookle_is_development() ) {
    add_action( 'admin_notices', function() {
        $env = bookle_env( 'APP_ENV', 'not set' );
        $debug = bookle_env( 'WP_DEBUG', false ) ? 'true' : 'false';
        echo '<div class="notice notice-success">';
        echo '<p>✅ .env загружен! APP_ENV: ' . esc_html( $env ) . '</p>';
        echo '<p>WP_DEBUG: ' . esc_html( $debug ) . '</p>';
        echo '</div>';
    } );
}
```

---

## 📚 Документация

- [ENV-GUIDE.md](./ENV-GUIDE.md) - Полное руководство по использованию
- [WP-CONFIG-SETUP.md](./WP-CONFIG-SETUP.md) - Настройка wp-config.php
- [ENV-INSTALL.md](./ENV-INSTALL.md) - Инструкция по установке
- [COMPOSER-INSTALL.md](./COMPOSER-INSTALL.md) - Установка Composer

---

## 🎯 Готово!

Теперь вы можете:
- ✅ Использовать переменные окружения в коде темы
- ✅ Настроить разные окружения (development/staging/production)
- ✅ Безопасно хранить API ключи и настройки
- ✅ Легко переключаться между окружениями

**Приятной разработки! 🚀**

