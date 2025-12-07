# 🏗️ Руководство по сборке темы

## 📋 Обзор

Тема поддерживает два режима сборки:
- **Development** - для разработки (с source maps, без минификации)
- **Production** - для продакшна (минифицированный CSS и JS, без source maps)

---

## 🚀 Быстрый старт

### Development сборка (для разработки)

```bash
# Автоматическая компиляция при изменении файлов
npm run dev

# Или однократная компиляция
npm run build
```

### Production сборка (для деплоя)

```bash
# Используя npm скрипт
npm run build:prod

# Или используя build.sh скрипт
bash build.sh production
```

---

## 📝 Доступные команды

### NPM скрипты

| Команда | Описание |
|---------|----------|
| `npm run dev` | Запуск режима разработки с автокомпиляцией |
| `npm run build` | Development сборка (expanded, с source maps) |
| `npm run build:prod` | Production сборка (compressed CSS/JS, без source maps) |
| `npm run watch:assets` | Следить за изменениями SCSS файлов |
| `npm run compile:assets` | Компиляция SCSS → CSS (development) |
| `npm run compile:assets:prod` | Компиляция SCSS → CSS (production, минифицированная) |
| `npm run minify:js` | Минификация JS с source map (development) |
| `npm run minify:js:prod` | Минификация JS без source map (production) |
| `npm run clean:maps` | Удаление всех source maps (CSS и JS) |

### Build скрипт

```bash
# Production сборка
bash build.sh production

# Development сборка
bash build.sh dev
```

---

## 🔧 Различия между режимами

### Development режим

**Характеристики:**
- ✅ CSS не минифицирован (`--style=expanded`)
- ✅ Source maps создаются (`.map` файлы)
- ✅ Легко отлаживать в DevTools
- ✅ Быстрая компиляция

**Использование:**
- Локальная разработка
- Отладка стилей
- Тестирование изменений

**Команда:**
```bash
npm run build
# или
bash build.sh dev
```

### Production режим

**Характеристики:**
- ✅ CSS минифицирован (`--style=compressed`)
- ✅ JavaScript минифицирован (объединен в `theme.min.js`)
- ❌ Source maps удалены
- ✅ Меньший размер файлов
- ✅ Быстрая загрузка
- ✅ Меньше HTTP запросов (один JS файл вместо трех)

**Использование:**
- Деплой на production
- Финальная сборка перед релизом
- Оптимизация производительности

**Команда:**
```bash
npm run build:prod
# или
bash build.sh production
```

---

## 📊 Сравнение размеров

Примерные размеры файлов:

| Режим | CSS Размер | JS Размер | Source Maps |
|-------|------------|-----------|-------------|
| Development | ~150 KB | ~8 KB (3 файла) | ✅ Есть |
| Production | ~120 KB | ~2.4 KB (1 файл) | ❌ Нет |

**Экономия:** 
- CSS: ~20% размера файла
- JS: ~70% размера файла + меньше HTTP запросов

---

## 🔄 Workflow разработки

### 1. Разработка

```bash
# Запустите режим разработки
npm run dev

# Редактируйте SCSS файлы в assets/scss/
# Файлы автоматически компилируются при сохранении
```

### 2. Тестирование

```bash
# После завершения разработки, протестируйте
npm run build
# Проверьте сайт в браузере
```

### 3. Production сборка

```bash
# Перед деплоем создайте production сборку
bash build.sh production

# Или
npm run build:prod
```

### 4. Деплой

```bash
# Загрузите файлы на сервер
# Убедитесь что source maps не загружаются (они уже удалены)
```

---

## ⚙️ Настройка

### Автоматическая сборка по окружению

Скрипт `build.sh` автоматически проверяет текущее окружение из `.env` файла:

```bash
# Если APP_ENV=production, рекомендуется использовать production build
bash switch-env.sh production
bash build.sh production
```

### Интеграция с CI/CD

Для автоматической сборки в CI/CD:

```yaml
# Пример для GitHub Actions
- name: Build theme
  run: |
    cd wp-content/themes/bookle
    npm install
    npm run build:prod
```

---

## 🐛 Отладка

### Проблема: CSS не минифицируется

**Решение:**
```bash
# Убедитесь что используете правильную команду
npm run build:prod  # для production
npm run build      # для development
```

### Проблема: Source maps не удаляются

**Решение:**
```bash
# Удалите вручную
npm run clean:maps

# Или удалите все .map файлы
find assets/css -name "*.map" -delete
```

### Проблема: Изменения не применяются

**Решение:**
1. Очистите кэш браузера (Cmd+Shift+R)
2. Проверьте что файлы скомпилированы
3. Проверьте путь к файлам в `functions.php`

---

## 📁 Структура файлов

```
assets/
├── scss/              # Исходные SCSS файлы
│   ├── main.scss
│   ├── variables.scss
│   └── ...
└── css/               # Скомпилированные CSS файлы
    ├── main.css       # Development или Production версия
    └── main.css.map   # Только в development режиме

js/
├── navigation.js      # Исходные JS файлы
├── button-ripple.js
├── customizer.js
└── theme.min.js        # Минифицированный JS (только в production)
```

---

## ✅ Чек-лист перед production деплоем

- [ ] Переключиться на production окружение: `bash switch-env.sh production`
- [ ] Создать production сборку: `bash build.sh production`
- [ ] Проверить что source maps удалены
- [ ] Проверить размер CSS файла (должен быть меньше)
- [ ] Проверить что `theme.min.js` создан
- [ ] Проверить размер JS файла (должен быть меньше)
- [ ] Протестировать сайт после сборки
- [ ] Проверить что стили и скрипты работают корректно
- [ ] Проверить в DevTools что загружается `theme.min.js` (в production)

---

## 📚 Дополнительная информация

- [DEV-GUIDE.md](./DEV-GUIDE.md) - Руководство разработчика
- [PRODUCTION-SETUP.md](./PRODUCTION-SETUP.md) - Настройка production
- [ENVIRONMENTS.md](./ENVIRONMENTS.md) - Управление окружениями

---

**Последнее обновление:** 2024-12-19

