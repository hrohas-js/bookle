/**
 * Our Furniture Component Animation
 * 
 * Анимация появления элементов компонента "Наша мебель" при попадании блока в зону видимости
 * Элементы левой секции появляются один за другим, правая секция появляется параллельно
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
		const ourFurnitureSection = document.querySelector('.our-furniture');
		if (!ourFurnitureSection) return;

		// Элементы левой секции (появляются один за другим)
		const leftSubtitle = ourFurnitureSection.querySelector('.our-furniture__subtitle');
		const leftDescription = ourFurnitureSection.querySelector('.our-furniture__description');
		const leftButton = ourFurnitureSection.querySelector('.our-furniture__button');
		
		// Правая секция (появляется параллельно с левыми элементами)
		const rightSection = ourFurnitureSection.querySelector('.our-furniture__right');

		// Проверяем, есть ли элементы для анимации
		const hasLeftElements = leftSubtitle || leftDescription || leftButton;
		const hasRightSection = rightSection !== null;

		if (!hasLeftElements && !hasRightSection) return;

		// Intersection Observer для отслеживания появления блока в зоне видимости
		// rootMargin: '100px' - запускает анимацию когда блок находится на 100px выше viewport
		const observerOptions = {
			root: null,
			rootMargin: '100px 0px', // Запускает анимацию на 100px раньше
			threshold: 0.1 // Срабатывает когда 10% блока видно
		};

		const observer = new IntersectionObserver(function(entries) {
			entries.forEach(function(entry) {
				if (entry.isIntersecting) {
					// Анимация левых элементов (один за другим)
					let leftDelay = 300; // Начальная задержка 300ms
					const leftDelayStep = 400; // Задержка 400ms между элементами

					if (leftSubtitle) {
						setTimeout(function() {
							leftSubtitle.classList.add('our-furniture__subtitle_animated');
						}, leftDelay);
						leftDelay += leftDelayStep;
					}

					if (leftDescription) {
						setTimeout(function() {
							leftDescription.classList.add('our-furniture__description_animated');
						}, leftDelay);
						leftDelay += leftDelayStep;
					}

					if (leftButton) {
						setTimeout(function() {
							leftButton.classList.add('our-furniture__button_animated');
						}, leftDelay);
					}

					// Анимация правой секции (параллельно с левыми элементами)
					// Начинается с небольшой задержкой после первого элемента
					if (rightSection) {
						setTimeout(function() {
							rightSection.classList.add('our-furniture__right_animated');
						}, 350); // Начинается через 350ms, параллельно с заголовком
					}

					// Отключаем observer после первой анимации
					observer.unobserve(entry.target);
				}
			});
		}, observerOptions);

		observer.observe(ourFurnitureSection);
		
		// Инициализируем lazy-image для изображений в секции "Наша мебель"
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

