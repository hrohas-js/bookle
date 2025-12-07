/**
 * Mega Menu Recently Viewed Products
 * 
 * Dynamically updates the mega menu with recently viewed products
 * when the menu is opened
 */

(function() {
  'use strict';

  // Wait for DOM to be ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMegaMenuRecentlyViewed);
  } else {
    initMegaMenuRecentlyViewed();
  }

  function initMegaMenuRecentlyViewed() {
    const megamenu = document.querySelector('.header__megamenu');
    const featuredSection = document.querySelector('.header__megamenu-featured');
    const featuredProductsList = document.querySelector('.header__megamenu-featured-products');
    
    if (!megamenu || !featuredSection || !featuredProductsList) {
      return;
    }

    // Get nonce from localized script (will be added in assets.php)
    const ajaxUrl = bookleMegaMenuAjax?.ajax_url || '/wp-admin/admin-ajax.php';
    const nonce = bookleMegaMenuAjax?.nonce || '';

    // Flags to prevent multiple simultaneous updates
    let isUpdating = false;
    let updateTimeout = null;
    let lastUpdateTime = 0;
    const UPDATE_THROTTLE = 500; // Minimum time between updates (ms)

    // Function to update recently viewed products
    function updateRecentlyViewedProducts(force = false) {
      // Only update if menu is visible
      if (!megamenu.classList.contains('header__megamenu_visible')) {
        return;
      }

      // Prevent too frequent updates
      const now = Date.now();
      if (!force && (isUpdating || (now - lastUpdateTime) < UPDATE_THROTTLE)) {
        return;
      }

      isUpdating = true;
      lastUpdateTime = now;

      // Make AJAX request
      const formData = new FormData();
      formData.append('action', 'bookle_get_recently_viewed_products');
      formData.append('nonce', nonce);
      formData.append('limit', '2');

      fetch(ajaxUrl, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
      })
      .then(response => response.json())
      .then(data => {
        isUpdating = false;
        if (data.success && data.data) {
          renderProducts(data.data.html, data.data.has_products);
        }
      })
      .catch(error => {
        isUpdating = false;
        console.error('Error updating recently viewed products:', error);
      });
    }

    // Function to render products from HTML
    function renderProducts(html, hasProducts) {
      if (!hasProducts || !html || html.trim() === '') {
        // Hide the entire featured section if no products
        featuredSection.style.display = 'none';
        return;
      }

      // Show the featured section
      featuredSection.style.display = '';

      // Clear existing products
      featuredProductsList.innerHTML = '';

      // Create a hidden temporary container to preload images
      const tempDiv = document.createElement('div');
      tempDiv.style.position = 'absolute';
      tempDiv.style.left = '-9999px';
      tempDiv.style.visibility = 'hidden';
      tempDiv.style.opacity = '0';
      tempDiv.style.pointerEvents = 'none';
      document.body.appendChild(tempDiv);
      tempDiv.innerHTML = html;

      // Preload images in hidden container before adding to DOM
      // This prevents blinking while maintaining lazy loading approach
      const productCards = tempDiv.querySelectorAll('.product-card');
      const imagePromises = [];

      productCards.forEach(card => {
        const lazyImages = card.querySelectorAll('.lazy-image__img[data-src]');
        lazyImages.forEach(img => {
          img.removeAttribute('loading');
          const promise = preloadImageInHiddenContainer(img);
          imagePromises.push(promise);
        });
      });

      // Wait for images to start loading, then add to DOM
      Promise.all(imagePromises).then(() => {
        // Add cards to DOM with preloaded images
        productCards.forEach(card => {
          const listItem = document.createElement('li');
          listItem.className = 'header__megamenu-featured-item';
          
          // Clone the card
          const clonedCard = card.cloneNode(true);
          
          // Sync image state: copy src from preloaded original to clone
          const originalImages = card.querySelectorAll('.lazy-image__img');
          const clonedImages = clonedCard.querySelectorAll('.lazy-image__img');
          
          originalImages.forEach((originalImg, index) => {
            const clonedImg = clonedImages[index];
            if (clonedImg && originalImg.src && originalImg.src !== window.location.href) {
              // Copy loaded state from original
              clonedImg.src = originalImg.src;
              if (originalImg.srcset) clonedImg.srcset = originalImg.srcset;
              if (originalImg.sizes) clonedImg.sizes = originalImg.sizes;
              
              // Remove data attributes to prevent lazy-image.js from processing
              clonedImg.removeAttribute('data-src');
              clonedImg.removeAttribute('data-srcset');
              clonedImg.removeAttribute('data-sizes');
              clonedImg.removeAttribute('loading');
              
              // Apply classes immediately if image is already loaded
              if (originalImg.complete && originalImg.naturalWidth > 0) {
                clonedImg.classList.add('lazy-image__img_loaded');
                const container = clonedImg.closest('.lazy-image');
                if (container) {
                  container.classList.add('lazy-image_loaded');
                }
              } else if (clonedImg.src) {
                // Image is loading, wait for load event
                clonedImg.addEventListener('load', () => {
                  clonedImg.classList.add('lazy-image__img_loaded');
                  const container = clonedImg.closest('.lazy-image');
                  if (container) {
                    container.classList.add('lazy-image_loaded');
                  }
                }, { once: true });
              }
            }
          });
          
          listItem.appendChild(clonedCard);
          featuredProductsList.appendChild(listItem);
        });

        // Clean up temporary container
        document.body.removeChild(tempDiv);
      });
    }

    // Preload image in hidden container (maintains lazy loading approach)
    function preloadImageInHiddenContainer(img) {
      return new Promise((resolve) => {
        const lazyImageContainer = img.closest('.lazy-image');
        
        if (!lazyImageContainer || !img.dataset.src) {
          resolve();
          return;
        }

        // Check if already has src
        if (img.src && img.src !== '' && img.src !== window.location.href) {
          resolve();
          return;
        }

        // Use lazy-image.js logic: set src from data attributes
        img.src = img.dataset.src;
        if (img.dataset.srcset) {
          img.srcset = img.dataset.srcset;
        }
        if (img.dataset.sizes) {
          img.sizes = img.dataset.sizes;
        }

        // If already loaded (from cache), resolve immediately
        if (img.complete && img.naturalWidth > 0) {
          resolve();
          return;
        }

        // Wait for load or error, but don't wait too long
        img.addEventListener('load', () => resolve(), { once: true });
        img.addEventListener('error', () => resolve(), { once: true });
        
        // Timeout fallback - just start loading, don't wait for completion
        setTimeout(() => resolve(), 10);
      });
    }


    // Track if menu was previously visible to detect opening
    let wasVisible = megamenu.classList.contains('header__megamenu_visible');

    // Update products when mega menu becomes visible
    const observer = new MutationObserver(function(mutations) {
      mutations.forEach(function(mutation) {
        if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
          const isVisible = megamenu.classList.contains('header__megamenu_visible');
          
          // Only update when menu transitions from hidden to visible
          if (isVisible && !wasVisible) {
            // Clear any pending updates
            if (updateTimeout) {
              clearTimeout(updateTimeout);
            }
            // Small delay to ensure menu is fully visible
            updateTimeout = setTimeout(function() {
              updateRecentlyViewedProducts(true);
            }, 150);
          }
          
          wasVisible = isVisible;
        }
      });
    });

    // Observe mega menu for class changes
    observer.observe(megamenu, {
      attributes: true,
      attributeFilter: ['class']
    });

    // Also update on page load if menu is already visible (only once)
    if (wasVisible) {
      updateTimeout = setTimeout(function() {
        updateRecentlyViewedProducts(true);
      }, 200);
    }
  }
})();

