# ✅ Настройка Git репозитория завершена

Проект настроен для загрузки на Git. В репозиторий будет попадать **только тема bookle** и необходимые файлы для тестирования.

## 📦 Что будет в Git репозитории

✅ **Включено:**
- `wp-content/themes/bookle/` - вся тема (249 файлов)
- `package.json` и `package-lock.json` - зависимости для тестирования
- `README.md` - документация проекта
- `SETUP-GIT.md` - инструкция по настройке Git
- `.gitignore` - правила игнорирования файлов

❌ **Исключено:**
- Все плагины WordPress (`wp-content/plugins/`)
- WordPress core (`wp-admin/`, `wp-includes/`)
- Загрузки (`wp-content/uploads/`)
- `node_modules/` и `vendor/` (зависимости)
- Файлы окружения (`.env.*`, кроме `.env.example`)
- Скомпилированные source maps (`.map` файлы)
- Логи и временные файлы

## 🚀 Следующие шаги

### 1. Проверьте настройки

```bash
cd /Applications/MAMP/htdocs

# Посмотрите, какие файлы будут добавлены
git status

# Проверьте детальный список
git add --dry-run . | head -20
```

### 2. Добавьте файлы в Git

```bash
# Добавить все файлы (только те, что не игнорируются)
git add .

# Проверить, что добавлено
git status
```

### 3. Создайте первый коммит

```bash
git commit -m "Initial commit: Add bookle theme and test dependencies"
```

### 4. Подключите удаленный репозиторий

```bash
# Замените <repository-url> на URL вашего репозитория
git remote add origin <repository-url>

# Проверьте подключение
git remote -v
```

### 5. Отправьте код на Git

```bash
# Отправьте в удаленный репозиторий
git push -u origin main

# Или, если ваша ветка называется master:
# git push -u origin master
```

## 📋 Важные замечания

### Плагины не включены в репозиторий

Тема использует следующие плагины, которые **необходимо установить отдельно**:

1. **Timber** (обязательный) - устанавливается через WordPress или WP-CLI
2. **Advanced Custom Fields (ACF) Pro** (обязательный) - платный плагин
3. **curcor-framework** - используется темой
4. **wb-facet-filters** - используется для фильтрации товаров
5. **WooCommerce** - требуется для интернет-магазина

Подробная информация в `wp-content/themes/bookle/docs/REQUIRED-PLUGINS.md`

### Зависимости темы

После клонирования репозитория необходимо установить зависимости:

```bash
# PHP зависимости (Composer)
cd wp-content/themes/bookle
composer install

# Frontend зависимости (npm)
npm install
```

### Файлы окружения

Создайте файл `.env` на основе `.env.example`:

```bash
cp wp-content/themes/bookle/.env.example wp-content/themes/bookle/.env
```

## 🔍 Проверка результата

После отправки на Git проверьте удаленный репозиторий:

1. ✅ Должна быть только директория `wp-content/themes/bookle/`
2. ✅ Должны быть файлы `package.json`, `package-lock.json`
3. ✅ Должны быть файлы `README.md`, `.gitignore`
4. ❌ НЕ должно быть плагинов, WordPress core, `node_modules`, `vendor`

## 📚 Дополнительная документация

- **README.md** - основная документация проекта
- **SETUP-GIT.md** - подробная инструкция по настройке Git
- **wp-content/themes/bookle/docs/** - документация темы

## ⚠️ Если что-то пошло не так

### В Git попали лишние файлы

```bash
# Удалите файлы из индекса Git (но не с диска)
git rm --cached <путь-к-файлу>

# Для директории
git rm -r --cached <путь-к-директории>

# Затем обновите .gitignore и закоммитьте
git add .gitignore
git commit -m "Update .gitignore"
```

### Тема не попадает в Git

Проверьте путь к теме - должен быть `wp-content/themes/bookle/`

### Очистка кэша Git

Если после изменения `.gitignore` файлы все еще игнорируются неправильно:

```bash
git rm -r --cached .
git add .
git commit -m "Update .gitignore"
```

---

**Готово!** Теперь вы можете безопасно загрузить проект на Git. В репозитории будет только тема и необходимые файлы для тестирования.

