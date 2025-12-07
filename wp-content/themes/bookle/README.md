# Bookle WordPress Theme

Современная кастомная тема WordPress с использованием Timber/Twig для шаблонизации и SCSS для стилей.

## 📋 Описание

Bookle - это кастомная тема WordPress, основанная на Underscores, с современным стеком технологий:
- **Шаблонизация:** Timber/Twig
- **Стили:** SCSS → CSS (с минификацией для production)
- **JavaScript:** ES6+ (минифицируется для production)
- **Окружения:** Поддержка development, staging, production
- **Зависимости:** Composer (PHP), npm (Frontend)

## 🚀 Быстрый старт

### Требования

- **PHP:** >= 7.4 (рекомендуется 8.0+)
- **WordPress:** >= 5.4
- **Node.js:** >= 14.x
- **Composer:** >= 2.0
- **MySQL/MariaDB:** >= 5.7

### Установка

1. **Клонируйте или скопируйте тему в директорию WordPress:**
   ```bash
   cd wp-content/themes/
   git clone <repository-url> bookle
   cd bookle
   ```

2. **Установите PHP зависимости:**
   ```bash
   # Если Composer не установлен глобально
   bash install-composer.sh
   
   # Установите зависимости
   composer install
   ```

3. **Установите Frontend зависимости:**
   ```bash
   npm install
   ```

4. **Настройте переменные окружения:**
   ```bash
   # Скопируйте пример файла
   cp .env.example .env
   
   # Или переключитесь на нужное окружение
   bash switch-env.sh development
   ```

5. **Настройте wp-config.php:**
   - См. [WP-CONFIG-SETUP.md](./WP-CONFIG-SETUP.md) для детальных инструкций
   - Добавьте `require_once` для `wp-config.env.php` в ваш `wp-config.php`

6. **Установите обязательные плагины:**
   - **Автоматически:** Запустите `bash install-plugins.sh` (требует WP-CLI)
   - **Вручную:** См. [REQUIRED-PLUGINS.md](./docs/REQUIRED-PLUGINS.md) для списка плагинов
   - **Timber** (устанавливается автоматически через скрипт)
   - **ACF Pro** (Advanced Custom Fields) - требует ручной установки

7. **Запустите режим разработки:**
   ```bash
   npm run dev
   ```

8. **Активируйте тему в WordPress:**
   - Перейдите в `Внешний вид → Темы`
   - Активируйте тему "bookle"

## 📁 Структура проекта

```
bookle/
├── assets/
│   ├── scss/          # Исходные SCSS файлы (РЕДАКТИРУЙТЕ ТОЛЬКО ЭТИ)
│   │   ├── main.scss
│   │   ├── variables.scss
│   │   └── ...
│   ├── css/          # Скомпилированные CSS файлы (НЕ РЕДАКТИРОВАТЬ!)
│   └── fonts/        # Шрифты
├── views/            # Twig шаблоны
│   ├── layouts/
│   ├── pages/
│   └── partials/
├── inc/              # PHP функции и настройки
│   ├── env-loader.php
│   └── ...
├── js/               # JavaScript файлы
│   ├── navigation.js
│   ├── button-ripple.js
│   └── theme.min.js  # Минифицированный (production)
├── languages/        # Файлы локализации
├── .env              # Переменные окружения (НЕ коммитить!)
├── .env.example      # Пример переменных окружения
├── composer.json     # PHP зависимости
├── package.json      # Frontend зависимости
└── functions.php     # Основной файл темы
```

## 🛠️ Разработка

### Команды разработки

```bash
# Запуск режима разработки (автокомпиляция при изменении файлов)
npm run dev

# Development сборка (однократная)
npm run build

# Production сборка (минифицированная)
npm run build:prod

# Или используйте build скрипт
bash build.sh production
```

### Работа со стилями

⚠️ **ВАЖНО:** Никогда не редактируйте файлы в `assets/css/` напрямую!

1. Редактируйте только файлы в `assets/scss/`
2. Файлы автоматически компилируются при сохранении (если запущен `npm run dev`)
3. Используйте `main.scss` как точку входа для импортов

Подробнее: [DEV-GUIDE.md](./DEV-GUIDE.md)

### Работа с окружениями

Тема поддерживает три окружения:
- **development** - для локальной разработки
- **staging** - для тестирования
- **production** - для продакшна

Переключение окружений:
```bash
bash switch-env.sh development
bash switch-env.sh staging
bash switch-env.sh production
```

Подробнее: [ENVIRONMENTS.md](./ENVIRONMENTS.md)

## 📚 Документация

### Развертывание

- **[DEPLOYMENT.md](./docs/DEPLOYMENT.md)** - Полная инструкция по развертыванию темы из Git
- **[REQUIRED-PLUGINS.md](./docs/REQUIRED-PLUGINS.md)** - Список обязательных плагинов
- **Автоматическая установка плагинов:** `bash install-plugins.sh` или `php install-plugins.php`

### Разработка

- [DEV-GUIDE.md](./DEV-GUIDE.md) - Руководство для разработчиков
- [BUILD-GUIDE.md](./BUILD-GUIDE.md) - Руководство по сборке
- [ENV-GUIDE.md](./ENV-GUIDE.md) - Работа с переменными окружения
- [ENVIRONMENTS.md](./ENVIRONMENTS.md) - Управление окружениями
- [PRODUCTION-SETUP.md](./PRODUCTION-SETUP.md) - Настройка production
- [REQUIRED-PLUGINS.md](./REQUIRED-PLUGINS.md) - Обязательные плагины
- [CHANGELOG.md](./CHANGELOG.md) - История изменений
- [ARCHITECTURE-REVIEW.md](./ARCHITECTURE-REVIEW.md) - Анализ архитектуры

## 🔧 Настройка

### Переменные окружения

Тема использует `.env` файлы для настройки. Основные переменные:

- `APP_ENV` - Окружение (development/staging/production)
- `WP_DEBUG` - Режим отладки WordPress
- `WP_HOME` - URL сайта
- `WP_SITEURL` - URL установки WordPress
- `FORM_EMAIL` - Email для отправки форм (опционально)
  - В development: автоматически используется `hrohas@gmail.com`
  - В production: используется email администратора сайта
  - Можно переопределить через `FORM_EMAIL` в `.env`
- `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_HOST` - Настройки БД

Полный список: [.env.example](./.env.example) (создайте файл на основе ENV-GUIDE.md)

### Timber/Twig

Тема использует Timber для шаблонизации. Шаблоны находятся в `views/`:

- `views/layouts/` - Базовые шаблоны
- `views/pages/` - Шаблоны страниц
- `views/partials/` - Частичные шаблоны (компоненты)

### ACF (Advanced Custom Fields)

Тема интегрирована с ACF Pro. Настройки ACF находятся в:
- `functions.php` - Регистрация опций страниц
- ACF поля настраиваются через админку WordPress

## 🚀 Деплой

### Production сборка

```bash
# Переключитесь на production окружение
bash switch-env.sh production

# Создайте production сборку
bash build.sh production
```

### Чек-лист перед деплоем

- [ ] Переключиться на production окружение
- [ ] Создать production сборку (`npm run build:prod`)
- [ ] Проверить что source maps удалены
- [ ] Проверить размеры файлов (должны быть минифицированы)
- [ ] Протестировать сайт локально
- [ ] Загрузить файлы на сервер
- [ ] Проверить работу на production

Подробнее: [PRODUCTION-SETUP.md](./PRODUCTION-SETUP.md)

## 🧪 Тестирование

### Линтинг

```bash
# PHP линтинг
npm run lint:php
npm run lint:wpcs

# JavaScript линтинг
npm run lint:js

# SCSS линтинг
npm run lint:scss
```

## 📦 Зависимости

### PHP (Composer)
- `timber/timber` - Шаблонизатор Twig для WordPress
- `vlucas/phpdotenv` - Загрузка переменных окружения

### Frontend (npm)
- `sass` - Компилятор SCSS
- `terser` - Минификатор JavaScript
- `@wordpress/scripts` - Инструменты WordPress

Полный список: [composer.json](./composer.json), [package.json](./package.json)

## 🔐 Безопасность

- `.env` файлы исключены из Git (`.gitignore`)
- Source maps не создаются в production
- Чувствительные файлы защищены
- Переменные окружения не попадают в репозиторий

## 📝 Версионирование

Проект использует [Semantic Versioning](https://semver.org/):
- **MAJOR** - Несовместимые изменения API
- **MINOR** - Новая функциональность с обратной совместимостью
- **PATCH** - Исправления ошибок

История изменений: [CHANGELOG.md](./CHANGELOG.md)

## 🤝 Поддержка

- Документация: См. файлы `*-GUIDE.md` в корне темы
- Проблемы: Создайте issue в репозитории
- Вопросы: Обратитесь к команде разработки

## 📄 Лицензия

GPL-2.0-or-later

---

**Версия:** 1.0.0  
**Последнее обновление:** 2024-12-19

