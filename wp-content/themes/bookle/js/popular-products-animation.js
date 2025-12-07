/**
 * Popular Products Animation
 * 
 * Анимация появления популярных товаров при попадании блока в зону видимости
 * Товары появляются одна за другой с плавной анимацией (только на десктопе)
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
		const popularProductsSection = document.querySelector('.popular-products');
		if (!popularProductsSection) return;

		// Получаем карточки товаров (только на десктопе, на мобильном они в slick-slider)
		const productCards = popularProductsSection.querySelectorAll('.product-card');
		if (productCards.length === 0) return;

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
					// Проверяем, что мы на десктопе (ширина экрана >= 768px)
					if (window.innerWidth >= 768) {
						// Анимируем товары одна за другой
						productCards.forEach(function(card, index) {
							setTimeout(function() {
								card.classList.add('product-card_animated');
							}, index * 250); // Задержка 250ms между каждой карточкой
						});
					}

					// Отключаем observer после первой анимации
					observer.unobserve(entry.target);
				}
			});
		}, observerOptions);

		observer.observe(popularProductsSection);
	}
})();

