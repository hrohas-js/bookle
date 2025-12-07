# Header Component - Documentation

## ✅ Компонент Header успешно создан!

**Дата создания:** 20 ноября 2025

---

## 📋 Что было создано

### 1. SCSS файлы

#### `assets/scss/variables.scss` (обновлен)
Добавлены новые CSS переменные:
- `--sp-64` - глобальный padding 64px (адаптивный)
- `--header-py` - вертикальный padding header (21.5px)
- `--header-logo-gap` - расстояние от лого до меню (24px)
- `--header-menu-gap` - расстояние между пунктами меню (32px)
- `--container-px` - глобальный padding контейнера десктоп (64px)
- `--container-px-mobile` - глобальный padding контейнера мобайл (20px)
- `--btn-*` - переменные для кнопки
- `--color-*` - цветовая палитра

#### `assets/scss/btn.scss` (новый)
Компонент кнопки с BEM методологией:
- Класс: `.btn`
- Модификаторы: `.btn_primary`, `.btn_disabled`
- Адаптивные размеры на основе CSS переменных
- Hover и focus состояния
- Доступность (accessibility)

#### `assets/scss/header.scss` (новый)
Компонент header с BEM методологией:
- Класс: `.header`
- Элементы: `__container`, `__logo`, `__nav`, `__menu`, `__menu-item`, `__menu-link`, `__actions`, `__toggle`
- Модификаторы: `__nav_open`, `__toggle_open`, `__menu-link_active`
- Адаптивный дизайн (desktop + mobile menu)
- Мобильное меню с бургер-кнопкой

### 2. Twig шаблоны

#### `views/partials/button.twig` (новый)
Переиспользуемый компонент кнопки:

**Использование:**
```twig
{% include 'partials/button.twig' with {
  text: 'Текст кнопки',
  url: '#',
  modifier: 'primary',
  classes: 'дополнительные-классы'
} %}
```

**Параметры:**
- `text` - текст кнопки (обязательно)
- `url` - ссылка (по умолчанию '#')
- `modifier` - модификатор: 'primary', 'disabled'
- `classes` - дополнительные CSS классы
- `attributes` - дополнительные HTML атрибуты
- `tag` - тег: 'a' или 'button' (по умолчанию 'a')

#### `views/partials/header.twig` (новый)
Компонент шапки сайта:
- SEO оптимизирован (Schema.org разметка)
- Адаптивное меню с мобильной версией
- Логотип через ACF
- Навигационное меню WordPress
- CTA кнопка через ACF
- JavaScript для мобильного меню
- Полная доступность (ARIA атрибуты)

#### `views/layouts/base.twig` (обновлен)
Подключен header компонент через `{% include 'partials/header.twig' %}`

### 3. PHP код

#### `functions.php` (обновлен)

**Добавлено:**
1. **Timber контекст** - передача ACF полей в шаблоны:
   - `header_logo` - логотип header
   - `header_button_text` - текст кнопки
   - `header_button_url` - ссылка кнопки

2. **ACF Options Pages** - административные страницы:
   - Theme Settings (главная страница настроек)
   - Header Settings (настройки header)

---

## 🎨 Стилизация

### BEM методология

Используется классическая BEM нотация:
- **Блок:** `.header`
- **Элемент:** `.header__nav`
- **Модификатор:** `.header__nav_open`
- **Составные названия:** через дефис (`.swiper-container`)

### Адаптивность

Все размеры используют CSS `calc()` с плавным масштабированием:
- **Desktop:** 1024px - 1920px
- **Mobile breakpoint:** 767px и меньше
- **Tablet breakpoint:** 1023px и меньше

### Цвета

```scss
--color-black: #010101
--color-border: rgba(1, 1, 1, 0.15)
--color-white: #ffffff
```

---

## 🔧 Настройка через ACF

### Необходимые ACF поля

Создайте следующие поля в ACF (если плагин установлен):

**Location:** Theme Settings → Header

1. **header_logo** (Image)
   - Field Type: Image
   - Return Format: Array
   - Field Name: header_logo
   - Label: Header Logo

2. **header_button_text** (Text)
   - Field Type: Text
   - Field Name: header_button_text
   - Label: Button Text
   - Default Value: "Связаться"

3. **header_button_url** (URL/Text)
   - Field Type: URL or Text
   - Field Name: header_button_url
   - Label: Button URL
   - Default Value: "#"

---

## 📱 Мобильная версия

### Особенности:
- Бургер-меню (3 полоски)
- Полноэкранное меню с анимацией
- Блокировка прокрутки body при открытом меню
- Закрытие по клику вне меню
- Закрытие по клавише Escape
- Адаптивные отступы (20px вместо 64px)

### JavaScript функционал:
- Встроен в `header.twig`
- Нет зависимостей от внешних библиотек
- Vanilla JavaScript
- Обработка событий: click, keydown
- ARIA атрибуты для доступности

---

## 🌐 SEO оптимизация

### Schema.org разметка:
- `itemscope itemtype="https://schema.org/WPHeader"` - header
- `itemscope itemtype="https://schema.org/Organization"` - logo
- `itemscope itemtype="https://schema.org/SiteNavigationElement"` - навигация

### Семантическая разметка:
- `<header role="banner">` - главный header
- `<nav role="navigation" aria-label="Main navigation">` - навигация
- `alt` атрибуты для изображений
- `title` и `aria-label` для ссылок
- Пропущен контент для скринридеров (skip-link)

---

## 📝 Использование

### В Twig шаблонах:

Header автоматически подключен в `base.twig` и будет отображаться на всех страницах.

### Кнопка отдельно:

```twig
{# Простая кнопка #}
{% include 'partials/button.twig' with {
  text: 'Связаться',
  url: '/contact'
} %}

{# Primary кнопка #}
{% include 'partials/button.twig' with {
  text: 'Отправить',
  url: '#',
  modifier: 'primary'
} %}

{# Button элемент #}
{% include 'partials/button.twig' with {
  text: 'Submit',
  tag: 'button',
  attributes: 'type="submit"'
} %}
```

---

## 🚀 Компиляция

### Команды npm:

```bash
# Однократная компиляция
npm run compile:assets

# Watch режим (авто-компиляция)
npm run watch:assets
```

### Результат:
- Файл: `assets/css/main.css`
- Размер: ~18KB (несжатый)
- Включает: все утилиты + компоненты (btn, header)

---

## 📂 Структура файлов

```
bookle/
├── assets/
│   ├── scss/
│   │   ├── variables.scss       ✅ Обновлен
│   │   ├── btn.scss             ✅ Новый
│   │   ├── header.scss          ✅ Новый
│   │   └── main.scss            ✅ Обновлен
│   └── css/
│       └── main.css             ✅ Скомпилирован
├── views/
│   ├── layouts/
│   │   └── base.twig            ✅ Обновлен
│   └── partials/
│       ├── button.twig          ✅ Новый
│       └── header.twig          ✅ Новый
└── functions.php                ✅ Обновлен
```

---

## ✅ Checklist внедрения

- [x] Созданы CSS переменные для header
- [x] Создан компонент кнопки (SCSS + Twig)
- [x] Создан компонент header (SCSS + Twig)
- [x] Подключен header в base.twig
- [x] Настроен Timber контекст для ACF
- [x] Зарегистрированы ACF Options Pages
- [x] Скомпилированы SCSS файлы
- [x] Добавлена SEO разметка
- [x] Реализована мобильная версия
- [x] Применена BEM методология

---

## 🎯 Следующие шаги

1. **Установить ACF плагин** (если еще не установлен)
2. **Создать ACF поля** согласно инструкции выше
3. **Загрузить логотип** через Theme Settings → Header
4. **Настроить меню** в WordPress (Appearance → Menus → Primary)
5. **Протестировать** на разных устройствах
6. **Настроить кнопку** (текст и ссылка)

---

## 🐛 Возможные проблемы

### Меню не отображается
- Проверьте, что создано меню в WordPress
- Убедитесь, что меню назначено на локацию "Primary"

### Логотип не показывается
- Установите ACF плагин
- Создайте поле `header_logo` в Theme Settings → Header
- Загрузите изображение логотипа

### Стили не применяются
- Запустите `npm run compile:assets`
- Очистите кеш браузера
- Проверьте, что файл `assets/css/main.css` обновлен

---

## 📞 Техническая информация

**Технологии:**
- WordPress + Timber/Twig
- SCSS (Dart Sass)
- BEM методология
- Schema.org разметка
- Vanilla JavaScript
- CSS Custom Properties
- Fluid Typography & Spacing

**Браузеры:**
- Chrome/Edge (последние версии)
- Firefox (последние версии)
- Safari (последние версии)
- Mobile browsers

---

**Готово к использованию!** 🎉

Компонент header полностью функционален и готов к наполнению контентом через WordPress административную панель.

