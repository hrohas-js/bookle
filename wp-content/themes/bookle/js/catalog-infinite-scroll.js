/**
 * Catalog Infinite Scroll
 * 
 * Реализует бесконечную прокрутку для каталога товаров:
 * - Изначально скрывает все товары кроме первых 16
 * - При прокрутке до определенной точки загружает еще 48 товаров
 * - Новые товары скрываются и показываются постепенно по 16
 */

(function() {
	'use strict';

	// Конфигурация
	const CONFIG = {
		PRODUCTS_PER_PAGE: 16,        // Количество товаров, видимых на странице
		LOAD_BATCH_SIZE: 48,          // Количество товаров, загружаемых за раз
		LOAD_TRIGGER_RATIO: 0.8,      // Триггер загрузки: 80% прокрутки видимых товаров
		ANIMATION_DURATION: 300,      // Длительность анимации появления товара (мс)
	};

	// Состояние
	let state = {
		initialized: false,
		productsContainer: null,
		allProducts: [],
		visibleCount: 0,
		loadedCount: 0,
		totalLoaded: 0,
		isLoading: false,
		hasMore: true,
		currentCategory: 'all',
		nonce: null,
		ajaxUrl: null,
	};

	/**
	 * Инициализация
	 */
	function init() {
		const container = document.querySelector('.catalog__products');
		if (!container) {
			return;
		}

		// Если мы на странице E2E-теста WBFF — infinite scroll не нужен
		if (window.location.search.indexOf('wbff_e2e_test=1') !== -1) {
			return;
		}

		// WBFF integration: общие настройки
		const WBFF_AVAILABLE  = typeof window.WBFF !== 'undefined' && window.WBFF;
		const WBFF_AJAX_URL   = WBFF_AVAILABLE
			? window.WBFF.ajax
			: (container ? container.dataset.ajaxUrl : null);
		const WBFF_NONCE      = WBFF_AVAILABLE
			? window.WBFF.nonce
			: (container ? container.dataset.nonce : null);
		const WBFF_AJAX_ACTION = 'wbff_filter_products';

		// Сохраняем в глобальной области для использования в loadMoreProducts
		window.WBFF_AJAX_URL = WBFF_AJAX_URL;
		window.WBFF_NONCE = WBFF_NONCE;
		window.WBFF_AJAX_ACTION = WBFF_AJAX_ACTION;

		state.productsContainer = container;
		state.allProducts = Array.from(container.querySelectorAll('.product-card'));
		
		// Получаем текущую категорию из активной ссылки фильтра
		const activeFilter = document.querySelector('.catalog__filter-link_active');
		if (activeFilter) {
			state.currentCategory = activeFilter.getAttribute('data-category') || 'all';
		}

		// Получаем nonce и ajax URL из data-атрибутов контейнера
		if (container.dataset.nonce) {
			state.nonce = container.dataset.nonce;
		}
		if (container.dataset.ajaxUrl) {
			state.ajaxUrl = container.dataset.ajaxUrl;
		}

		// Если нет товаров, выходим
		if (state.allProducts.length === 0) {
			return;
		}

		// Изначально показываем только первые 16 товаров
		state.visibleCount = Math.min(CONFIG.PRODUCTS_PER_PAGE, state.allProducts.length);
		state.loadedCount = state.allProducts.length;
		state.totalLoaded = state.allProducts.length;

		// Скрываем товары, которые не должны быть видны
		hideProducts();

		// Если загружено меньше, чем нужно для первой страницы, значит больше нет
		if (state.allProducts.length < CONFIG.PRODUCTS_PER_PAGE) {
			state.hasMore = false;
		}

		// Устанавливаем обработчик прокрутки
		setupScrollListener();

		// Обработчик изменения категории
		setupCategoryChangeListener();

		state.initialized = true;
	}

	/**
	 * Скрывает товары, которые не должны быть видны
	 */
	function hideProducts() {
		state.allProducts.forEach((product, index) => {
			if (index < state.visibleCount) {
				product.classList.remove('catalog__product-hidden');
				product.style.display = '';
			} else {
				product.classList.add('catalog__product-hidden');
				product.style.display = 'none';
			}
		});
	}

	/**
	 * Показывает следующие товары
	 */
	function showNextProducts() {
		const nextCount = Math.min(
			state.visibleCount + CONFIG.PRODUCTS_PER_PAGE,
			state.allProducts.length
		);

		// Показываем товары с анимацией
		for (let i = state.visibleCount; i < nextCount; i++) {
			if (state.allProducts[i]) {
				state.allProducts[i].classList.remove('catalog__product-hidden');
				state.allProducts[i].style.display = '';
				state.allProducts[i].style.opacity = '0';
				
				// Анимация появления
				setTimeout(() => {
					if (state.allProducts[i]) {
					state.allProducts[i].style.transition = `opacity ${CONFIG.ANIMATION_DURATION}ms ease-in`;
					state.allProducts[i].style.opacity = '1';
					}
				}, (i - state.visibleCount) * 50); // Небольшая задержка между товарами
			}
		}

		state.visibleCount = nextCount;
	}

	/**
	 * Собираем текущие параметры фильтров из UI WBFF / URL
	 * чтобы infinite scroll подгружал те же отфильтрованные товары.
	 */
	function getCurrentWBFFParams() {
		const params = {
			category_ids: [],
			colors: [],
			min_price: null,
			max_price: null,
			sort_by: 'price_asc',
		};

		// 1) Категории: чекбоксы, которые уже использует CategoryDropdown
		const catCheckboxes = document.querySelectorAll(
			'[data-category-dropdown] input[type="checkbox"]:checked'
		);
		catCheckboxes.forEach(cb => {
			const id = parseInt(cb.value, 10);
			if (!Number.isNaN(id) && id > 0) {
				params.category_ids.push(id);
			}
		});

		// 2) Цвета: чекнутые чекбоксы / активные элементы colorDropdown
		const colorCheckboxes = document.querySelectorAll(
			'[data-color-dropdown] input[type="checkbox"]:checked'
		);
		colorCheckboxes.forEach(cb => {
			if (cb.value) {
				params.colors.push(cb.value);
			}
		});

		// 3) Цена: читаем из инпутов, которые синхронизируются с слайдером
		// Используем data-атрибуты вместо ID, так как компонент может использоваться несколько раз
		const minInput = document.querySelector('[data-price-min]');
		const maxInput = document.querySelector('[data-price-max]');
		if (minInput && minInput.value) {
			params.min_price = parseInt(minInput.value.replace(/\D/g, ''), 10) || null;
		}
		if (maxInput && maxInput.value) {
			params.max_price = parseInt(maxInput.value.replace(/\D/g, ''), 10) || null;
		}

		// 4) Сортировка: текущий выбранный option
		const sortRadio = document.querySelector('[data-sort-dropdown] input[type="radio"][data-sort-value]:checked');
		if (sortRadio && sortRadio.value) {
			params.sort_by = sortRadio.value;
		}

		return params;
	}

	/**
	 * Загружает новые товары с сервера
	 */
	function loadMoreProducts() {
		if (state.isLoading || !state.hasMore) {
			return;
		}

		// Если WBFF недоступен или нет ajax/nonce — выходим
		if (!window.WBFF_AJAX_URL || !window.WBFF_NONCE) {
			return;
		}

		state.isLoading = true;

		// Показываем индикатор загрузки (опционально)
		showLoadingIndicator();

		const formData = new FormData();

		// Основной action — WBFF фильтр
		formData.append('action', window.WBFF_AJAX_ACTION);
		formData.append('nonce', window.WBFF_NONCE);
		formData.append('offset', state.totalLoaded);
		formData.append('limit', CONFIG.LOAD_BATCH_SIZE);

		// Подмешиваем ТЕКУЩИЕ фильтры, чтобы infinite scroll
		// подгружал продолжение того же набора товаров
		const wbffParams = getCurrentWBFFParams();

		if (wbffParams.category_ids.length) {
			wbffParams.category_ids.forEach(id => {
				formData.append('category_ids[]', id);
			});
		}

		if (wbffParams.colors.length) {
			wbffParams.colors.forEach(slug => {
				formData.append('colors[]', slug);
			});
		}

		if (wbffParams.min_price !== null) {
			formData.append('min_price', wbffParams.min_price);
		}
		if (wbffParams.max_price !== null) {
			formData.append('max_price', wbffParams.max_price);
		}

		if (wbffParams.sort_by) {
			formData.append('sort_by', wbffParams.sort_by);
		}

		// Отправляем запрос
		fetch(window.WBFF_AJAX_URL, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin',
		})
			.then(response => response.json())
			.then(data => {
				// WBFF: формат ответа — { success: true, data: { html, count, price_range, facets } }
				if (!data || !data.success || !data.data || !data.data.html) {
					throw new Error('Invalid WBFF response');
				}

				// Создаем временный контейнер для парсинга HTML
				const tempDiv = document.createElement('div');
				tempDiv.innerHTML = data.data.html;

				// Получаем новые товары
				const newProducts = Array.from(tempDiv.querySelectorAll('.product-card'));

				if (newProducts.length === 0) {
					state.hasMore = false;
					return;
				}

				// Добавляем новые товары в контейнер (скрытыми)
				newProducts.forEach(product => {
					product.classList.add('catalog__product-hidden');
					product.style.display = 'none';
					state.productsContainer.appendChild(product);
				});

				// Обновляем массив всех товаров
				state.allProducts = Array.from(state.productsContainer.querySelectorAll('.product-card'));
				state.totalLoaded += data.data.count || newProducts.length;
				state.loadedCount = state.allProducts.length;

				// Если вернулось меньше, чем limit — товаров больше нет
				if (!data.data.count || data.data.count < CONFIG.LOAD_BATCH_SIZE) {
					state.hasMore = false;
				}

				// Показываем следующие товары
				showNextProducts();
			})
			.catch(error => {
				hideLoadingIndicator();
				state.isLoading = false;
				state.hasMore = false;
				console.error('Error loading products:', error);
			})
			.finally(() => {
				hideLoadingIndicator();
				state.isLoading = false;
			});
	}

	/**
	 * Проверяет, нужно ли загрузить больше товаров
	 */
	function checkLoadMore() {
		if (state.isLoading || !state.hasMore) {
			return;
		}

		// Вычисляем, сколько товаров видно на экране
		const visibleProducts = state.visibleCount;
		const totalProducts = state.allProducts.length;

		// Если видно меньше, чем загружено, и есть еще товары для показа
		if (visibleProducts < totalProducts) {
			// Вычисляем позицию последнего видимого товара
			const lastVisibleProduct = state.allProducts[state.visibleCount - 1];
			if (lastVisibleProduct) {
				const lastProductRect = lastVisibleProduct.getBoundingClientRect();
				const lastProductBottom = lastProductRect.bottom;
				const windowHeight = window.innerHeight;
				
				// Если последний видимый товар находится в нижних 80% экрана, показываем следующие
				// Это означает, что пользователь прокрутил достаточно далеко
				if (lastProductBottom <= windowHeight * (1 + CONFIG.LOAD_TRIGGER_RATIO)) {
					showNextProducts();
				}
			}
			return;
		}

		// Если все загруженные товары показаны, загружаем новые
		if (visibleProducts >= totalProducts && state.hasMore) {
			// Вычисляем позицию последнего товара
			const lastProduct = state.allProducts[state.allProducts.length - 1];
			if (lastProduct) {
				const lastProductRect = lastProduct.getBoundingClientRect();
				const lastProductBottom = lastProductRect.bottom;
				const windowHeight = window.innerHeight;
				
				// Если последний товар находится в нижних 80% экрана, загружаем новые
				// Это означает, что пользователь прокрутил достаточно далеко
				if (lastProductBottom <= windowHeight * (1 + CONFIG.LOAD_TRIGGER_RATIO)) {
					loadMoreProducts();
				}
			}
		}
	}

	/**
	 * Устанавливает обработчик прокрутки
	 */
	function setupScrollListener() {
		let ticking = false;

		function handleScroll() {
			if (!ticking) {
				window.requestAnimationFrame(() => {
					checkLoadMore();
					ticking = false;
				});
				ticking = true;
			}
		}

		window.addEventListener('scroll', handleScroll, { passive: true });
		
		// Также проверяем при загрузке страницы (на случай, если контента мало)
		checkLoadMore();
	}

	/**
	 * Обработчик изменения категории
	 */
	function setupCategoryChangeListener() {
		const filterLinks = document.querySelectorAll('.catalog__filter-link');
		
		filterLinks.forEach(link => {
			link.addEventListener('click', function(e) {
				// Если это обычная ссылка, позволяем стандартное поведение
				// Но если нужно сделать AJAX-загрузку, можно предотвратить переход
				// Для простоты оставляем стандартное поведение
				// При перезагрузке страницы все инициализируется заново
			});
		});
	}

	/**
	 * Показывает индикатор загрузки
	 */
	function showLoadingIndicator() {
		// Можно добавить визуальный индикатор загрузки
		// Пока оставляем пустым или можно добавить класс к контейнеру
		state.productsContainer.classList.add('catalog__products-loading');
	}

	/**
	 * Скрывает индикатор загрузки
	 */
	function hideLoadingIndicator() {
		state.productsContainer.classList.remove('catalog__products-loading');
	}

	/**
	 * Сброс состояния при изменении категории
	 */
	function resetState() {
		state.visibleCount = 0;
		state.loadedCount = 0;
		state.totalLoaded = 0;
		state.isLoading = false;
		state.hasMore = true;
		if (state.productsContainer) {
		state.allProducts = Array.from(state.productsContainer.querySelectorAll('.product-card'));
			// Показываем первые товары
			if (state.allProducts.length > 0) {
				state.visibleCount = Math.min(CONFIG.PRODUCTS_PER_PAGE, state.allProducts.length);
				state.loadedCount = state.allProducts.length;
				state.totalLoaded = state.allProducts.length;
				hideProducts();
				// Если загружено меньше, чем нужно для первой страницы, значит больше нет
				if (state.allProducts.length < CONFIG.PRODUCTS_PER_PAGE) {
					state.hasMore = false;
				} else {
					state.hasMore = true;
				}
			}
		}
	}

	// Экспортируем функцию для использования в других скриптах
	window.catalogInfiniteScroll = {
		resetState: resetState,
		init: init
	};

	// Инициализация при загрузке DOM
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}

})();

