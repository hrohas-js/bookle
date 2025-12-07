# 🔴 КРИТИЧЕСКИ ВАЖНЫЙ КОНТЕКСТ: WooCommerce Фильтры Каталога

**Проект:** Bookle Theme  
**Платформа:** WordPress + WooCommerce  
**Дата создания:** 2024-11-26  
**Статус:** Production Ready

---

## 📋 ОГЛАВЛЕНИЕ

1. [Архитектура компонентов](#архитектура-компонентов)
2. [Селекторы и DOM структура](#селекторы-и-dom-структура)
3. [Взаимодействие компонентов](#взаимодействие-компонентов)
4. [Кеширование](#кеширование)
5. [AJAX обработчики](#ajax-обработчики)
6. [События](#события)
7. [Тестирование](#тестирование)
8. [Критические моменты](#критические-моменты)

---

## 🏗️ АРХИТЕКТУРА КОМПОНЕНТОВ

### Структура файлов

```
wp-content/themes/bookle/
├── views/components/filters/
│   ├── category-dropdown.twig      # Фильтр категорий
│   ├── price-dropdown.twig         # Фильтр цен
│   ├── sort-dropdown.twig          # Сортировка
│   ├── catalog-filters.twig        # Горизонтальная панель фильтров
│   └── all-filters.twig            # Модальное окно всех фильтров
├── js/filters/
│   ├── all-filters.js              # Основной JS (1790 строк)
│   ├── price-cache.js              # Кеширование цен
│   └── custom-range-slider.js      # Слайдер цен
├── assets/scss/components/filters/
│   ├── _category-dropdown.scss
│   ├── _price-dropdown.scss
│   ├── _sort-dropdown.scss
│   └── _custom-range-slider.scss
└── inc/
    └── catalog-ajax.php            # AJAX обработчики
```

### Компоненты

#### 1. CategoryDropdown
**Файл:** `views/components/filters/category-dropdown.twig`  
**JS класс:** `CategoryDropdown` (в `all-filters.js`)  
**Функции:**
- Множественный выбор категорий
- AJAX загрузка товаров
- Обновление ценового диапазона при изменении категорий
- SEO атрибуты (role="group", aria-label)

#### 2. PriceDropdown
**Файл:** `views/components/filters/price-dropdown.twig`  
**JS класс:** `PriceDropdown` (в `all-filters.js`)  
**Функции:**
- Слайдер цен (CustomRangeSlider)
- Кеширование ценовых диапазонов (PriceCacheManager)
- Сохранение в cookies (1 день)
- Предзагрузка всех категорий
- SEO атрибуты

#### 3. SortDropdown
**Файл:** `views/components/filters/sort-dropdown.twig`  
**JS класс:** `SortDropdown` (в `all-filters.js`)  
**Функции:**
- Сортировка по цене (ASC/DESC)
- Сортировка по популярности
- Сортировка по новизне
- AJAX запросы
- SEO атрибуты (role="radiogroup")

---

## 🎯 СЕЛЕКТОРЫ И DOM СТРУКТУРА

### ⚠️ КРИТИЧЕСКИ ВАЖНО: Используйте ТОЛЬКО эти селекторы!

### CategoryDropdown

```javascript
// Контейнер
const categoryDropdown = document.querySelector('[data-category-dropdown]');

// Чекбоксы (ОБА селектора нужны!)
const checkboxes = document.querySelectorAll(
  '[data-category-dropdown] input[type="checkbox"], ' +
  '[data-all-filters] input[type="checkbox"]'
);

// Выбранные чекбоксы
const checked = document.querySelectorAll(
  '[data-category-dropdown] input[type="checkbox"]:checked, ' +
  '[data-all-filters] input[type="checkbox"]:checked'
);
```

**Использование в JS:** `all-filters.js` (строки 194, 197, 561, 846, 1484)

### PriceDropdown

```javascript
// Контейнер
const priceDropdown = document.querySelector('[data-price-dropdown]');

// Input поля (видимые)
const minInput = priceDropdown.querySelector('[data-price-min]');
const maxInput = priceDropdown.querySelector('[data-price-max]');

// Hidden поля (актуальные значения диапазона)
const minValueInput = priceDropdown.querySelector('[data-price-min-value]');
const maxValueInput = priceDropdown.querySelector('[data-price-max-value]');

// Слайдер
const slider = priceDropdown.querySelector('[data-price-slider]');
```

**Использование в JS:** `all-filters.js` (строки 565, 570-573, 677, 856-857, 918-919, 949-952, 1247-1248, 1351-1352, 1388-1389, 1467-1468)

### SortDropdown

```javascript
// Контейнер
const sortDropdown = document.querySelector('[data-sort-dropdown]');

// Радиокнопки
const radios = document.querySelectorAll('[data-sort-value]');

// Конкретные варианты
const priceAsc = document.querySelector('[data-sort-value="price_asc"]');
const priceDesc = document.querySelector('[data-sort-value="price_desc"]');
const popularity = document.querySelector('[data-sort-value="popularity"]');
const newest = document.querySelector('[data-sort-value="newest"]');
```

**Использование в JS:** `all-filters.js` (строка 447)

### Products Container

```javascript
// Контейнер товаров
const productsContainer = document.querySelector('.catalog__products');

// Карточки товаров
const products = document.querySelectorAll('.catalog__products .product-card');

// Цена товара
const price = product.querySelector('.product-card__price');

// Класс загрузки (для ожидания AJAX)
const isLoading = productsContainer.classList.contains('catalog__products-loading');
```

**Использование в JS:** `all-filters.js` (строки 198, 448, 681, 1582)

### All Filters

```javascript
// Контейнер
const allFilters = document.querySelector('[data-all-filters]');

// Чекбоксы в all-filters
const checkboxes = document.querySelectorAll('[data-all-filters] input[type="checkbox"]');
```

**Использование в JS:** `all-filters.js` (строки 11, 1581)

---

## 🔄 ВЗАИМОДЕЙСТВИЕ КОМПОНЕНТОВ

### Цепочка взаимодействия

```
CategoryDropdown → PriceDropdown → SortDropdown
     ↓                ↓                ↓
  AJAX запрос    Обновление      AJAX запрос
     ↓            диапазона          ↓
  Событие        Кеширование    Событие
catalogCategory  PriceCache     catalogSort
  Changed          Manager         Changed
```

### Критические моменты взаимодействия

1. **При изменении категории:**
   - Загружаются товары через AJAX
   - Обновляется ценовой диапазон через `PriceDropdown.updatePriceRange()`
   - Событие `catalogCategoryChanged` срабатывает
   - Кеш обновляется для новой категории

2. **При изменении цены:**
   - Фильтруются товары через AJAX
   - Событие `catalogPriceChanged` срабатывает
   - Сортировка сохраняется

3. **При изменении сортировки:**
   - Товары пересортировываются через AJAX
   - Событие `catalogSortChanged` срабатывает
   - Фильтры (категория, цена) сохраняются

### Код взаимодействия

```javascript
// В all-filters.js (строки 1773-1787)
document.addEventListener('catalogCategoryChanged', (event) => {
  if (window.priceDropdown) {
    // Если priceRange пришел в событии, используем его
    if (event.detail && event.detail.priceRange) {
      window.priceDropdown.updatePriceRange(event.detail.priceRange);
    } else {
      // Иначе запрашиваем актуальный диапазон с сервера
      window.priceDropdown.fetchPriceRange().then((priceRange) => {
        window.priceDropdown.updatePriceRange(priceRange);
      });
    }
  }
});
```

---

## 💾 КЕШИРОВАНИЕ

### PriceCacheManager

**Файл:** `js/filters/price-cache.js`  
**Глобальный объект:** `window.priceCacheManager`

### API

```javascript
// Получить ценовой диапазон для категорий
const priceRange = window.priceCacheManager.get([1, 2, 3]);

// Сохранить ценовой диапазон
window.priceCacheManager.set([1, 2, 3], { min: 100, max: 5000 });

// Проверить наличие в кеше
const hasCache = window.priceCacheManager.has([1, 2, 3]);

// Получить статистику
const stats = window.priceCacheManager.getStats();
// { size: 5, keys: ['all', '1', '2,3'], hasCookies: true }

// Очистить кеш
window.priceCacheManager.clear();
```

### Генерация ключа кеша

```javascript
// Ключ генерируется автоматически из массива ID категорий
// Пустой массив или [] → ключ 'all'
// [1, 2, 3] → ключ '1,2,3' (отсортированный)
```

### Хранение

- **В памяти:** Map (хеш-таблица)
- **В cookies:** JSON с сроком действия 1 день
- **Cookie name:** `bookle_price_cache`

### Использование в PriceDropdown

```javascript
// В all-filters.js (строки 850-851, 911-912)
if (window.priceCacheManager && window.priceCacheManager.has(categoryIds)) {
  const cachedPriceRange = window.priceCacheManager.get(categoryIds);
  // Использовать кешированные данные
} else {
  // Загрузить через AJAX и сохранить в кеш
  window.priceCacheManager.set(categoryIds, priceRange);
}
```

---

## 📡 AJAX ОБРАБОТЧИКИ

### Endpoints

**Файл:** `inc/catalog-ajax.php`

#### 1. bookle_load_catalog_products

**Action:** `bookle_load_catalog_products`  
**Nonce:** `bookle_catalog_ajax`

**Параметры:**
- `category_ids[]` - массив ID категорий
- `category` - одна категория (альтернатива)
- `min_price` - минимальная цена
- `max_price` - максимальная цена
- `sort_by` - сортировка (popularity, price_asc, price_desc, newest)
- `offset` - смещение для пагинации
- `limit` - количество товаров

**Ответ:**
```json
{
  "success": true,
  "data": {
    "html": "<div>...</div>",
    "price_range": {
      "min": 100,
      "max": 5000
    }
  }
}
```

#### 2. bookle_get_price_range

**Action:** `bookle_get_price_range`  
**Nonce:** `bookle_catalog_ajax`

**Параметры:**
- `category_ids[]` - массив ID категорий
- `preload_all` - загрузить все категории (true/false)

**Ответ (один диапазон):**
```json
{
  "success": true,
  "data": {
    "price_range": {
      "min": 100,
      "max": 5000
    }
  }
}
```

**Ответ (preload_all):**
```json
{
  "success": true,
  "data": {
    "all_price_ranges": {
      "1": { "min": 100, "max": 5000 },
      "2": { "min": 200, "max": 6000 },
      "all": { "min": 100, "max": 6000 }
    }
  }
}
```

### Использование в JS

```javascript
// В all-filters.js
const formData = new FormData();
formData.append('action', 'bookle_load_catalog_products');
formData.append('nonce', this.nonce);
formData.append('category_ids[]', categoryId);
formData.append('min_price', minPrice);
formData.append('max_price', maxPrice);
formData.append('sort_by', sortBy);

fetch(this.ajaxUrl, {
  method: 'POST',
  body: formData,
  credentials: 'same-origin',
})
  .then(response => response.json())
  .then(data => {
    if (data.success && data.data) {
      // Обновить товары
      this.productsContainer.innerHTML = data.data.html;
      
      // Обновить ценовой диапазон если пришел
      if (data.data.price_range && window.priceDropdown) {
        window.priceDropdown.updatePriceRange(data.data.price_range);
      }
    }
  });
```

---

## 📢 СОБЫТИЯ

### CustomEvent

Все события диспатчатся на `document`.

#### 1. catalogCategoryChanged

**Триггер:** При изменении категорий  
**Детали события:**
```javascript
{
  detail: {
    categoryIds: [1, 2, 3],
    priceRange: { min: 100, max: 5000 } // опционально
  }
}
```

**Использование:**
```javascript
document.addEventListener('catalogCategoryChanged', (event) => {
  const categoryIds = event.detail.categoryIds;
  const priceRange = event.detail.priceRange;
  // Обработка
});
```

**Где диспатчится:** `all-filters.js` (строки 407, 1722)

#### 2. catalogPriceChanged

**Триггер:** При изменении ценового диапазона  
**Детали события:**
```javascript
{
  detail: {
    minPrice: 100,
    maxPrice: 5000
  }
}
```

**Использование:**
```javascript
document.addEventListener('catalogPriceChanged', (event) => {
  const { minPrice, maxPrice } = event.detail;
  // Обработка
});
```

**Где диспатчится:** `all-filters.js` (строка 1556)

#### 3. catalogSortChanged

**Триггер:** При изменении сортировки  
**Детали события:**
```javascript
{
  detail: {
    sortBy: 'price_asc'
  }
}
```

**Использование:**
```javascript
document.addEventListener('catalogSortChanged', (event) => {
  const sortBy = event.detail.sortBy;
  // Обработка
});
```

**Где диспатчится:** `all-filters.js` (строка 650)

---

## 🧪 ТЕСТИРОВАНИЕ

### Тестовые файлы

```
wp-content/themes/bookle/tests/
├── filters-integration-test.js      # Интеграционные тесты
├── filters-deep-test.js             # Глубокие тесты
├── filters-comprehensive-test.html  # HTML интерфейс
└── QUICK_RUN_INTEGRATION_TESTS.js   # Быстрый запуск
```

### Запуск тестов

```javascript
// На странице /shop
const script = document.createElement('script');
script.src = '/wp-content/themes/bookle/tests/filters-integration-test.js';
script.onload = () => {
  setTimeout(() => {
    if (window.FiltersIntegrationTest) {
      const tester = new FiltersIntegrationTest();
      tester.runAll();
    }
  }, 1000);
};
document.head.appendChild(script);
```

### Что тестируется

1. ✅ Сортировка с CategoryDropdown
2. ✅ Сортировка с PriceDropdown
3. ✅ Сортировка с SortDropdown
4. ✅ Взаимодействие всех компонентов (КРИТИЧЕСКИ ВАЖНЫЙ)
5. ✅ Обновление ценового диапазона
6. ✅ События между компонентами
7. ✅ Кеширование при взаимодействии

---

## ⚠️ КРИТИЧЕСКИЕ МОМЕНТЫ

### 1. Селекторы

**❌ НИКОГДА не используйте другие селекторы!**

Используйте ТОЛЬКО:
- `[data-category-dropdown]`
- `[data-price-dropdown]`
- `[data-sort-dropdown]`
- `[data-all-filters]`
- `.catalog__products`
- `.product-card`

### 2. Ожидание AJAX

**Всегда ждите завершения AJAX запросов:**

```javascript
// Правильно
async waitForAjax(maxWait = 5000) {
  const productsContainer = document.querySelector('.catalog__products');
  while (Date.now() - startTime < maxWait) {
    if (!productsContainer.classList.contains('catalog__products-loading')) {
      await this.wait(500); // Дополнительная задержка для рендеринга
      return;
    }
    await this.wait(100);
  }
}
```

### 3. События

**Всегда подписывайтесь на события ДО их триггера:**

```javascript
// Правильно
document.addEventListener('catalogCategoryChanged', handler);
// Затем триггерим
checkbox.click();
```

### 4. Кеширование

**Всегда проверяйте наличие priceCacheManager:**

```javascript
if (!window.priceCacheManager) {
  console.error('PriceCacheManager не найден');
  return;
}
```

### 5. Категории

**Используйте ОБА селектора для чекбоксов:**

```javascript
// Правильно
const checkboxes = document.querySelectorAll(
  '[data-category-dropdown] input[type="checkbox"], ' +
  '[data-all-filters] input[type="checkbox"]'
);
```

### 6. Ценовой диапазон

**Используйте hidden поля для актуальных значений:**

```javascript
// Правильно
const minValueInput = priceDropdown.querySelector('[data-price-min-value]');
const maxValueInput = priceDropdown.querySelector('[data-price-max-value]');
const actualMin = parseInt(minValueInput.value, 10);
const actualMax = parseInt(maxValueInput.value, 10);
```

### 7. Инициализация

**Компоненты инициализируются автоматически:**

```javascript
// В all-filters.js (строки 1754-1770)
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => {
    new AllFilters();
    new CategoryFilter();
    new CategoryDropdown();
    new SortDropdown();
    priceDropdownInstance = new PriceDropdown();
    new AllFiltersCategoryHandler();
  });
}
```

**Глобальные объекты:**
- `window.priceDropdown` - экземпляр PriceDropdown
- `window.priceCacheManager` - экземпляр PriceCacheManager

---

## 📚 ДОПОЛНИТЕЛЬНЫЕ РЕСУРСЫ

### Документация

- `SELECTORS_VERIFICATION.md` - проверка селекторов
- `IMPROVEMENTS_100_PERCENT.md` - улучшения тестов
- `FILTERS_READY.md` - статус готовности компонентов
- `INTEGRATION_TESTS_README.md` - документация по тестам

### Ключевые файлы

- `js/filters/all-filters.js` - основной JS (1790 строк)
- `js/filters/price-cache.js` - кеширование
- `inc/catalog-ajax.php` - AJAX обработчики
- `controllers/PageController.php` - метод `get_price_range()`

---

## 🔐 БЕЗОПАСНОСТЬ

### Nonce

**Всегда используйте nonce для AJAX запросов:**

```javascript
const nonce = this.productsContainer.dataset.nonce;
formData.append('nonce', nonce);
```

**Nonce name:** `bookle_catalog_ajax`

### Валидация

**Всегда валидируйте данные на сервере:**

```php
// В catalog-ajax.php
$category_ids = isset($_POST['category_ids']) 
  ? array_map('intval', $_POST['category_ids']) 
  : [];
$min_price = isset($_POST['min_price']) 
  ? floatval($_POST['min_price']) 
  : 0;
```

---

## 🚀 БЫСТРЫЙ СТАРТ

### Проверка работоспособности

```javascript
// 1. Проверить наличие компонентов
const hasCategory = !!document.querySelector('[data-category-dropdown]');
const hasPrice = !!document.querySelector('[data-price-dropdown]');
const hasSort = !!document.querySelector('[data-sort-dropdown]');
const hasProducts = !!document.querySelector('.catalog__products');

// 2. Проверить глобальные объекты
const hasPriceDropdown = !!window.priceDropdown;
const hasPriceCache = !!window.priceCacheManager;

// 3. Проверить события
document.addEventListener('catalogCategoryChanged', () => {
  console.log('Category changed!');
});
```

---

## 📝 ЧЕКЛИСТ ПРИ РАБОТЕ

- [ ] Использую актуальные селекторы из этого документа
- [ ] Проверяю наличие `window.priceCacheManager` перед использованием
- [ ] Жду завершения AJAX запросов перед проверкой результатов
- [ ] Подписываюсь на события ДО их триггера
- [ ] Использую оба селектора для чекбоксов категорий
- [ ] Использую hidden поля для актуальных значений цен
- [ ] Валидирую данные на сервере
- [ ] Использую правильный nonce для AJAX запросов
- [ ] Тестирую на странице `/shop`

---

**⚠️ ВАЖНО:** Этот документ содержит критически важную информацию для работы с проектом. Всегда сверяйтесь с ним при внесении изменений!

---

**Версия:** 1.0  
**Дата:** 2024-11-26  
**Статус:** Production Ready

