/**
 * Ideal Space Animation
 * 
 * Анимация появления компонента "Идеальное пространство" при попадании блока в зону видимости
 * Анимация запускается когда блок находится на 50px ниже верхней границы viewport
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
		const idealSpaceSection = document.querySelector('.ideal-space');
		if (!idealSpaceSection) return;

		// Получаем элементы для анимации
		const title = idealSpaceSection.querySelector('.ideal-space__title');
		const description = idealSpaceSection.querySelector('.ideal-space__description');
		const button = idealSpaceSection.querySelector('.ideal-space__button');

		// Intersection Observer для отслеживания появления блока в зоне видимости
		// rootMargin: '-50px 0px' - запускает анимацию когда блок находится на 50px ниже верхней границы viewport
		// Отрицательный rootMargin сверху означает, что анимация запустится когда верхняя часть блока
		// будет на 50px ниже верхней границы viewport
		const observerOptions = {
			root: null,
			rootMargin: '-50px 0px 0px 0px', // Запускает анимацию когда блок находится на 50px ниже верхней границы
			threshold: 0.1 // Срабатывает когда 10% блока видно
		};

		const observer = new IntersectionObserver(function(entries) {
			entries.forEach(function(entry) {
				if (entry.isIntersecting) {
					// Добавляем класс анимации к секции
					idealSpaceSection.classList.add('ideal-space_animated');

					// Анимируем элементы с задержкой
					if (title) {
						setTimeout(function() {
							title.classList.add('ideal-space__title_animated');
						}, 100);
					}

					if (description) {
						setTimeout(function() {
							description.classList.add('ideal-space__description_animated');
						}, 300);
					}

					if (button) {
						setTimeout(function() {
							button.classList.add('ideal-space__button_animated');
						}, 500);
					}

					// Отключаем observer после первой анимации
					observer.unobserve(entry.target);
				}
			});
		}, observerOptions);

		observer.observe(idealSpaceSection);
	}
})();

