# 🚀 Руководство разработчика - Bookle Theme

## 📋 Содержание
- [Автосохранение и автокомпиляция](#автосохранение-и-автокомпиляция)
- [Структура проекта](#структура-проекта)
- [Команды NPM](#команды-npm)
- [Работа со стилями](#работа-со-стилями)

---

## 🔄 Автосохранение и автокомпиляция

### Автосохранение файлов

Настройки автосохранения уже настроены в `.vscode/settings.json`:

- ✅ **Автосохранение включено** с задержкой 1 секунда
- ✅ **Автоформатирование** при сохранении
- ✅ **Валидация SCSS/CSS** в реальном времени

### Автокомпиляция SCSS → CSS

#### Запуск режима разработки (рекомендуется)

```bash
npm run dev
```

или

```bash
npm run watch:assets
```

Это запустит автоматическую компиляцию всех SCSS файлов при их изменении:
- 📁 `assets/scss/*.scss` → `assets/css/*.css`
- 🗺️ Создаёт source maps для удобной отладки
- 🔄 Автоматически перекомпилирует при изменении любого SCSS файла

#### Development сборка (для разработки)

```bash
npm run build
```

или

```bash
npm run compile:assets
```

#### Production сборка (для продакшена)

```bash
npm run build:prod
```

или используя build скрипт:

```bash
bash build.sh production
```

**Важно:** Production сборка:
- ✅ Минифицирует CSS (`--style=compressed`)
- ✅ Минифицирует и объединяет JavaScript в `theme.min.js`
- ✅ Удаляет source maps
- ✅ Оптимизирует для production
- ✅ Меньше HTTP запросов (один JS файл вместо трех)

**Результат:**
- CSS: ~20% экономии размера
- JS: ~60% экономии размера + меньше HTTP запросов

Подробнее: [BUILD-GUIDE.md](./BUILD-GUIDE.md)

---

## 📁 Структура проекта

```
bookle/
├── assets/
│   ├── scss/           # Исходные SCSS файлы
│   │   ├── main.scss   # Главный файл, импортирует все остальные
│   │   ├── variables.scss
│   │   ├── reset.scss
│   │   ├── typography.scss
│   │   ├── spacing.scss
│   │   ├── padding.scss
│   │   ├── btn.scss
│   │   └── header.scss
│   └── css/            # Скомпилированные CSS файлы (НЕ РЕДАКТИРОВАТЬ!)
│       ├── main.css
│       └── main.css.map
├── views/              # Twig шаблоны
│   ├── layouts/
│   ├── pages/
│   └── partials/
└── .vscode/           # Настройки VS Code
    └── settings.json
```

---

## 💻 Команды NPM

### Основные команды

| Команда | Описание |
|---------|----------|
| `npm run dev` | 🔄 Запуск режима разработки с автокомпиляцией |
| `npm run build` | 🏗️ Development сборка (expanded, с source maps) |
| `npm run build:prod` | 🚀 Production сборка (compressed CSS/JS, без source maps) |
| `npm run watch:assets` | 👀 То же что и `dev`, следит за изменениями SCSS |
| `npm run compile:assets` | ⚡ Компилирует SCSS один раз (development) |
| `npm run compile:assets:prod` | ⚡ Компилирует SCSS с минификацией (production) |
| `npm run minify:js` | ⚡ Минифицирует JS с source map (development) |
| `npm run minify:js:prod` | ⚡ Минифицирует JS без source map (production) |
| `npm run clean:maps` | 🧹 Удаляет все source maps (CSS и JS) |

### Дополнительные команды

| Команда | Описание |
|---------|----------|
| `npm run watch` | Следит за sass/ директорией (основной style.css) |
| `npm run compile:css` | Компилирует основной style.css |
| `npm run compile:rtl` | Создаёт RTL версию стилей |
| `npm run lint:scss` | Проверяет SCSS на ошибки |
| `npm run lint:js` | Проверяет JavaScript на ошибки |
| `npm run bundle` | Создаёт ZIP архив темы |

---

## 🎨 Работа со стилями

### Порядок работы

1. **Запустите режим разработки:**
   ```bash
   npm run dev
   ```

2. **Редактируйте SCSS файлы** в `assets/scss/`
   - Файлы автоматически сохранятся (автосохранение VS Code)
   - SCSS автоматически скомпилируется в CSS

3. **Обновите браузер** чтобы увидеть изменения

### Важные правила

- ⚠️ **НИКОГДА не редактируйте файлы в `assets/css/`** напрямую!
- ✅ Все изменения делайте только в `assets/scss/`
- 📝 Используйте `main.scss` как точку входа
- 🎯 Создавайте новые файлы в `scss/` и импортируйте их в `main.scss`

### Добавление нового SCSS модуля

1. Создайте файл в `assets/scss/`, например `footer.scss`
2. Добавьте импорт в `main.scss`:
   ```scss
   @import 'footer';
   ```
3. Сохраните - файл автоматически скомпилируется

### Переменные и миксины

Все переменные и миксины находятся в `variables.scss`. Используйте их во всех модулях:

```scss
// Пример использования переменных
.my-element {
  color: var(--color-primary);
  font-family: var(--font-family-base);
  padding: var(--spacing-md);
}
```

---

## 🐛 Отладка

### Source Maps

При работе в режиме разработки создаются source maps (`.map` файлы), которые позволяют:
- 🔍 Видеть исходные SCSS файлы в DevTools браузера
- 📍 Точно определять, в каком SCSS файле находится стиль
- 🎯 Быстро находить и исправлять проблемы

### Проверка компиляции

Если изменения не применяются:
1. Убедитесь, что `npm run dev` запущен
2. Проверьте терминал на ошибки компиляции
3. Проверьте, что редактируете файлы в `scss/`, а не в `css/`
4. Жёстко обновите браузер (Cmd+Shift+R на Mac)

---

## ⚙️ Настройки VS Code

Файл `.vscode/settings.json` содержит:

- **Автосохранение** через 1 секунду после прекращения набора
- **Форматирование при сохранении** для всех файлов
- **Валидация SCSS/CSS**
- **Исключение из отслеживания** node_modules, vendor, compiled CSS

Эти настройки применяются автоматически при открытии проекта в VS Code.

---

## 🎓 Дополнительная информация

### Документация
- [Sass Documentation](https://sass-lang.com/documentation)
- [WordPress Theme Handbook](https://developer.wordpress.org/themes/)
- [Timber Documentation](https://timber.github.io/docs/)

### Поддержка
Если возникли проблемы:
1. Проверьте, что все зависимости установлены: `npm install`
2. Перезапустите режим разработки: `npm run dev`
3. Очистите кэш браузера

---

**Приятной разработки! 🚀**

