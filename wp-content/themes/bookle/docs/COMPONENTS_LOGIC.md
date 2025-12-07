# Логика работы компонентов Product Card и Lazy Image

## 📋 Обзор

Документ описывает логику работы двух взаимосвязанных компонентов:
- **`product-card.twig`** - карточка товара
- **`lazy-image.twig`** - компонент ленивой загрузки изображений с эффектом shimmer

---

## 🎯 Product Card Component (`product-card.twig`)

### Назначение
Универсальный компонент для отображения карточки товара в каталоге и списках популярных товаров.

### Структура данных

**Входные параметры:**
```twig
{
  product: Timber\Post  // Объект товара WooCommerce
}
```

**Ожидаемые поля объекта `product`:**
- `product.link` - ссылка на страницу товара
- `product.title` - название товара
- `product.thumbnail` - Timber Image объект (изображение товара)
- `product.price` - форматированная цена с символом валюты
- `product.price_raw` - сырая цена (для schema.org)
- `product.color` - цвет/вариант товара (или `product.attributes.pa_color`)

### Логика работы

#### 1. Подготовка данных (строки 19-26)
```twig
{% set product_link = product.link %}
{% set product_title = product.title %}
{% set product_image = product.thumbnail %}
{% set product_price = product.price|default('') %}
{% set product_color = product.color
    |default(product.attributes.pa_color|default(''))
%}
```

**Fallback для цвета:**
- Сначала пытается получить `product.color`
- Если нет, пытается `product.attributes.pa_color`
- Если нет, пустая строка

#### 2. Генерация HTML структуры

**Структура:**
```html
<article class="product-card" itemscope itemtype="https://schema.org/Product">
  <a href="..." class="product-card__link">
    <!-- Изображение через lazy-image.twig -->
    <div class="product-card__image-wrapper">
      {% include 'components/lazy-image.twig' %}
    </div>
    
    <!-- Информация о товаре -->
    <div class="product-card__info">
      <h3 class="product-card__title">...</h3>
      <p class="product-card__variant">...</p>
      <div class="product-card__price">...</div>
    </div>
  </a>
</article>
```

**Schema.org разметка:**
- `itemscope itemtype="https://schema.org/Product"` на `<article>`
- `itemprop="name"` на заголовке
- `itemprop="image"` передается в `lazy-image.twig`
- `itemprop="offers"` и `itemprop="price"` на цене

#### 3. Условный рендеринг

- **Изображение:** рендерится только если `product_image` существует
- **Цвет/вариант:** рендерится только если `product_color` не пустой
- **Цена:** рендерится только если `product_price` не пустой

---

## 🖼️ Lazy Image Component (`lazy-image.twig`)

### Назначение
Компонент для ленивой загрузки изображений с эффектом shimmer (переливание светом). Пока оригинальное изображение загружается, показывается заблюренное изображение-плейсхолдер.

### Два режима использования

#### Режим 1: С Timber Image объектом (используется в product-card)
```twig
{% include 'components/lazy-image.twig' with {
  image: product_image,  // Timber Image объект
  alt: product_title,
  class: 'product-card__image',
  itemprop: 'image'
} %}
```

#### Режим 2: С отдельными параметрами
```twig
{% include 'components/lazy-image.twig' with {
  src: image.src('large'),
  srcset: image.srcset('large'),
  sizes: image.img_sizes('large'),
  alt: 'Описание',
  placeholder: image.src('thumbnail'),
  class: 'optional-class'
} %}
```

### Логика обработки параметров (строки 36-51)

#### Если передан Timber Image объект:
```twig
{% if image %}
  {% set image_src = image.src('large')
      |default(image.src('medium'))
      |default(image.src('full')) %}
  {% set image_srcset = image.srcset('large')
      |default(image.srcset('medium'))
      |default('') %}
  {% set image_sizes = image.img_sizes('large')
      |default(image.img_sizes('medium'))
      |default('') %}
  {% set image_placeholder = placeholder
      |default(image.src('thumbnail'))
      |default(image.src('medium')) %}
{% endif %}
```

**Приоритет размеров:**
- Оригинал: `large` → `medium` → `full`
- Плейсхолдер: переданный `placeholder` → `thumbnail` → `medium`

#### Если Timber Image не передан:
```twig
{% else %}
  {% set image_src = src|default('') %}
  {% set image_srcset = srcset|default('') %}
  {% set image_sizes = sizes|default('') %}
  {% set image_placeholder = placeholder|default(image_src) %}
{% endif %}
```

### HTML структура (строки 53-75)

```html
<div class="lazy-image {{ additional_class }}">
  <!-- Плейсхолдер с shimmer эффектом -->
  <div class="lazy-image__placeholder">
    <img 
      class="lazy-image__placeholder-img"
      src="{{ image_placeholder }}"  <!-- Загружается сразу -->
      alt=""
      aria-hidden="true"
    >
    <div class="lazy-image__shimmer" aria-hidden="true"></div>
  </div>
  
  <!-- Оригинальное изображение (ленивая загрузка) -->
  <img 
    class="lazy-image__img"
    data-src="{{ image_src }}"  <!-- НЕ загружается сразу -->
    data-srcset="{{ image_srcset }}"
    data-sizes="{{ image_sizes }}"
    alt="{{ image_alt }}"
    loading="lazy"
    itemprop="{{ image_itemprop }}"
  >
</div>
```

**Ключевые моменты:**
- Плейсхолдер загружается **сразу** (обычный `src`)
- Оригинальное изображение использует `data-src` (не загружается сразу)
- `loading="lazy"` - нативная ленивая загрузка браузера (дополнительно)
- `aria-hidden="true"` на декоративных элементах

---

## ⚙️ JavaScript логика (`lazy-image.js`)

### Инициализация (строки 18-48)

```javascript
function initLazyImages() {
  const lazyImages = document.querySelectorAll('.lazy-image__img[data-src]');
  
  if ('IntersectionObserver' in window) {
    // Современные браузеры
    const imageObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          loadImage(entry.target);
          observer.unobserve(entry.target);
        }
      });
    }, {
      rootMargin: '50px'  // Начинаем загрузку за 50px до появления
    });
    
    lazyImages.forEach(img => imageObserver.observe(img));
  } else {
    // Fallback для старых браузеров
    lazyImages.forEach(img => loadImage(img));
  }
}
```

**Механизм:**
1. Находит все изображения с `data-src`
2. Использует `IntersectionObserver` для отслеживания видимости
3. Начинает загрузку за 50px до появления в viewport
4. После начала загрузки прекращает наблюдение

### Загрузка изображения (строки 54-87)

```javascript
function loadImage(img) {
  const lazyImageContainer = img.closest('.lazy-image');
  
  // Переносим данные из data-атрибутов в обычные атрибуты
  if (img.dataset.src) img.src = img.dataset.src;
  if (img.dataset.srcset) img.srcset = img.dataset.srcset;
  if (img.dataset.sizes) img.sizes = img.dataset.sizes;
  
  // Обработка загрузки
  if (img.complete) {
    // Изображение уже в кеше
    handleImageLoad(img, lazyImageContainer);
  } else {
    // Ждем загрузки
    img.addEventListener('load', () => {
      handleImageLoad(img, lazyImageContainer);
    }, { once: true });
    
    img.addEventListener('error', () => {
      handleImageError(img, lazyImageContainer);
    }, { once: true });
  }
}
```

**Процесс:**
1. Находит контейнер `.lazy-image`
2. Переносит `data-src` → `src` (запускает загрузку)
3. Проверяет, загружено ли уже (из кеша)
4. Добавляет обработчики событий `load` и `error`

### Успешная загрузка (строки 94-115)

```javascript
function handleImageLoad(img, container) {
  // Удаляем data-атрибуты (предотвращаем повторную обработку)
  img.removeAttribute('data-src');
  img.removeAttribute('data-srcset');
  img.removeAttribute('data-sizes');
  img.removeAttribute('loading');
  
  // Добавляем классы для анимации
  img.classList.add('lazy-image__img_loaded');      // opacity: 1
  container.classList.add('lazy-image_loaded');     // скрывает плейсхолдер
}
```

**Результат:**
- Изображение плавно появляется (opacity: 0 → 1)
- Плейсхолдер плавно исчезает (opacity: 1 → 0)
- Shimmer эффект останавливается

### Обработка ошибки (строки 122-128)

```javascript
function handleImageError(img, container) {
  console.warn('Failed to load image:', img.dataset.src);
  container.classList.add('lazy-image_error');
  // Плейсхолдер остается видимым
}
```

---

## 🔄 Взаимодействие компонентов

### Последовательность работы

```
1. Рендеринг страницы (Twig)
   │
   ├─> product-card.twig получает product объект
   │   │
   │   ├─> Извлекает product.thumbnail (Timber Image)
   │   │
   │   └─> Включает lazy-image.twig с параметрами:
   │       {
   │         image: product.thumbnail,
   │         alt: product.title,
   │         class: 'product-card__image',
   │         itemprop: 'image'
   │       }
   │
   └─> lazy-image.twig генерирует HTML:
       │
       ├─> Плейсхолдер (загружается сразу)
       │   └─> thumbnail изображение + blur + shimmer
       │
       └─> Оригинальное изображение (data-src, не загружается)
           └─> large/medium размер

2. Загрузка DOM (браузер)
   │
   └─> lazy-image.js инициализируется
       │
       └─> IntersectionObserver отслеживает видимость

3. Изображение приближается к viewport
   │
   └─> IntersectionObserver срабатывает (за 50px до появления)
       │
       └─> loadImage() вызывается
           │
           ├─> data-src → src (начинается загрузка)
           │
           └─> Ожидание события 'load'

4. Изображение загружено
   │
   └─> handleImageLoad() вызывается
       │
       ├─> Удаление data-атрибутов
       │
       ├─> Добавление класса 'lazy-image__img_loaded'
       │   └─> CSS: opacity: 0 → 1 (transition 0.5s)
       │
       └─> Добавление класса 'lazy-image_loaded' на контейнер
           └─> CSS: плейсхолдер opacity: 1 → 0
               └─> CSS: shimmer animation останавливается
```

### Визуальная схема состояний

```
┌─────────────────────────────────────────┐
│  СОСТОЯНИЕ 1: Начальное                │
│  ┌─────────────────────────────────┐   │
│  │ .lazy-image                     │   │
│  │  ┌───────────────────────────┐  │   │
│  │  │ .lazy-image__placeholder  │  │   │
│  │  │  ├─ blur изображение     │  │   │
│  │  │  └─ shimmer эффект       │  │   │
│  │  │     (opacity: 1)         │  │   │
│  │  └───────────────────────────┘  │   │
│  │  ┌───────────────────────────┐  │   │
│  │  │ .lazy-image__img          │  │   │
│  │  │  (opacity: 0)            │  │   │
│  │  └───────────────────────────┘  │   │
│  └─────────────────────────────────┘   │
└─────────────────────────────────────────┘
              ↓ (загрузка)
┌─────────────────────────────────────────┐
│  СОСТОЯНИЕ 2: Загрузка                 │
│  ┌─────────────────────────────────┐   │
│  │ .lazy-image                     │   │
│  │  ┌───────────────────────────┐  │   │
│  │  │ .lazy-image__placeholder  │  │   │
│  │  │  (opacity: 1)             │  │   │
│  │  └───────────────────────────┘  │   │
│  │  ┌───────────────────────────┐  │   │
│  │  │ .lazy-image__img          │  │   │
│  │  │  (загружается...)         │  │   │
│  │  │  (opacity: 0)            │  │   │
│  │  └───────────────────────────┘  │   │
│  └─────────────────────────────────┘   │
└─────────────────────────────────────────┘
              ↓ (загружено)
┌─────────────────────────────────────────┐
│  СОСТОЯНИЕ 3: Загружено                │
│  ┌─────────────────────────────────┐   │
│  │ .lazy-image.lazy-image_loaded   │   │
│  │  ┌───────────────────────────┐  │   │
│  │  │ .lazy-image__placeholder  │  │   │
│  │  │  (opacity: 0)             │  │   │
│  │  │  shimmer остановлен         │  │   │
│  │  └───────────────────────────┘  │   │
│  │  ┌───────────────────────────┐  │   │
│  │  │ .lazy-image__img         │  │   │
│  │  │  .lazy-image__img_loaded │  │   │
│  │  │  (opacity: 1)            │  │   │
│  │  └───────────────────────────┘  │   │
│  └─────────────────────────────────┘   │
└─────────────────────────────────────────┘
```

---

## 🎨 CSS анимации и переходы

### Shimmer эффект
```scss
@keyframes shimmer {
  0% { left: -100%; }
  100% { left: 100%; }
}

.lazy-image__shimmer {
  animation: shimmer 2s infinite;
  background: linear-gradient(
    90deg,
    transparent 0%,
    rgba(255, 255, 255, 0.4) 50%,
    transparent 100%
  );
}
```

### Плавное появление изображения
```scss
.lazy-image__img {
  opacity: 0;
  transition: opacity 0.5s ease;
  
  &.lazy-image__img_loaded {
    opacity: 1;
  }
}
```

### Скрытие плейсхолдера
```scss
.lazy-image_loaded .lazy-image__placeholder {
  opacity: 0;
  transition: opacity 0.5s ease;
  pointer-events: none;
}

.lazy-image_loaded .lazy-image__shimmer {
  animation: none;
  opacity: 0;
}
```

---

## 🔍 Ключевые особенности

### 1. Двойная защита от повторной обработки
- **JavaScript:** удаляет `data-src` после загрузки
- **CSS:** класс `lazy-image_loaded` предотвращает повторную обработку

### 2. Оптимизация производительности
- Плейсхолдер загружается сразу (маленький размер)
- Оригинальное изображение загружается только при приближении к viewport
- Используется `IntersectionObserver` (нативный API, эффективный)

### 3. Graceful degradation
- Fallback для старых браузеров без `IntersectionObserver`
- Нативная ленивая загрузка через `loading="lazy"`
- Плейсхолдер остается видимым при ошибке загрузки

### 4. Accessibility
- `aria-hidden="true"` на декоративных элементах
- Корректный `alt` текст на оригинальном изображении
- Пустой `alt=""` на плейсхолдере (декоративный)

### 5. SEO и Schema.org
- `itemprop="image"` передается в `lazy-image.twig`
- Полная разметка Schema.org в `product-card.twig`

---

## 📝 Пример использования

```twig
{# В catalog.twig или другом шаблоне #}
{% for post in posts %}
  {% include 'components/product-card.twig' with { 
    product: post 
  } %}
{% endfor %}
```

**Что происходит:**
1. `product-card.twig` получает объект товара
2. Извлекает `product.thumbnail` (Timber Image)
3. Включает `lazy-image.twig` с этим изображением
4. `lazy-image.twig` генерирует HTML с плейсхолдером и оригиналом
5. `lazy-image.js` отслеживает видимость и загружает изображения
6. При загрузке происходит плавный переход от плейсхолдера к оригиналу

---

## 🐛 Обработка ошибок

### Ошибка загрузки изображения
```javascript
// В handleImageError()
container.classList.add('lazy-image_error');
// Плейсхолдер остается видимым
```

### Отсутствие изображения
```twig
{# В product-card.twig #}
{% if product_image %}
  {# Рендерим lazy-image #}
{% endif %}
{# Если нет изображения, блок не рендерится #}
```

---

## 🔧 API для внешнего использования

```javascript
// Ручная инициализация (если нужно)
window.LazyImage.init();

// Проверка состояния
const img = document.querySelector('.lazy-image__img');
const isLoaded = img.classList.contains('lazy-image__img_loaded');
const container = img.closest('.lazy-image');
const containerLoaded = container.classList.contains('lazy-image_loaded');
```

---

## 📊 Производительность

### Преимущества подхода:
1. **Быстрая первая отрисовка** - плейсхолдер загружается сразу
2. **Экономия трафика** - оригинальные изображения загружаются только при необходимости
3. **Плавный UX** - shimmer эффект создает ощущение загрузки
4. **Оптимизация памяти** - изображения не загружаются, пока не нужны

### Метрики:
- Плейсхолдер: ~5-10 KB (thumbnail)
- Оригинал: ~50-200 KB (large)
- Экономия: ~90% трафика для изображений вне viewport

---

## 🎯 Итоговая схема взаимодействия

```
┌─────────────────┐
│  Timber/WordPress│
│  Product Object  │
└────────┬─────────┘
         │
         ▼
┌─────────────────┐
│ product-card.twig│
│  - Извлекает     │
│    thumbnail     │
│  - Подготавливает│
│    данные        │
└────────┬─────────┘
         │
         │ include с параметрами
         ▼
┌─────────────────┐
│ lazy-image.twig │
│  - Обрабатывает  │
│    Timber Image  │
│  - Генерирует    │
│    HTML структуру│
└────────┬─────────┘
         │
         │ HTML в DOM
         ▼
┌─────────────────┐
│ lazy-image.js   │
│  - Отслеживает   │
│    видимость     │
│  - Загружает     │
│    изображения   │
│  - Управляет     │
│    анимациями    │
└─────────────────┘
```

---

**Дата создания:** 2024
**Версия:** 1.0

