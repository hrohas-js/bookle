# Bookle WordPress Theme

Репозиторий содержит только тему WordPress **bookle** и необходимые файлы для тестирования.

## 📋 Структура репозитория

```
.
├── wp-content/
│   └── themes/
│       └── bookle/          # Тема WordPress
├── package.json              # Зависимости для тестирования (Puppeteer)
├── package-lock.json         # Lock файл для тестов
└── README.md                 # Этот файл
```

## 🚀 Установка

### 1. Клонирование репозитория

Если вы клонируете этот репозиторий в существующий WordPress проект:

```bash
# Перейдите в директорию тем WordPress
cd /path/to/wordpress/wp-content/themes/

# Клонируйте репозиторий
git clone <repository-url> bookle

# Перейдите в директорию темы
cd bookle
```

### 2. Установка зависимостей темы

#### PHP зависимости (Composer)

```bash
# Если Composer не установлен глобально
bash install-composer.sh

# Установите зависимости
composer install
```

#### Frontend зависимости (npm)

```bash
npm install
```

### 3. Установка обязательных плагинов

Тема требует следующие плагины для корректной работы:

#### 🔴 Критически важные плагины:

1. **Timber** (обязательный)
   ```bash
   wp plugin install timber-library --activate
   ```
   Или через админку WordPress: `Плагины → Добавить новый → Timber`

2. **Advanced Custom Fields (ACF) Pro** (обязательный)
   - Приобретите лицензию на [advancedcustomfields.com](https://www.advancedcustomfields.com/pro/)
   - Установите через админку: `Плагины → Добавить новый → Загрузить плагин`

#### ⚠️ Дополнительные плагины, используемые темой:

3. **curcor-framework** - используется темой для дополнительной функциональности
4. **wb-facet-filters** - используется для фильтрации товаров в каталоге
5. **WooCommerce** - требуется для работы интернет-магазина

Подробную информацию см. в [REQUIRED-PLUGINS.md](wp-content/themes/bookle/docs/REQUIRED-PLUGINS.md)

### 4. Настройка окружения

```bash
# Скопируйте пример файла окружения
cp .env.example .env

# Или переключитесь на нужное окружение
bash switch-env.sh development
```

### 5. Настройка wp-config.php

Добавьте в ваш `wp-config.php` (в корне WordPress):

```php
// Загрузка конфигурации темы
if (file_exists(__DIR__ . '/wp-content/themes/bookle/wp-config.env.php')) {
    require_once __DIR__ . '/wp-content/themes/bookle/wp-config.env.php';
}
```

Подробные инструкции см. в [WP-CONFIG-SETUP.md](wp-content/themes/bookle/docs/WP-CONFIG-SETUP.md)

### 6. Активация темы

- Перейдите в `Внешний вид → Темы` в админке WordPress
- Активируйте тему "bookle"

## 🧪 Тестирование

В корне проекта есть `package.json` с зависимостями для автоматизированного тестирования (Puppeteer).

```bash
# Установите зависимости для тестов
npm install

# Запустите тесты (если они настроены)
npm test
```

## 📚 Документация

Вся документация по теме находится в директории `wp-content/themes/bookle/docs/`:

- [README.md](wp-content/themes/bookle/README.md) - Основная документация темы
- [REQUIRED-PLUGINS.md](wp-content/themes/bookle/docs/REQUIRED-PLUGINS.md) - Обязательные плагины
- [DEV-GUIDE.md](wp-content/themes/bookle/docs/DEV-GUIDE.md) - Руководство разработчика
- [PRODUCTION-SETUP.md](wp-content/themes/bookle/docs/PRODUCTION-SETUP.md) - Настройка для production

## ⚙️ Разработка

```bash
# Запуск режима разработки (автокомпиляция SCSS)
npm run dev

# Сборка для production
npm run build:prod
```

## 📝 Важные замечания

1. **Плагины не включены в репозиторий** - они должны быть установлены отдельно в WordPress
2. **node_modules и vendor игнорируются** - они устанавливаются через `npm install` и `composer install`
3. **Файлы окружения (.env) игнорируются** - создайте их на основе `.env.example`
4. **Скомпилированные файлы (.map) игнорируются** - они генерируются при сборке

## 🔧 Структура темы

```
bookle/
├── assets/          # Ресурсы (SCSS, CSS, JS, изображения, шрифты)
├── views/           # Twig шаблоны
├── controllers/     # PHP контроллеры
├── inc/             # PHP функции и настройки
├── js/              # JavaScript файлы
├── config/          # Конфигурационные файлы
├── docs/            # Документация
└── functions.php    # Основной файл темы
```

## 📄 Лицензия

См. файл [LICENSE](wp-content/themes/bookle/LICENSE) в директории темы.

---

**Последнее обновление:** 2024-12-19

