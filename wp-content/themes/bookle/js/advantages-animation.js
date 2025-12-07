/**
 * Advantages Component Animation
 * 
 * Анимация появления компонента "Наши преимущества" при попадании блока в зону видимости
 * - Изображение появляется параллельно с пунктами меню
 * - Пункты меню появляются один за другим
 * - При скролле бордер перемещается от первого элемента ко второму и третьему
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
		const advantagesSection = document.querySelector('.advantages');
		if (!advantagesSection) return;

		// Получаем элементы для анимации
		const image = advantagesSection.querySelector('.advantages__image');
		const items = advantagesSection.querySelectorAll('.advantages__item');
		
		if (items.length === 0) return;

		// Флаг для отслеживания, была ли запущена анимация появления
		let hasAnimated = false;

		// Intersection Observer для отслеживания появления блока в зоне видимости
		const observerOptions = {
			root: null,
			rootMargin: '100px 0px', // Запускает анимацию на 100px раньше
			threshold: 0.1 // Срабатывает когда 10% блока видно
		};

		const observer = new IntersectionObserver(function(entries) {
			entries.forEach(function(entry) {
				if (entry.isIntersecting && !hasAnimated) {
					hasAnimated = true;

					// Анимация изображения (параллельно с пунктами)
					if (image) {
						setTimeout(function() {
							image.classList.add('advantages__image_animated');
						}, 100);
					}

					// Анимация пунктов меню (один за другим)
					items.forEach(function(item, index) {
						setTimeout(function() {
							item.classList.add('advantages__item_animated');
						}, 200 + (index * 300)); // Начинается через 200ms, затем каждый элемент через 300ms
					});

					// Отключаем observer после первой анимации
					observer.unobserve(entry.target);
				}
			});
		}, observerOptions);

		observer.observe(advantagesSection);

		// Функция для перемещения бордера при скролле
		function handleScroll() {
			if (!hasAnimated) return; // Не обрабатываем скролл до начала анимации

			const rect = advantagesSection.getBoundingClientRect();
			const windowHeight = window.innerHeight;
			const sectionTop = rect.top;
			const sectionHeight = rect.height;
			const sectionBottom = rect.bottom;

			// Если блок полностью выше viewport - первый элемент активен
			if (sectionBottom < 0) {
				items.forEach(function(item, index) {
					if (index === 0) {
						item.style.setProperty('--advantages-border-color', '#010101');
					} else {
						item.style.setProperty('--advantages-border-color', 'transparent');
					}
				});
				return;
			}

			// Если блок полностью ниже viewport - последний элемент активен
			if (sectionTop > windowHeight) {
				items.forEach(function(item, index) {
					if (index === items.length - 1) {
						item.style.setProperty('--advantages-border-color', '#010101');
					} else {
						item.style.setProperty('--advantages-border-color', 'transparent');
					}
				});
				return;
			}

			// Вычисляем прогресс скролла внутри блока (0-1)
			// Когда верх блока на уровне верха viewport - прогресс 0
			// Когда низ блока на уровне низа viewport - прогресс 1
			// Используем: сколько процентов блока уже промотано
			const totalScrollable = sectionHeight + windowHeight;
			const scrolled = windowHeight - sectionTop;
			const scrollProgress = Math.max(0, Math.min(1, scrolled / totalScrollable));

			// Определяем, на каком элементе должен быть бордер
			// При 0-50% - первый элемент
			// При 50-70% - второй элемент
			// При 70-100% - третий элемент
			let activeIndex = 0;
			if (scrollProgress < 0.5) {
				activeIndex = 0;
			} else if (scrollProgress < 0.7) {
				activeIndex = 1;
			} else {
				activeIndex = 2;
			}

			// Плавно меняем цвет бордера у всех элементов
			items.forEach(function(item, index) {
				if (index === activeIndex) {
					item.style.setProperty('--advantages-border-color', '#010101');
				} else {
					item.style.setProperty('--advantages-border-color', 'transparent');
				}
			});
		}

		// Обработчик скролла с оптимизацией через requestAnimationFrame
		let ticking = false;
		function onScroll() {
			if (!ticking) {
				window.requestAnimationFrame(function() {
					handleScroll();
					ticking = false;
				});
				ticking = true;
			}
		}

		// Добавляем обработчик скролла
		window.addEventListener('scroll', onScroll, { passive: true });
		
		// Вызываем сразу для установки начального состояния
		handleScroll();
	}
})();

