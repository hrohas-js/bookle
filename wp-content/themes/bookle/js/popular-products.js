/**
 * Popular Products Slider
 * Инициализация slick-slider для мобильной версии компонента популярных товаров
 */

(function() {
	'use strict';

	if (typeof jQuery === 'undefined' || typeof jQuery.fn.slick === 'undefined') {
		console.warn('Slick slider is not loaded');
		return;
	}

	function initPopularProductsSlider() {
		const slider = document.getElementById('popular-products-slider');
		if (!slider) return;

		// Настройки отступов (управляются через slick)
		const slideGap = 20; // отступ между слайдами в px
		const leftPadding = 20; // левый отступ контейнера в px
		const rightPadding = 70; // правый отступ для эффекта заезда в px

		function handleSlider() {
			if (window.innerWidth <= 767) {
				if (!jQuery(slider).hasClass('slick-initialized')) {
					// Применяем отступы через CSS переменные
					slider.style.setProperty('--slide-gap', slideGap + 'px');
					slider.style.setProperty('--left-padding', leftPadding + 'px');
					slider.style.setProperty('--right-padding', rightPadding + 'px');
					
					jQuery(slider).show().slick({
						infinite: false,
						arrows: false,
						dots: false,
						swipe: true,
						touchMove: true,
						adaptiveHeight: false,
						centerMode: false,
						slidesToScroll: 1,
						
						// Настройки плавности скролла
						speed: 300,
						easing: 'ease-in-out',
						useCSS: true,
						cssEase: 'ease-in-out',
						
						// Оптимизация для мобильных устройств
						waitForAnimate: true,
						draggable: true,
						swipeToSlide: true,
						touchThreshold: 5,
						
						// Настройки отступов
						variableWidth: true, // Позволяет задавать разную ширину слайдов и отступы через margin
						
						// Базовое значение
						slidesToShow: 1,

						responsive: [
							{ 
								breakpoint: 475, 
								settings: { 
									slidesToShow: 2,
									slidesToScroll: 1,
									speed: 300,
									easing: 'ease-in-out',
									swipeToSlide: true,
									variableWidth: true
								}
							},
							{ 
								breakpoint: 575, 
								settings: { 
									slidesToShow: 3,
									slidesToScroll: 1,
									speed: 300,
									easing: 'ease-in-out',
									swipeToSlide: true,
									variableWidth: true
								}
							},
							{ 
								breakpoint: 767, 
								settings: { 
									slidesToShow: 4,
									slidesToScroll: 1,
									speed: 300,
									easing: 'ease-in-out',
									swipeToSlide: true,
									variableWidth: true
								}
							},
						]
					});
				} else {
					jQuery(slider).slick('setPosition');
				}
			} else {
				if (jQuery(slider).hasClass('slick-initialized')) {
					jQuery(slider).slick('unslick');
					jQuery(slider).css('display', 'grid');
				}
			}
		}

		handleSlider();

		// Оптимизация обработки resize с использованием requestAnimationFrame
		let resizeTimer;
		let isResizing = false;
		
		function handleResize() {
			if (!isResizing) {
				isResizing = true;
				requestAnimationFrame(function() {
					handleSlider();
					isResizing = false;
				});
			}
		}
		
		jQuery(window).on('resize', function() {
			clearTimeout(resizeTimer);
			resizeTimer = setTimeout(handleResize, 150);
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initPopularProductsSlider);
	} else {
		initPopularProductsSlider();
	}

})();

