# 🔧 Рефакторинг компонентов фильтров

## Выполненные задачи

### 1. ✅ Создание переиспользуемых миксинов

Создан файл `assets/scss/components/filters/mixins/_dropdown.scss` с миксинами:

- **`@mixin dropdown-base($position)`** - базовые стили для всех dropdown компонентов
- **`@mixin dropdown-open`** - состояние открытого dropdown
- **`@mixin dropdown-list($gap)`** - стили для списка (ul)
- **`@mixin dropdown-item`** - стили для элемента списка (li)
- **`@mixin filter-section-title($desktop-size, $mobile-size)`** - типографика заголовков секций
- **`@mixin filter-text($size)`** - типографика текста фильтров
- **`@mixin filter-button`** - базовые стили кнопок фильтров

### 2. ✅ Рефакторинг SCSS файлов

Все компоненты фильтров переписаны с использованием миксинов и CSS переменных:

#### `_all-filters.scss`
- Использует `@include filter-section-title()`, `@include filter-text()`, `@include dropdown-list()`, `@include dropdown-item()`
- Все значения вынесены в CSS переменные из `variables.scss`

#### `_category-dropdown.scss`
- Использует `@include dropdown-base(left)`, `@include dropdown-open`, `@include dropdown-list()`, `@include dropdown-item()`, `@include filter-text()`

#### `_sort-dropdown.scss`
- Использует `@include dropdown-base(right)`, `@include dropdown-open`, `@include dropdown-list()`, `@include dropdown-item()`, `@include filter-text()`

#### `_catalog-filters.scss`
- Использует `@include filter-button`, `@include filter-text()`
- Использует CSS переменные для размеров иконок

### 3. ✅ Организация файлов в директории

#### Структура директорий:

```
assets/scss/components/filters/
├── mixins/
│   └── _dropdown.scss          # Переиспользуемые миксины
├── _all-filters.scss            # Компонент всех фильтров
├── _catalog-filters.scss        # Компонент фильтров каталога
├── _category-dropdown.scss      # Выпадающий список категорий
├── _sort-dropdown.scss          # Выпадающий список сортировки
└── _index.scss                  # Централизованный импорт

js/filters/
└── all-filters.js               # JavaScript для фильтров

views/components/filters/
├── all-filters.twig             # Шаблон всех фильтров
├── catalog-filters.twig         # Шаблон фильтров каталога
├── category-dropdown.twig       # Шаблон выпадающего списка категорий
└── sort-dropdown.twig           # Шаблон выпадающего списка сортировки
```

### 4. ✅ Обновление импортов и путей

#### `assets/scss/main.scss`
```scss
// Было:
@import 'components/catalog-filters';
@import 'components/category-dropdown';
@import 'components/sort-dropdown';
@import 'components/all-filters';

// Стало:
@import 'components/filters';
```

#### `config/assets.php`
```php
// Было:
wp_enqueue_script( 'bookle-all-filters', get_template_directory_uri() . '/js/all-filters.js', ... );

// Стало:
wp_enqueue_script( 'bookle-all-filters', get_template_directory_uri() . '/js/filters/all-filters.js', ... );
```

#### `views/catalog.twig`
```twig
// Было:
{% include 'components/catalog-filters.twig' %}
{% include 'components/all-filters.twig' %}

// Стало:
{% include 'components/filters/catalog-filters.twig' %}
{% include 'components/filters/all-filters.twig' %}
```

#### Внутренние пути в Twig компонентах
- `catalog-filters.twig` → `components/filters/category-dropdown.twig`, `components/filters/sort-dropdown.twig`
- Обновлены комментарии Usage во всех Twig файлах

## Использование CSS переменных

Все компоненты теперь используют переменные из `variables.scss`:

- `--font-family`, `--font-regular` - типографика
- `--fs-base`, `--fs-sm`, `--fs-lg` - размеры шрифтов
- `--sp-4`, `--sp-8`, `--sp-12`, `--sp-16`, `--sp-24`, `--sp-40` - отступы
- `--color-black`, `--color-white`, `--color-gray-light` - цвета
- `--border-radius-sm`, `--border-radius-lg` - радиусы скругления
- `--line-height-tight`, `--line-height-normal` - межстрочные интервалы
- `--letter-spacing-tight` - межбуквенные интервалы
- `--opacity-hover` - прозрачность при наведении
- `--icon-size-sm` - размеры иконок
- `--color-filter-overlay` - цвет overlay фильтров

## Преимущества рефакторинга

1. ✅ **Переиспользование кода** - общие стили вынесены в миксины
2. ✅ **Единообразие** - все dropdown компоненты используют одинаковые базовые стили
3. ✅ **Легкость поддержки** - изменения в одном месте применяются ко всем компонентам
4. ✅ **Организация** - все файлы фильтров в одной директории
5. ✅ **Масштабируемость** - легко добавлять новые фильтры используя существующие миксины
6. ✅ **Использование переменных** - все значения централизованы в `variables.scss`

## Статистика

- **Создано миксинов:** 7
- **Рефакторинг файлов:** 4 SCSS файла
- **Организация:** 3 директории (scss, js, views)
- **Обновлено путей:** 5 файлов (main.scss, assets.php, catalog.twig, + 2 внутренних)

## Совместимость

- ✅ Все существующие классы сохранены
- ✅ JavaScript работает без изменений
- ✅ Функциональность полностью сохранена
- ✅ Нет breaking changes

