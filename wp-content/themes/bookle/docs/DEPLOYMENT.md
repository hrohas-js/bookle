# 🚀 Развертывание темы Bookle

Этот документ содержит инструкции по развертыванию темы Bookle из Git репозитория в новую копию WordPress.

## 📋 Предварительные требования

- WordPress установлен и настроен
- Доступ к серверу (SSH или FTP)
- PHP >= 7.4
- Composer (для PHP зависимостей)
- Node.js >= 14.x (для Frontend зависимостей)
- WP-CLI (рекомендуется, для автоматической установки плагинов)

## 🔧 Шаг 1: Клонирование темы

### Вариант A: Через Git (рекомендуется)

```bash
# Перейдите в директорию тем WordPress
cd /path/to/wordpress/wp-content/themes/

# Клонируйте репозиторий
git clone https://github.com/hrohas-js/bookle.git bookle

# Перейдите в директорию темы
cd bookle
```

### Вариант B: Скачать ZIP

1. Скачайте ZIP архив с GitHub: https://github.com/hrohas-js/bookle/archive/main.zip
2. Распакуйте в `wp-content/themes/bookle/`

## 📦 Шаг 2: Установка зависимостей

### PHP зависимости (Composer)

```bash
cd wp-content/themes/bookle

# Если Composer не установлен глобально
bash install-composer.sh

# Установите зависимости
composer install
```

### Frontend зависимости (npm)

```bash
# В директории темы
npm install
```

## 🔌 Шаг 3: Автоматическая установка плагинов

### Вариант A: Через скрипт установки (WP-CLI)

```bash
# В директории темы
bash install-plugins.sh
```

Скрипт автоматически:
- ✅ Установит Timber (обязательный)
- ✅ Проверит наличие других плагинов
- ✅ Предложит установить рекомендуемые плагины
- ⚠️ Покажет инструкции для платных/кастомных плагинов

### Вариант B: Через PHP скрипт

```bash
# В директории темы
php install-plugins.php
```

### Вариант C: Вручную через WP-CLI

```bash
# Установка Timber (обязательный)
wp plugin install timber-library --activate

# Установка WooCommerce (если нужен)
wp plugin install woocommerce --activate
```

## 🔴 Шаг 4: Установка платных/кастомных плагинов

Эти плагины нужно установить вручную, так как они не доступны через WordPress.org:

### 1. Advanced Custom Fields (ACF) Pro

**Обязательный плагин!**

1. Приобретите лицензию на https://www.advancedcustomfields.com/pro/
2. Скачайте ZIP файл плагина
3. Установите через админку WordPress:
   - `Плагины → Добавить новый → Загрузить плагин`
   - Загрузите ZIP файл
   - Активируйте плагин

Или через WP-CLI:
```bash
wp plugin install /path/to/advanced-custom-fields-pro.zip --activate
```

### 2. Curcor Framework

Кастомный плагин, используемый темой.

```bash
# Скопируйте плагин в wp-content/plugins/
cp -r /path/to/curcor-framework wp-content/plugins/

# Активируйте
wp plugin activate curcor-framework
```

### 3. WB Facet Filters

Кастомный плагин для фильтрации товаров.

```bash
# Скопируйте плагин в wp-content/plugins/
cp -r /path/to/wb-facet-filters wp-content/plugins/

# Активируйте
wp plugin activate wb-facet-filters
```

## ⚙️ Шаг 5: Настройка окружения

```bash
# Скопируйте пример файла окружения
cp .env.example .env

# Или переключитесь на нужное окружение
bash switch-env.sh development  # или staging, production
```

## 🔧 Шаг 6: Настройка wp-config.php

Добавьте в ваш `wp-config.php` (в корне WordPress):

```php
// Загрузка конфигурации темы
if (file_exists(__DIR__ . '/wp-content/themes/bookle/wp-config.env.php')) {
    require_once __DIR__ . '/wp-content/themes/bookle/wp-config.env.php';
}
```

Подробные инструкции см. в [WP-CONFIG-SETUP.md](./WP-CONFIG-SETUP.md)

## 🎨 Шаг 7: Активация темы

### Через админку WordPress

1. Перейдите в `Внешний вид → Темы`
2. Найдите тему "bookle"
3. Нажмите "Активировать"

### Через WP-CLI

```bash
wp theme activate bookle
```

## 🏗️ Шаг 8: Сборка ресурсов (опционально)

Если нужно скомпилировать SCSS и минифицировать JS:

```bash
# Режим разработки (с source maps)
npm run dev

# Production сборка (минифицированная)
npm run build:prod
```

## ✅ Шаг 9: Проверка установки

### Проверка плагинов

```bash
# Список установленных плагинов
wp plugin list

# Проверка обязательных плагинов
wp plugin is-active timber-library && echo "✓ Timber активен"
wp plugin is-active advanced-custom-fields-pro && echo "✓ ACF Pro активен" || wp plugin is-active advanced-custom-fields && echo "✓ ACF активен"
```

### Проверка темы

1. Откройте сайт в браузере
2. Проверьте, что тема загружается без ошибок
3. Проверьте админку WordPress на наличие предупреждений

## 📋 Чек-лист развертывания

- [ ] Тема склонирована/скачана в `wp-content/themes/bookle/`
- [ ] Установлены PHP зависимости (`composer install`)
- [ ] Установлены Frontend зависимости (`npm install`)
- [ ] Установлен и активирован **Timber**
- [ ] Установлен и активирован **ACF Pro** (или ACF Free)
- [ ] Установлены кастомные плагины (curcor-framework, wb-facet-filters)
- [ ] Настроен файл окружения (`.env`)
- [ ] Настроен `wp-config.php`
- [ ] Тема активирована
- [ ] Сайт работает без ошибок
- [ ] Настроены ACF поля (если требуется)

## 🚨 Устранение проблем

### Проблема: "Timber не установлен"

**Решение:**
```bash
wp plugin install timber-library --activate
```

### Проблема: "ACF поля не отображаются"

**Решение:**
1. Убедитесь, что ACF Pro установлен и активирован
2. Проверьте лицензию ACF Pro
3. Очистите кэш WordPress

### Проблема: "Composer зависимости не найдены"

**Решение:**
```bash
cd wp-content/themes/bookle
composer install
```

### Проблема: "Стили не загружаются"

**Решение:**
```bash
# Скомпилируйте SCSS
npm run build
```

## 📚 Дополнительная документация

- [REQUIRED-PLUGINS.md](./REQUIRED-PLUGINS.md) - Список обязательных плагинов
- [WP-CONFIG-SETUP.md](./WP-CONFIG-SETUP.md) - Настройка wp-config.php
- [ENV-GUIDE.md](./ENV-GUIDE.md) - Настройка окружений
- [PRODUCTION-SETUP.md](./PRODUCTION-SETUP.md) - Настройка для production

## 🔄 Обновление темы

Для обновления темы из Git:

```bash
cd wp-content/themes/bookle
git pull origin main

# Обновите зависимости
composer install
npm install

# Пересоберите ресурсы (если нужно)
npm run build:prod
```

---

**Готово!** Тема развернута и готова к использованию.

