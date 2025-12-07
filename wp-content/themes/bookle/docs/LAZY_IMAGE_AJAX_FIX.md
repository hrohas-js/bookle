# Исправление проблемы с загрузкой изображений после AJAX

## Проблема

После второго AJAX запроса (фильтрация товаров) изображения не загружались через `lazy-image` компонент.

## Причины

1. **IntersectionObserver содержал ссылки на старые элементы** - после `innerHTML` старые DOM элементы удалялись, но оставались в памяти observer
2. **reInit() вызывался слишком рано** - до того, как браузер успел обработать новый HTML
3. **Отсутствие проверки isConnected** - попытки загрузить элементы, которые уже не в DOM

## Решение

### 1. Исправлен `reInit()` в `lazy-image.js`

- **Тройной requestAnimationFrame** для гарантии обновления DOM
- **Проверка наличия изображений** перед инициализацией
- **Повторная попытка** если изображения не найдены сразу
- **Проверка isConnected** перед загрузкой изображений
- **Вынесен метод `loadVisibleImages()`** для переиспользования

### 2. Исправлен `updateProductsContainer()` в `all-filters.js`

- **Отключение observer ПЕРЕД innerHTML** - предотвращает проблемы с "мертвыми" элементами
- **Двойной requestAnimationFrame** перед вызовом `reInit()` - гарантирует обработку innerHTML браузером

### 3. Создан тестовый файл `test-lazy-image-ajax.js`

Комплексный набор тестов для диагностики проблемы:

- **Test 1**: Проверка наличия компонентов
- **Test 2**: Проверка структуры lazy-image
- **Test 3**: Симуляция первого AJAX обновления
- **Test 4**: Симуляция второго AJAX обновления (проблемный сценарий)
- **Test 5**: Проверка IntersectionObserver
- **Test 6**: Реальный AJAX запрос через фильтры
- **Test 7**: Проверка проблемы с таймингом

## Использование тестов

### Автоматический запуск
Добавьте параметр `?lazy_image_test=1` к URL страницы `/shop`

### Ручной запуск
Откройте консоль браузера и выполните:

```javascript
// Запуск всех тестов
window.WBFFLazyImageTest.runAll()

// Быстрый тест только второго AJAX обновления
window.WBFFLazyImageTest.quickTest()

// Просмотр результатов
console.table(window.WBFFLazyImageTest.results)
```

## Технические детали

### Порядок выполнения после AJAX:

1. `updateProductsContainer()` вызывается с новым HTML
2. Observer отключается **ДО** обновления innerHTML
3. `innerHTML` обновляется
4. Двойной `requestAnimationFrame` для обработки DOM
5. `reInit()` вызывается
6. Тройной `requestAnimationFrame` в `reInit()`
7. Проверка наличия изображений
8. Инициализация нового observer
9. Загрузка видимых изображений с задержкой 150ms

### Ключевые изменения в коде:

```javascript
// all-filters.js
if (window.WBFF_LazyImage && window.WBFF_LazyImage.observer) {
  window.WBFF_LazyImage.observer.disconnect();
  window.WBFF_LazyImage.observer = null;
}
container.innerHTML = html;
requestAnimationFrame(() => {
  requestAnimationFrame(() => {
    window.WBFF_LazyImage.reInit();
  });
});

// lazy-image.js
reInit() {
  // Отключение observer
  if (this.observer instanceof IntersectionObserver) {
    this.observer.disconnect();
    this.observer = null;
  }
  
  // Тройной RAF для гарантии обновления DOM
  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        // Проверка и инициализация
        // ...
      });
    });
  });
}
```

## Результат

- ✅ Изображения загружаются после каждого AJAX запроса
- ✅ Нет проблем с "мертвыми" элементами в observer
- ✅ Корректная работа IntersectionObserver
- ✅ Надежная обработка тайминга обновления DOM

## Файлы изменены

1. `/wp-content/themes/bookle/js/lazy-image.js` - исправлен `reInit()`
2. `/wp-content/themes/bookle/js/filters/all-filters.js` - исправлен `updateProductsContainer()`
3. `/wp-content/themes/bookle/js/test-lazy-image-ajax.js` - новый тестовый файл
4. `/wp-content/themes/bookle/config/assets.php` - подключение тестового файла

