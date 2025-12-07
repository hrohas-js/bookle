window.WBFF_LazyImage = {
    observer: null,

    init() {
        // Отключаем старый observer, если есть
        if (this.observer instanceof IntersectionObserver) {
            this.observer.disconnect();
            this.observer = null;
        }

        // Создаем новый observer
        this.observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                // Проверяем, что элемент все еще в DOM
                if (!entry.target.isConnected) {
                    this.observer.unobserve(entry.target);
                    return;
                }
                this.load(entry.target);
                this.observer.unobserve(entry.target);
            });
        }, { rootMargin: "200px 0px" });

        // Находим все изображения с data-src (только те, которые еще не загружены)
        const images = document.querySelectorAll("img.lazy-image__img[data-src]");
        images.forEach(img => {
            // Пропускаем уже загруженные изображения
            if (!img.classList.contains('lazy-image__img_loaded') && !img.src) {
                this.observer.observe(img);
            }
        });
    },

    load(img) {
        // Проверяем, что элемент все еще в DOM
        if (!img.isConnected) return;
        
        // Проверяем, что изображение еще не загружено
        if (img.classList.contains('lazy-image__img_loaded') || img.src) {
            return;
        }

        // Устанавливаем src из data-src
        if (img.dataset.src) {
            img.src = img.dataset.src;
        }
        if (img.dataset.srcset) {
            img.srcset = img.dataset.srcset;
        }
        if (img.dataset.sizes) {
            img.sizes = img.dataset.sizes;
        }

        // Функция для обработки успешной загрузки
        const handleLoad = () => {
            // Добавляем класс загруженного изображения
            img.classList.add("lazy-image__img_loaded");
            
            // Удаляем data-src после успешной загрузки
            if (img.dataset.src) {
                img.removeAttribute('data-src');
            }
            if (img.dataset.srcset) {
                img.removeAttribute('data-srcset');
            }
            if (img.dataset.sizes) {
                img.removeAttribute('data-sizes');
            }
            
            // Обновляем контейнер
            const container = img.closest('.lazy-image');
            if (container) {
                container.classList.add('lazy-image_loaded');
            }
        };

        // Проверяем, не загружено ли изображение уже (из кеша)
        if (img.complete && img.naturalWidth > 0) {
            // Изображение уже загружено (из кеша браузера)
            handleLoad();
        } else {
            // Обработчик успешной загрузки
            img.onload = handleLoad;

            // Обработчик ошибки загрузки
            img.onerror = () => {
                console.warn('[WBFF_LazyImage] Ошибка загрузки изображения:', img.dataset.src);
            };
        }
    },

    reInit() {
        // Отключаем старый observer
        if (this.observer instanceof IntersectionObserver) {
            this.observer.disconnect();
            this.observer = null;
        }

        // Используем двойной requestAnimationFrame для гарантии обновления DOM
        // Это особенно важно после innerHTML в AJAX запросах
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                // Проверяем наличие изображений перед инициализацией
                const images = document.querySelectorAll("img.lazy-image__img[data-src]");
                if (images.length > 0) {
                    this.init();
                    // Загружаем видимые изображения сразу после инициализации
                    // Это ускоряет загрузку изображений в viewport
                    this.loadVisibleImages();
                } else {
                    // Если изображений нет сразу, пробуем еще раз через небольшую задержку
                    // Это может быть нужно, если DOM еще не полностью обновлен
                    setTimeout(() => {
                        const retryImages = document.querySelectorAll("img.lazy-image__img[data-src]");
                        if (retryImages.length > 0) {
                            this.init();
                            this.loadVisibleImages();
                        }
                    }, 150);
                }
            });
        });
    },

    // Метод для загрузки видимых изображений сразу (без ожидания scroll)
    loadVisibleImages() {
        const images = document.querySelectorAll("img.lazy-image__img[data-src]");
        const viewportHeight = window.innerHeight;
        const viewportWidth = window.innerWidth;
        const margin = 200; // Загружаем изображения с запасом в 200px
        
        images.forEach(img => {
            // Пропускаем уже загруженные изображения
            if (img.classList.contains('lazy-image__img_loaded') || img.src) {
                return;
            }
            
            // Проверяем, что элемент в DOM
            if (!img.isConnected) {
                return;
            }
            
            // Проверяем, видно ли изображение (с учетом rootMargin как в IntersectionObserver)
            const rect = img.getBoundingClientRect();
            const isVisible = rect.top < viewportHeight + margin && 
                            rect.bottom > -margin &&
                            rect.left < viewportWidth + margin && 
                            rect.right > -margin;
            
            if (isVisible) {
                // Загружаем изображение и сразу убираем из observer, если он наблюдает за ним
                if (this.observer && img.dataset.src) {
                    try {
                        this.observer.unobserve(img);
                    } catch (e) {
                        // Игнорируем ошибки, если элемент уже не наблюдается
                    }
                }
                this.load(img);
            }
        });
    }
};

// Инициализация lazy-image
function initLazyImageOnReady() {
    const initializeLazyImage = () => {
        // Используем requestAnimationFrame для гарантии, что DOM полностью готов
        requestAnimationFrame(() => {
            window.WBFF_LazyImage.init();
            // Загружаем видимые изображения сразу после инициализации
            // Это гарантирует, что изображения в viewport загрузятся немедленно
            if (typeof window.WBFF_LazyImage.loadVisibleImages === 'function') {
                window.WBFF_LazyImage.loadVisibleImages();
            }
        });
    };

    if (document.readyState === 'loading') {
        // DOM еще загружается, ждем DOMContentLoaded
        document.addEventListener('DOMContentLoaded', initializeLazyImage);
    } else {
        // DOM уже загружен, инициализируем сразу
        initializeLazyImage();
    }
}

// Запускаем инициализацию
initLazyImageOnReady();

// Также инициализируем при полной загрузке страницы (на случай динамического контента)
window.addEventListener('load', () => {
    // Небольшая задержка для гарантии, что все компоненты загружены
    // Особенно важно для страницы /shop, где фильтры могут загружаться асинхронно
    setTimeout(() => {
        // Проверяем, есть ли изображения, которые нужно загрузить
        const images = document.querySelectorAll("img.lazy-image__img[data-src]");
        if (images.length > 0) {
            // Используем reInit() для полной переинициализации
            // Это гарантирует, что все изображения будут правильно обработаны
            if (window.WBFF_LazyImage && typeof window.WBFF_LazyImage.reInit === 'function') {
                window.WBFF_LazyImage.reInit();
            } else if (window.WBFF_LazyImage && typeof window.WBFF_LazyImage.init === 'function') {
                // Fallback на init() если reInit() недоступен
                window.WBFF_LazyImage.init();
                if (typeof window.WBFF_LazyImage.loadVisibleImages === 'function') {
                    window.WBFF_LazyImage.loadVisibleImages();
                }
            }
        }
    }, 300);
});

// Дополнительная инициализация для главной страницы и страницы shop
// Компоненты могут загружаться асинхронно, поэтому используем MutationObserver
const isShopPage = document.body && (
    document.body.classList.contains('woocommerce-shop') ||
    document.body.classList.contains('archive') ||
    window.location.pathname.includes('/shop')
);
const isHomePage = document.body && document.body.classList.contains('home');

if (isHomePage || isShopPage) {
    // Используем MutationObserver для отслеживания появления новых lazy-image элементов
    const lazyImageObserver = new MutationObserver((mutations) => {
        let hasNewLazyImages = false;
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType === 1) { // Element node
                    // Проверяем, есть ли в новом узле lazy-image элементы
                    if (node.classList && node.classList.contains('lazy-image')) {
                        hasNewLazyImages = true;
                    } else if (node.querySelectorAll) {
                        const lazyImages = node.querySelectorAll('.lazy-image__img[data-src]');
                        if (lazyImages.length > 0) {
                            hasNewLazyImages = true;
                        }
                    }
                }
            });
        });
        
        if (hasNewLazyImages) {
            // Небольшая задержка перед reInit, чтобы DOM успел обновиться
            setTimeout(() => {
                if (window.WBFF_LazyImage && typeof window.WBFF_LazyImage.reInit === 'function') {
                    window.WBFF_LazyImage.reInit();
                }
            }, 100);
        }
    });
    
    // Начинаем наблюдение после загрузки DOM
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            lazyImageObserver.observe(document.body, {
                childList: true,
                subtree: true
            });
        });
    } else {
        lazyImageObserver.observe(document.body, {
            childList: true,
            subtree: true
        });
    }
}
