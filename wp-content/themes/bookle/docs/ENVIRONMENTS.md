# 🌍 Управление окружениями

## 📋 Доступные окружения

Проект поддерживает три окружения:

1. **Development** (`.env`) - локальная разработка
2. **Staging** (`.env.staging`) - тестовый сервер
3. **Production** (`.env.production`) - продакшн сервер

---

## 🔄 Переключение между окружениями

### Автоматическое переключение (рекомендуется)

```bash
cd /Applications/MAMP/htdocs/wp-content/themes/bookle

# Переключиться на development
bash switch-env.sh development

# Переключиться на staging
bash switch-env.sh staging

# Переключиться на production
bash switch-env.sh production
```

### Ручное переключение

```bash
# Development
cp .env .env.backup  # Создать резервную копию
cp .env.development .env

# Staging
cp .env .env.backup
cp .env.staging .env

# Production
cp .env .env.backup
cp .env.production .env
```

---

## 📝 Сравнение окружений

| Настройка | Development | Staging | Production |
|-----------|-------------|---------|------------|
| `APP_ENV` | development | staging | production |
| `WP_DEBUG` | true | true | **false** |
| `WP_DEBUG_LOG` | true | true | **false** |
| `WP_DEBUG_DISPLAY` | true | **false** | **false** |
| `DISALLOW_FILE_EDIT` | false | **true** | **true** |
| `ENABLE_SOURCE_MAPS` | true | false | **false** |
| `MINIFY_ASSETS` | false | **true** | **true** |
| `WP_CACHE` | false | true | **true** |
| `SHOW_QUERY_MONITOR` | true | true | **false** |

---

## 🔧 Настройка окружений

### Development (локальная разработка)

**Файл:** `.env` (или `.env.development`)

**Характеристики:**
- ✅ Отладка включена
- ✅ Source maps включены
- ✅ Минификация отключена
- ✅ Кэширование отключено
- ✅ Query Monitor доступен

**Использование:**
- Локальная разработка
- Отладка и тестирование
- Быстрая итерация

### Staging (тестовый сервер)

**Файл:** `.env.staging`

**Характеристики:**
- ⚠️ Отладка включена (логи, но не на экране)
- ❌ Source maps отключены
- ✅ Минификация включена
- ✅ Кэширование включено
- ✅ Query Monitor доступен

**Использование:**
- Тестирование перед production
- Проверка производительности
- Финальное тестирование функций

**Настройка:**
1. Скопируйте `.env.staging` в `.env`
2. Обновите `WP_HOME` и `WP_SITEURL` на staging URL
3. Настройте доступ по паролю (базовая авторизация)

### Production (продакшн)

**Файл:** `.env.production`

**Характеристики:**
- ❌ Отладка полностью отключена
- ❌ Source maps отключены
- ✅ Минификация включена
- ✅ Кэширование включено
- ❌ Query Monitor отключен
- ✅ Максимальная безопасность

**Использование:**
- Рабочий сайт
- Максимальная производительность
- Максимальная безопасность

**Настройка:**
1. Скопируйте `.env.production` в `.env`
2. Обновите `WP_HOME` и `WP_SITEURL` на production URL
3. Настройте `CDN_URL` если используете CDN
4. Настройте API ключи (GA, Maps, Sentry)
5. Проверьте все настройки безопасности

---

## ✅ Чек-лист для каждого окружения

### Development

- [ ] `.env` настроен для локальной разработки
- [ ] `WP_HOME` указывает на локальный домен
- [ ] Отладка включена
- [ ] Source maps включены
- [ ] Query Monitor доступен

### Staging

- [ ] `.env.staging` настроен
- [ ] `WP_HOME` указывает на staging домен
- [ ] Отладка включена (логи, не на экране)
- [ ] Минификация включена
- [ ] Кэширование включено
- [ ] Базовая авторизация настроена
- [ ] SSL сертификат установлен

### Production

- [ ] `.env.production` настроен
- [ ] `WP_HOME` указывает на production домен
- [ ] Все настройки отладки = false
- [ ] `DISALLOW_FILE_EDIT = true`
- [ ] Минификация включена
- [ ] Source maps отключены
- [ ] Кэширование включено
- [ ] CDN настроен
- [ ] SSL сертификат установлен
- [ ] Права доступа настроены
- [ ] .env защищен (.htaccess)
- [ ] Мониторинг настроен

---

## 🚀 Деплой на разные окружения

### Деплой на Staging

```bash
# 1. Переключите окружение
bash switch-env.sh staging

# 2. Обновите URL в .env
nano .env  # Обновите WP_HOME и WP_SITEURL

# 3. Загрузите файлы
rsync -avz --exclude '.env' ./ user@staging-server:/path/to/theme/

# 4. На сервере: скопируйте .env.staging в .env
# 5. Установите зависимости
composer install --no-dev --optimize-autoloader
npm run build
```

### Деплой на Production

```bash
# 1. Переключите окружение
bash switch-env.sh production

# 2. Обновите URL и настройки в .env.production
nano .env.production

# 3. Создайте резервную копию production
# 4. Загрузите файлы
rsync -avz --exclude '.env' ./ user@production-server:/path/to/theme/

# 5. На сервере: скопируйте .env.production в .env
# 6. Установите зависимости
composer install --no-dev --optimize-autoloader
npm run build

# 7. Очистите кэш
wp cache flush
```

---

## 🔍 Проверка текущего окружения

### В коде

```php
// Проверка окружения
if ( bookle_is_production() ) {
    // Код только для production
}

if ( bookle_is_staging() ) {
    // Код только для staging
}

if ( bookle_is_development() ) {
    // Код только для development
}

// Получить текущее окружение
$env = bookle_env( 'APP_ENV' );
```

### В терминале

```bash
# Проверить текущее окружение
grep '^APP_ENV=' .env

# Проверить все настройки
cat .env | grep -E '^(APP_ENV|WP_DEBUG|DISALLOW_FILE_EDIT|MINIFY_ASSETS)'
```

---

## 📚 Дополнительная документация

- [PRODUCTION-SETUP.md](./PRODUCTION-SETUP.md) - Детальная настройка production
- [ENV-GUIDE.md](./ENV-GUIDE.md) - Полное руководство по переменным окружения
- [WP-CONFIG-SETUP.md](./WP-CONFIG-SETUP.md) - Настройка wp-config.php

---

**Последнее обновление:** 2024-12-19

