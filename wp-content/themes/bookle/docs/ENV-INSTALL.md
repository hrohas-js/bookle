# 🚀 Быстрая установка переменных окружения

## Шаг 1: Установите зависимости

### Вариант A: Автоматическая установка (Рекомендуется для MAMP)

```bash
cd wp-content/themes/bookle
bash install-composer.sh
```

Скрипт автоматически найдет PHP в MAMP и установит все зависимости.

### Вариант B: Ручная установка

Если Composer уже установлен глобально:

```bash
cd wp-content/themes/bookle
composer install
```

Если Composer не установлен, см. [COMPOSER-INSTALL.md](./COMPOSER-INSTALL.md)

Это установит библиотеку `vlucas/phpdotenv` для работы с `.env` файлами.

## Шаг 2: Настройте .env файл

```bash
# Скопируйте шаблон
cp .env.example .env

# Отредактируйте под ваше окружение
nano .env  # или используйте ваш редактор
```

## Шаг 3: Настройте wp-config.php (опционально, но рекомендуется)

Если вы хотите использовать переменные из `.env` в `wp-config.php` (для WP_DEBUG, DISALLOW_FILE_EDIT и т.д.):

1. Скопируйте файл в корень WordPress:
   ```bash
   # Из корня WordPress
   cp wp-content/themes/bookle/wp-config.env.php ./wp-config.env.php
   ```

2. Добавьте в начало `wp-config.php` (ПЕРЕД определением ABSPATH):
   ```php
   require_once __DIR__ . '/wp-config.env.php';
   ```

3. Используйте переменные:
   ```php
   define( 'WP_DEBUG', wp_env( 'WP_DEBUG', false ) );
   ```

Подробная инструкция: [WP-CONFIG-SETUP.md](./WP-CONFIG-SETUP.md)

## Шаг 4: Готово!

Теперь вы можете использовать переменные окружения в коде темы:

```php
// В functions.php или других файлах темы
$debug = bookle_env( 'WP_DEBUG', false );

if ( bookle_is_development() ) {
    // Код для development
}
```

---

## ✅ Проверка установки

Проверьте, что все работает:

```php
// Временно добавьте в functions.php для проверки
if ( bookle_is_development() ) {
    add_action( 'admin_notices', function() {
        echo '<div class="notice notice-success"><p>✅ .env загружен! APP_ENV: ' . bookle_env( 'APP_ENV' ) . '</p></div>';
    } );
}
```

---

## 📚 Дополнительная документация

- [ENV-GUIDE.md](./ENV-GUIDE.md) - Полное руководство по использованию
- [WP-CONFIG-SETUP.md](./WP-CONFIG-SETUP.md) - Настройка wp-config.php

