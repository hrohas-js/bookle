# Полная логика работы фильтра по цене

## Обзор
Фильтр по цене позволяет пользователям выбирать диапазон цен для фильтрации товаров. Он состоит из слайдера (CustomRangeSlider) и двух input полей (min/max).

---

## 1. ИНИЦИАЛИЗАЦИЯ (JavaScript)

### 1.1. Конструктор PriceDropdown
**Файл:** `wp-content/themes/bookle/js/filters/all-filters.js`

```javascript
class PriceDropdown {
  constructor() {
    // Находим элементы DOM
    this.priceButtons = document.querySelectorAll('[data-filter-toggle="price"]');
    this.priceDropdowns = document.querySelectorAll('[data-price-dropdown]');
    this.priceButton = document.querySelector('[data-price-button]');
    this.priceText = document.querySelector('[data-price-text]');
    this.sliders = [];
    this.productsContainer = document.querySelector('.catalog__products');
    
    // Инициализация параметров
    this.nonce = WBFF_NONCE;
    this.ajaxUrl = WBFF_AJAX_URL;
    this.isLoading = false;
    this.debounceTimer = null;
    this.isSyncing = false; // Предотвращение циклических обновлений
    this.eventHandlers = []; // Хранение обработчиков событий
    
    // Проверка доступности слайдера
    const hasCustomRangeSlider = typeof CustomRangeSlider !== 'undefined';
    const hasWindowCustomRangeSlider = typeof window.customRangeSlider !== 'undefined';
    
    if (!hasCustomRangeSlider && !hasWindowCustomRangeSlider) {
      console.warn('PriceDropdown: Слайдер не найден');
      return;
    }
    
    // Сохранение в глобальной области
    window.priceDropdown = this;
    
    this.init();
  }
}
```

### 1.2. Метод init()
**Последовательность инициализации:**

1. **Очистка старых обработчиков**
   - Удаление всех обработчиков событий (кроме document)
   - Предотвращение дублирования обработчиков

2. **Предзагрузка данных (опционально)**
   - Если кеш пуст, предзагружаются данные для всех категорий
   - `preloadAllCategories()` - фоновая загрузка

3. **Получение ценового диапазона**
   - `fetchPriceRange()` - получает min/max цены с сервера или из кеша
   - Обновляет `[data-price-min-value]` и `[data-price-max-value]`

4. **Инициализация слайдеров**
   - Для каждого dropdown вызывается `initSlider(dropdown, index)`

5. **Инициализация из URL**
   - `initializeFromURL()` - восстанавливает значения из URL параметров

6. **Установка обработчиков событий**
   - Обработчики для кнопок цены (открытие/закрытие dropdown)
   - Обработчик клика вне компонента (закрытие dropdown)
   - Обработчики для input полей (изменение значений)

---

## 2. ИНИЦИАЛИЗАЦИЯ СЛАЙДЕРА

### 2.1. Метод initSlider(dropdown, index)
**Файл:** `wp-content/themes/bookle/js/filters/all-filters.js:2200-2549`

**Шаги:**

1. **Получение элементов**
   ```javascript
   const sliderElement = dropdown.querySelector('[data-price-slider]');
   const minInput = dropdown.querySelector('[data-price-min]');
   const maxInput = dropdown.querySelector('[data-price-max]');
   const minValueInput = dropdown.querySelector('[data-price-min-value]');
   const maxValueInput = dropdown.querySelector('[data-price-max-value]');
   ```

2. **Уничтожение старого слайдера (если есть)**
   - Проверка существования `sliderElement.customRangeSlider`
   - Вызов `destroy()` для старого слайдера

3. **Парсинг диапазона цен**
   ```javascript
   let minPrice = parseInt(minValueInput.value, 10) || 0;
   let maxPrice = parseInt(maxValueInput.value, 10) || 100000;
   ```

4. **Получение текущих значений**
   - Из URL параметров (`min_price`, `max_price`)
   - Или из input полей
   - Валидация значений

5. **Создание слайдера**
   ```javascript
   slider = new CustomRangeSlider(sliderElement, {
     start: [validCurrentMin, validCurrentMax],
     connect: true,
     range: { 'min': minPrice, 'max': maxPrice },
     step: 1,
     tooltips: false,
     format: { to: Math.round, from: Number }
   });
   ```

6. **Установка обработчиков событий слайдера**

---

## 3. ОБРАБОТЧИКИ СОБЫТИЙ

### 3.1. Событие 'update' слайдера
**Срабатывает:** При каждом изменении позиции слайдера (в реальном времени)

**Логика:**
```javascript
slider.on('update', (values, handle) => {
  const minValue = Math.round(values[0]);
  const maxValue = Math.round(values[1]);
  
  // Обновление input полей
  if (handle === 0) minInput.value = minValue;
  if (handle === 1) maxInput.value = maxValue;
  
  // Синхронизация всех слайдеров
  if (!this.isSyncing && handle !== undefined) {
    this.syncAllSliders(minValue, maxValue, slider);
  }
});
```

**Назначение:** Обновление input полей в реальном времени, синхронизация всех слайдеров

### 3.2. Событие 'set' слайдера
**Срабатывает:** При окончании перетаскивания слайдера

**Логика:**
```javascript
slider.on('set', () => {
  if (isUpdating || this.isSyncing) return;
  
  isUpdating = true;
  const values = slider.get();
  const minValue = Math.round(values[0]);
  const maxValue = Math.round(values[1]);
  
  // Синхронизация всех слайдеров
  this.syncAllSliders(minValue, maxValue, slider);
  
  // Обновление текста кнопки
  this.updateButtonText(minValue, maxValue);
  
  // Запуск AJAX запроса (с debounce)
  this.debounceLoadProducts(minValue, maxValue);
  
  setTimeout(() => { isUpdating = false; }, 100);
});
```

**Назначение:** Запуск AJAX запроса после окончания изменения слайдера

### 3.3. Событие 'change' input полей
**Срабатывает:** При изменении значения в input поле и потере фокуса

**Логика для minInput:**
```javascript
minInput.addEventListener('change', () => {
  if (this.isSyncing) return;
  
  const value = parseInt(minInput.value, 10);
  const currentMax = Math.round(slider.get()[1]);
  
  // Валидация
  if (!isNaN(value) && value >= minPrice && value <= maxPrice) {
    if (value <= currentMax) {
      // Обновление слайдера
      slider.set([value, null]);
      this.syncAllSliders(value, currentMax, slider);
      // Запуск AJAX
      this.updateButtonText(value, currentMax);
      this.debounceLoadProducts(value, currentMax);
    } else {
      // Если min > max, меняем местами
      slider.set([currentMax, value]);
      this.debounceLoadProducts(currentMax, value);
    }
  } else {
    // Восстановление предыдущего значения
    minInput.value = Math.round(slider.get()[0]);
  }
});
```

**Аналогично для maxInput**

---

## 4. DEBOUNCE И AJAX ЗАПРОС

### 4.1. Метод debounceLoadProducts(minPrice, maxPrice)
**Файл:** `wp-content/themes/bookle/js/filters/all-filters.js:2774-2787`

**Логика:**
```javascript
debounceLoadProducts(minPrice, maxPrice) {
  // Очистка предыдущего таймера
  if (this.debounceTimer) {
    clearTimeout(this.debounceTimer);
  }
  
  // Установка нового таймера (300ms)
  this.debounceTimer = setTimeout(() => {
    this.loadProductsByPrice(minPrice, maxPrice);
  }, 300);
}
```

**Назначение:** Предотвращение множественных AJAX запросов при быстром изменении слайдера

### 4.2. Метод loadProductsByPrice(minPrice, maxPrice)
**Файл:** `wp-content/themes/bookle/js/filters/all-filters.js:2789-2920`

**Последовательность:**

1. **Проверка условий**
   ```javascript
   if (this.isLoading || !this.productsContainer || !this.nonce || !this.ajaxUrl) {
     return;
   }
   ```

2. **Получение полного диапазона**
   ```javascript
   const rangeMin = parseInt(minValueInput.value, 10) || 0;
   const rangeMax = parseInt(maxValueInput.value, 10) || 100000;
   ```

3. **Проверка: если значения = полному диапазону, не применяем фильтр**
   ```javascript
   if (minPrice === rangeMin && maxPrice === rangeMax) {
     minPrice = null;
     maxPrice = null;
   }
   ```

4. **Сбор данных для запроса**
   - Выбранные категории: `categoryIds[]`
   - Выбранные цвета: `colors[]`
   - Сортировка: `sort_by` (из radio button)
   - Цены: `min_price`, `max_price`

5. **Отправка AJAX запроса**
   ```javascript
   fetch(WBFF_AJAX_URL, {
     method: 'POST',
     body: formData,
     credentials: 'same-origin',
   })
   ```

6. **Обработка ответа**
   - Обновление HTML контейнера товаров
   - Вызов `WBFF_ReInit()` для переинициализации фильтров
   - Обновление URL параметров
   - Переинициализация infinite scroll

---

## 5. СЕРВЕРНАЯ ОБРАБОТКА (PHP)

### 5.1. Получение параметров
**Файл:** `wp-content/themes/bookle/inc/catalog-ajax.php:36-43`

```php
$min_price = isset( $_POST['min_price'] ) ? intval( $_POST['min_price'] ) : null;
$max_price = isset( $_POST['max_price'] ) ? intval( $_POST['max_price'] ) : null;
$sort_by = isset( $_POST['sort_by'] ) ? sanitize_text_field( $_POST['sort_by'] ) : 'price_asc';
```

### 5.2. Построение meta_query для фильтрации по цене
**Файл:** `wp-content/themes/bookle/inc/catalog-ajax.php:158-269`

**Логика:**

#### 5.2.1. Если заданы оба значения (min и max)
```php
$price_meta_query = array(
  'relation' => 'OR', // Простые ИЛИ вариативные товары
  array(
    // Простые товары: _price между min и max
    'key' => '_price',
    'value' => array($min_price, $max_price),
    'compare' => 'BETWEEN',
    'type' => 'NUMERIC',
  ),
  array(
    // Вариативные товары
    'relation' => 'AND',
    array(
      'key' => '_min_variation_price',
      'compare' => 'EXISTS',
    ),
    array(
      'key' => '_min_variation_price',
      'value' => $max_price,
      'compare' => '<=',
      'type' => 'NUMERIC',
    ),
    array(
      'key' => '_max_variation_price',
      'value' => $min_price,
      'compare' => '>=',
      'type' => 'NUMERIC',
    ),
  ),
);
```

**Условие для вариативных товаров:**
- `_min_variation_price <= max_price` И
- `_max_variation_price >= min_price`
- Это означает, что диапазон цен вариаций пересекается с выбранным диапазоном

#### 5.2.2. Если задана только минимальная цена
```php
$price_meta_query = array(
  'relation' => 'OR',
  array(
    // Простые товары: _price >= min_price
    'key' => '_price',
    'value' => $min_price,
    'compare' => '>=',
    'type' => 'NUMERIC',
  ),
  array(
    // Вариативные товары: максимальная цена вариации >= min_price
    'relation' => 'AND',
    array('key' => '_min_variation_price', 'compare' => 'EXISTS'),
    array(
      'key' => '_max_variation_price',
      'value' => $min_price,
      'compare' => '>=',
      'type' => 'NUMERIC',
    ),
  ),
);
```

#### 5.2.3. Если задана только максимальная цена
```php
$price_meta_query = array(
  'relation' => 'OR',
  array(
    // Простые товары: _price <= max_price
    'key' => '_price',
    'value' => $max_price,
    'compare' => '<=',
    'type' => 'NUMERIC',
  ),
  array(
    // Вариативные товары: минимальная цена вариации <= max_price
    'relation' => 'AND',
    array('key' => '_min_variation_price', 'compare' => 'EXISTS'),
    array(
      'key' => '_min_variation_price',
      'value' => $max_price,
      'compare' => '<=',
      'type' => 'NUMERIC',
    ),
  ),
);
```

### 5.3. Объединение с другими фильтрами
**Файл:** `wp-content/themes/bookle/inc/catalog-ajax.php:245-268`

```php
if (!empty($price_meta_query)) {
  if (isset($query_args['meta_query'])) {
    // Объединение через AND
    $query_args['meta_query'] = array(
      'relation' => 'AND',
      $existing_meta_query,
      $price_meta_query,
    );
  } else {
    $query_args['meta_query'] = $price_meta_query;
  }
}
```

**Важно:** Price filter объединяется с другими фильтрами (цвета, категории) через AND

### 5.4. Сортировка
**Файл:** `wp-content/themes/bookle/inc/catalog-ajax.php:387-424`

```php
switch ($sort_by) {
  case 'price_asc':
    $query_args['orderby'] = 'meta_value_num';
    $query_args['meta_key'] = '_price';
    $query_args['order'] = 'ASC';
    break;
  case 'price_desc':
    $query_args['orderby'] = 'meta_value_num';
    $query_args['meta_key'] = '_price';
    $query_args['order'] = 'DESC';
    break;
  // ...
}
```

---

## 6. СИНХРОНИЗАЦИЯ СЛАЙДЕРОВ

### 6.1. Метод syncAllSliders(minValue, maxValue, excludeSlider)
**Файл:** `wp-content/themes/bookle/js/filters/all-filters.js:1906-1938`

**Назначение:** Синхронизация всех слайдеров на странице (если их несколько)

**Логика:**
```javascript
syncAllSliders(minValue, maxValue, excludeSlider = null) {
  if (this.isSyncing) return; // Предотвращение циклических обновлений
  
  this.isSyncing = true;
  
  this.sliders.forEach(({ slider, minInput, maxInput }) => {
    if (slider === excludeSlider) return; // Пропускаем инициатора
    
    // Обновление слайдера
    slider.set([minValue, maxValue], false); // false = не вызывать события
    
    // Обновление input полей
    if (minInput) minInput.value = minValue;
    if (maxInput) maxInput.value = maxValue;
  });
  
  setTimeout(() => { this.isSyncing = false; }, 50);
}
```

---

## 7. ОБНОВЛЕНИЕ URL

### 7.1. После успешного AJAX запроса
**Файл:** `wp-content/themes/bookle/js/filters/all-filters.js:2889-2905`

```javascript
const url = new URL(window.location.href);
if (minPrice !== null) {
  url.searchParams.set('min_price', minPrice);
} else {
  url.searchParams.delete('min_price');
}
if (maxPrice !== null) {
  url.searchParams.set('max_price', maxPrice);
} else {
  url.searchParams.delete('max_price');
}
window.history.pushState({ minPrice, maxPrice }, '', url);
```

**Назначение:** Сохранение состояния фильтра в URL для возможности поделиться ссылкой

---

## 8. ВОССТАНОВЛЕНИЕ ИЗ URL

### 8.1. Метод initializeFromURL()
**Файл:** `wp-content/themes/bookle/js/filters/all-filters.js:2550-2600`

**Логика:**
```javascript
initializeFromURL() {
  const urlParams = new URLSearchParams(window.location.search);
  const minPriceParam = urlParams.get('min_price');
  const maxPriceParam = urlParams.get('max_price');
  
  if (minPriceParam || maxPriceParam) {
    const minPrice = minPriceParam ? parseInt(minPriceParam, 10) : null;
    const maxPrice = maxPriceParam ? parseInt(maxPriceParam, 10) : null;
    
    // Валидация значений
    // Обновление слайдера
    // Обновление input полей
    // Обновление текста кнопки
  }
}
```

---

## 9. ОБНОВЛЕНИЕ ТЕКСТА КНОПКИ

### 9.1. Метод updateButtonText(minPrice, maxPrice)
**Файл:** `wp-content/themes/bookle/js/filters/all-filters.js:2620-2670`

**Логика:**
```javascript
updateButtonText(minPrice, maxPrice) {
  if (!this.priceText) return;
  
  // Получение значений из слайдера (если не переданы)
  if (minPrice === undefined || maxPrice === undefined) {
    if (this.sliders.length > 0) {
      const values = this.sliders[0].slider.get();
      minPrice = Math.round(values[0]);
      maxPrice = Math.round(values[1]);
    }
  }
  
  // Форматирование текста
  const formattedMin = minPrice.toLocaleString('ru-RU');
  const formattedMax = maxPrice.toLocaleString('ru-RU');
  this.priceText.textContent = `От ${formattedMin} до ${formattedMax}`;
}
```

---

## 10. RE-INIT ПОСЛЕ AJAX

### 10.1. Вызов WBFF_ReInit()
**Файл:** `wp-content/themes/bookle/js/filters/all-filters.js:2887`

После обновления HTML контейнера товаров вызывается `WBFF_ReInit()`, который:
1. Уничтожает старые экземпляры фильтров
2. Переинициализирует все фильтры (включая PriceDropdown)
3. Восстанавливает состояние из URL

---

## 11. ОТКРЫТИЕ/ЗАКРЫТИЕ DROPDOWN

### 11.1. Метод toggle()
**Файл:** `wp-content/themes/bookle/js/filters/all-filters.js:2568-2576`

```javascript
toggle() {
  const isExpanded = this.priceButton.getAttribute('aria-expanded') === 'true';
  if (isExpanded) {
    this.close();
  } else {
    this.open();
  }
}
```

### 11.2. Метод open()
**Файл:** `wp-content/themes/bookle/js/filters/all-filters.js:2578-2595`

```javascript
open() {
  // Закрытие других фильтров
  if (window.colorDropdown) window.colorDropdown.close();
  if (window.categoryDropdown) window.categoryDropdown.close();
  if (window.sortDropdown) window.sortDropdown.close();
  
  // Установка атрибутов
  if (this.priceButton) {
    this.priceButton.setAttribute('aria-expanded', 'true');
  }
  this.priceDropdowns.forEach(dropdown => {
    dropdown.setAttribute('data-price-dropdown-open', '');
  });
}
```

### 11.3. Метод close()
**Файл:** `wp-content/themes/bookle/js/filters/all-filters.js:2597-2605`

```javascript
close() {
  if (this.priceButton) {
    this.priceButton.setAttribute('aria-expanded', 'false');
  }
  this.priceDropdowns.forEach(dropdown => {
    dropdown.removeAttribute('data-price-dropdown-open');
  });
}
```

---

## 12. ВАЖНЫЕ МОМЕНТЫ

### 12.1. Предотвращение циклических обновлений
- Флаг `isSyncing` предотвращает циклические обновления между слайдером и input полями
- Флаг `isUpdating` предотвращает множественные вызовы обработчика 'set'

### 12.2. Debounce
- Задержка 300ms перед отправкой AJAX запроса
- Предотвращает множественные запросы при быстром изменении слайдера

### 12.3. Валидация значений
- Все значения проверяются на NaN
- Проверка диапазона (min <= max)
- Восстановление предыдущего значения при невалидном вводе

### 12.4. Поддержка вариативных товаров
- На сервере используется OR логика для простых и вариативных товаров
- Для вариативных товаров проверяется пересечение диапазонов цен

### 12.5. Синхронизация с другими фильтрами
- Price filter объединяется с категориями и цветами через AND
- При открытии price dropdown закрываются другие фильтры

---

## 13. ПОТОК ДАННЫХ

```
Пользователь изменяет слайдер
    ↓
Событие 'update' → Обновление input полей
    ↓
Пользователь отпускает слайдер
    ↓
Событие 'set' → debounceLoadProducts()
    ↓
Задержка 300ms
    ↓
loadProductsByPrice()
    ↓
AJAX запрос на сервер
    ↓
Сервер: фильтрация по цене (meta_query)
    ↓
Сервер: сортировка
    ↓
Сервер: возврат HTML товаров
    ↓
Обновление DOM
    ↓
WBFF_ReInit() → Переинициализация фильтров
    ↓
Обновление URL
```

---

## 14. ОБРАБОТКА ОШИБОК

### 14.1. JavaScript
- Проверка наличия элементов DOM
- Проверка валидности значений
- Восстановление предыдущих значений при ошибках
- Логирование в консоль

### 14.2. PHP
- Валидация параметров (intval, sanitize_text_field)
- Проверка nonce
- Обработка исключений (try-catch)
- Логирование ошибок (error_log)

---

## 15. ТЕСТИРОВАНИЕ

Для тестирования фильтра по цене используйте:
```javascript
WBFFTestRunner.testPriceFilterFinal()
```

Тест проверяет:
- Инициализацию элементов
- Открытие/закрытие dropdown
- Изменение через слайдер
- Изменение через input поля
- AJAX запросы
- Синхронизацию с URL
- Взаимодействие с другими фильтрами
- Re-init после AJAX

