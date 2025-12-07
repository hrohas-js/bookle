# 🚀 Настройка Production окружения

## 📋 Обзор

Production окружение настроено для максимальной производительности и безопасности.

---

## ✅ Что уже настроено

### Файлы окружения

- ✅ `.env.production` - настройки для production
- ✅ `.env.staging` - настройки для staging (тестирование)
- ✅ `.env` - текущее активное окружение (development по умолчанию)
- ✅ `.env.example` - шаблон для создания новых окружений

### Скрипты

- ✅ `switch-env.sh` - переключение между окружениями

---

## 🔧 Настройка Production

### Шаг 1: Настройте .env.production

Откройте `.env.production` и настройте под ваш production сервер:

```env
# Обязательно измените эти значения:
WP_HOME=https://yourdomain.com
WP_SITEURL=https://yourdomain.com
CDN_URL=https://cdn.yourdomain.com  # если используете CDN

# Настройте API ключи если нужно:
GA_TRACKING_ID=UA-XXXXXXXXX-X
GOOGLE_MAPS_API_KEY=your-api-key-here
SENTRY_DSN=https://your-sentry-dsn@sentry.io/project-id
```

### Шаг 2: Переключитесь на production

```bash
cd /Applications/MAMP/htdocs/wp-content/themes/bookle
bash switch-env.sh production
```

Или вручную:

```bash
cp .env.production .env
```

### Шаг 3: Проверьте настройки

**Критически важные настройки для production:**

```env
APP_ENV=production              # ✅ Должно быть production
WP_DEBUG=false                  # ✅ Должно быть false
WP_DEBUG_LOG=false              # ✅ Должно быть false
WP_DEBUG_DISPLAY=false          # ✅ Должно быть false
DISALLOW_FILE_EDIT=true         # ✅ Должно быть true
ENABLE_SOURCE_MAPS=false        # ✅ Должно быть false
MINIFY_ASSETS=true              # ✅ Должно быть true
WP_CACHE=true                   # ✅ Рекомендуется true
```

---

## 🔐 Безопасность Production

### 1. Настройте wp-config.php

В `wp-config.php` используйте переменные из `.env`:

```php
<?php
// Загрузить .env (в начале файла, ПЕРЕД ABSPATH)
require_once __DIR__ . '/wp-config.env.php';

// Безопасность
define( 'WP_DEBUG', wp_env( 'WP_DEBUG', false ) );
define( 'WP_DEBUG_LOG', wp_env( 'WP_DEBUG_LOG', false ) );
define( 'WP_DEBUG_DISPLAY', wp_env( 'WP_DEBUG_DISPLAY', false ) );
define( 'DISALLOW_FILE_EDIT', wp_env( 'DISALLOW_FILE_EDIT', true ) );
define( 'WP_AUTO_UPDATE_CORE', wp_env( 'WP_AUTO_UPDATE_CORE', false ) );

// Кэширование
define( 'WP_CACHE', wp_env( 'WP_CACHE', true ) );

// ... остальной код wp-config.php
```

### 2. Настройте права доступа

```bash
# Файлы
find . -type f -exec chmod 644 {} \;

# Директории
find . -type d -exec chmod 755 {} \;

# .env файл (только владелец может читать)
chmod 600 .env
```

### 3. Защитите .env файл

Добавьте в `.htaccess` (в корне WordPress):

```apache
# Защита .env файлов
<FilesMatch "^\.env">
    Order allow,deny
    Deny from all
</FilesMatch>
```

### 4. Настройте SSL

Убедитесь что:
- ✅ SSL сертификат установлен
- ✅ Все URL используют HTTPS
- ✅ WP_HOME и WP_SITEURL используют https://

---

## ⚡ Производительность Production

### 1. Кэширование

```env
WP_CACHE=true  # Включить объектное кэширование
```

Настройте Redis или Memcached для объектного кэширования.

### 2. CDN

```env
CDN_URL=https://cdn.yourdomain.com
```

Настройте CDN для статических ресурсов (CSS, JS, изображения).

### 3. Минификация

```env
MINIFY_ASSETS=true
ENABLE_SOURCE_MAPS=false
```

Убедитесь что build процесс минифицирует CSS/JS.

### 4. Оптимизация изображений

- Используйте WebP формат
- Настройте lazy loading
- Оптимизируйте размеры изображений

---

## 📊 Мониторинг Production

### 1. Логирование

```env
ENABLE_FILE_LOGGING=true
LOG_FILE_PATH=logs/theme.log
```

Регулярно проверяйте логи на ошибки.

### 2. Sentry (опционально)

```env
SENTRY_DSN=https://your-sentry-dsn@sentry.io/project-id
```

Настройте Sentry для отслеживания ошибок в реальном времени.

### 3. Google Analytics

```env
GA_TRACKING_ID=UA-XXXXXXXXX-X
```

Настройте отслеживание в коде темы.

---

## 🚀 Деплой на Production

### Чек-лист перед деплоем

- [ ] `.env.production` настроен с правильными значениями
- [ ] Все URL используют HTTPS
- [ ] WP_DEBUG=false во всех местах
- [ ] DISALLOW_FILE_EDIT=true
- [ ] Source maps отключены
- [ ] Минификация включена
- [ ] Кэширование настроено
- [ ] CDN настроен (если используется)
- [ ] SSL сертификат установлен
- [ ] Права доступа настроены
- [ ] .env защищен (.htaccess)
- [ ] Резервная копия создана
- [ ] Тестирование на staging пройдено

### Процесс деплоя

1. **Создайте резервную копию:**
   ```bash
   # База данных
   wp db export backup-$(date +%Y%m%d).sql
   
   # Файлы
   tar -czf backup-$(date +%Y%m%d).tar.gz .
   ```

2. **Переключите окружение:**
   ```bash
   bash switch-env.sh production
   ```

3. **Загрузите файлы на сервер:**
   ```bash
   rsync -avz --exclude '.env' --exclude 'node_modules' \
     ./ user@server:/path/to/wordpress/wp-content/themes/bookle/
   ```

4. **Настройте .env на сервере:**
   ```bash
   # На сервере
   cp .env.production .env
   nano .env  # Настройте под production
   ```

5. **Установите зависимости:**
   ```bash
   composer install --no-dev --optimize-autoloader
   npm run build  # Сборка для production
   ```

6. **Очистите кэш:**
   ```bash
   wp cache flush
   wp rewrite flush
   ```

---

## 🔄 Переключение между окружениями

### Использование скрипта

```bash
# Переключиться на development
bash switch-env.sh development

# Переключиться на staging
bash switch-env.sh staging

# Переключиться на production
bash switch-env.sh production
```

### Вручную

```bash
# Development
cp .env.development .env

# Staging
cp .env.staging .env

# Production
cp .env.production .env
```

---

## 🐛 Отладка Production

### Проверка текущего окружения

```php
// В functions.php (только для проверки!)
if ( bookle_is_production() ) {
    error_log( 'Current environment: PRODUCTION' );
    error_log( 'WP_DEBUG: ' . ( WP_DEBUG ? 'true' : 'false' ) );
}
```

### Проверка настроек

```bash
# Проверить текущее окружение
grep '^APP_ENV=' .env

# Проверить настройки отладки
grep '^WP_DEBUG' .env

# Проверить безопасность
grep '^DISALLOW_FILE_EDIT' .env
```

---

## 📝 Рекомендации

### Регулярное обслуживание

1. **Еженедельно:**
   - Проверка логов на ошибки
   - Проверка обновлений WordPress и плагинов
   - Проверка производительности

2. **Ежемесячно:**
   - Обновление зависимостей
   - Оптимизация базы данных
   - Проверка безопасности

3. **Квартально:**
   - Полный аудит безопасности
   - Обновление всех зависимостей
   - Проверка совместимости

### Мониторинг

- Настройте мониторинг доступности (UptimeRobot, Pingdom)
- Настройте мониторинг производительности (New Relic, APM)
- Настройте алерты на ошибки (Sentry, Email)

---

## ✅ Итоговый чек-лист Production

- [ ] `.env.production` настроен
- [ ] Все URL используют HTTPS
- [ ] `wp-config.php` использует переменные из `.env`
- [ ] WP_DEBUG=false
- [ ] DISALLOW_FILE_EDIT=true
- [ ] Source maps отключены
- [ ] Минификация включена
- [ ] Кэширование настроено
- [ ] CDN настроен
- [ ] SSL установлен
- [ ] Права доступа настроены
- [ ] .env защищен
- [ ] Мониторинг настроен
- [ ] Резервное копирование настроено
- [ ] Тестирование пройдено

---

**Последнее обновление:** 2024-12-19

