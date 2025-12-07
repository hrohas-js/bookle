/**
 * Lazy Image Demo Page
 * 
 * Добавляет искусственную задержку загрузки изображений для демонстрации эффекта shimmer.
 * Позволяет сбросить загрузку и переключить задержку.
 */

(function() {
  'use strict';

  let delayEnabled = true;
  let delayTime = 3000; // 3 секунды задержки
  let originalLoadImage;

  /**
   * Инициализация демо-страницы
   */
  function initDemo() {
    // Переопределяем загрузку сразу, до того как lazy-image.js начнет загрузку
    // Используем requestAnimationFrame для выполнения после рендера, но до загрузки изображений
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => {
        // Переопределяем загрузку с задержкой
        overrideImageLoading();
      });
    } else {
      // Если DOM уже загружен, запускаем сразу
      // Используем setTimeout с минимальной задержкой, чтобы перехватить до lazy-image.js
      setTimeout(() => {
        overrideImageLoading();
      }, 0);
    }

    // Кнопка сброса
    const resetBtn = document.getElementById('reset-images');
    if (resetBtn) {
      resetBtn.addEventListener('click', resetAllImages);
    }

    // Кнопка переключения задержки
    const delayBtn = document.getElementById('toggle-delay');
    if (delayBtn) {
      delayBtn.addEventListener('click', toggleDelay);
    }

    updateDelayStatus();
  }

  /**
   * Переопределяет загрузку изображений с задержкой
   */
  function overrideImageLoading() {
    // Находим все изображения lazy-image
    const lazyImages = document.querySelectorAll('.lazy-image__img[data-src]');
    
    lazyImages.forEach(img => {
      // Удаляем src если он уже установлен (для сброса)
      if (img.src && img.src !== '') {
        img.removeAttribute('src');
        if (img.srcset) {
          img.removeAttribute('srcset');
        }
        if (img.sizes) {
          img.removeAttribute('sizes');
        }
        img.classList.remove('lazy-image__img_loaded');
        const container = img.closest('.lazy-image');
        if (container) {
          container.classList.remove('lazy-image_loaded');
        }
      }
    });

    // Перехватываем Intersection Observer из lazy-image.js
    // Создаем новый Intersection Observer с задержкой
    if ('IntersectionObserver' in window) {
      const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            const img = entry.target;
            // Проверяем, не загружено ли уже изображение
            if (!img.src || img.src === '') {
              loadImageWithDelay(img);
            }
            observer.unobserve(img);
          }
        });
      }, {
        rootMargin: '50px'
      });

      lazyImages.forEach(img => {
        // Проверяем, не загружено ли уже изображение
        if (!img.src || img.src === '') {
          imageObserver.observe(img);
        }
      });
    } else {
      // Fallback для старых браузеров
      lazyImages.forEach(img => {
        if (!img.src || img.src === '') {
          loadImageWithDelay(img);
        }
      });
    }
  }

  /**
   * Загружает изображение с искусственной задержкой
   * @param {HTMLElement} img - Элемент изображения
   */
  function loadImageWithDelay(img) {
    const lazyImageContainer = img.closest('.lazy-image');
    
    if (!lazyImageContainer) {
      return;
    }

    const loadImage = () => {
      // Устанавливаем src и srcset
      if (img.dataset.src) {
        img.src = img.dataset.src;
      }
      
      if (img.dataset.srcset) {
        img.srcset = img.dataset.srcset;
      }
      
      if (img.dataset.sizes) {
        img.sizes = img.dataset.sizes;
      }

      // Когда изображение загрузится
      if (img.complete) {
        handleImageLoad(img, lazyImageContainer);
      } else {
        img.addEventListener('load', () => {
          handleImageLoad(img, lazyImageContainer);
        }, { once: true });

        img.addEventListener('error', () => {
          handleImageError(img, lazyImageContainer);
        }, { once: true });
      }
    };

    // Применяем задержку если включена
    if (delayEnabled) {
      setTimeout(loadImage, delayTime);
    } else {
      loadImage();
    }
  }

  /**
   * Обрабатывает успешную загрузку изображения
   * @param {HTMLElement} img - Элемент изображения
   * @param {HTMLElement} container - Контейнер lazy-image
   */
  function handleImageLoad(img, container) {
    img.classList.add('lazy-image__img_loaded');
    container.classList.add('lazy-image_loaded');
  }

  /**
   * Обрабатывает ошибку загрузки изображения
   * @param {HTMLElement} img - Элемент изображения
   * @param {HTMLElement} container - Контейнер lazy-image
   */
  function handleImageError(img, container) {
    console.warn('Failed to load image:', img.dataset.src);
    container.classList.add('lazy-image_error');
  }

  /**
   * Сбрасывает все изображения для повторной демонстрации
   */
  function resetAllImages() {
    const lazyImages = document.querySelectorAll('.lazy-image__img[data-src]');
    const containers = document.querySelectorAll('.lazy-image');
    
    lazyImages.forEach(img => {
      // Удаляем src, srcset, sizes
      img.removeAttribute('src');
      img.removeAttribute('srcset');
      img.removeAttribute('sizes');
      img.classList.remove('lazy-image__img_loaded');
    });

    containers.forEach(container => {
      container.classList.remove('lazy-image_loaded');
      container.classList.remove('lazy-image_error');
    });

    // Перезапускаем загрузку
    setTimeout(() => {
      overrideImageLoading();
    }, 100);
  }

  /**
   * Переключает задержку загрузки
   */
  function toggleDelay() {
    delayEnabled = !delayEnabled;
    updateDelayStatus();
  }

  /**
   * Обновляет статус задержки в UI
   */
  function updateDelayStatus() {
    const statusEl = document.getElementById('delay-status');
    if (statusEl) {
      if (delayEnabled) {
        statusEl.textContent = `Включена (${delayTime / 1000} сек)`;
      } else {
        statusEl.textContent = 'Выключена';
      }
    }
  }

  // Инициализация при загрузке DOM
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDemo);
  } else {
    initDemo();
  }
})();

