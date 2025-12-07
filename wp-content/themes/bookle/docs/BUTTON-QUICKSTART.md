# Button Animation - Quick Start Guide 🎯

## Что было реализовано

Создана система анимаций для кнопок в стиле **Material UI** с двумя типами эффектов:

### 1. 🎨 Hover эффект - Material UI Overlay
- Полупрозрачный overlay слой появляется при наведении
- Плавная анимация opacity (0.08 для default, 0.1 для primary)
- Продолжительность 0.25 секунды с cubic-bezier easing
- Для primary кнопок добавляется box-shadow для глубины

### 2. 💫 Click эффект - Ripple
- Эффект волны от точки клика (Material Design style)
- Продолжительность 0.6 секунды
- Плавное затухание с cubic-bezier easing

### 3. 🎯 Active состояние
- При нажатии overlay становится более заметным (opacity 0.12)
- Для primary кнопок уменьшается box-shadow
- Плавные переходы между состояниями

## Как использовать

### В Twig шаблонах:

```twig
{# Обычная кнопка #}
{% include 'partials/button.twig' with {
  text: 'Нажми меня',
  url: '#',
} %}

{# Primary кнопка #}
{% include 'partials/button.twig' with {
  text: 'Главная кнопка',
  url: '#',
  modifier: 'primary'
} %}
```

## Тестирование

### Создать демо-страницу:
1. В WordPress админке: Страницы → Создать страницу
2. Название: "Button Demo"
3. Шаблон: выберите **"Button Animation Demo"**
4. Опубликовать

Или откройте любую существующую страницу с кнопками.

### Что проверить:
- ✅ **Hover**: Наведите на кнопку - появится полупрозрачный overlay
- ✅ **Click**: Кликните - появится ripple эффект от точки клика
- ✅ **Active**: Нажмите и удерживайте - overlay станет более заметным
- ✅ **Primary**: Протестируйте primary кнопки с box-shadow эффектом

## Файлы

### Созданы:
```
📁 bookle/
  📁 js/
    📄 button-ripple.js         # JavaScript для ripple эффекта
  📄 page-button-demo.php        # Шаблон демо-страницы
  📁 views/
    📁 pages/
      📄 button-demo.twig        # Twig шаблон демо
  📄 BUTTON-ANIMATION.md         # Полная документация
  📄 BUTTON-QUICKSTART.md        # Это руководство
```

### Обновлены:
```
📄 views/partials/button.twig   # Добавлены элементы для анимаций
📄 assets/scss/btn.scss         # Стили анимаций
📄 assets/css/btn.css           # Скомпилированный CSS
📄 assets/css/main.css          # Основной CSS (включает btn.css)
📄 functions.php                # Подключен button-ripple.js
```

## Для динамических кнопок

Если вы добавляете кнопки через JavaScript после загрузки страницы:

```javascript
// После добавления новых кнопок
window.reinitButtonRipple();
```

## Настройка

### Изменить скорость анимации:
Отредактируйте `assets/scss/btn.scss`, затем запустите:

```bash
npm run compile:assets
```

### Изменить цвета:
Цвета берутся из CSS переменных в `assets/scss/variables.scss`:
- `--color-black` - цвет overlay для default кнопок и фон primary
- `--color-white` - цвет overlay для primary кнопок
- `--color-border` - цвет границы

### Изменить opacity overlay:
В `assets/scss/btn.scss` можно настроить:
- Hover opacity: `.btn:hover .btn__overlay { opacity: 0.08; }`
- Active opacity: `.btn:active .btn__overlay { opacity: 0.12; }`

## Поддержка

Работает во всех современных браузерах:
- ✅ Chrome
- ✅ Firefox
- ✅ Safari
- ✅ Edge

## Проблемы?

1. **Анимация не работает?**
   - Проверьте консоль браузера на ошибки
   - Убедитесь что `button-ripple.js` загружен
   - Очистите кеш браузера

2. **Стили не применяются?**
   - Выполните `npm run compile:assets`
   - Проверьте что `main.css` загружен
   - Очистите кеш WordPress

3. **Ripple не показывается?**
   - Проверьте что класс `.btn` применён к элементу
   - Откройте DevTools и проверьте наличие `.btn__ripple`

---

**Готово! 🎉** Все кнопки в теме теперь имеют продвинутые анимации.

Для подробной технической документации смотрите `BUTTON-ANIMATION.md`

