/**
 * Toast Notification Handler
 * Обработчик всплывающих уведомлений
 */

(function() {
  'use strict';

  /**
   * Show toast notification
   * @param {string} message - Message text
   * @param {string} type - Type: 'success' or 'error'
   * @param {number} duration - Auto-hide duration in ms (0 = no auto-hide)
   */
  function showToast(message, type = 'success', duration = 5000) {
    if (!message) return;

    // Get or create toast container
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      container.className = 'toast-container';
      document.body.appendChild(container);
    }

    // Create toast element
    const toast = document.createElement('div');
    const toastId = 'toast-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
    toast.id = toastId;
    toast.className = 'toast toast_' + type;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');

    toast.innerHTML = `
      <div class="toast__content">
        <span class="toast__message">${escapeHtml(message)}</span>
        <button 
          class="toast__close" 
          type="button"
          aria-label="Закрыть"
        >
          <span class="toast__close-icon" aria-hidden="true">×</span>
        </button>
      </div>
    `;

    // Add close handler
    const closeBtn = toast.querySelector('.toast__close');
    closeBtn.addEventListener('click', function() {
      hideToast(toast);
    });

    // Add to container
    container.appendChild(toast);

    // Trigger animation
    requestAnimationFrame(function() {
      toast.style.opacity = '1';
      toast.style.transform = 'translateX(0)';
    });

    // Auto-hide if duration is set
    if (duration > 0) {
      setTimeout(function() {
        hideToast(toast);
      }, duration);
    }

    return toast;
  }

  /**
   * Hide toast notification
   * @param {HTMLElement} toast - Toast element
   */
  function hideToast(toast) {
    if (!toast) return;

    toast.classList.add('toast_hiding');
    
    setTimeout(function() {
      if (toast.parentNode) {
        toast.parentNode.removeChild(toast);
      }
      
      // Remove container if empty
      const container = document.getElementById('toast-container');
      if (container && container.children.length === 0) {
        container.remove();
      }
    }, 300);
  }

  /**
   * Escape HTML to prevent XSS
   * @param {string} text - Text to escape
   * @returns {string} Escaped text
   */
  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  // Export to window
  window.showToast = showToast;
  window.hideToast = hideToast;

  // Check for URL parameters and show toast
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
      checkUrlParams();
    });
  } else {
    checkUrlParams();
  }

  /**
   * Check URL parameters for toast messages
   */
  function checkUrlParams() {
    const urlParams = new URLSearchParams(window.location.search);
    const success = urlParams.get('contact_success');
    const error = urlParams.get('contact_error');

    if (success === '1') {
      showToast('Спасибо! Ваше сообщение успешно отправлено. Мы свяжемся с вами в ближайшее время.', 'success');
      // Clean URL
      cleanUrl();
    } else if (error) {
      showToast(decodeURIComponent(error), 'error', 7000);
      // Clean URL
      cleanUrl();
    }
  }

  /**
   * Clean URL from toast parameters
   */
  function cleanUrl() {
    const url = new URL(window.location);
    url.searchParams.delete('contact_success');
    url.searchParams.delete('contact_error');
    window.history.replaceState({}, '', url);
  }
})();

