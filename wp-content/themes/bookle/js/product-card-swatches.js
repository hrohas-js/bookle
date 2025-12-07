(function() {
  'use strict';

  function initProductCardSwatches(root) {
    const scope = root || document;
    const cards = scope.querySelectorAll('.product-card[data-has-color-variations="1"]');

    if (!cards.length) {
      return;
    }

    cards.forEach((card) => {
      const swatchesContainer = card.querySelector('[data-product-swatches]');
      if (!swatchesContainer) return;

      const mainImg = card.querySelector('.lazy-image__img');
      if (!mainImg) return;

      const swatches = swatchesContainer.querySelectorAll('.product-card__swatch');
      if (!swatches.length) return;

      // Получаем дефолтный цвет (первый родительский цвет с is_primary)
      const defaultColorName = card.getAttribute('data-default-color-name') || '';
      const variantElement = card.querySelector('.product-card__variant');
      
      // Восстанавливаем дефолтный цвет при загрузке (если нет выбранного цвета)
      if (variantElement && defaultColorName && !card.getAttribute('data-selected-color-name')) {
        variantElement.textContent = defaultColorName;
      }
      
      swatches.forEach((swatch) => {
        swatch.addEventListener('click', () => {
          const image = swatch.getAttribute('data-swatch-image');
          const srcset = swatch.getAttribute('data-swatch-srcset');
          const sizes  = swatch.getAttribute('data-swatch-sizes');
          const colorName = swatch.getAttribute('data-swatch-color-name');

          if (!image) return;

          // Обновляем data-атрибуты lazy-image
          mainImg.setAttribute('data-src', image);

          if (srcset) {
            mainImg.setAttribute('data-srcset', srcset);
          } else {
            mainImg.removeAttribute('data-srcset');
          }

          if (sizes) {
            mainImg.setAttribute('data-sizes', sizes);
          } else {
            mainImg.removeAttribute('data-sizes');
          }

          // Сбрасываем флаг "загружено"
          mainImg.classList.remove('lazy-image__img_loaded');

          const container = mainImg.closest('.lazy-image');
          if (container) {
            container.classList.remove('lazy-image_loaded');
          }

          // Просим наш lazy-loader подгрузить новую картинку
          if (window.WBFF_LazyImage && typeof window.WBFF_LazyImage.load === 'function') {
            window.WBFF_LazyImage.load(mainImg);
          } else {
            // fallback — обычная загрузка
            mainImg.src = image;
            if (srcset) mainImg.srcset = srcset;
            if (sizes) mainImg.sizes = sizes;
          }

          // Обновляем текст в product-card__variant
          if (variantElement && colorName) {
            variantElement.textContent = colorName;
            // Сохраняем выбранный цвет в data-атрибут для отслеживания
            card.setAttribute('data-selected-color-name', colorName);
          }
        });
      });
    });
  }

  // Инициализация при загрузке страницы
  document.addEventListener('DOMContentLoaded', function() {
    initProductCardSwatches(document);
  });

  // Хук для вызова после AJAX (используется в all-filters.js)
  window.WBFF_InitProductCardSwatches = initProductCardSwatches;
})();


