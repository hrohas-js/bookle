/**
 * Product Categories Animation
 * 
 * Анимация появления категорий товаров при попадании блока в зону видимости
 * Категории появляются одна за другой с плавной анимацией
 */

(function() {
	'use strict';

	// Ждем загрузки DOM
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}

	function init() {
		const productCategoriesSection = document.querySelector('.product-categories');
		if (!productCategoriesSection) return;

		const categoryItems = productCategoriesSection.querySelectorAll('.product-categories__item');
		if (categoryItems.length === 0) return;

		// Intersection Observer для отслеживания появления блока в зоне видимости
		// rootMargin: '100px' - запускает анимацию когда блок находится на 100px выше viewport
		// Это создает эффект более раннего запуска анимации
		const observerOptions = {
			root: null,
			rootMargin: '100px 0px', // Запускает анимацию на 100px раньше
			threshold: 0.1 // Срабатывает когда 10% блока видно
		};

		const observer = new IntersectionObserver(function(entries) {
			entries.forEach(function(entry) {
				if (entry.isIntersecting) {
					// Анимируем категории одна за другой
					categoryItems.forEach(function(item, index) {
						setTimeout(function() {
							item.classList.add('product-categories__item_animated');
						}, index * 250); // Задержка 250ms между каждой категорией
					});

					// Отключаем observer после первой анимации
					observer.unobserve(entry.target);
				}
			});
		}, observerOptions);

		observer.observe(productCategoriesSection);
		
		// Инициализируем lazy-image для изображений категорий
		// Используем небольшую задержку, чтобы убедиться, что все изображения в DOM
		setTimeout(() => {
			if (window.WBFF_LazyImage && typeof window.WBFF_LazyImage.reInit === 'function') {
				window.WBFF_LazyImage.reInit();
			} else if (window.WBFF_LazyImage && typeof window.WBFF_LazyImage.init === 'function') {
				window.WBFF_LazyImage.init();
			}
		}, 100);
	}
})();

