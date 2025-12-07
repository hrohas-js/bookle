# Поток данных о цвете товара в `product-card.twig`

## Схема получения цвета

```
WooCommerce Product
    ↓
Timber\Post (через Timber::get_posts())
    ↓
bookle_prepare_product_data() ← Добавляет поле color
    ↓
product.color (в контексте Twig)
    ↓
product-card.twig → {{ product.color }}
```

## Детальный процесс

### 1. Контроллеры получают товары

**Файлы:**
- `controllers/PageController.php` (строка 175-178)
- `controllers/ArchiveController.php` (строка 173-176)
- `inc/catalog-ajax.php` (строка 363-365)
- `inc/popular-products.php` (строка 336, 403, 437-439)

**Код:**
```php
$products = Timber::get_posts( $query_args );

// Prepare product data (adds price, color, etc.) for each product
if ( function_exists( 'bookle_prepare_product_data' ) ) {
    foreach ( $products as $key => $product ) {
        $products[ $key ] = bookle_prepare_product_data( $product );
    }
}
```

### 2. Функция `bookle_prepare_product_data()` получает цвет

**Файл:** `inc/popular-products.php` (строки 114-269)

**Три способа получения цвета (в порядке приоритета):**

#### Вариант 1: Метод `get_attribute()` (строки 139-144)
```php
// Пробуем английское и русское название
$color = $wc_product->get_attribute( 'color' );
if ( empty( $color ) ) {
    $color = $wc_product->get_attribute( 'цвет' );
}
```
- Автоматически обрабатывает префикс `pa_`
- Ищет атрибут `color` или `цвет`

#### Вариант 2: Прямой перебор атрибутов (строки 146-223)
```php
$attributes = $wc_product->get_attributes();

// Проверяет известные ключи:
$color_attr_keys = array( 'pa_color', 'color', 'pa_цвет', 'цвет' );

// Если не нашли, ищет по названию атрибута
// (проверяет, содержит ли название слова "color" или "цвет")
```

**Поддерживает:**
- Таксономии (`pa_color`, `pa_цвет`) → получает название термина через `wc_get_product_terms()`
- Кастомные атрибуты → получает значение напрямую из `get_options()`

#### Вариант 3: Для вариативных товаров (строки 225-252)
```php
if ( empty( $color ) && $wc_product->is_type( 'variable' ) ) {
    $variations = $wc_product->get_available_variations();
    // Берет цвет из первой доступной вариации
    // Проверяет: attribute_pa_color, attribute_color, attribute_pa_цвет, attribute_цвет
}
```

### 3. Обработка и сохранение (строки 254-266)
```php
// Очистка и форматирование
if ( ! empty( $color ) ) {
    $color = trim( $color );
    // Если цвет приходит как slug, преобразует в название термина
    if ( strpos( $color, '-' ) !== false || strpos( $color, '_' ) !== false ) {
        $term = get_term_by( 'slug', $color, 'pa_color' );
        if ( $term && ! is_wp_error( $term ) ) {
            $color = $term->name;
        }
    }
}

$timber_product->color = $color; // ← Сохраняется в объект
```

### 4. Использование в шаблоне

**Файл:** `views/components/product-card.twig` (строки 23, 47-51)

```twig
{% set product_color = product.color|default('') %}

{# ... #}

{% if product_color %}
  <p class="product-card__variant" itemprop="description">
    {{ product_color }}
  </p>
{% endif %}
```

## Важные моменты

1. **Функция вызывается автоматически** во всех контроллерах перед передачей данных в шаблон
2. **Поддерживает несколько вариантов** названий атрибута: `pa_color`, `color`, `pa_цвет`, `цвет`
3. **Работает с таксономиями и кастомными атрибутами**
4. **Для вариативных товаров** берет цвет из первой доступной вариации
5. **Преобразует slug в название** термина, если нужно

## Требования для работы

Для того, чтобы цвет отображался в `product-card.twig`:

1. ✅ Товар должен иметь атрибут цвета (через таксономию `pa_color` или кастомный атрибут)
2. ✅ Атрибут должен быть назначен товару
3. ✅ Функция `bookle_prepare_product_data()` должна быть вызвана (вызывается автоматически)

## Связь с фильтром цветов

- **Фильтр цветов** (`color-dropdown.twig`) использует `bookle_get_product_colors()` для получения всех доступных цветов
- **Карточка товара** (`product-card.twig`) использует `bookle_prepare_product_data()` для получения цвета конкретного товара
- Обе функции работают с одной и той же таксономией `pa_color`, но для разных целей

