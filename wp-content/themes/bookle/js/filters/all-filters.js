/**
 * All Filters Component
 * Управление компонентом всех фильтров
 */

(function() {
  'use strict';

  // SAFE WBFF GLOBAL
  window.WBFF = window.WBFF || {};
  window.WBFF.ajax = window.WBFF.ajax || '/wp-admin/admin-ajax.php';
  window.WBFF.nonce = window.WBFF.nonce || null;
  window.WBFF.settings = window.WBFF.settings || {};

  // Single source of truth
  const WBFF_AJAX_ACTION = (window.wbffAjax && window.wbffAjax.action) || 'wbff_filter_products';
  const WBFF_AJAX_URL = window.WBFF.ajax;
  const WBFF_NONCE = window.WBFF.nonce;
  const WBFF_SETTINGS = window.WBFF.settings;

  // Debounce helper
  function debounce(fn, delay = 200) {
    let timer;
    return function (...args) {
      clearTimeout(timer);
      timer = setTimeout(() => fn.apply(this, args), delay);
    };
  }

  // Helper function to update products container and manage no-products state
  function updateProductsContainer(container, html) {
    if (!container) return;
    
    // 2. Обновление HTML
    container.innerHTML = html;
    
    // 2.1. Инициализация swatches для вариативных товаров
    if (window.WBFF_InitProductCardSwatches) {
      try {
        window.WBFF_InitProductCardSwatches(container);
      } catch (e) {
        // не ломаем всё, если что-то пошло не так
        console.error('[WBFF] Error while init product card swatches after AJAX', e);
      }
    }
    
    // 3. Переинициализация lazy-image
    // reInit() полностью переинициализирует observer и загружает видимые изображения
    // Используем двойной requestAnimationFrame для гарантии обновления DOM
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            if (window.WBFF_LazyImage && typeof window.WBFF_LazyImage.reInit === 'function') {
                window.WBFF_LazyImage.reInit();
            }
        });
    });
    
    // Check if there are product cards in the container
    const hasProducts = container.querySelector('.product-card') !== null;
    
    // Add or remove the --no-products class
    if (hasProducts) {
      container.classList.remove('catalog__products--no-products');
    } else {
      container.classList.add('catalog__products--no-products');
    }
  }

  // Helper function to check and update initial state of products container
  function checkInitialProductsState() {
    const container = document.querySelector('.catalog__products');
    if (!container) return;
    
    const hasProducts = container.querySelector('.product-card') !== null;
    
    if (hasProducts) {
      container.classList.remove('catalog__products--no-products');
    } else {
      container.classList.add('catalog__products--no-products');
    }
  }

  // Helper functions to show/hide loading overlay
  function showLoadingOverlay(container) {
    if (!container) return;
    const overlay = container.querySelector('[data-catalog-loading-overlay]');
    if (overlay) {
      overlay.classList.add('catalog__products-overlay_active');
    }
  }

  function hideLoadingOverlay(container) {
    if (!container) return;
    const overlay = container.querySelector('[data-catalog-loading-overlay]');
    if (overlay) {
      overlay.classList.remove('catalog__products-overlay_active');
    }
  }

  /**
   * Global Reset Filters Button
   * Кнопка в правой части панели фильтров (`catalog-filters__list_right`),
   * которая сбрасывает все фильтры и возвращает каталог в дефолтное состояние.
   */
  function setupResetFiltersButton() {
    const resetButtons = document.querySelectorAll('[data-filters-reset]');
    if (!resetButtons.length) return;

    resetButtons.forEach((button) => {
      // Во избежание дублей обработчиков сначала снимаем предыдущий, если он был
      button.addEventListener('click', (event) => {
        event.preventDefault();

        try {
          const url = new URL(window.location.href);

          // Удаляем основные параметры фильтров из URL
          const paramsToClear = [
            'sort_by',
            'product_cat',
            'category_ids',
            'colors',
            'min_price',
            'max_price'
          ];

          paramsToClear.forEach((param) => url.searchParams.delete(param));

          // Обновляем URL, тем самым полностью сбрасывая состояние каталога
          window.location.href = url.toString();
        } catch (e) {
          console.error('[WBFF] Error resetting filters', e);
        }
      });
    });
  }

  class AllFilters {
    constructor() {
      this.filtersElement = document.querySelector('[data-all-filters]');
      this.overlayElement = document.querySelector('[data-all-filters-overlay]');
      this.closeButton = document.querySelector('[data-all-filters-close]');
      this.openButtons = document.querySelectorAll('[data-all-filters-open]');
      
      if (!this.filtersElement) {
        return;
      }

      this.init();
    }

    init() {
      // Обработчики для открытия
      this.openButtons.forEach(button => {
        button.addEventListener('click', (e) => {
          e.preventDefault();
          this.open();
        });
      });

      // Обработчик для закрытия по кнопке
      if (this.closeButton) {
        this.closeButton.addEventListener('click', () => {
          this.close();
        });
      }

      // Обработчик для закрытия по overlay
      if (this.overlayElement) {
        this.overlayElement.addEventListener('click', () => {
          this.close();
        });
      }

      // Закрытие по ESC
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && this.isOpen()) {
          this.close();
        }
      });

      // Предотвращение скролла body при открытом фильтре
      this.preventBodyScroll();

      // Инициализация кнопок "Смотреть все"
      this.initShowMoreButtons();

      // Инициализация скрытых элементов при загрузке
      this.initHiddenItems();
    }

    /**
     * Инициализация скрытых элементов при загрузке страницы
     */
    initHiddenItems() {
      // Инициализация скрытых категорий
      const categoryList = this.filtersElement?.querySelector('[data-category-list]');
      if (categoryList) {
        const items = categoryList.querySelectorAll('[data-category-item]');
        const initialCount = 5;
        Array.from(items).forEach((item, index) => {
          if (index >= initialCount) {
            item.classList.add('all-filters__category-item_hidden');
          }
        });
      }

      // Инициализация скрытых цветов
      const colorList = this.filtersElement?.querySelector('[data-color-list-wrapper] .color-dropdown__list');
      if (colorList) {
        const items = colorList.querySelectorAll('.color-dropdown__item');
        const initialCount = 12;
        let hasHiddenItems = false;
        
        Array.from(items).forEach((item, index) => {
          if (index >= initialCount) {
            item.classList.add('color-dropdown__item_hidden');
            hasHiddenItems = true;
          }
        });
        
        // Добавляем класс collapsed только если есть скрытые элементы
        if (hasHiddenItems) {
          colorList.classList.add('color-dropdown__list_collapsed');
        }
      }
    }

    /**
     * Инициализация кнопок "Смотреть все" для категорий и цветов
     */
    initShowMoreButtons() {
      const showMoreButtons = this.filtersElement?.querySelectorAll('[data-show-more]');
      if (!showMoreButtons || showMoreButtons.length === 0) {
        return;
      }

      showMoreButtons.forEach(button => {
        const type = button.getAttribute('data-show-more');
        if (!type) return;

        button.addEventListener('click', (e) => {
          e.preventDefault();
          this.toggleShowMore(type, button);
        });
      });
    }

    /**
     * Переключение состояния "Смотреть все"
     * @param {string} type - 'categories' или 'colors'
     * @param {HTMLElement} button - кнопка "Смотреть все"
     */
    toggleShowMore(type, button) {
      const isExpanded = button.getAttribute('aria-expanded') === 'true';

      if (type === 'categories') {
        this.toggleCategories(button, !isExpanded);
      } else if (type === 'colors') {
        this.toggleColors(button, !isExpanded);
      }
    }

    /**
     * Переключение списка категорий
     */
    toggleCategories(button, expand) {
      const list = this.filtersElement?.querySelector('[data-category-list]');
      const items = list?.querySelectorAll('[data-category-item]');
      if (!items || items.length === 0) return;

      const allItems = Array.from(items);
      const initialCount = 5;
      const itemsToToggle = allItems.slice(initialCount); // Все элементы после 5-го

      if (expand) {
        // Разворачиваем: показываем скрытые элементы
        itemsToToggle.forEach((item, index) => {
          setTimeout(() => {
            item.classList.remove('all-filters__category-item_hidden');
          }, index * 30); // Плавное появление с задержкой
        });

        button.setAttribute('aria-expanded', 'true');
        const text = button.querySelector('.all-filters__show-more-text');
        if (text) {
          text.textContent = 'Свернуть';
        }
      } else {
        // Сворачиваем: скрываем все элементы после 5-го
        itemsToToggle.forEach((item, index) => {
          setTimeout(() => {
            item.classList.add('all-filters__category-item_hidden');
          }, index * 20);
        });

        button.setAttribute('aria-expanded', 'false');
        const text = button.querySelector('.all-filters__show-more-text');
        if (text) {
          text.textContent = 'Смотреть все';
        }
      }
    }

    /**
     * Переключение списка цветов
     */
    toggleColors(button, expand) {
      const listWrapper = this.filtersElement?.querySelector('[data-color-list-wrapper]');
      const colorList = listWrapper?.querySelector('.color-dropdown__list');
      const items = colorList?.querySelectorAll('.color-dropdown__item');
      if (!items || items.length === 0) return;

      // Находим все скрытые элементы
      const allItems = Array.from(items);
      const hiddenItems = allItems.filter(item => 
        item.classList.contains('color-dropdown__item_hidden')
      );

      if (expand) {
        // Разворачиваем: показываем все скрытые элементы и убираем ограничение высоты
        hiddenItems.forEach((item, index) => {
          setTimeout(() => {
            item.classList.remove('color-dropdown__item_hidden');
          }, index * 20);
        });

        // Убираем класс collapsed после небольшой задержки для плавности
        setTimeout(() => {
          if (colorList) {
            colorList.classList.remove('color-dropdown__list_collapsed');
          }
        }, hiddenItems.length * 20 + 100);

        button.setAttribute('aria-expanded', 'true');
        const text = button.querySelector('.all-filters__show-more-text');
        if (text) {
          text.textContent = 'Свернуть';
        }
      } else {
        // Сворачиваем: скрываем элементы после initialCount и ограничиваем высоту
        const initialCount = 12;
        const itemsToHide = allItems.slice(initialCount);

        // Сначала добавляем класс collapsed для ограничения высоты
        if (colorList) {
          colorList.classList.add('color-dropdown__list_collapsed');
        }

        // Затем скрываем элементы
        itemsToHide.forEach((item, index) => {
          setTimeout(() => {
            item.classList.add('color-dropdown__item_hidden');
          }, index * 15);
        });

        button.setAttribute('aria-expanded', 'false');
        const text = button.querySelector('.all-filters__show-more-text');
        if (text) {
          text.textContent = 'Смотреть все';
        }
      }
    }

    open() {
      if (!this.filtersElement) return;
      
      // Принудительно запускаем reflow для корректной работы transitions
      void this.filtersElement.offsetHeight;
      
      // Добавляем класс для запуска анимации
      this.filtersElement.classList.add('all-filters_open');
      document.body.style.overflow = 'hidden';
    }

    close() {
      if (!this.filtersElement) return;
      
      this.filtersElement.classList.remove('all-filters_open');
      
      // Восстанавливаем overflow после завершения анимации
      setTimeout(() => {
        document.body.style.overflow = '';
      }, 500);
    }

    isOpen() {
      return this.filtersElement && this.filtersElement.classList.contains('all-filters_open');
    }

    preventBodyScroll() {
      // Предотвращение скролла body при открытом фильтре
      const observer = new MutationObserver(() => {
        if (this.isOpen()) {
          document.body.style.overflow = 'hidden';
        } else {
          document.body.style.overflow = '';
        }
      });

      if (this.filtersElement) {
        observer.observe(this.filtersElement, {
          attributes: true,
          attributeFilter: ['class']
        });
      }
    }
  }

  /**
   * Category Filter Component
   * Управление выпадающим списком категорий
   */
  class CategoryFilter {
    constructor() {
      this.filterElement = document.querySelector('.category-filter');
      if (!this.filterElement) {
        return;
      }

      this.button = this.filterElement.querySelector('[data-filter-toggle]');
      this.dropdown = this.filterElement.querySelector('[data-filter-dropdown]');
      this.checkboxes = this.filterElement.querySelectorAll('input[type="checkbox"]');

      this.init();
    }

    init() {
      if (!this.button || !this.dropdown) {
        return;
      }

      // Обработчик клика на кнопку
      this.button.addEventListener('click', (e) => {
        e.stopPropagation();
        this.toggle();
      });

      // Закрытие при клике вне компонента
      document.addEventListener('click', (e) => {
        if (!this.filterElement.contains(e.target)) {
          this.close();
        }
      });

      // Обновление текста кнопки при изменении чекбоксов
      this.checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', () => {
          this.updateButtonText();
        });
      });

      // Инициализация текста кнопки
      this.updateButtonText();
    }

    toggle() {
      const isExpanded = this.button.getAttribute('aria-expanded') === 'true';
      
      if (isExpanded) {
        this.close();
      } else {
        this.open();
      }
    }

    open() {
      this.button.setAttribute('aria-expanded', 'true');
      this.dropdown.setAttribute('data-filter-dropdown-open', '');
    }

    close() {
      this.button.setAttribute('aria-expanded', 'false');
      this.dropdown.removeAttribute('data-filter-dropdown-open');
    }

    updateButtonText() {
      const checkedCheckbox = Array.from(this.checkboxes).find(cb => cb.checked);
      const buttonText = this.button.querySelector('.category-filter__button-text');
      
      if (checkedCheckbox && buttonText) {
        const label = checkedCheckbox.closest('label');
        if (label) {
          const labelText = label.querySelector('.checkbox__label');
          if (labelText) {
            buttonText.textContent = labelText.textContent.trim();
          }
        }
      } else if (buttonText) {
        buttonText.textContent = 'Все товары';
      }
    }
  }

  /**
   * Category Dropdown Component
   * Управление выпадающим списком категорий
   */
  class CategoryDropdown {
    constructor() {
      this.categoryButtons = document.querySelectorAll('[data-filter-toggle="category"]');
      this.categoryDropdown = document.querySelector('[data-category-dropdown]');
      this.categoryButton = document.querySelector('[data-category-button]');
      this.categoryText = document.querySelector('[data-category-text]');
      this.checkboxes = document.querySelectorAll('[data-category-dropdown] input[type="checkbox"]');
      this.productsContainer = document.querySelector('.catalog__products');

      // Унифицированный constructor для всех классов
      this.nonce = WBFF_NONCE;
      this.ajaxUrl = WBFF_AJAX_URL;
      this.isLoading = false;
      this.eventHandlers = []; // Массив для хранения ссылок на обработчики событий
      this.shouldCloseAfterAjax = false; // Флаг для закрытия dropdown после AJAX

      if (!this.categoryDropdown || this.categoryButtons.length === 0) {
        return;
      }

      // AJAX DEBOUNCE - создаем debounced версии методов
      this.loadProductsByCategories = debounce(this.loadProductsByCategories.bind(this), 200);

      this.init();
    }

    init() {
      // Убеждаемся, что eventHandlers инициализирован
      if (!this.eventHandlers) {
        this.eventHandlers = [];
      }
      
      // Удаляем старые обработчики перед добавлением новых (защита от повторного вызова init)
      if (this.eventHandlers.length > 0) {
        this.eventHandlers.forEach(({ element, event, handler }) => {
          if (element && handler) {
            element.removeEventListener(event, handler);
          }
        });
        this.eventHandlers = [];
      }
      
      // Обновляем ссылки на элементы (могут измениться после re-init)
      this.categoryButtons = document.querySelectorAll('[data-filter-toggle="category"]');
      this.categoryDropdown = document.querySelector('[data-category-dropdown]');
      this.categoryButton = document.querySelector('[data-category-button]');
      this.categoryText = document.querySelector('[data-category-text]');
      this.checkboxes = document.querySelectorAll('[data-category-dropdown] input[type="checkbox"]');
      this.productsContainer = document.querySelector('.catalog__products');
      
      if (!this.categoryDropdown || this.categoryButtons.length === 0) {
        console.warn('CategoryDropdown.init: элементы не найдены', {
          hasDropdown: !!this.categoryDropdown,
          buttonsCount: this.categoryButtons.length
        });
        return;
      }
      
      // Обработчики для кнопок категорий
      this.categoryButtons.forEach(button => {
        const clickHandler = (e) => {
          e.stopPropagation();
          this.toggle();
        };
        button.addEventListener('click', clickHandler);
        // Сохраняем обработчик для последующего удаления
        this.eventHandlers.push({ element: button, event: 'click', handler: clickHandler });
      });

      // Закрытие при клике вне компонента
      const clickOutsideHandler = (e) => {
        const categoryItem = document.querySelector('.catalog-filters__item_category');
        if (categoryItem && !categoryItem.contains(e.target)) {
          this.close();
        }
      };
      document.addEventListener('click', clickOutsideHandler);
      this.eventHandlers.push({ element: document, event: 'click', handler: clickOutsideHandler });

      // Инициализация выбранных категорий из URL
      this.initializeFromURL();

      // Обработчик изменения чекбоксов - множественный выбор
      this.checkboxes.forEach(checkbox => {
        const changeHandler = () => {
          this.updateButtonText();
          this.loadProductsByCategories();
          // Не закрываем dropdown при множественном выборе
        };
        checkbox.addEventListener('change', changeHandler);
        // Сохраняем обработчик для последующего удаления
        this.eventHandlers.push({ element: checkbox, event: 'change', handler: changeHandler });
      });

      // Инициализация текста кнопки
      this.updateButtonText();
    }

    initializeFromURL() {
      const urlParams = new URLSearchParams(window.location.search);
      const categorySlug = urlParams.get('product_cat');
      const categoryIdsParam = urlParams.get('category_ids');

      // Если есть category_ids в URL (множественный выбор)
      if (categoryIdsParam) {
        const ids = categoryIdsParam.split(',').map(id => parseInt(id.trim(), 10)).filter(id => id > 0);
        ids.forEach(categoryId => {
          const checkbox = Array.from(this.checkboxes).find(cb => parseInt(cb.value, 10) === categoryId);
          if (checkbox) {
            checkbox.checked = true;
          }
        });
      }
      // Если есть product_cat в URL (одиночный выбор)
      else if (categorySlug) {
        // Ищем чекбокс по ID, который формируется как category-dropdown-{slug}
        const checkbox = document.querySelector(`#category-dropdown-${categorySlug}`);
        if (checkbox) {
          checkbox.checked = true;
        } else {
          // Если не нашли по slug, пытаемся найти по term_id через данные категории
          // Это fallback на случай, если slug не совпадает
          // Игнорируем: категория может быть скрыта или отсутствовать после фильтрации
          // console.warn(`Категория с slug "${categorySlug}" не найдена в dropdown`);
        }
      }
    }

    toggle() {
      const isExpanded = this.categoryButton && this.categoryButton.getAttribute('aria-expanded') === 'true';
      
      if (isExpanded) {
        this.close();
      } else {
        this.open();
      }
    }

    open() {
      // Закрываем другие фильтры при открытии категории
      if (window.colorDropdown && typeof window.colorDropdown.close === 'function') {
        window.colorDropdown.close();
      }
      if (window.priceDropdown && typeof window.priceDropdown.close === 'function') {
        window.priceDropdown.close();
      }
      if (window.sortDropdown && typeof window.sortDropdown.close === 'function') {
        window.sortDropdown.close();
      }
      
      if (this.categoryButton) {
        this.categoryButton.setAttribute('aria-expanded', 'true');
      }
      if (this.categoryDropdown) {
        this.categoryDropdown.setAttribute('data-category-dropdown-open', '');
      }
    }

    close() {
      if (this.categoryButton) {
        this.categoryButton.setAttribute('aria-expanded', 'false');
      }
      if (this.categoryDropdown) {
        this.categoryDropdown.removeAttribute('data-category-dropdown-open');
      }
    }

    updateButtonText() {
      const checkedCheckboxes = Array.from(this.checkboxes).filter(cb => cb.checked);
      
      if (this.categoryText) {
        if (checkedCheckboxes.length === 0) {
          this.categoryText.textContent = 'Все товары';
        } else if (checkedCheckboxes.length === 1) {
          const label = checkedCheckboxes[0].closest('label');
          if (label) {
            const labelText = label.querySelector('.checkbox__label');
            if (labelText) {
              this.categoryText.textContent = labelText.textContent.trim();
            }
          }
        } else {
          this.categoryText.textContent = `Выбрано: ${checkedCheckboxes.length}`;
        }
      }
    }

    loadProductsByCategories() {
      // Обновляем ссылку на контейнер (может измениться после re-init)
      if (!this.productsContainer) {
        this.productsContainer = document.querySelector('.catalog__products');
      }
      
      if (this.isLoading || !this.productsContainer || !this.nonce || !this.ajaxUrl) {
        console.warn('CategoryDropdown: Cannot load products - missing dependencies', {
          isLoading: this.isLoading,
          hasContainer: !!this.productsContainer,
          hasNonce: !!this.nonce,
          hasAjaxUrl: !!this.ajaxUrl
        });
        return;
      }

      this.isLoading = true;
      
      // Получаем все выбранные категории
      const checkedCheckboxes = Array.from(this.checkboxes).filter(cb => cb.checked);
      const categoryIds = checkedCheckboxes.map(cb => parseInt(cb.value, 10)).filter(id => id > 0);

      // Показываем индикатор загрузки (overlay и спиннер)
      this.productsContainer.classList.add('catalog__products-loading');
      showLoadingOverlay(this.productsContainer);

      // Формируем данные для запроса
      const formData = new FormData();
      formData.append('action', WBFF_AJAX_ACTION);
      formData.append('nonce', this.nonce);
      formData.append('offset', 0);
      formData.append('limit', 48);
      
      // Если выбраны категории, отправляем массив
      if (categoryIds.length > 0) {
        categoryIds.forEach(id => {
          formData.append('category_ids[]', id);
        });
      } else {
        // Если ничего не выбрано, показываем все товары
        formData.append('category', 'all');
      }

      // КРИТИЧНО: Получаем выбранные цвета из URL или из colorDropdown
      // Это необходимо для обновления product-card__variant при выборе категории
      const urlParams = new URLSearchParams(window.location.search);
      const colorsParam = urlParams.get('colors');
      const colorSlugs = [];
      
      if (colorsParam) {
        // Если цвета есть в URL, используем их
        colorSlugs.push(...colorsParam.split(',').map(s => s.trim()).filter(s => s));
      } else if (window.colorDropdown && window.colorDropdown.checkboxes) {
        // Иначе получаем из colorDropdown (если он инициализирован)
        const checkedColorCheckboxes = Array.from(window.colorDropdown.checkboxes).filter(cb => cb.checked);
        colorSlugs.push(...checkedColorCheckboxes.map(cb => cb.value.trim()).filter(s => s));
      }
      
      // Передаем выбранные цвета в AJAX запрос
      if (colorSlugs.length > 0) {
        colorSlugs.forEach(slug => {
          formData.append('colors[]', slug);
        });
      }

      // Отправляем запрос
      fetch(WBFF_AJAX_URL, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
      })
        .then(response => response.json())
        .then(data => {
          this.isLoading = false;
          this.productsContainer.classList.remove('catalog__products-loading');
          hideLoadingOverlay(this.productsContainer);

          if (data.success && data.data) {
            // Заменяем содержимое контейнера
            // Если html пустой, это нормально - просто нет товаров
            const html = data.data.html || '<p class="catalog__no-products">Товары не найдены</p>';
            updateProductsContainer(this.productsContainer, html);

            // Обновляем URL без перезагрузки страницы
            const url = new URL(window.location.href);
            // Удаляем старые параметры категорий
            url.searchParams.delete('product_cat');
            url.searchParams.delete('category_ids');
            
            if (categoryIds.length === 0) {
              // Если ничего не выбрано, URL остается без параметров
            } else if (categoryIds.length === 1) {
              // Для одной категории используем slug
              const categorySlug = this.getCategorySlug(checkedCheckboxes[0]);
              if (categorySlug) {
                url.searchParams.set('product_cat', categorySlug);
              }
            } else {
              // Для множественных категорий используем IDs
              url.searchParams.set('category_ids', categoryIds.join(','));
            }
            
            // КРИТИЧНО: Сохраняем выбранные цвета в URL
            if (colorSlugs.length > 0) {
              url.searchParams.set('colors', colorSlugs.join(','));
            } else {
              url.searchParams.delete('colors');
            }
            
            window.history.pushState({ categoryIds: categoryIds, colors: colorSlugs }, '', url);

            // Переинициализируем infinite scroll если он существует
            if (window.catalogInfiniteScroll) {
              if (typeof window.catalogInfiniteScroll.resetState === 'function') {
                window.catalogInfiniteScroll.resetState();
              }
              // Также переинициализируем полностью через небольшую задержку
              setTimeout(() => {
                if (typeof window.catalogInfiniteScroll.init === 'function') {
                  window.catalogInfiniteScroll.init();
                }
              }, 100);
            }

            // WBFF ВСЕГДА DOMINANT - PriceRange → данные WBFF всегда приоритетные
            if (data.data.price_range) {
              window.priceDropdown.updatePriceRange(data.data.price_range);
            }

            // Patch 4.0: Обновляем список цветов при смене категории
            if (data.data.facets && Array.isArray(data.data.facets.colors) && data.data.facets.colors.length > 0) {
              if (window.colorCacheManager && !window.__COLOR_CACHE_TEST_MODE) {
                window.colorCacheManager.set(data.data.facets.colors);
              }

              if (window.colorDropdown && typeof window.colorDropdown.renderColors === 'function') {
                window.colorDropdown.renderColors(data.data.facets.colors);
              }
            }

            // Вызываем событие для других скриптов
            const event = new CustomEvent('catalogCategoryChanged', {
              detail: { categoryIds: categoryIds, priceRange: data.data.price_range }
            });
            document.dispatchEvent(event);
          } else {
            // Ошибка от сервера
            const errorMessage = data.data && data.data.message ? data.data.message : 'Неизвестная ошибка';
            console.error('Error loading products:', errorMessage, data);
            updateProductsContainer(this.productsContainer, `<p class="catalog__no-products">Ошибка загрузки товаров: ${errorMessage}</p>`);
          }
        })
        .catch(error => {
          this.isLoading = false;
          this.productsContainer.classList.remove('catalog__products-loading');
          hideLoadingOverlay(this.productsContainer);
          console.error('Network error loading products:', error);
          updateProductsContainer(this.productsContainer, '<p class="catalog__no-products">Ошибка сети при загрузке товаров. Проверьте подключение к интернету.</p>');
        });
    }

    getCategorySlug(checkbox) {
      // Пытаемся получить slug из id чекбокса
      const checkboxId = checkbox.id;
      if (checkboxId && checkboxId.startsWith('category-dropdown-')) {
        const slug = checkboxId.replace('category-dropdown-', '');
        return slug !== 'all' ? slug : null;
      }
      return null;
    }

    destroy() {
      // Remove all event handlers
      if (this.eventHandlers && Array.isArray(this.eventHandlers)) {
        this.eventHandlers.forEach(({ element, event, handler }) => {
          if (element && handler) {
            element.removeEventListener(event, handler);
          }
        });
        this.eventHandlers = [];
      }
      // Clear debounce timer
      if (this.debounceTimer) {
        clearTimeout(this.debounceTimer);
        this.debounceTimer = null;
      }
    }
  }

  /**
   * Color Dropdown Component
   * Управление выпадающим списком фильтра по цвету с AJAX, кешированием и взаимодействием
   */
  class ColorDropdown {
    constructor() {
      this.colorButtons = document.querySelectorAll('[data-filter-toggle="color"]');
      this.colorDropdown = document.querySelector('[data-color-dropdown]');
      this.colorButton  = document.querySelector('[data-color-button]');
      this.colorText    = document.querySelector('[data-color-text]');
      this.productsContainer = document.querySelector('.catalog__products');

      // Унифицированный constructor для всех классов
      this.nonce = WBFF_NONCE;
      this.ajaxUrl = WBFF_AJAX_URL;
      this.isLoading = false;
      this.emptyColorsWarningShown = false; // Флаг для предотвращения повторного вывода сообщения
      this.debounceTimer = null; // Таймер для debounce множественных кликов
      this.eventHandlers = []; // Массив для хранения ссылок на обработчики событий

      // выбранные цвета из URL (?colors=...)
      this.selectedFromURL = this.getSelectedColorsFromURL();

      if (!this.colorDropdown || !this.colorButtons.length) {
        console.warn('[ColorDropdown PATCH 10.4] ⚠️ Элементы не найдены в constructor');
        console.log('[ColorDropdown PATCH 10.4] ✅ Объект ColorDropdown создан, но инициализация пропущена');
        // НЕ прерываем - объект все равно должен быть создан для window.colorDropdown
        // Просто не будем загружать цвета с сервера
        // ВАЖНО: НЕ делаем return - объект должен быть полностью создан
      }

      console.log('[ColorDropdown PATCH 10.4] 🚀 Constructor: начинаем загрузку цветов');

      // КРИТИЧНО PATCH 10.4: Проверяем, есть ли уже чекбоксы в DOM (SSR)
      // Если есть - инициализируем сразу, не ждем загрузки с сервера
      const existingCheckboxes = this.colorDropdown ? this.colorDropdown.querySelectorAll('input[type="checkbox"]') : [];
      if (existingCheckboxes.length > 0) {
        console.log('[ColorDropdown PATCH 10.4] ✅ Чекбоксы уже есть в DOM (' + existingCheckboxes.length + '), инициализируем сразу');
        this.checkboxes = existingCheckboxes;
        this.init();
        // Все равно загружаем цвета с сервера в фоне для обновления списка
        this.loadColorsFromServer()
          .then(() => {
            console.log('[ColorDropdown PATCH 10.4] ✅ Цвета обновлены с сервера, переинициализируем');
            this.checkboxes = this.colorDropdown.querySelectorAll('input[type="checkbox"]');
            this.init();
          })
          .catch((error) => {
            console.warn('[ColorDropdown PATCH 10.4] ⚠️ Ошибка обновления цветов (не критично):', error);
          });
        return;
      }

      // Если чекбоксов нет в DOM - загружаем с сервера
      // КРИТИЧНО PATCH 10.4: Проверяем наличие colorDropdown перед загрузкой
      if (!this.colorDropdown) {
        console.warn('[ColorDropdown PATCH 10.4] ⚠️ colorDropdown не найден, пропускаем загрузку цветов');
        return;
      }

      // PATCH: сначала подтягиваем полный список цветов с сервера,
      // потом вешаем обработчики и восстанавливаем состояние
      // ВАЖНО: loadProductsByColors уже имеет внутренний debounce через setTimeout,
      // поэтому не нужно создавать дополнительный debounced слой
      
      // КРИТИЧНО: Добавляем таймаут для fallback - если загрузка не завершилась за 3 секунды,
      // инициализируем с тем, что есть в DOM
      const initTimeout = setTimeout(() => {
        console.warn('[ColorDropdown PATCH 10.4] ⚠️ Таймаут загрузки цветов (3 сек), инициализируем с DOM');
        if (this.colorDropdown) {
          this.checkboxes = this.colorDropdown.querySelectorAll('input[type="checkbox"]');
          if (this.checkboxes.length > 0) {
            this.init();
          } else {
            console.error('[ColorDropdown PATCH 10.4] ❌ Чекбоксы не найдены даже после таймаута!');
          }
        }
      }, 3000);
      
      this.loadColorsFromServer()
        .then(() => {
          clearTimeout(initTimeout);
          console.log('[ColorDropdown PATCH 10.4] ✅ Цвета загружены с сервера, вызываем init()');
          if (this.colorDropdown) {
          this.checkboxes = this.colorDropdown.querySelectorAll('input[type="checkbox"]');
      this.init();
          }
        })
        .catch((error) => {
          clearTimeout(initTimeout);
          // если по какой-то причине AJAX упал, работаем с тем, что есть в DOM
          console.warn('[ColorDropdown PATCH 10.4] ⚠️ Ошибка загрузки цветов, используем DOM:', error);
          if (this.colorDropdown) {
          this.checkboxes = this.colorDropdown.querySelectorAll('input[type="checkbox"]');
            if (this.checkboxes.length > 0) {
          this.init();
            } else {
              console.error('[ColorDropdown PATCH 10.4] ❌ Чекбоксы не найдены после ошибки загрузки!');
            }
          }
        });
    }

    /**
     * Получить массив slug'ов цветов из URL (?colors=red,blue)
     */
    getSelectedColorsFromURL() {
      try {
        const url = new URL(window.location.href);
        const param = url.searchParams.get('colors');
        if (!param) return [];
        return param
          .split(',')
          .map(s => s.trim())
          .filter(Boolean);
      } catch (e) {
        return [];
      }
    }

    /**
     * Подтянуть полный список цветов с сервера (bookle_get_colors)
     * независимо от текущего набора чекбоксов в DOM.
     */
    async loadColorsFromServer() {
      if (!this.ajaxUrl || !this.colorDropdown) {
        console.warn('[ColorDropdown PATCH 10.4] ⚠️ loadColorsFromServer: отсутствуют необходимые параметры', {
          ajaxUrl: !!this.ajaxUrl,
          nonce: !!this.nonce,
          colorDropdown: !!this.colorDropdown
        });
        return Promise.reject(new Error('Недостаточно параметров для загрузки цветов'));
      }

      // Если nonce отсутствует, не делаем запрос (не критично)
      if (!this.nonce) {
        console.warn('[ColorDropdown PATCH 10.4] ⚠️ loadColorsFromServer: nonce отсутствует, пропускаем загрузку');
        return Promise.resolve();
      }

      const formData = new FormData();
      formData.append('action', 'bookle_get_colors');
      formData.append('nonce', this.nonce);

      // Пытаемся передать ID категорий, если они где-то сохранены
      // (не критично, если не найдём — тогда цвета будут по всему каталогу)
      const categoryIds = [];

      if (window.WBFF_CURRENT_CATEGORY_IDS && Array.isArray(window.WBFF_CURRENT_CATEGORY_IDS)) {
        window.WBFF_CURRENT_CATEGORY_IDS.forEach(id => categoryIds.push(id));
      } else {
        const catEl = document.querySelector('[data-catalog-category-ids]');
        if (catEl && catEl.dataset.catalogCategoryIds) {
          catEl.dataset.catalogCategoryIds
            .split(',')
            .map(s => s.trim())
            .filter(Boolean)
            .forEach(id => categoryIds.push(id));
        }
      }

      categoryIds.forEach(id => formData.append('category_ids[]', id));

      const response = await fetch(this.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body: formData,
      });

      const json = await response.json();
      
      // Обработка ошибок сервера
      if (!json || !json.success) {
        const errorMessage = json?.data?.message || 'Неизвестная ошибка сервера';
        
        // Если ошибка связана с nonce - это не критично, просто логируем
        if (errorMessage.includes('nonce') || errorMessage.includes('Nonce')) {
          console.warn('[ColorDropdown PATCH 10.4] ⚠️ Ошибка nonce (не критично, продолжаем работу):', errorMessage);
        } else {
          console.warn('[ColorDropdown PATCH 10.4] ⚠️ Сервер вернул ошибку:', errorMessage, json);
        }
        
        // Не критично - продолжаем работу с тем, что есть в DOM
        return Promise.resolve();
      }
      
      // Проверка формата данных
      if (!json.data || !Array.isArray(json.data.colors)) {
        console.warn('[ColorDropdown PATCH 10.4] ⚠️ Неверный формат ответа от сервера (нет colors):', json);
        // Не критично - продолжаем работу с тем, что есть в DOM
        return Promise.resolve();
      }

      this.renderColors(json.data.colors);
      return Promise.resolve();
    }

    /**
     * Перерисовка списка цветов на основе данных с сервера.
     * Здесь мы специально:
     *   – показываем все цвета, которые пришли;
     *   – отмечаем выбранные по URL;
     *   – цвета с count=0 и невыбранные делаем disabled.
     */
    renderColors(colors) {
      const list = this.colorDropdown.querySelector('.color-dropdown__list');
      if (!list) {
        console.warn('[ColorDropdown PATCH 10.4] ⚠️ renderColors: список не найден');
        return;
      }

      console.log('[ColorDropdown PATCH 10.4] 🎨 renderColors: рендерим', colors.length, 'цветов');

      const selectedSet = new Set(this.selectedFromURL);

      list.innerHTML = '';

      colors.forEach(color => {
        const slug  = color.slug;
        const name  = color.name || slug;
        const hex   = (color.hex || '808080').replace('#', '');
        const count = typeof color.count === 'number' ? color.count : parseInt(color.count || '0', 10);

        const isChecked  = selectedSet.has(slug);
        const isDisabled = (count === 0 && !isChecked);

        const li = document.createElement('li');
        li.className = 'color-dropdown__item';
        if (isDisabled) {
          li.classList.add('is-disabled');
        }

        li.innerHTML = `
          <label class="color-dropdown__label">
            <input
              type="checkbox"
              class="color-dropdown__checkbox"
              data-color-value="${slug}"
              value="${slug}"
              ${isChecked ? 'checked' : ''}
              ${isDisabled ? 'disabled' : ''}
            >
            <span class="color-dropdown__circle" style="background-color:#${hex};"></span>
            <span class="color-dropdown__name">${name}</span>
            ${isDisabled ? '<span class="color-dropdown__no-items">товаров нет</span>' : ''}
          </label>
        `;

        list.appendChild(li);
      });
      
      // КРИТИЧНО PATCH 10.4: После рендеринга новых чекбоксов нужно привязать к ним обработчики
      console.log('[ColorDropdown PATCH 10.4] ✅ renderColors завершен, обновляем чекбоксы и привязываем обработчики');
      this.checkboxes = this.colorDropdown.querySelectorAll('input[type="checkbox"]');
      console.log('[ColorDropdown PATCH 10.4] 📊 Найдено чекбоксов после renderColors:', this.checkboxes.length);
      
      // Убеждаемся, что eventHandlers инициализирован
      if (!this.eventHandlers) {
        this.eventHandlers = [];
      }
      
      // Привязываем обработчики к новым чекбоксам
      if (this.checkboxes && this.checkboxes.length > 0) {
        // Удаляем старые обработчики для чекбоксов
        this.eventHandlers = this.eventHandlers.filter(({ element, event, handler }) => {
          if (event === 'change' && element && element.tagName === 'INPUT' && element.type === 'checkbox') {
            if (element.removeEventListener && handler) {
              element.removeEventListener(event, handler);
            }
            return false; // Удаляем из массива
          }
          return true; // Оставляем другие обработчики
        });
        
        // Привязываем обработчики к новым чекбоксам
        this.checkboxes.forEach((checkbox, index) => {
          const changeHandler = () => {
            console.log('[ColorDropdown PATCH 10.4] ✅ Чекбокс изменен:', checkbox.value, 'checked:', checkbox.checked);
            this.updateButtonText();
            this.loadProductsByColors();
            // НЕ закрываем dropdown - позволяем пользователю выбрать несколько цветов
          };
          checkbox.addEventListener('change', changeHandler);
          // Сохраняем обработчик для последующего удаления
          this.eventHandlers.push({ element: checkbox, event: 'change', handler: changeHandler });
          console.log('[ColorDropdown PATCH 10.4] ✅ Обработчик привязан к чекбоксу #' + (index + 1) + ':', checkbox.value);
        });
      }
    }

    init() {
      console.log('[ColorDropdown PATCH 10.4] 🔄 init() вызван');
      
      // Убеждаемся, что eventHandlers инициализирован
      if (!this.eventHandlers) {
        this.eventHandlers = [];
      }
      
      // Удаляем старые обработчики перед добавлением новых (защита от повторного вызова init)
      if (this.eventHandlers.length > 0) {
        console.log('[ColorDropdown PATCH 10.4] 🗑️ Удаляем старые обработчики:', this.eventHandlers.length);
        this.eventHandlers.forEach(({ element, event, handler }) => {
          if (element && handler) {
            element.removeEventListener(event, handler);
          }
        });
        this.eventHandlers = [];
      }
      
      // Обновляем ссылки на элементы (могут измениться после re-init)
      this.colorButtons = document.querySelectorAll('[data-filter-toggle="color"]');
      this.colorDropdown = document.querySelector('[data-color-dropdown]');
      this.colorButton = document.querySelector('[data-color-button]');
      this.colorText = document.querySelector('[data-color-text]');
      this.checkboxes = document.querySelectorAll('[data-color-dropdown] input[type="checkbox"]');
      this.productsContainer = document.querySelector('.catalog__products');
      
      console.log('[ColorDropdown PATCH 10.4] 📊 Состояние элементов:', {
        colorButtons: this.colorButtons.length,
        colorDropdown: !!this.colorDropdown,
        colorButton: !!this.colorButton,
        colorText: !!this.colorText,
        checkboxes: this.checkboxes.length,
        productsContainer: !!this.productsContainer
      });

      // PATCH 7.1 —
      // после перезагрузки страницы не должно быть "сжатия" цветов
      // поэтому галочки выставляются, но мы НЕ удаляем disabled элементы
      this.restoreDisabledState();
      
      if (!this.colorDropdown || this.colorButtons.length === 0) {
        console.warn('ColorDropdown.init: элементы не найдены', {
          hasDropdown: !!this.colorDropdown,
          buttonsCount: this.colorButtons.length
        });
        return;
      }
      
      // Загружаем цвета при первом заходе (с учетом категорий из URL)
      // Задержка нужна, чтобы категории успели инициализироваться
      setTimeout(() => {
        this.loadColors();
      }, 100);

      // Обработчики для кнопок цвета
      this.colorButtons.forEach(button => {
        const clickHandler = (e) => {
          e.stopPropagation();
          this.toggle();
        };
        button.addEventListener('click', clickHandler);
        // Сохраняем обработчик для последующего удаления
        this.eventHandlers.push({ element: button, event: 'click', handler: clickHandler });
      });

      // Закрытие при клике вне компонента
      // Используем capture phase, чтобы сработать после обработчиков кнопок
      const clickOutsideHandler = (e) => {
        const colorItem = document.querySelector('.catalog-filters__item_color');
        // Проверяем, не является ли цель клика кнопкой другого фильтра
        const target = e.target;
        const isPriceButton = target.closest('[data-filter-toggle="price"]') || target.closest('.catalog-filters__item_price');
        const isCategoryButton = target.closest('[data-filter-toggle="category"]') || target.closest('.catalog-filters__item_category');
        const isSortButton = target.closest('[data-filter-toggle="sort"]') || target.closest('.catalog-filters__item_sort');
        
        // Если клик по кнопке другого фильтра, не закрываем dropdown цвета
        // (другой фильтр сам закроет dropdown цвета при открытии)
        if (isPriceButton || isCategoryButton || isSortButton) {
          return;
        }
        
        if (colorItem && !colorItem.contains(target)) {
          this.close();
        }
      };
      // Используем capture: false (bubbling phase), чтобы обработчики кнопок сработали первыми
      document.addEventListener('click', clickOutsideHandler, false);
      this.eventHandlers.push({ element: document, event: 'click', handler: clickOutsideHandler });

      // Инициализация выбранных цветов из URL
      this.initializeFromURL();

      // КРИТИЧНО: Обновляем список чекбоксов перед добавлением обработчиков
      // Это важно, так как чекбоксы могли быть пересозданы через renderColors()
      this.checkboxes = this.colorDropdown.querySelectorAll('input[type="checkbox"]');
      
      // ДИАГНОСТИКА PATCH 10.4: Проверяем, что чекбоксы найдены
      if (!this.checkboxes || this.checkboxes.length === 0) {
        console.warn('[ColorDropdown PATCH 10.4] ⚠️ Чекбоксы не найдены в init(), но продолжаем инициализацию (обработчики привяжутся позже)', {
          colorDropdown: !!this.colorDropdown,
          colorDropdownHTML: this.colorDropdown ? this.colorDropdown.innerHTML.substring(0, 200) : 'null'
        });
        // НЕ прерываем инициализацию - обработчики для кнопок все равно нужны
        // Обработчики для чекбоксов привяжутся позже, когда они появятся
      } else {
        console.log('[ColorDropdown PATCH 10.4] ✅ Найдено чекбоксов:', this.checkboxes.length);
      }

      // Обработчик изменения чекбоксов - множественный выбор
      // КРИТИЧНО PATCH 10.4: Привязываем обработчики только если чекбоксы есть
      if (this.checkboxes && this.checkboxes.length > 0) {
        this.checkboxes.forEach((checkbox, index) => {
        const changeHandler = () => {
            console.log('[ColorDropdown PATCH 10.4] ✅ Чекбокс изменен:', checkbox.value, 'checked:', checkbox.checked);
          this.updateButtonText();
          this.loadProductsByColors();
          // НЕ закрываем dropdown - позволяем пользователю выбрать несколько цветов
        };
        checkbox.addEventListener('change', changeHandler);
        // Сохраняем обработчик для последующего удаления
        this.eventHandlers.push({ element: checkbox, event: 'change', handler: changeHandler });
          console.log('[ColorDropdown PATCH 10.4] ✅ Обработчик привязан к чекбоксу #' + (index + 1) + ':', checkbox.value);
      });
      } else {
        console.warn('[ColorDropdown PATCH 10.4] ⚠️ Чекбоксы не найдены, обработчики не привязаны. Они будут привязаны после загрузки цветов с сервера.');
      }

      // Инициализация текста кнопки
      this.updateButtonText();
      
      // Обработчик изменения категорий - перезагружаем цвета
      const categoryChangeHandler = () => {
        this.loadColors();
      };
      document.addEventListener('catalogCategoryChanged', categoryChangeHandler);
      this.eventHandlers.push({ element: document, event: 'catalogCategoryChanged', handler: categoryChangeHandler });
    }
    
    /*------------------------------------------------------------------
      PATCH 7.1 — Восстановление disable-цветов после reload.
      Если элемент имеет data-color-value, он ДОЛЖЕН остаться в DOM
      и лишь иметь disabled=true, но не исчезать.
    -------------------------------------------------------------------*/
    restoreDisabledState() {
      const items = document.querySelectorAll('.color-dropdown__item');
      items.forEach((item) => {
        const input = item.querySelector('input[type="checkbox"]');
        if (!input) return;

        // selected остаётся selected, disabled остаётся disabled
        if (input.checked) {
          item.classList.remove('is-disabled');
        }
      });
    }
    
    /**
     * Скрыть фильтр цветов, если в выбранных категориях нет цветов
     */
    hideColorFilter() {
      const colorItem = document.querySelector('.catalog-filters__item_color');
      if (colorItem) {
        colorItem.style.display = 'none';
      }
      const allFiltersColorSection = document.querySelector('.all-filters__section:has(.all-filters__color-wrapper)');
      if (allFiltersColorSection) {
        allFiltersColorSection.style.display = 'none';
      }
    }
    
    /**
     * Показать фильтр цветов
     */
    showColorFilter() {
      const colorItem = document.querySelector('.catalog-filters__item_color');
      if (colorItem) {
        colorItem.style.display = '';
      }
      const allFiltersColorSection = document.querySelector('.all-filters__section:has(.all-filters__color-wrapper)');
      if (allFiltersColorSection) {
        allFiltersColorSection.style.display = '';
      }
    }

    /**
     * Получить выбранные категории
     * @returns {Array} Массив ID выбранных категорий
     */
    getSelectedCategoryIds() {
      const categoryCheckboxes = document.querySelectorAll('[data-category-dropdown] input[type="checkbox"]:checked, [data-all-filters] input[type="checkbox"]:checked');
      const categoryIds = Array.from(categoryCheckboxes)
        .map(cb => parseInt(cb.value, 10))
        .filter(id => id > 0);
      return categoryIds;
    }

    /**
     * Загрузить цвета через AJAX с кешированием
     * При первом заходе проверяет кеш, если нет - загружает через AJAX
     * Учитывает выбранные категории для фильтрации цветов
     */
    loadColors() {
      // Цвета теперь загружаются через WBFF facets в основном AJAX запросе
      // Этот метод оставлен для обратной совместимости, но не используется
      // Цвета приходят из data.data.facets.colors в loadProductsByColors()
      return;
    }


    /**
     * Восстановить выбранные цвета из URL или текущего состояния
     * Вызывается после перерисовки списка цветов
     * Приоритет: URL > текущее состояние чекбоксов (если они были до перерисовки)
     */
    restoreSelectedColors() {
      // КРИТИЧНО: Обновляем список чекбоксов перед использованием
      if (this.colorDropdown) {
        this.checkboxes = this.colorDropdown.querySelectorAll('input[type="checkbox"]');
      }
      
      if (!this.checkboxes || this.checkboxes.length === 0) {
        if (typeof window.DEBUG_COLOR_FILTER !== 'undefined' && window.DEBUG_COLOR_FILTER) {
          console.warn('[ColorDropdown] restoreSelectedColors: нет чекбоксов для восстановления');
        }
        return;
      }

      // Получаем выбранные цвета из URL
      const selectedSlugsFromURL = this.getSelectedColorSlugsFromURL();
      
      if (typeof window.DEBUG_COLOR_FILTER !== 'undefined' && window.DEBUG_COLOR_FILTER) {
        console.log('[ColorDropdown] restoreSelectedColors:', {
          selectedSlugsFromURL: selectedSlugsFromURL,
          checkboxesCount: this.checkboxes.length
        });
      }

      if (selectedSlugsFromURL.length > 0) {
        // Восстанавливаем из URL
        let restoredCount = 0;
        selectedSlugsFromURL.forEach(colorSlug => {
          const checkbox = Array.from(this.checkboxes).find(cb => cb.value === colorSlug);
          if (checkbox) {
            checkbox.checked = true;
            restoredCount++;
          }
        });
        
        if (typeof window.DEBUG_COLOR_FILTER !== 'undefined' && window.DEBUG_COLOR_FILTER) {
          console.log('[ColorDropdown] restoreSelectedColors: восстановлено', restoredCount, 'из', selectedSlugsFromURL.length);
        }
      } else {
        if (typeof window.DEBUG_COLOR_FILTER !== 'undefined' && window.DEBUG_COLOR_FILTER) {
          console.log('[ColorDropdown] restoreSelectedColors: нет цветов в URL для восстановления');
        }
      }
      // Если в URL нет цветов, состояние чекбоксов уже установлено в renderColors() через selectedSlugs
    }

    /**
     * Получить выбранные цвета из URL
     * Поддерживает форматы: colors=slug1,slug2 и colors[]=slug1&colors[]=slug2
     * @returns {Array<string>} Массив slug'ов выбранных цветов
     */
    getSelectedColorSlugsFromURL() {
      const urlParams = new URLSearchParams(window.location.search);
      const selectedSlugs = [];

      // Формат 1: colors=slug1,slug2
      const colorsParam = urlParams.get('colors');
      if (colorsParam) {
        const slugs = colorsParam.split(',').map(slug => slug.trim()).filter(slug => slug);
        selectedSlugs.push(...slugs);
      }

      // Формат 2: colors[]=slug1&colors[]=slug2
      const colorsArray = urlParams.getAll('colors[]');
      if (colorsArray && colorsArray.length > 0) {
        const slugs = colorsArray.map(slug => slug.trim()).filter(slug => slug);
        selectedSlugs.push(...slugs);
      }

      // Убираем дубликаты
      return [...new Set(selectedSlugs)];
    }

    /**
     * Инициализировать выбранные цвета из URL
     * Вызывается при первой загрузке страницы
     * Работает только если чекбоксы уже созданы (например, из Twig шаблона)
     * Если цвета загружаются асинхронно, состояние восстанавливается в renderColors()
     */
    initializeFromURL() {
      const params = new URLSearchParams(window.location.search);
      const activeColors = (params.get('colors') || '').split(',').map(c => c.trim()).filter(c => c);

      document.querySelectorAll('[name="colors[]"]').forEach(el => {
        if (activeColors.includes(el.value)) el.checked = true;
        });
        
        // Обновляем текст кнопки после установки чекбоксов
        this.updateButtonText();
    }

    /**
     * Patch 6.0: Stateless toggle для корректного close/open
     * @param {boolean} forceState - Принудительное состояние (true = открыть, false = закрыть)
     */
    toggle(forceState) {
      const isOpen = this.colorButton && this.colorButton.getAttribute('aria-expanded') === 'true';
      const shouldOpen = typeof forceState === 'boolean' ? forceState : !isOpen;
      
      if (shouldOpen) {
        this.open();
      } else {
        this.close();
      }
    }

    open() {
      // Закрываем другие фильтры при открытии цвета
      if (window.categoryDropdown && typeof window.categoryDropdown.close === 'function') {
        window.categoryDropdown.close();
      }
      if (window.priceDropdown && typeof window.priceDropdown.close === 'function') {
        window.priceDropdown.close();
      }
      if (window.sortDropdown && typeof window.sortDropdown.close === 'function') {
        window.sortDropdown.close();
      }
      
      if (this.colorButton) {
        this.colorButton.setAttribute('aria-expanded', 'true');
        this.colorButton.setAttribute('data-color-dropdown-open', '1');
      }
      if (this.colorDropdown) {
        this.colorDropdown.setAttribute('data-color-dropdown-open', '1');
        this.colorDropdown.classList.add('is-open');
      }
    }

    close() {
      // Обновляем ссылки на элементы перед закрытием (могут измениться после re-init)
      const colorButton = document.querySelector('[data-filter-toggle="color"]');
      const colorDropdown = document.querySelector('[data-color-dropdown]');
      
      if (colorButton) {
        colorButton.setAttribute('aria-expanded', 'false');
        colorButton.removeAttribute('data-color-dropdown-open');
      }
      if (colorDropdown) {
        colorDropdown.removeAttribute('data-color-dropdown-open');
        colorDropdown.classList.remove('is-open');
      }
      
      // Обновляем внутренние ссылки
      if (colorButton) this.colorButton = colorButton;
      if (colorDropdown) this.colorDropdown = colorDropdown;
    }

    updateButtonText() {
      if (!this.colorText || !this.colorDropdown) return;

      // PATCH: считаем не по URL, а по реально отмеченным чекбоксам в DOM
      const checked = this.colorDropdown.querySelectorAll(
        'input[type="checkbox"]:checked:not(:disabled)'
      );
      const count = checked.length;

      if (count === 0) {
          this.colorText.textContent = 'Цвет';
            } else {
        this.colorText.textContent = `Выбрано: ${count}`;
      }
    }

    /**
     * Получить выбранные цвета
     * @returns {Array} Массив объектов с полями: {slug, name}
     */
    getSelectedColors() {
      if (!this.colorDropdown) {
        return [];
      }

      const checkedCheckboxes = Array.from(this.checkboxes).filter(cb => cb.checked);
      return checkedCheckboxes.map(cb => {
        const label = cb.closest('label');
        const nameElement = label ? label.querySelector('.color-dropdown__name') : null;
        return {
          slug: cb.value,
          name: nameElement ? nameElement.textContent.trim() : ''
        };
      }).filter(color => color.slug && color.slug.trim() !== '');
    }

    /**
     * Получить slug'и выбранных цветов
     * @returns {Array<string>} Массив slug'ов выбранных цветов
     */
    getSelectedColorSlugs() {
      return this.getSelectedColors().map(color => color.slug);
    }

    /**
     * Конвертировать rgb в hex формат
     * @param {string} color - Цвет в формате rgb(r, g, b) или hex
     * @returns {string} Hex цвет в формате #RRGGBB
     */
    rgbToHex(color) {
      if (!color || typeof color !== 'string') {
        return '#808080';
      }

      // Убираем пробелы
      color = color.trim();

      // Проверяем формат rgb(r, g, b) или rgba(r, g, b, a)
      const rgbMatch = color.match(/^rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*[\d.]+)?\)$/);
      if (rgbMatch) {
        const r = parseInt(rgbMatch[1]).toString(16).padStart(2, '0');
        const g = parseInt(rgbMatch[2]).toString(16).padStart(2, '0');
        const b = parseInt(rgbMatch[3]).toString(16).padStart(2, '0');
        return `#${r}${g}${b}`.toUpperCase();
      }

      // Если уже hex, возвращаем как есть
      if (color.startsWith('#')) {
      return color;
      }

      // Если формат неизвестен, возвращаем серый
      console.warn('[ColorDropdown] Неизвестный формат цвета:', color, 'используется #808080');
      return '#808080';
    }

    /**
     * Нормализовать hex-код цвета
     * Конвертирует #ABC в #AABBCC, проверяет валидность
     * @param {string} hex - Hex-код цвета (может быть #ABC или #AABBCC)
     * @returns {string} Нормализованный hex-код (#AABBCC) или #808080 если невалидный
     */
    normalizeHexColor(hex) {
      if (!hex || typeof hex !== 'string') {
        return '#808080';
      }

      hex = hex.trim();

      // Убеждаемся, что начинается с #
      if (!hex.startsWith('#')) {
        hex = '#' + hex;
      }

      // Проверяем формат #ABC (3 символа)
      const shortHexMatch = hex.match(/^#([0-9A-Fa-f]{3})$/i);
      if (shortHexMatch) {
        // Конвертируем #ABC в #AABBCC
        const r = shortHexMatch[1][0];
        const g = shortHexMatch[1][1];
        const b = shortHexMatch[1][2];
        return '#' + (r + r + g + g + b + b).toUpperCase();
      }

      // Проверяем формат #AABBCC (6 символов)
      const fullHexMatch = hex.match(/^#([0-9A-Fa-f]{6})$/i);
      if (fullHexMatch) {
        return '#' + fullHexMatch[1].toUpperCase();
      }

      // Если формат невалидный, возвращаем серый по умолчанию
      console.warn('[ColorDropdown] Невалидный hex-код:', hex, 'используется #808080');
      return '#808080';
    }

    loadProductsByColors() {
      console.log('[ColorDropdown PATCH 10.4] 🔄 loadProductsByColors() вызван');
      
      // Обновляем ссылку на контейнер (может измениться после re-init)
      if (!this.productsContainer) {
        this.productsContainer = document.querySelector('.catalog__products');
      }
      
      if (this.isLoading || !this.productsContainer || !this.nonce || !this.ajaxUrl) {
        console.warn('[ColorDropdown PATCH 10.4] ⚠️ Cannot load products - missing dependencies', {
          isLoading: this.isLoading,
          hasContainer: !!this.productsContainer,
          hasNonce: !!this.nonce,
          hasAjaxUrl: !!this.ajaxUrl
        });
        return;
      }

      // КРИТИЧНО: Debounce для множественных кликов
      if (this.debounceTimer) {
        clearTimeout(this.debounceTimer);
        console.log('[ColorDropdown PATCH 10.4] ⏱️ Отменяем предыдущий debounce таймер');
      }
      
      console.log('[ColorDropdown PATCH 10.4] ⏱️ Устанавливаем debounce таймер (300ms)');
      this.debounceTimer = setTimeout(() => {
        console.log('[ColorDropdown PATCH 10.4] ✅ Debounce таймер сработал, вызываем _loadProductsByColorsInternal()');
        this._loadProductsByColorsInternal();
      }, 300); // Задержка 300ms
    }

    _loadProductsByColorsInternal() {
      // Обновляем ссылку на контейнер (может измениться после re-init)
      if (!this.productsContainer) {
        this.productsContainer = document.querySelector('.catalog__products');
      }
      
      console.log('[ColorDropdown PATCH 10.4] 🚀 _loadProductsByColorsInternal() вызван');
      
      // Patch 6.0: Проверяем зависимости БЕЗ isLoading
      const hasContainer = !!this.productsContainer;
      const hasNonce = !!this.nonce;
      const hasAjaxUrl = !!this.ajaxUrl;
      
      if (!hasContainer || !hasNonce || !hasAjaxUrl) {
        console.warn('[ColorDropdown PATCH 10.4] ⚠️ Cannot load products - missing dependencies', {
          hasContainer,
          hasNonce,
          hasAjaxUrl
        });
        return;
      }

      // Patch 6.0: Проверяем isLoading отдельно (без ошибки)
      if (this.isLoading) {
        console.warn('[ColorDropdown PATCH 10.4] ⚠️ Уже загружается, пропускаем');
        // Просто игнорируем повторный запуск, но БЕЗ логов об ошибке
        return;
      }

      this.isLoading = true;
      console.log('[ColorDropdown PATCH 10.4] ✅ Начинаем загрузку товаров');
      
      // КРИТИЧНО: Обновляем список чекбоксов перед использованием
      // (могут быть перерендерены после предыдущего AJAX запроса)
      if (this.colorDropdown) {
        this.checkboxes = this.colorDropdown.querySelectorAll('input[type="checkbox"]');
      }
      
      // Получаем текущие фильтры из других компонентов
      const urlParams = new URLSearchParams(window.location.search);
      const categoryIdsParam = urlParams.get('category_ids');
      const productCatParam = urlParams.get('product_cat');
      const minPriceParam = urlParams.get('min_price');
      const maxPriceParam = urlParams.get('max_price');
      const sortByParam = urlParams.get('sort_by');
      
      // КРИТИЧНО PATCH 10.4: Получаем выбранные цвета
      // Сначала из URL, потом из checkboxes
      const colorsParam = urlParams.get('colors');
      let colorSlugs = [];
      
      if (colorsParam) {
        // Если цвета есть в URL, используем их
        colorSlugs = colorsParam.split(',').map(s => s.trim()).filter(s => s);
      } else if (this.checkboxes && this.checkboxes.length > 0) {
        // Иначе получаем из checkboxes (если они инициализированы)
      const checkedCheckboxes = Array.from(this.checkboxes).filter(cb => cb.checked);
        colorSlugs = checkedCheckboxes.map(cb => cb.value.trim()).filter(s => s);
      }
      
      console.log('[ColorDropdown PATCH 10.4] 📊 Выбранные цвета:', colorSlugs, 'из URL:', colorsParam, 'из checkboxes:', this.checkboxes ? this.checkboxes.length : 0);
      
      // Отладочная информация
      if (typeof window.DEBUG_COLOR_FILTER !== 'undefined' && window.DEBUG_COLOR_FILTER) {
        console.log('[ColorDropdown] _loadProductsByColorsInternal:', {
          checkboxesCount: this.checkboxes ? this.checkboxes.length : 0,
          checkedCount: colorSlugs.length,
          colorSlugs: colorSlugs
        });
      }

      // КРИТИЧНО: Сохраняем состояние В URL ПЕРЕД AJAX запросом
      const url = new URL(window.location.href);
      if (colorSlugs.length > 0) {
        url.searchParams.set('colors', colorSlugs.join(','));
      } else {
        url.searchParams.delete('colors');
      }
      
      // КРИТИЧНО: Если это единственный параметр и мы его удалили, очищаем URL полностью
      const remainingParams = Array.from(url.searchParams.keys());
      if (remainingParams.length === 0) {
        const cleanUrl = (url.origin || '') + (url.pathname || '/');
        try {
          window.history.replaceState({ colors: colorSlugs }, '', cleanUrl);
        } catch (e) {
          console.warn('[ColorDropdown] Ошибка при обновлении URL:', e);
        }
      } else {
        try {
      window.history.replaceState({ colors: colorSlugs }, '', url);
        } catch (e) {
          console.warn('[ColorDropdown] Ошибка при обновлении URL:', e);
        }
      }

      // Показываем индикатор загрузки (overlay и спиннер)
      this.productsContainer.classList.add('catalog__products-loading');
      showLoadingOverlay(this.productsContainer);

      // Формируем данные для запроса
      const formData = new FormData();
      formData.append('action', WBFF_AJAX_ACTION);
      formData.append('nonce', this.nonce);
      formData.append('offset', 0);
      formData.append('limit', 48);
      
      // Добавляем категории
      if (categoryIdsParam) {
        categoryIdsParam.split(',').forEach(id => {
          formData.append('category_ids[]', id.trim());
        });
      } else if (productCatParam) {
        formData.append('category', productCatParam);
      }

      // Добавляем ценовой диапазон
      if (minPriceParam) {
        formData.append('min_price', minPriceParam);
      }
      if (maxPriceParam) {
        formData.append('max_price', maxPriceParam);
      }

      // Добавляем сортировку
      if (sortByParam) {
        formData.append('sort_by', sortByParam);
      }

      // Добавляем цвета
      if (colorSlugs.length > 0) {
        colorSlugs.forEach(slug => {
          formData.append('colors[]', slug);
        });
        // Отладочное логирование - ВСЕГДА для диагностики PATCH 10.4
        console.log('[ColorDropdown PATCH 10.4] Отправляю цвета в AJAX:', colorSlugs);
        // Проверяем, что colors действительно добавлены в formData
        if (formData.has('colors[]')) {
          console.log('[ColorDropdown PATCH 10.4] formData содержит colors[]');
        } else {
          console.warn('[ColorDropdown PATCH 10.4] ⚠️ formData НЕ содержит colors[]!');
        }
      } else {
        console.warn('[ColorDropdown PATCH 10.4] ⚠️ colorSlugs пустой массив!');
      }

      // Отправляем запрос
      console.log('[ColorDropdown PATCH 10.4] 📤 Отправляем AJAX-запрос к', WBFF_AJAX_URL);
      console.log('[ColorDropdown PATCH 10.4] 📦 FormData содержит colors[]:', formData.has('colors[]'));
      if (formData.has('colors[]')) {
        const colorsArray = formData.getAll('colors[]');
        console.log('[ColorDropdown PATCH 10.4] 📦 Значения colors[]:', colorsArray);
      }
      
      fetch(WBFF_AJAX_URL, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
      })
        .then(response => {
          console.log('[ColorDropdown PATCH 10.4] ✅ AJAX-запрос отправлен, получен ответ:', response.status);
          if (!response.ok) {
            return response.text().then(text => {
              console.error('WBFF AJAX Error Response:', text);
              throw new Error(`HTTP error! status: ${response.status}, body: ${text.substring(0, 200)}`);
            });
          }
          return response.json();
        })
        .then(data => {
          this.isLoading = false;
          this.productsContainer.classList.remove('catalog__products-loading');
          hideLoadingOverlay(this.productsContainer);

          // Patch 4.0: Просто сохраняем фасеты (они уже не зависят от выбранного цвета)
          // но НЕ трогаем dropdown здесь - dropdown остаётся как есть
          if (data && data.success && data.data && data.data.facets && data.data.facets.colors) {
            if (window.colorCacheManager && !window.__COLOR_CACHE_TEST_MODE) {
              window.colorCacheManager.set(data.data.facets.colors);
            }
          }

          if (data && data.success && data.data) {
            const html = data.data.html || '<p class="catalog__no-products">Товары не найдены</p>';
            // Отладочное логирование: проверяем, содержит ли HTML обновленные цвета
            if (typeof window.DEBUG_COLOR_FILTER !== 'undefined' && window.DEBUG_COLOR_FILTER) {
              const parser = new DOMParser();
              const doc = parser.parseFromString(html, 'text/html');
              const variants = doc.querySelectorAll('.product-card__variant');
              console.log('[ColorDropdown] Найдено variant элементов в HTML:', variants.length);
              variants.forEach((v, i) => {
                if (i < 3) { // Показываем только первые 3
                  console.log(`[ColorDropdown] Variant ${i + 1}:`, v.textContent.trim());
                }
              });
            }
            if (this.productsContainer) {
              updateProductsContainer(this.productsContainer, html);
            }
            
            // Re-init after a short delay to ensure DOM is updated
            setTimeout(() => {
              WBFF_ReInit();
            }, 50);

            // Обновляем URL на основе актуального состояния чекбоксов
            // КРИТИЧНО: Обновляем список чекбоксов перед проверкой выбранных цветов
            // (могут быть перерендерены после предыдущего AJAX запроса)
            if (this.colorDropdown) {
              this.checkboxes = this.colorDropdown.querySelectorAll('input[type="checkbox"]');
            }
            
            // Получаем актуальные выбранные цвета из DOM
            const currentCheckedCheckboxes = Array.from(this.checkboxes).filter(cb => cb.checked);
            const selectedColors = currentCheckedCheckboxes
              .map(cb => cb.value)
              .filter(slug => slug && slug.trim() !== '');
            
            // Обновляем URL
            const url = new URL(window.location.href);
            
            // Логирование для диагностики
            if (typeof window.DEBUG_COLOR_FILTER !== 'undefined' && window.DEBUG_COLOR_FILTER) {
              console.log('[ColorDropdown] Обновление URL:', {
                selectedColors: selectedColors,
                selectedColorsLength: selectedColors.length,
                colorSlugsBefore: colorSlugs,
                urlBefore: window.location.href
              });
            }
            
            // ИСПРАВЛЕНО: Используем selectedColors вместо values из DOM
            if (selectedColors.length > 0) {
              url.searchParams.set('colors', selectedColors.join(','));
            } else {
              // КРИТИЧНО: Удаляем параметр colors, если нет выбранных цветов
              url.searchParams.delete('colors');
              
              // Восстанавливаем дефолтные цвета в variant элементах
              if (this.productsContainer) {
                const cards = this.productsContainer.querySelectorAll('.product-card');
                cards.forEach((card) => {
                  const variantElement = card.querySelector('.product-card__variant');
                  const defaultColorName = card.getAttribute('data-default-color-name');
                  if (variantElement && defaultColorName) {
                    variantElement.textContent = defaultColorName;
                    card.removeAttribute('data-selected-color-name');
                  }
                });
              }
            }
            
            // Если это единственный параметр и мы его удалили, очищаем URL полностью
            const remainingParams = Array.from(url.searchParams.keys());
            if (remainingParams.length === 0) {
              const cleanUrl = url.origin + url.pathname;
              window.history.replaceState({ colors: selectedColors }, '', cleanUrl);
              if (typeof window.DEBUG_COLOR_FILTER !== 'undefined' && window.DEBUG_COLOR_FILTER) {
                console.log('[ColorDropdown] URL очищен полностью:', cleanUrl);
              }
            } else {
              window.history.replaceState({ colors: selectedColors }, '', url);
              if (typeof window.DEBUG_COLOR_FILTER !== 'undefined' && window.DEBUG_COLOR_FILTER) {
                console.log('[ColorDropdown] URL обновлен:', url.toString(), 'selectedColors:', selectedColors);
              }
            }

            // Переинициализируем infinite scroll
            if (window.catalogInfiniteScroll) {
              if (typeof window.catalogInfiniteScroll.resetState === 'function') {
                window.catalogInfiniteScroll.resetState();
              }
              setTimeout(() => {
                if (typeof window.catalogInfiniteScroll.init === 'function') {
                  window.catalogInfiniteScroll.init();
                }
              }, 100);
            }

            // WBFF ВСЕГДА DOMINANT - PriceRange → данные WBFF всегда приоритетные
            if (data.data.price_range) {
              window.priceDropdown.updatePriceRange(data.data.price_range);
            }

            // Patch 4.0: НЕ вызываем renderColors() из цветового фильтра
            // dropdown остаётся как есть — его обновляет только смена категории

            // Вызываем событие для других скриптов
            const event = new CustomEvent('catalogColorChanged', {
              detail: { colors: colorSlugs, priceRange: data.data.price_range }
            });
            document.dispatchEvent(event);
          } else {
            const errorMessage = data.data && data.data.message ? data.data.message : 'Неизвестная ошибка';
            console.error('Error loading products by colors:', errorMessage, data);
            updateProductsContainer(this.productsContainer, `<p class="catalog__no-products">Ошибка загрузки товаров: ${errorMessage}</p>`);
          }
        })
        .catch(error => {
          console.error('Network error loading products by colors:', error);
          console.error('Error details:', {
            message: error.message,
            stack: error.stack,
            ajaxUrl: WBFF_AJAX_URL,
            nonce: this.nonce ? 'present' : 'missing'
          });
          if (this.productsContainer) {
            this.productsContainer.classList.remove('catalog__products-loading');
            hideLoadingOverlay(this.productsContainer);
            updateProductsContainer(this.productsContainer, '<p class="catalog__no-products">Ошибка сети при загрузке товаров. Проверьте подключение к интернету.</p>');
          }
        })
        .finally(() => {
          // Patch 6.0: Гарантированный сброс isLoading в любом случае
          this.isLoading = false;
        });
    }

    destroy() {
      // Remove all event handlers
      if (this.eventHandlers && Array.isArray(this.eventHandlers)) {
        this.eventHandlers.forEach(({ element, event, handler }) => {
          if (element && handler) {
            element.removeEventListener(event, handler);
          }
        });
        this.eventHandlers = [];
      }
      // Clear debounce timer
      if (this.debounceTimer) {
        clearTimeout(this.debounceTimer);
        this.debounceTimer = null;
      }
      // Reset loading state
      this.isLoading = false;
    }
  }

  /**
   * Sort Dropdown Component
   * Управление выпадающим списком сортировки с AJAX и кешированием
   */
  class SortDropdown {
    constructor() {
      this.sortButtons   = document.querySelectorAll('[data-filter-toggle="sort"]');
      this.sortDropdowns = document.querySelectorAll('[data-sort-dropdown]');
      this.sortDropdown  = this.sortDropdowns[0] || null; // основной (десктопный) дропдаун
      this.sortButton    = document.querySelector('[data-sort-button]');
      this.sortText      = document.querySelector('[data-sort-text]');
      this.radioButtons  = document.querySelectorAll('[data-sort-value]');
      this.productsContainer = document.querySelector('.catalog__products');

      // Унифицированный constructor для всех классов
      this.nonce = WBFF_NONCE;
      this.ajaxUrl = WBFF_AJAX_URL;
      this.isLoading = false;
      this.eventHandlers = []; // Массив для хранения ссылок на обработчики событий

      if (!this.sortDropdowns.length || this.sortButtons.length === 0) {
        return;
      }

      this.init();
    }

    /**
     * Получить выбранные цвета из ColorDropdown
     * @returns {Array} Массив slug'ов выбранных цветов
     */
    getSelectedColorsFromDropdown() {
      if (window.colorDropdown && typeof window.colorDropdown.getSelectedColorSlugs === 'function') {
        return window.colorDropdown.getSelectedColorSlugs();
      }
      
      // Fallback для обратной совместимости
      if (!window.colorDropdown || !window.colorDropdown.colorDropdown) {
        return [];
      }

      const checkboxes = window.colorDropdown.colorDropdown.querySelectorAll('input[type="checkbox"]:checked');
      return Array.from(checkboxes)
        .map(cb => cb.value)
        .filter(slug => slug && slug.trim() !== '');
    }

    init() {
      // Убеждаемся, что eventHandlers инициализирован
      if (!this.eventHandlers) {
        this.eventHandlers = [];
      }
      
      // Удаляем старые обработчики перед добавлением новых
      if (this.eventHandlers.length > 0) {
        this.eventHandlers.forEach(({ element, event, handler }) => {
          if (element && handler) {
            element.removeEventListener(event, handler);
          }
        });
        this.eventHandlers = [];
      }
      
      // Обработчики для кнопок сортировки (десктоп + мобильная)
      this.sortButtons.forEach(button => {
        const clickHandler = (e) => {
          e.stopPropagation();

          // Ищем ближайший дропдаун к нажатой кнопке
          const wrapper = button.closest('.catalog-filters__item_sort, .catalog-filters__mobile-sort-wrapper');
          const localDropdown = wrapper
            ? wrapper.querySelector('[data-sort-dropdown]')
            : this.sortDropdown;

          this.toggle(button, localDropdown);
        };
        button.addEventListener('click', clickHandler);
        // Сохраняем обработчик для последующего удаления
        this.eventHandlers.push({ element: button, event: 'click', handler: clickHandler });
      });

      // Закрытие при клике вне компонента или на overlay
      const clickOutsideHandler = (e) => {
        const sortItem = document.querySelector('.catalog-filters__item_sort');
        const mobileSortWrapper = document.querySelector('.catalog-filters__mobile-sort-wrapper');
        
        // Проверяем, находится ли клик внутри компонента
        let isInsideSort = false;
        
        if (sortItem && sortItem.contains(e.target)) {
          isInsideSort = true;
        }
        
        // Для мобильной версии проверяем более точно
        if (mobileSortWrapper && mobileSortWrapper.classList.contains('catalog-filters__mobile-sort-wrapper_open')) {
          const dropdown = mobileSortWrapper.querySelector('.sort-dropdown');
          const button = mobileSortWrapper.querySelector('[data-filter-toggle="sort"]');
          
          // Если клик на dropdown или кнопку - не закрываем
          if ((dropdown && dropdown.contains(e.target)) || (button && button.contains(e.target))) {
            isInsideSort = true;
          } else if (mobileSortWrapper.contains(e.target)) {
            // Если клик внутри wrapper, но не на dropdown и не на кнопку - это клик на overlay, закрываем
            this.close();
            return;
          }
        } else if (mobileSortWrapper && mobileSortWrapper.contains(e.target)) {
          isInsideSort = true;
        }
        
        // Если клик вне компонента, закрываем
        if (!isInsideSort) {
          this.close();
        }
      };
      document.addEventListener('click', clickOutsideHandler);
      this.eventHandlers.push({ element: document, event: 'click', handler: clickOutsideHandler });

      // Обработчик изменения радиокнопок
      this.radioButtons.forEach(radio => {
        const changeHandler = () => {
          this.updateButtonText();
          this.close();
          this.loadProductsBySort();
        };
        radio.addEventListener('change', changeHandler);
        // Сохраняем обработчик для последующего удаления
        this.eventHandlers.push({ element: radio, event: 'change', handler: changeHandler });
      });

      // Инициализация из URL
      this.initializeFromURL();

      // Инициализация текста кнопки
      this.updateButtonText();
    }

    initializeFromURL() {
      const urlParams = new URLSearchParams(window.location.search);
      const sortParam = urlParams.get('sort_by');

      if (sortParam) {
        const radio = Array.from(this.radioButtons).find(rb => rb.value === sortParam);
        if (radio) {
          radio.checked = true;
        }
      }
    }

    toggle(button, dropdown) {
      const targetButton   = button   || this.sortButton;
      const targetDropdown = dropdown || this.sortDropdown;
      if (!targetButton || !targetDropdown) return;

      const isExpanded = targetButton.getAttribute('aria-expanded') === 'true';
      
      if (isExpanded) {
        this.close();
      } else {
        this.open(targetButton, targetDropdown);
      }
    }

    open(button, dropdown) {
      // Закрываем другие фильтры при открытии сортировки
      if (window.colorDropdown && typeof window.colorDropdown.close === 'function') {
        window.colorDropdown.close();
      }
      if (window.categoryDropdown && typeof window.categoryDropdown.close === 'function') {
        window.categoryDropdown.close();
      }
      if (window.priceDropdown && typeof window.priceDropdown.close === 'function') {
        window.priceDropdown.close();
      }
      
      // Закрываем все сортировки
      this.sortButtons.forEach(btn => btn.setAttribute('aria-expanded', 'false'));
      this.sortDropdowns.forEach(dd => dd.removeAttribute('data-sort-dropdown-open'));
      
      // Убираем класс overlay со всех оберток
      document.querySelectorAll('.catalog-filters__mobile-sort-wrapper').forEach(wrapper => {
        wrapper.classList.remove('catalog-filters__mobile-sort-wrapper_open');
      });

      // Открываем только связку для конкретной кнопки
      if (button) {
        button.setAttribute('aria-expanded', 'true');
      }
      if (dropdown) {
        dropdown.setAttribute('data-sort-dropdown-open', '');
        
        // Добавляем класс overlay для мобильной версии
        const mobileWrapper = dropdown.closest('.catalog-filters__mobile-sort-wrapper');
        if (mobileWrapper) {
          mobileWrapper.classList.add('catalog-filters__mobile-sort-wrapper_open');
        }
      }
    }

    close() {
      // Закрываем все кнопки и все дропдауны сортировки
      this.sortButtons.forEach(button => {
        button.setAttribute('aria-expanded', 'false');
      });
      this.sortDropdowns.forEach(dropdown => {
        dropdown.removeAttribute('data-sort-dropdown-open');
      });
      
      // Убираем класс overlay со всех оберток
      document.querySelectorAll('.catalog-filters__mobile-sort-wrapper').forEach(wrapper => {
        wrapper.classList.remove('catalog-filters__mobile-sort-wrapper_open');
      });
    }

    updateButtonText() {
      const checkedRadio = Array.from(this.radioButtons).find(rb => rb.checked);
      
      if (checkedRadio && this.sortText) {
        const label = checkedRadio.closest('label');
        if (label) {
          const labelText = label.querySelector('.sort-dropdown__label');
          if (labelText) {
            this.sortText.textContent = labelText.textContent.trim();
          }
        }
      } else if (this.sortText) {
        this.sortText.textContent = 'Сортировать по';
      }
    }

    loadProductsBySort() {
      if (this.isLoading || !this.productsContainer || !this.nonce || !this.ajaxUrl) {
        return;
      }

      this.isLoading = true;

      // Получаем выбранную сортировку
      const checkedRadio = Array.from(this.radioButtons).find(rb => rb.checked);
      const sortBy = checkedRadio ? checkedRadio.value : 'price_asc';

      // Получаем выбранные цвета
      const selectedColors = window.colorDropdown ? this.getSelectedColorsFromDropdown() : [];
      if (selectedColors.length > 0) {
        console.log('[SortDropdown] Выбранные цвета перед сортировкой:', selectedColors);
      }

      // Получаем выбранные категории
      const categoryCheckboxes = document.querySelectorAll('[data-category-dropdown] input[type="checkbox"]:checked, [data-all-filters] input[type="checkbox"]:checked');
      const categoryIds = Array.from(categoryCheckboxes).map(cb => parseInt(cb.value, 10)).filter(id => id > 0);

      // Получаем выбранные цены
      const firstDropdown = document.querySelector('[data-price-dropdown]');
      let minPrice = null;
      let maxPrice = null;
      
      if (firstDropdown) {
        const minValueInput = firstDropdown.querySelector('[data-price-min-value]');
        const maxValueInput = firstDropdown.querySelector('[data-price-max-value]');
        const minInput = firstDropdown.querySelector('[data-price-min]');
        const maxInput = firstDropdown.querySelector('[data-price-max]');
        
        const rangeMin = minValueInput ? parseInt(minValueInput.value, 10) : 0;
        const rangeMax = maxValueInput ? parseInt(maxValueInput.value, 10) : 100000;
        const currentMin = minInput ? parseInt(minInput.value, 10) : rangeMin;
        const currentMax = maxInput ? parseInt(maxInput.value, 10) : rangeMax;
        
        if (currentMin !== rangeMin || currentMax !== rangeMax) {
          minPrice = currentMin;
          maxPrice = currentMax;
        }
      }

      // Показываем индикатор загрузки (overlay и спиннер)
      this.productsContainer.classList.add('catalog__products-loading');
      showLoadingOverlay(this.productsContainer);

      // Формируем данные для запроса
      const formData = new FormData();
      formData.append('action', WBFF_AJAX_ACTION);
      formData.append('nonce', this.nonce);
      formData.append('offset', 0);
      formData.append('limit', 48);
      formData.append('sort_by', sortBy);
      
      // Добавляем цены только если они заданы
      if (minPrice !== null) {
        formData.append('min_price', minPrice);
      }
      if (maxPrice !== null) {
        formData.append('max_price', maxPrice);
      }

      // Если выбраны категории, отправляем массив
      if (categoryIds.length > 0) {
        categoryIds.forEach(id => {
          formData.append('category_ids[]', id);
        });
      }

      // Добавляем выбранные цвета
      if (selectedColors.length > 0) {
        selectedColors.forEach(slug => {
          formData.append('colors[]', slug);
        });
      }

      // Отправляем запрос
      fetch(WBFF_AJAX_URL, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
      })
        .then(response => response.json())
        .then(data => {
          this.isLoading = false;
          this.productsContainer.classList.remove('catalog__products-loading');
          hideLoadingOverlay(this.productsContainer);

          if (!data || !data.success || !data.data) {
            console.warn("WBFF → Invalid response", data);
            return;
          }

          const html = data.data.html || '<p class="catalog__no-products">Товары не найдены</p>';
          updateProductsContainer(this.productsContainer, html);
          WBFF_ReInit();

          // КРИТИЧНО: Обновляем URL ПЕРЕД обновлением цветов, чтобы restoreSelectedColors() мог восстановить состояние
          const url = new URL(window.location.href);
          url.searchParams.set('sort_by', sortBy);
            
            // Сохраняем выбранные цвета в URL ПЕРЕД renderColors()
            if (selectedColors.length > 0) {
              url.searchParams.set('colors', selectedColors.join(','));
            } else {
              // Если цветов нет, но они были в URL, удаляем параметр
              // (но только если это не было явно выбрано пользователем)
              const currentColors = url.searchParams.get('colors');
              if (currentColors && selectedColors.length === 0) {
                url.searchParams.delete('colors');
              }
            }
            
            console.log('[SortDropdown] Обновленный URL:', url.toString());
            window.history.replaceState({ sortBy: sortBy, colors: selectedColors }, '', url);
            
            // Переинициализируем infinite scroll
            if (window.catalogInfiniteScroll) {
              if (typeof window.catalogInfiniteScroll.resetState === 'function') {
                window.catalogInfiniteScroll.resetState();
              }
              setTimeout(() => {
                if (typeof window.catalogInfiniteScroll.init === 'function') {
                  window.catalogInfiniteScroll.init();
                }
              }, 100);
            }

            // WBFF ВСЕГДА DOMINANT - PriceRange → данные WBFF всегда приоритетные
            if (data.data.price_range) {
              window.priceDropdown.updatePriceRange(data.data.price_range);
            }

            // Patch 4.0: НЕ обновляем dropdown цветов при сортировке
            // Dropdown обновляется только при смене категории
            if (data.data.facets && data.data.facets.colors && Array.isArray(data.data.facets.colors) && data.data.facets.colors.length > 0) {
              // Просто сохраняем фасеты в кеш, но не трогаем dropdown
              if (!window.__COLOR_CACHE_TEST_MODE && window.colorCacheManager) {
                window.colorCacheManager.set(data.data.facets.colors);
              }
            }
            
            // Обновляем текст кнопки цвета (если нужно)
            if (window.colorDropdown && typeof window.colorDropdown.updateButtonText === 'function') {
              setTimeout(() => {
                window.colorDropdown.updateButtonText();
              }, 100);
            }

            // Вызываем событие
            const event = new CustomEvent('catalogSortChanged', {
              detail: { sortBy: sortBy, priceRange: data.data.price_range }
            });
            document.dispatchEvent(event);
        })
        .catch(error => {
          this.isLoading = false;
          this.productsContainer.classList.remove('catalog__products-loading');
          hideLoadingOverlay(this.productsContainer);
          console.error('Network error loading products:', error);
          updateProductsContainer(this.productsContainer, '<p class="catalog__no-products">Ошибка сети при загрузке товаров. Проверьте подключение к интернету.</p>');
        });
    }

    destroy() {
      // Remove all event handlers
      if (this.eventHandlers && Array.isArray(this.eventHandlers)) {
        this.eventHandlers.forEach(({ element, event, handler }) => {
          if (element && handler) {
            element.removeEventListener(event, handler);
          }
        });
        this.eventHandlers = [];
      }
    }
  }


  /**
   * Price Dropdown Component
   * Управление выпадающим списком фильтра цен с CustomRangeSlider
   */
  class PriceDropdown {
    constructor() {
      // === NEW: гарантированно единственный экземпляр ===
      if (window.__WBFF_PRICE_DROPDOWN__) {
        try {
          window.__WBFF_PRICE_DROPDOWN__.destroy();
        } catch (e) {
          console.warn("Old PriceDropdown destroy error:", e);
        }
      }
      window.__WBFF_PRICE_DROPDOWN__ = this;

      this.destroyed = false;

      // Собираем все обработчики тут
      this.eventHandlers = [];

      // Таймеры
      this.debounceTimer = null;

      // Единственный флаг меж-слайдерной синхронизации
      this.isSyncing = false;

      // Единственный флаг загрузки
      this.isLoading = false;

      // Массив слайдеров
      this.sliders = [];

      this.priceButtons = document.querySelectorAll('[data-filter-toggle="price"]');
      this.priceDropdowns = document.querySelectorAll('[data-price-dropdown]');
      this.priceButton = document.querySelector('[data-price-button]');
      this.priceText = document.querySelector('[data-price-text]');
      this.productsContainer = document.querySelector('.catalog__products');

      // Унифицированный constructor для всех классов
      this.nonce = WBFF_NONCE;
      this.ajaxUrl = WBFF_AJAX_URL;

      // Геттер для доступа к первому слайдеру (для тестов и внешнего доступа)
      Object.defineProperty(this, 'slider', {
        get: function() {
          return this.sliders.length > 0 && this.sliders[0].slider ? this.sliders[0].slider : null;
        },
        enumerable: true,
        configurable: true
      });

      if (this.priceDropdowns.length === 0) {
        return;
      }

      // Проверяем доступность слайдера
      const hasCustomRangeSlider = typeof CustomRangeSlider !== 'undefined';
      const hasWindowCustomRangeSlider = typeof window.customRangeSlider !== 'undefined' && typeof window.customRangeSlider.create === 'function';

      if (!hasCustomRangeSlider && !hasWindowCustomRangeSlider) {
        console.warn('PriceDropdown: Слайдер не найден (CustomRangeSlider)');
        return;
      }

      // Сохраняем экземпляр в глобальной области для доступа из других скриптов
      window.priceDropdown = this;

      this.init();
    }

    // === PATCH 7.0: Полное уничтожение старого инстанса ===
    destroy() {
      if (this.destroyed) return;
      this.destroyed = true;

      // 1. Останавливаем debounce
      if (this.debounceTimer) {
        clearTimeout(this.debounceTimer);
        this.debounceTimer = null;
      }

      // 2. Удаляем ВСЕ обработчики событий
      if (this.eventHandlers.length > 0) {
        this.eventHandlers.forEach(({ element, event, handler }) => {
          element.removeEventListener(event, handler);
        });
      }
      this.eventHandlers = [];

      // 3. Уничтожаем СЛАЙДЕРЫ
      this.sliders.forEach(({ slider }) => {
        if (slider && typeof slider.destroy === "function") {
          try { slider.destroy(); } catch(e) {}
        }
      });
      this.sliders = [];

      // 4. Сбрасываем флаги
      this.isSyncing = false;
      this.isLoading = false;

      // 5. Убираем глобальную ссылку
      if (window.__WBFF_PRICE_DROPDOWN__ === this)
        window.__WBFF_PRICE_DROPDOWN__ = null;
    }

    /**
     * Синхронизация всех слайдеров с указанными значениями
     * @param {number} minValue - Минимальное значение
     * @param {number} maxValue - Максимальное значение
     * @param {object} excludeSlider - Слайдер, который инициировал изменение (чтобы не обновлять его снова)
     */
    // === PATCH 7.0: безопасная синхронизация всех слайдеров ===
    syncAllSliders(minValue, maxValue, excludeSlider = null) {
      // Защита от циклов update→set→sync→update
      if (this.isSyncing) return;
      this.isSyncing = true;

      this.sliders.forEach(({ slider, minInput, maxInput }) => {
        if (slider === excludeSlider) return;

        // FALSE = никаких событий
        slider.set([minValue, maxValue], false);

        if (minInput) minInput.value = minValue;
        if (maxInput) maxInput.value = maxValue;
      });

      // Теперь при обновлении не будет цепной реакции
      this.isSyncing = false;
    }

    init() {
      // === PATCH 7.0: обязательно убиваем всё перед запуском ===
      this.destroy();
      this.destroyed = false; // Reset для повторной инициализации

      // Убеждаемся, что eventHandlers инициализирован
      if (!this.eventHandlers) {
        this.eventHandlers = [];
      }
      
      // Удаляем старые обработчики перед добавлением новых (кроме обработчиков слайдера)
      // Обработчики слайдера удаляются при destroy слайдера
      if (this.eventHandlers.length > 0) {
        this.eventHandlers.forEach(({ element, event, handler }) => {
          if (element && handler && element !== document) {
            // Не удаляем обработчики document (они удаляются отдельно)
            element.removeEventListener(event, handler);
          }
        });
        // Оставляем только обработчики document
        this.eventHandlers = this.eventHandlers.filter(({ element }) => element === document);
      }
      
      // Проверяем, нужно ли предзагрузить данные для всех категорий
      // Это делается только при первой загрузке, если кеш пуст
      if (window.priceCacheManager && window.priceCacheManager.cache.size === 0) {
        // Предзагружаем данные для всех категорий в фоне
        this.preloadAllCategories().catch(error => {
          console.warn('PriceFilter: Не удалось предзагрузить данные для всех категорий', error);
        });
      }

      // Сначала получаем актуальный ценовой диапазон с сервера или из кеша
      // Затем инициализируем слайдеры с актуальными значениями
      this.fetchPriceRange().then(() => {
        // Инициализация слайдеров для каждого dropdown
        this.priceDropdowns.forEach((dropdown, index) => {
          this.initSlider(dropdown, index);
        });

        // Инициализация из URL
        this.initializeFromURL();
      }).catch((error) => {
        console.warn('PriceFilter: Не удалось получить ценовой диапазон, используем значения по умолчанию', error);
        // Инициализируем слайдеры с дефолтными значениями
        this.priceDropdowns.forEach((dropdown, index) => {
          this.initSlider(dropdown, index);
        });
        this.initializeFromURL();
      });

      // Убеждаемся, что eventHandlers инициализирован
      if (!this.eventHandlers) {
        this.eventHandlers = [];
      }
      
      // Удаляем старые обработчики перед добавлением новых
      if (this.eventHandlers.length > 0) {
        this.eventHandlers.forEach(({ element, event, handler }) => {
          if (element && handler) {
            element.removeEventListener(event, handler);
          }
        });
        this.eventHandlers = [];
      }
      
      // Обработчики для кнопок цены
      this.priceButtons.forEach(button => {
        const clickHandler = (e) => {
          e.stopPropagation();
          this.toggle();
        };
        button.addEventListener('click', clickHandler);
        // Сохраняем обработчик для последующего удаления
        this.eventHandlers.push({ element: button, event: 'click', handler: clickHandler });
      });

      // Закрытие при клике вне компонента
      const clickOutsideHandler = (e) => {
        const priceItem = document.querySelector('.catalog-filters__item_price');
        if (priceItem && !priceItem.contains(e.target)) {
          this.close();
        }
      };
      document.addEventListener('click', clickOutsideHandler);
      this.eventHandlers.push({ element: document, event: 'click', handler: clickOutsideHandler });
    }

    /**
     * Предзагрузка цен для всех категорий
     * @returns {Promise} Promise с результатом предзагрузки
     */
    preloadAllCategories() {
      if (!this.nonce || !this.ajaxUrl || !window.priceCacheManager) {
        return Promise.reject('AJAX параметры не настроены или кеш недоступен');
      }

      console.log('PriceFilter: Начинаем предзагрузку цен для всех категорий');

      const formData = new FormData();
      formData.append('action', 'bookle_get_price_range');
      formData.append('nonce', this.nonce);
      formData.append('preload_all', '1');

      return fetch(this.ajaxUrl, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
      })
        .then(response => {
          if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
          }
          return response.json();
        })
        .then(data => {
          if (data.success && data.data && data.data.price_ranges) {
            const priceRanges = data.data.price_ranges;
            let loadedCount = 0;

            // Сохраняем все ценовые диапазоны в кеш
            for (const [categoryId, priceRange] of Object.entries(priceRanges)) {
              if (priceRange && typeof priceRange.min !== 'undefined' && typeof priceRange.max !== 'undefined') {
                window.priceCacheManager.set([parseInt(categoryId, 10)], priceRange);
                loadedCount++;
              }
            }

            console.log(`PriceFilter: Предзагружено ${loadedCount} ценовых диапазонов для категорий`);
            return { loaded: loadedCount, total: Object.keys(priceRanges).length };
          } else {
            throw new Error('Невалидный ответ от сервера при предзагрузке');
          }
        })
        .catch(error => {
          console.error('PriceFilter: Ошибка при предзагрузке цен', error);
          throw error;
        });
    }

    /**
     * Получение актуального ценового диапазона с сервера или из кеша
     * @returns {Promise} Promise с ценовым диапазоном
     */
    fetchPriceRange() {
      if (!WBFF_NONCE || !WBFF_AJAX_URL) {
        return Promise.reject('AJAX параметры не настроены');
      }

      // Получаем выбранные категории
      const categoryCheckboxes = document.querySelectorAll('[data-category-dropdown] input[type="checkbox"]:checked, [data-all-filters] input[type="checkbox"]:checked');
      const categoryIds = Array.from(categoryCheckboxes).map(cb => parseInt(cb.value, 10)).filter(id => id > 0);

      // Проверяем наличие кеша
      if (window.priceCacheManager && window.priceCacheManager.has(categoryIds)) {
        const cachedPriceRange = window.priceCacheManager.get(categoryIds);
        console.log('PriceRange: Используем данные из кеша', cachedPriceRange);
        
        // Обновляем hidden input поля с данными из кеша
        this.priceDropdowns.forEach(dropdown => {
          const minValueInput = dropdown.querySelector('[data-price-min-value]');
          const maxValueInput = dropdown.querySelector('[data-price-max-value]');
          
          if (minValueInput) {
            minValueInput.value = cachedPriceRange.min;
          }
          if (maxValueInput) {
            maxValueInput.value = cachedPriceRange.max;
          }
        });

        // Возвращаем данные из кеша синхронно
        return Promise.resolve(cachedPriceRange);
      }

      // Если данных нет в кеше, получаем с сервера
      console.log('PriceRange: Данных нет в кеше, запрашиваем с сервера');

      // Формируем данные для запроса
      const formData = new FormData();
      formData.append('action', 'wbff_get_price_range');
      // PRICE RANGE → WBFF nonce only
      formData.set('nonce', WBFF_NONCE);
      
      // Если выбраны категории, отправляем массив
      if (categoryIds.length > 0) {
        categoryIds.forEach(id => {
          formData.append('category_ids[]', id);
        });
      }

      return fetch(WBFF_AJAX_URL, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
      })
        .then(response => {
          if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
          }
          return response.json();
        })
        .then(data => {
          // Логируем ответ для отладки
          console.log('PriceRange AJAX Response:', data);
          
          if (data.success && data.data && data.data.price_range) {
            const priceRange = data.data.price_range;
            
            // Проверяем, что price_range имеет правильную структуру
            if (typeof priceRange.min === 'undefined' || typeof priceRange.max === 'undefined') {
              console.error('PriceRange: Невалидная структура price_range', priceRange);
              throw new Error('Невалидная структура price_range в ответе сервера');
            }
            
            // Сохраняем в кеш
            if (window.priceCacheManager) {
              window.priceCacheManager.set(categoryIds, priceRange);
              console.log('PriceRange: Данные сохранены в кеш');
            }
            
            // Обновляем hidden input поля с актуальными значениями
            this.priceDropdowns.forEach(dropdown => {
              const minValueInput = dropdown.querySelector('[data-price-min-value]');
              const maxValueInput = dropdown.querySelector('[data-price-max-value]');
              
              if (minValueInput) {
                minValueInput.value = priceRange.min;
              }
              if (maxValueInput) {
                maxValueInput.value = priceRange.max;
              }
            });

            console.log('PriceRange: Обновлен диапазон', priceRange);
            return priceRange;
          } else {
            // Логируем детали ошибки
            console.error('PriceRange: Невалидный ответ от сервера', {
              success: data.success,
              data: data.data,
              fullResponse: data
            });
            throw new Error('Невалидный ответ от сервера: ' + (data.data && data.data.message ? data.data.message : 'Unknown error'));
          }
        })
        .catch(error => {
          console.error('PriceRange: Ошибка при получении ценового диапазона', error);
          throw error;
        });
    }

    initSlider(dropdown, index) {
      const sliderElement = dropdown.querySelector('[data-price-slider]');
      const minInput = dropdown.querySelector('[data-price-min]');
      const maxInput = dropdown.querySelector('[data-price-max]');
      const minValueInput = dropdown.querySelector('[data-price-min-value]');
      const maxValueInput = dropdown.querySelector('[data-price-max-value]');

      if (!sliderElement) {
        console.warn(`PriceFilter: Элемент слайдера не найден в dropdown #${index}`);
        return;
      }

      // Проверяем, не инициализирован ли уже слайдер
      // Если слайдер уже есть, уничтожаем его перед переинициализацией
      if (sliderElement.customRangeSlider) {
        try {
          if (this.sliders[index] && this.sliders[index].slider && this.sliders[index].slider.destroy) {
            this.sliders[index].slider.destroy();
          } else if (sliderElement.customRangeSlider && sliderElement.customRangeSlider.destroy) {
            sliderElement.customRangeSlider.destroy();
          }
        } catch (e) {
          console.warn(`PriceFilter: Ошибка при уничтожении старого слайдера в dropdown #${index}`, e);
        }
      }

      // Получаем значения из data-атрибутов или input полей
      // Безопасный парсинг с проверкой на валидность
      let minPrice = 0;
      let maxPrice = 100000;
      
      if (minValueInput && minValueInput.value) {
        const parsed = parseInt(minValueInput.value, 10);
        if (!isNaN(parsed) && parsed >= 0) {
          minPrice = parsed;
        }
      }
      
      if (maxValueInput && maxValueInput.value) {
        const parsed = parseInt(maxValueInput.value, 10);
        if (!isNaN(parsed) && parsed > minPrice) {
          maxPrice = parsed;
        }
      }
      
      // Если maxPrice не изменился или равен minPrice, устанавливаем разумное значение
      if (maxPrice <= minPrice) {
        maxPrice = minPrice + 1000;
      }
      
      // Парсим текущие значения из input полей
      // По умолчанию используем значения по краям диапазона (minPrice и maxPrice)
      let currentMin = minPrice;
      let currentMax = maxPrice;
      
      // Проверяем URL параметры для начальных значений
      const urlParams = new URLSearchParams(window.location.search);
      const urlMinPrice = urlParams.get('min_price');
      const urlMaxPrice = urlParams.get('max_price');
      
      if (urlMinPrice || urlMaxPrice) {
        // Если есть параметры в URL, используем их
        if (urlMinPrice) {
          const parsed = parseInt(urlMinPrice, 10);
          if (!isNaN(parsed) && parsed >= minPrice && parsed <= maxPrice) {
            currentMin = parsed;
          }
        }
        if (urlMaxPrice) {
          const parsed = parseInt(urlMaxPrice, 10);
          if (!isNaN(parsed) && parsed >= minPrice && parsed <= maxPrice && parsed >= currentMin) {
            currentMax = parsed;
          }
        }
      } else {
        // Если параметров в URL нет, используем значения из input полей
        // (которые теперь установлены как minPrice и maxPrice по умолчанию)
        if (minInput && minInput.value) {
          const parsed = parseInt(minInput.value, 10);
          if (!isNaN(parsed) && parsed >= minPrice && parsed <= maxPrice) {
            currentMin = parsed;
          }
        }
        
        if (maxInput && maxInput.value) {
          const parsed = parseInt(maxInput.value, 10);
          if (!isNaN(parsed) && parsed >= minPrice && parsed <= maxPrice && parsed >= currentMin) {
            currentMax = parsed;
          }
        }
      }

      // Финальная валидация значений перед инициализацией
      // Убеждаемся, что все значения валидны
      if (isNaN(minPrice) || minPrice < 0) {
        minPrice = 0;
      }
      if (isNaN(maxPrice) || maxPrice <= minPrice) {
        maxPrice = minPrice + 1000;
      }
      
      // Валидация текущих значений
      let validCurrentMin = currentMin;
      let validCurrentMax = currentMax;
      
      // Убеждаемся, что значения в допустимом диапазоне
      if (isNaN(validCurrentMin) || validCurrentMin < minPrice) {
        validCurrentMin = minPrice;
      } else if (validCurrentMin > maxPrice) {
        validCurrentMin = maxPrice - 1000;
      }
      
      if (isNaN(validCurrentMax) || validCurrentMax > maxPrice) {
        validCurrentMax = maxPrice;
      } else if (validCurrentMax < minPrice) {
        validCurrentMax = minPrice + 1000;
      }
      
      // Убеждаемся, что min < max
      if (validCurrentMin >= validCurrentMax) {
        // Устанавливаем значения в середине диапазона
        const midPoint = Math.round((minPrice + maxPrice) / 2);
        validCurrentMin = Math.max(minPrice, Math.min(midPoint - 1000, maxPrice - 2000));
        validCurrentMax = Math.min(maxPrice, Math.max(midPoint + 1000, minPrice + 2000));
        
        // Если диапазон слишком маленький, используем весь диапазон
        if (validCurrentMin >= validCurrentMax) {
          validCurrentMin = minPrice;
          validCurrentMax = maxPrice;
        }
      }

      // Инициализация слайдера
      // PriceDropdown — исправленный re-init, destroy, и slider.init
      if (this.sliders[index] && this.sliders[index].destroy) {
        this.sliders[index].destroy();
      }
      
      let slider;
      try {
        // Определяем, какой слайдер использовать
        if (typeof CustomRangeSlider !== 'undefined') {
          // Используем класс CustomRangeSlider напрямую
          slider = new CustomRangeSlider(sliderElement, {
          start: [validCurrentMin, validCurrentMax],
          connect: true,
          range: {
            'min': minPrice,
            'max': maxPrice
          },
          step: 1,
          tooltips: false,
          format: {
            to: function(value) {
              return Math.round(value);
            },
            from: function(value) {
              return Number(value);
            }
          }
        });
        } else if (typeof window.customRangeSlider !== 'undefined' && typeof window.customRangeSlider.create === 'function') {
          // PriceDropdown — исправленный re-init, destroy, и slider.init
          if (this.sliders[index] && this.sliders[index].destroy) {
            this.sliders[index].destroy();
          }
          
          // Используем window.customRangeSlider.create
          slider = window.customRangeSlider.create(sliderElement, {
            start: [validCurrentMin, validCurrentMax],
            connect: true,
            range: {
              'min': minPrice,
              'max': maxPrice
            },
            step: 1,
            tooltips: false,
            format: {
              to: function(value) {
                return Math.round(value);
              },
              from: function(value) {
                return Number(value);
              }
            }
          });
        } else {
          console.error(`PriceFilter: Не удалось создать слайдер в dropdown #${index} - CustomRangeSlider не найден`);
          return;
        }

        // Обновляем input поля с валидными значениями
        // Убеждаемся, что значения не NaN перед установкой
        if (minInput && !isNaN(validCurrentMin)) {
          minInput.value = validCurrentMin;
        }
        if (maxInput && !isNaN(validCurrentMax)) {
          maxInput.value = validCurrentMax;
        }

        // Получаем ссылку на слайдер (CustomRangeSlider сохраняется в element.customRangeSlider)
        if (!slider && sliderElement.customRangeSlider) {
          slider = sliderElement.customRangeSlider;
        }
        this.sliders.push({ slider, dropdown, minInput, maxInput });

        // UPDATE — обновление input'ов (НЕ запускает AJAX)
        slider.on('update', (values, handle) => {
          if (this.isSyncing) return; // PATCH 7.0: стоп циклов

          const minValue = Math.round(values[0]);
          const maxValue = Math.round(values[1]);

          // Проверяем, что значения валидны
          if (isNaN(minValue) || isNaN(maxValue)) {
            console.warn(`PriceFilter: Получены невалидные значения из слайдера: min=${minValue}, max=${maxValue}`);
            return;
          }

          // Обновляем только то поле, которое изменилось (если handle указан)
          // Или оба поля, если handle не указан (при программном изменении)
          if (handle !== undefined) {
            // handle = 0 для минимального значения, 1 для максимального
            if (handle === 0 && minInput) {
              minInput.value = minValue;
            } else if (handle === 1 && maxInput) {
              maxInput.value = maxValue;
            }
          } else {
            // Обновляем оба поля при программном изменении
            if (minInput) {
              minInput.value = minValue;
            }
            if (maxInput) {
              maxInput.value = maxValue;
            }
          }
          
          this.syncAllSliders(minValue, maxValue, slider);
        });

        // Обновление текста кнопки и загрузка товаров при окончании изменения
        // 'set' срабатывает при окончании перетаскивания или программном изменении
        // Используем флаг для предотвращения множественных вызовов
        let isUpdating = false;
        const sliderSetHandler = () => {
          const values = slider.get();
          const minValue = Math.round(values[0]);
          const maxValue = Math.round(values[1]);

          if (this.isSyncing) return;
          this.isSyncing = true;
          
          this.updateButtonText(minValue, maxValue);
          this.debounceLoadProducts(minValue, maxValue);
          
          setTimeout(() => {
            isUpdating = false;
          }, 100);
        };
        slider.on('set', sliderSetHandler);

        // Обновление слайдера при изменении input полей
        if (minInput) {
          const minInputChangeHandler = () => {
            if (this.isSyncing) return; // Предотвращаем циклические обновления
            
            const value = parseInt(minInput.value, 10);
            const currentValues = slider.get();
            const currentMax = Math.round(currentValues[1]);
            
            if (!isNaN(value) && value >= minPrice && value <= maxPrice) {
              // Убеждаемся, что минимальное значение не больше максимального
              if (value <= currentMax) {
                slider.set([value, null]);
                // Синхронизируем все остальные слайдеры
                this.syncAllSliders(value, currentMax, slider);
                // Запускаем AJAX запрос
                this.updateButtonText(value, currentMax);
                this.debounceLoadProducts(value, currentMax);
              } else {
                // Если введено значение больше максимального, устанавливаем его как максимальное
                slider.set([currentMax, value]);
                if (maxInput) {
                  maxInput.value = value;
                }
                // Синхронизируем все остальные слайдеры
                this.syncAllSliders(currentMax, value, slider);
                // Запускаем AJAX запрос
                this.updateButtonText(currentMax, value);
                this.debounceLoadProducts(currentMax, value);
              }
            } else {
              // Восстанавливаем предыдущее значение при невалидном вводе
              const restoredValue = Math.round(currentValues[0]);
              if (!isNaN(restoredValue) && minInput) {
                minInput.value = restoredValue;
              }
            }
          };
          minInput.addEventListener('change', minInputChangeHandler);
          // Сохраняем обработчик для последующего удаления
          if (this.eventHandlers) {
            this.eventHandlers.push({ element: minInput, event: 'change', handler: minInputChangeHandler });
          }
        }

        if (maxInput) {
          const maxInputChangeHandler = () => {
            if (this.isSyncing) return; // Предотвращаем циклические обновления
            
            const value = parseInt(maxInput.value, 10);
            const currentValues = slider.get();
            const currentMin = Math.round(currentValues[0]);
            
            if (!isNaN(value) && value >= minPrice && value <= maxPrice) {
              // Убеждаемся, что максимальное значение не меньше минимального
              if (value >= currentMin) {
                slider.set([null, value]);
                // Синхронизируем все остальные слайдеры
                this.syncAllSliders(currentMin, value, slider);
                // Запускаем AJAX запрос
                this.updateButtonText(currentMin, value);
                this.debounceLoadProducts(currentMin, value);
              } else {
                // Если введено значение меньше минимального, устанавливаем его как минимальное
                slider.set([value, currentMin]);
                if (minInput) {
                  minInput.value = value;
                }
                // Синхронизируем все остальные слайдеры
                this.syncAllSliders(value, currentMin, slider);
                // Запускаем AJAX запрос
                this.updateButtonText(value, currentMin);
                this.debounceLoadProducts(value, currentMin);
              }
            } else {
              // Восстанавливаем предыдущее значение при невалидном вводе
              const restoredValue = Math.round(currentValues[1]);
              if (!isNaN(restoredValue) && maxInput) {
                maxInput.value = restoredValue;
              }
            }
          };
          maxInput.addEventListener('change', maxInputChangeHandler);
          // Сохраняем обработчик для последующего удаления
          if (this.eventHandlers) {
            this.eventHandlers.push({ element: maxInput, event: 'change', handler: maxInputChangeHandler });
          }
        }
      } catch (error) {
        console.error('Error initializing price slider:', error);
      }
    }

    initializeFromURL() {
      const urlParams = new URLSearchParams(window.location.search);
      const minPriceParam = urlParams.get('min_price');
      const maxPriceParam = urlParams.get('max_price');

      if (minPriceParam || maxPriceParam) {
        const minPrice = minPriceParam ? parseInt(minPriceParam, 10) : null;
        const maxPrice = maxPriceParam ? parseInt(maxPriceParam, 10) : null;

        // Получаем диапазон из первого dropdown
        const firstDropdown = this.priceDropdowns[0];
        if (firstDropdown) {
          const minValueInput = firstDropdown.querySelector('[data-price-min-value]');
          const maxValueInput = firstDropdown.querySelector('[data-price-max-value]');
          
          // Безопасный парсинг диапазона
          let rangeMin = 0;
          let rangeMax = 100000;
          
          if (minValueInput && minValueInput.value) {
            const parsed = parseInt(minValueInput.value, 10);
            if (!isNaN(parsed) && parsed >= 0) {
              rangeMin = parsed;
            }
          }
          
          if (maxValueInput && maxValueInput.value) {
            const parsed = parseInt(maxValueInput.value, 10);
            if (!isNaN(parsed) && parsed > rangeMin) {
              rangeMax = parsed;
            }
          }
          
          if (rangeMax <= rangeMin) {
            rangeMax = rangeMin + 1000;
          }

          // Валидируем значения из URL
          const validMin = minPrice !== null && minPrice >= rangeMin && minPrice <= rangeMax ? minPrice : rangeMin;
          const validMax = maxPrice !== null && maxPrice >= rangeMin && maxPrice <= rangeMax && maxPrice >= validMin ? maxPrice : rangeMax;

          // Обновляем все слайдеры (синхронизация уже происходит через метод syncAllSliders)
          this.isSyncing = true; // Устанавливаем флаг синхронизации
          
          this.sliders.forEach(({ slider, minInput, maxInput }) => {
            // Убеждаемся, что значения валидны перед установкой
            if (!isNaN(validMin) && !isNaN(validMax)) {
              slider.set([validMin, validMax], false); // false = не вызывать события
              
              if (minInput && !isNaN(validMin)) {
                minInput.value = validMin;
              }
              if (maxInput && !isNaN(validMax)) {
                maxInput.value = validMax;
              }
            }
          });
          
          this.isSyncing = false; // Сбрасываем флаг синхронизации

          this.updateButtonText(validMin, validMax);
        }
      } else {
        // Если нет параметров в URL, обновляем текст кнопки из текущих значений слайдера
        this.updateButtonText();
      }
    }

    toggle() {
      const isExpanded = this.priceButton && this.priceButton.getAttribute('aria-expanded') === 'true';
      
      if (isExpanded) {
        this.close();
      } else {
        this.open();
      }
    }

    open() {
      // Закрываем другие фильтры при открытии цены
      if (window.colorDropdown && typeof window.colorDropdown.close === 'function') {
        window.colorDropdown.close();
      }
      if (window.categoryDropdown && typeof window.categoryDropdown.close === 'function') {
        window.categoryDropdown.close();
      }
      if (window.sortDropdown && typeof window.sortDropdown.close === 'function') {
        window.sortDropdown.close();
      }
      
      if (this.priceButton) {
        this.priceButton.setAttribute('aria-expanded', 'true');
      }
      this.priceDropdowns.forEach(dropdown => {
        dropdown.setAttribute('data-price-dropdown-open', '');
      });
    }

    close() {
      if (this.priceButton) {
        this.priceButton.setAttribute('aria-expanded', 'false');
      }
      this.priceDropdowns.forEach(dropdown => {
        dropdown.removeAttribute('data-price-dropdown-open');
      });
    }

    updateButtonText(minPrice, maxPrice) {
      // Обновляем текст только для кнопки в all-filters, не для catalog-filters__item_price
      const allFiltersPriceText = document.querySelector('.all-filters [data-price-text]');
      if (!allFiltersPriceText) return;

      // Получаем минимальные и максимальные значения из первого слайдера
      if (minPrice === undefined || maxPrice === undefined) {
        if (this.sliders.length > 0) {
          const values = this.sliders[0].slider.get();
          minPrice = Math.round(values[0]);
          maxPrice = Math.round(values[1]);
        } else {
          return;
        }
      }

      // Получаем диапазон из data-атрибутов
      const firstDropdown = this.priceDropdowns[0];
      if (!firstDropdown) return;

      const minValueInput = firstDropdown.querySelector('[data-price-min-value]');
      const maxValueInput = firstDropdown.querySelector('[data-price-max-value]');
      const rangeMin = minValueInput ? parseInt(minValueInput.value, 10) : 0;
      const rangeMax = maxValueInput ? parseInt(maxValueInput.value, 10) : 100000;

      // Если значения отличаются от диапазона, показываем выбранные значения
      if (minPrice > rangeMin || maxPrice < rangeMax) {
        allFiltersPriceText.textContent = `${this.formatPrice(minPrice)} ₽ - ${this.formatPrice(maxPrice)} ₽`;
      } else {
        allFiltersPriceText.textContent = 'Цена';
      }
    }

    formatPrice(price) {
      return price.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    /**
     * Обновление ценового диапазона при изменении категорий
     * @param {Object} priceRange - Объект с min и max ценами
     */
    updatePriceRange(priceRange) {
      if (!priceRange || typeof priceRange.min === 'undefined' || typeof priceRange.max === 'undefined') {
        console.warn('PriceFilter: Невалидный ценовой диапазон для обновления', priceRange);
        return;
      }

      const minPrice = parseInt(priceRange.min, 10);
      const maxPrice = parseInt(priceRange.max, 10);

      if (isNaN(minPrice) || isNaN(maxPrice) || minPrice >= maxPrice) {
        console.warn('PriceFilter: Невалидные значения ценового диапазона', { minPrice, maxPrice });
        return;
      }

      // Обновляем hidden input поля во всех dropdown
      this.priceDropdowns.forEach(dropdown => {
        const minValueInput = dropdown.querySelector('[data-price-min-value]');
        const maxValueInput = dropdown.querySelector('[data-price-max-value]');
        
        if (minValueInput) {
          minValueInput.value = minPrice;
        }
        if (maxValueInput) {
          maxValueInput.value = maxPrice;
        }
      });

      // Обновляем все слайдеры с новым диапазоном
      this.isSyncing = true; // Устанавливаем флаг синхронизации, чтобы избежать циклических обновлений
      
      this.sliders.forEach(({ slider, minInput, maxInput }) => {
        const currentValues = slider.get();
        const currentMin = Math.round(currentValues[0]);
        const currentMax = Math.round(currentValues[1]);

        // Обновляем диапазон слайдера
        slider.updateOptions({
          range: {
            'min': minPrice,
            'max': maxPrice
          }
        });

        // Корректируем текущие значения если они выходят за новый диапазон
        let newMin = Math.max(minPrice, Math.min(currentMin, maxPrice));
        let newMax = Math.min(maxPrice, Math.max(currentMax, minPrice));

        if (newMin >= newMax) {
          // Если значения невалидны, устанавливаем весь диапазон
          newMin = minPrice;
          newMax = maxPrice;
        }

        slider.set([newMin, newMax], false); // false = не вызывать события

        // Обновляем input поля
        if (minInput) {
          minInput.min = minPrice;
          minInput.max = maxPrice;
          minInput.value = newMin;
        }
        if (maxInput) {
          maxInput.min = minPrice;
          maxInput.max = maxPrice;
          maxInput.value = newMax;
        }
      });
      
      this.isSyncing = false; // Сбрасываем флаг синхронизации

      // Обновляем текст кнопки
      this.updateButtonText();
    }

    // === PATCH 7.0: безопасный debounce, не переживает ReInit ===
    debounceLoadProducts(minPrice, maxPrice) {
      if (this.debounceTimer) {
        clearTimeout(this.debounceTimer);
        this.debounceTimer = null;
      }

      this.debounceTimer = setTimeout(() => {
        this.loadProductsByPrice(minPrice, maxPrice);
      }, 300);
    }

    // === PATCH 7.0: исправленная загрузка товаров по цене ===
    loadProductsByPrice(minPrice, maxPrice) {
      console.log('PriceDropdown.loadProductsByPrice called', { minPrice, maxPrice, isLoading: this.isLoading, hasContainer: !!this.productsContainer, hasNonce: !!this.nonce, hasAjaxUrl: !!this.ajaxUrl });
      
      if (this.isLoading || !this.productsContainer || !this.nonce || !this.ajaxUrl) {
        console.warn('PriceDropdown.loadProductsByPrice: Cannot load products - missing dependencies', {
          isLoading: this.isLoading,
          hasContainer: !!this.productsContainer,
          hasNonce: !!this.nonce,
          hasAjaxUrl: !!this.ajaxUrl
        });
        return;
      }

      // Получаем диапазон из data-атрибутов
      const firstDropdown = this.priceDropdowns[0];
      if (!firstDropdown) return;

      const minValueInput = firstDropdown.querySelector('[data-price-min-value]');
      const maxValueInput = firstDropdown.querySelector('[data-price-max-value]');
      const rangeMin = minValueInput ? parseInt(minValueInput.value, 10) : 0;
      const rangeMax = maxValueInput ? parseInt(maxValueInput.value, 10) : 100000;

      // Если значения равны полному диапазону, не применяем фильтр
      if (minPrice === rangeMin && maxPrice === rangeMax) {
        minPrice = null;
        maxPrice = null;
      }

      this.isLoading = true;

      // Показываем индикатор загрузки (overlay и спиннер)
      this.productsContainer.classList.add('catalog__products-loading');
      showLoadingOverlay(this.productsContainer);

      // Получаем выбранные категории
      const categoryCheckboxes = document.querySelectorAll('[data-category-dropdown] input[type="checkbox"]:checked, [data-all-filters] input[type="checkbox"]:checked');
      const categoryIds = Array.from(categoryCheckboxes).map(cb => parseInt(cb.value, 10)).filter(id => id > 0);

      // Получаем выбранные цвета
      const colorCheckboxes = document.querySelectorAll('[data-color-dropdown] input[type="checkbox"]:checked');
      const colorSlugs = Array.from(colorCheckboxes)
        .map(cb => cb.value.trim())
        .filter(slug => slug && slug.trim() !== '');

      // Получаем текущую сортировку
      let sortBy = 'price_asc'; // По умолчанию
      const sortRadio = document.querySelector('[data-sort-value]:checked');
      if (sortRadio) {
        sortBy = sortRadio.value || 'price_asc';
      }

      // Формируем данные для запроса
      const formData = new FormData();
      formData.append('action', WBFF_AJAX_ACTION);
      formData.append('nonce', this.nonce);
      formData.append('offset', 0);
      formData.append('limit', 48);
      formData.append('sort_by', sortBy); // Добавляем сортировку
      
      // Добавляем цены только если они заданы
      if (minPrice !== null) {
        formData.append('min_price', minPrice);
      }
      if (maxPrice !== null) {
        formData.append('max_price', maxPrice);
      }

      // Если выбраны категории, отправляем массив
      if (categoryIds.length > 0) {
        categoryIds.forEach(id => {
          formData.append('category_ids[]', id);
        });
      }

      // Если выбраны цвета, отправляем массив
      if (colorSlugs.length > 0) {
        colorSlugs.forEach(slug => {
          formData.append('colors[]', slug);
        });
      }

      // Отправляем запрос
      fetch(WBFF_AJAX_URL, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
      })
        .then(response => response.json())
        .then(data => {
          this.productsContainer.classList.remove('catalog__products-loading');
          hideLoadingOverlay(this.productsContainer);

          if (!data || !data.success || !data.data) {
            console.warn("WBFF → Invalid response", data);
            return;
          }

          const html = data.data.html || '<p class="catalog__no-products">Товары не найдены</p>';
          updateProductsContainer(this.productsContainer, html);
          WBFF_ReInit();

          // Обновляем URL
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

            // Переинициализируем infinite scroll
            if (window.catalogInfiniteScroll) {
              if (typeof window.catalogInfiniteScroll.resetState === 'function') {
                window.catalogInfiniteScroll.resetState();
              }
              setTimeout(() => {
                if (typeof window.catalogInfiniteScroll.init === 'function') {
                  window.catalogInfiniteScroll.init();
                }
              }, 100);
            }

            // WBFF ВСЕГДА DOMINANT - PriceRange → данные WBFF всегда приоритетные
            if (data.data.price_range) {
              window.priceDropdown.updatePriceRange(data.data.price_range);
            }

            // Patch 4.0: НЕ обновляем dropdown цветов при изменении цены
            // Dropdown обновляется только при смене категории
            if (data.data.facets && data.data.facets.colors && Array.isArray(data.data.facets.colors) && data.data.facets.colors.length > 0) {
              // Просто сохраняем фасеты в кеш, но не трогаем dropdown
              if (!window.__COLOR_CACHE_TEST_MODE && window.colorCacheManager) {
                window.colorCacheManager.set(data.data.facets.colors);
              }
            }

            // Вызываем событие
            const event = new CustomEvent('catalogPriceChanged', {
              detail: { minPrice, maxPrice, priceRange: data.data.price_range }
            });
            document.dispatchEvent(event);
        })
        .catch(error => {
          this.productsContainer.classList.remove('catalog__products-loading');
          hideLoadingOverlay(this.productsContainer);
          console.error('Network error loading products:', error);
          updateProductsContainer(this.productsContainer, '<p class="catalog__no-products">Ошибка сети при загрузке товаров. Проверьте подключение к интернету.</p>');
        }).finally(() => {
          this.isLoading = false;
          this.debounceTimer = null;
          this.isSyncing = false;
        });
    }

    // === PATCH 7.0: исправленная загрузка товаров по цене ===
    destroy() {
      try {
        // Remove all event handlers
        if (this.eventHandlers && Array.isArray(this.eventHandlers)) {
          this.eventHandlers.forEach(({ element, event, handler }) => {
            if (element && handler) {
              element.removeEventListener(event, handler);
            }
          });
          this.eventHandlers = [];
        }
        
        // Destroy sliders
        if (this.sliders && this.sliders.length > 0) {
          this.sliders.forEach(slider => {
            if (slider && slider.destroy) {
              slider.destroy();
            }
          });
          this.sliders = [];
        }
      } catch (e) {
        console.error("PriceDropdown destroy error", e);
      }
    }
  }

  /**
   * All Filters Category Handler
   * Обработчик выбора категорий в компоненте "Все фильтры"
   */
  class AllFiltersCategoryHandler {
    constructor() {
      this.checkboxes = document.querySelectorAll('[data-all-filters] input[type="checkbox"]');
      this.productsContainer = document.querySelector('.catalog__products');

      // Унифицированный constructor для всех классов
      this.nonce = WBFF_NONCE;
      this.ajaxUrl = WBFF_AJAX_URL;
      this.isLoading = false;

      if (this.checkboxes.length === 0) {
        return;
      }

      this.init();
    }

    init() {
      // Инициализация выбранных категорий из URL
      this.initializeFromURL();

      this.checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', () => {
          // Множественный выбор - не снимаем выделение с других
          this.loadProductsByCategories();
        });
      });
    }

    initializeFromURL() {
      const urlParams = new URLSearchParams(window.location.search);
      const categorySlug = urlParams.get('product_cat');
      const categoryIdsParam = urlParams.get('category_ids');

      // Если есть category_ids в URL (множественный выбор)
      if (categoryIdsParam) {
        const ids = categoryIdsParam.split(',').map(id => parseInt(id.trim(), 10)).filter(id => id > 0);
        ids.forEach(categoryId => {
          const checkbox = Array.from(this.checkboxes).find(cb => parseInt(cb.value, 10) === categoryId);
          if (checkbox) {
            checkbox.checked = true;
          }
        });
      }
      // Если есть product_cat в URL (одиночный выбор)
      else if (categorySlug) {
        const checkbox = document.querySelector(`#all-filters-category-${categorySlug}`);
        if (checkbox) {
          checkbox.checked = true;
        }
      }
    }

    loadProductsByCategories() {
      if (this.isLoading || !this.productsContainer || !this.nonce || !this.ajaxUrl) {
        return;
      }

      this.isLoading = true;
      
      // Получаем все выбранные категории
      const checkedCheckboxes = Array.from(this.checkboxes).filter(cb => cb.checked);
      const categoryIds = checkedCheckboxes.map(cb => parseInt(cb.value, 10)).filter(id => id > 0);

      // Показываем индикатор загрузки (overlay и спиннер)
      this.productsContainer.classList.add('catalog__products-loading');
      showLoadingOverlay(this.productsContainer);

      // Формируем данные для запроса
      const formData = new FormData();
      formData.append('action', WBFF_AJAX_ACTION);
      formData.append('nonce', this.nonce);
      formData.append('offset', 0);
      formData.append('limit', 48);
      
      // Если выбраны категории, отправляем массив
      if (categoryIds.length > 0) {
        categoryIds.forEach(id => {
          formData.append('category_ids[]', id);
        });
      } else {
        // Если ничего не выбрано, показываем все товары
        formData.append('category', 'all');
      }

      // Отправляем запрос
      fetch(WBFF_AJAX_URL, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
      })
        .then(response => {
          if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
          }
          return response.json();
        })
        .then(data => {
          this.isLoading = false;
          this.productsContainer.classList.remove('catalog__products-loading');
          hideLoadingOverlay(this.productsContainer);

          if (data.success && data.data) {
            // Заменяем содержимое контейнера
            // Если html пустой, это нормально - просто нет товаров
            const html = data.data.html || '<p class="catalog__no-products">Товары не найдены</p>';
            updateProductsContainer(this.productsContainer, html);

            // Обновляем URL без перезагрузки страницы
            const url = new URL(window.location.href);
            // Удаляем старые параметры категорий
            url.searchParams.delete('product_cat');
            url.searchParams.delete('category_ids');
            
            if (categoryIds.length === 0) {
              // Если ничего не выбрано, URL остается без параметров
            } else if (categoryIds.length === 1) {
              // Для одной категории используем slug
              const categorySlug = this.getCategorySlug(checkedCheckboxes[0]);
              if (categorySlug) {
                url.searchParams.set('product_cat', categorySlug);
              }
            } else {
              // Для множественных категорий используем IDs
              url.searchParams.set('category_ids', categoryIds.join(','));
            }
            window.history.pushState({ categoryIds: categoryIds }, '', url);

            // Переинициализируем infinite scroll если он существует
            if (window.catalogInfiniteScroll) {
              if (typeof window.catalogInfiniteScroll.resetState === 'function') {
                window.catalogInfiniteScroll.resetState();
              }
              // Также переинициализируем полностью через небольшую задержку
              setTimeout(() => {
                if (typeof window.catalogInfiniteScroll.init === 'function') {
                  window.catalogInfiniteScroll.init();
                }
              }, 100);
            }

            // WBFF ВСЕГДА DOMINANT - PriceRange → данные WBFF всегда приоритетные
            if (data.data.price_range) {
              window.priceDropdown.updatePriceRange(data.data.price_range);
            }

            // Patch 4.0: Обновляем список цветов при смене категории
            if (data.data.facets && Array.isArray(data.data.facets.colors) && data.data.facets.colors.length > 0) {
              if (window.colorCacheManager && !window.__COLOR_CACHE_TEST_MODE) {
                window.colorCacheManager.set(data.data.facets.colors);
              }

              if (window.colorDropdown && typeof window.colorDropdown.renderColors === 'function') {
                window.colorDropdown.renderColors(data.data.facets.colors);
              }
            }

            // Вызываем событие для других скриптов
            const event = new CustomEvent('catalogCategoryChanged', {
              detail: { categoryIds: categoryIds, priceRange: data.data.price_range }
            });
            document.dispatchEvent(event);
          } else {
            // Ошибка от сервера
            const errorMessage = data.data && data.data.message ? data.data.message : 'Неизвестная ошибка';
            console.error('Error loading products:', errorMessage, data);
            updateProductsContainer(this.productsContainer, `<p class="catalog__no-products">Ошибка загрузки товаров: ${errorMessage}</p>`);
          }
        })
        .catch(error => {
          this.isLoading = false;
          this.productsContainer.classList.remove('catalog__products-loading');
          hideLoadingOverlay(this.productsContainer);
          console.error('Network error loading products:', error);
          updateProductsContainer(this.productsContainer, '<p class="catalog__no-products">Ошибка сети при загрузке товаров. Проверьте подключение к интернету.</p>');
        });
    }

    getCategorySlug(checkbox) {
      const checkboxId = checkbox.id;
      if (checkboxId && checkboxId.startsWith('all-filters-category-')) {
        const slug = checkboxId.replace('all-filters-category-', '');
        return slug !== 'all' ? slug : null;
      }
      return null;
    }
  }

  // Инициализация при загрузке DOM
  // Глобальные экземпляры компонентов
  window.colorDropdown = null;
  window.categoryDropdown = null;
  window.priceDropdown = null;
  window.sortDropdown = null;
  
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      new AllFilters();
      new CategoryFilter();
      window.categoryDropdown = new CategoryDropdown();
      window.colorDropdown = new ColorDropdown();
      window.sortDropdown = new SortDropdown();
      window.priceDropdown = new PriceDropdown();
      new AllFiltersCategoryHandler();
      // Check initial state of products container
      checkInitialProductsState();
      // Setup "reset filters" button
      setupResetFiltersButton();
    });
  } else {
    new AllFilters();
    new CategoryFilter();
    window.categoryDropdown = new CategoryDropdown();
    window.colorDropdown = new ColorDropdown();
    window.sortDropdown = new SortDropdown();
    window.priceDropdown = new PriceDropdown();
    new AllFiltersCategoryHandler();
    // Check initial state of products container
    checkInitialProductsState();
    // Setup "reset filters" button
    setupResetFiltersButton();
  }

  // Слушаем событие изменения категорий для обновления ценового диапазона
  document.addEventListener('catalogCategoryChanged', (event) => {
    if (window.priceDropdown) {
      // Если priceRange пришел в событии, используем его
      if (event.detail && event.detail.priceRange) {
        window.priceDropdown.updatePriceRange(event.detail.priceRange);
      } else {
        // Иначе запрашиваем актуальный диапазон с сервера
        window.priceDropdown.fetchPriceRange().then((priceRange) => {
          window.priceDropdown.updatePriceRange(priceRange);
        }).catch((error) => {
          console.warn('PriceFilter: Не удалось обновить ценовой диапазон при изменении категорий', error);
        });
      }
    }
  });

  // Handle WooCommerce orderby form to preserve colors parameter
  document.addEventListener('change', function(e) {
    if (e.target && e.target.name === 'orderby' && e.target.closest('.woocommerce-ordering')) {
      const value = e.target.value;
      const url = new URL(window.location.href);
      const colors = new URLSearchParams(window.location.search).get('colors');
      if (colors) url.searchParams.set('colors', colors);
      url.searchParams.set('orderby', value);
      window.location.href = url.toString();
    }
  });
  /**
   * Global re-init after AJAX
   */
  window.WBFF_ReInit = function WBFF_ReInit() {
    console.log("WBFF → ReInit filters");
    
    // 1. Destroy existing instances first (removes event listeners)
    if (window.colorDropdown && typeof window.colorDropdown.destroy === 'function') {
        window.colorDropdown.destroy();
    }
    if (window.categoryDropdown && typeof window.categoryDropdown.destroy === 'function') {
        window.categoryDropdown.destroy();
    }
    if (window.priceDropdown && typeof window.priceDropdown.destroy === 'function') {
        window.priceDropdown.destroy();
    }
    if (window.sortDropdown && typeof window.sortDropdown.destroy === 'function') {
        window.sortDropdown.destroy();
    }

    // 2. Clear global references
    window.colorDropdown = null;
    window.categoryDropdown = null;
    window.priceDropdown = null;
    window.sortDropdown = null;

    // 3. Destroy price slider instances
    document.querySelectorAll('.price-slider').forEach(el => {
        if (el.customRangeSlider && typeof el.customRangeSlider.destroy === 'function') {
            el.customRangeSlider.destroy();
        }
        el.innerHTML = '';
    });

    // 4. Invalidate cache (important!)
    window.priceCacheManager?.invalidateCurrentCombination?.();

    // 5. Re-init IMMEDIATELY (без setTimeout)
    const colorDropdownEl    = document.querySelector('[data-color-dropdown]');
    const colorButtons       = document.querySelectorAll('[data-filter-toggle="color"]');
    const categoryDropdownEl = document.querySelector('[data-category-dropdown]');
    const categoryButtons    = document.querySelectorAll('[data-filter-toggle="category"]');
    const priceDropdowns     = document.querySelectorAll('[data-price-dropdown]');
    const sortDropdownEl     = document.querySelector('[data-sort-dropdown]');
    const sortButtons        = document.querySelectorAll('[data-filter-toggle="sort"]');
    
    const hasColorElements    = colorDropdownEl && colorButtons.length > 0;
    const hasCategoryElements = categoryDropdownEl && categoryButtons.length > 0;
    const hasPriceElements    = priceDropdowns.length > 0;
    const hasSortElements     = sortDropdownEl && sortButtons.length > 0;

    console.log("WBFF → Checking elements for re-init", {
        colorDropdown: !!colorDropdownEl,
        colorButtons: colorButtons.length,
        categoryDropdown: !!categoryDropdownEl,
        categoryButtons: categoryButtons.length,
        priceDropdowns: priceDropdowns.length
    });

    if (hasColorElements) {
        try {
            window.colorDropdown = new ColorDropdown();
            console.log("WBFF → ColorDropdown initialized");
        } catch (e) {
            console.error('WBFF → Error initializing ColorDropdown:', e);
        }
    } else {
        console.warn('WBFF → ColorDropdown elements not found');
    }

    if (hasPriceElements) {
        try {
            window.priceDropdown = new PriceDropdown();
            console.log("WBFF → PriceDropdown initialized");
        } catch (e) {
            console.error('WBFF → Error initializing PriceDropdown:', e);
        }
    } else {
        console.warn('WBFF → PriceDropdown elements not found');
    }

    if (hasCategoryElements) {
        try {
            window.categoryDropdown = new CategoryDropdown();
            console.log("WBFF → CategoryDropdown initialized", {
                buttonsCount: window.categoryDropdown.categoryButtons?.length || 0,
                hasDropdown: !!window.categoryDropdown.categoryDropdown
            });
        } catch (e) {
            console.error('WBFF → Error initializing CategoryDropdown:', e);
        }
    } else {
        console.warn('WBFF → CategoryDropdown elements not found', {
            categoryDropdown: !!categoryDropdownEl,
            categoryButtons: categoryButtons.length
        });
    }

    if (hasSortElements) {
        try {
            window.sortDropdown = new SortDropdown();
            console.log("WBFF → SortDropdown initialized");
        } catch (e) {
            console.error('WBFF → Error initializing SortDropdown:', e);
        }
    } else {
        console.warn('WBFF → SortDropdown elements not found');
    }

    // === PATCH 7.2 — ReInit Lazy Image ===
    try {
      if (window.WBFF_LazyImage && typeof window.WBFF_LazyImage.reInit === "function") {
        console.log('%c[WBFF] ReInit LazyImage...', 'color:#77a4fb');
        window.WBFF_LazyImage.reInit();
      } else {
        console.warn('[WBFF] WBFF_LazyImage.reInit() not found');
      }
    } catch (e) {
      console.error('[WBFF] Error reinitializing LazyImage', e);
    }

    console.log("WBFF → Filters reinitialized", {
        color: !!window.colorDropdown,
        price: !!window.priceDropdown,
        category: !!window.categoryDropdown,
        sort: !!window.sortDropdown
    });
  };

  // Полный re-init на history popstate
  window.addEventListener('popstate', () => {
      WBFF_ReInit();
  });

})();

