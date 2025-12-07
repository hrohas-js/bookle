/**
 * Newsletter Form Handler
 * Обработчик формы подписки на новости с валидацией
 */

(function() {
  'use strict';

  /**
   * Initialize newsletter form
   */
  function initNewsletterForm() {
    const forms = document.querySelectorAll('[data-newsletter-form]');
    
    forms.forEach(form => {
      // Skip if already initialized
      if (form.dataset.initialized === 'true') {
        return;
      }
      
      form.dataset.initialized = 'true';
      
      // Get email input
      const emailInput = form.querySelector('input[type="email"]');
      if (!emailInput) {
        return;
      }
      
      // Handle form submission
      form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Add class to form to enable CSS validation styles
        form.classList.add('form-submitted');
        
        // Validate form using input-validation.js
        if (typeof window.validateInputForm === 'function') {
          const isValid = window.validateInputForm(form);
          
          if (!isValid) {
            // Scroll to first error
            const firstError = form.querySelector('.input-wrapper_error, .textarea-wrapper_error');
            if (firstError) {
              firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            return false;
          }
        } else {
          // Fallback validation if input-validation.js is not loaded
          const emailValue = emailInput.value.trim();
          if (!emailValue || !isValidEmail(emailValue)) {
            showError(emailInput, 'Введите корректный email адрес');
            emailInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return false;
          }
        }
        
        // Form is valid, submit it
        submitNewsletterForm(form, emailInput.value.trim());
      });
    });
  }

  /**
   * Simple email validation (fallback)
   * @param {string} email - Email to validate
   * @returns {boolean} Is valid
   */
  function isValidEmail(email) {
    const pattern = /^[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}$/i;
    return pattern.test(email);
  }

  /**
   * Show error message (fallback)
   * @param {HTMLElement} input - Input element
   * @param {string} message - Error message
   */
  function showError(input, message) {
    const wrapper = input.closest('.input-wrapper');
    if (!wrapper) return;

    wrapper.classList.add('input-wrapper_error');
    input.setAttribute('aria-invalid', 'true');

    const errorId = input.id + '-error';
    let errorElement = document.getElementById(errorId);
    
    if (!errorElement) {
      errorElement = document.createElement('span');
      errorElement.className = 'input__error';
      errorElement.id = errorId;
      errorElement.setAttribute('role', 'alert');
      
      const fieldWrapper = input.closest('.input__field-wrapper');
      if (fieldWrapper) {
        fieldWrapper.appendChild(errorElement);
      }
    }
    
    errorElement.textContent = message;
    input.setAttribute('aria-describedby', errorId);
  }

  /**
   * Submit newsletter form
   * @param {HTMLFormElement} form - Form element
   * @param {string} email - Email address
   */
  function submitNewsletterForm(form, email) {
    // Disable submit button
    const submitButton = form.querySelector('button[type="submit"]');
    const originalText = submitButton ? submitButton.textContent : 'Подписаться';
    
    if (submitButton) {
      submitButton.disabled = true;
      submitButton.textContent = 'Отправка...';
      submitButton.dataset.originalText = originalText;
    }

    // Get form data
    const formData = new FormData(form);
    formData.append('action', 'newsletter_subscribe');

    // Get AJAX URL
    const ajaxUrl = form.dataset.ajaxUrl || (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php');

    // Send AJAX request
    fetch(ajaxUrl, {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        showSuccessMessage(form, data.data.message || 'Спасибо за подписку!');
        form.reset();
        form.classList.remove('form-submitted');
        
        // Remove errors
        const errorWrappers = form.querySelectorAll('.input-wrapper_error');
        errorWrappers.forEach(wrapper => {
          wrapper.classList.remove('input-wrapper_error');
        });
        const errorMessages = form.querySelectorAll('.input__error');
        errorMessages.forEach(msg => msg.remove());
      } else {
        showErrorMessage(form, data.data.message || 'Ошибка при подписке. Попробуйте позже.');
      }
    })
    .catch(error => {
      console.error('Newsletter form error:', error);
      showErrorMessage(form, 'Ошибка при отправке. Попробуйте позже.');
    })
    .finally(() => {
      if (submitButton) {
        submitButton.disabled = false;
        submitButton.textContent = originalText;
      }
    });
  }

  /**
   * Show success message
   * @param {HTMLFormElement} form - Form element
   * @param {string} message - Success message
   */
  function showSuccessMessage(form, message) {
    // Remove existing messages
    const existingMessage = form.querySelector('.newsletter-form__message');
    if (existingMessage) {
      existingMessage.remove();
    }

    // Create success message
    const messageElement = document.createElement('div');
    messageElement.className = 'newsletter-form__message newsletter-form__message_success';
    messageElement.textContent = message;
    form.insertBefore(messageElement, form.firstChild);

    // Remove message after 5 seconds
    setTimeout(() => {
      messageElement.remove();
    }, 5000);
  }

  /**
   * Show error message
   * @param {HTMLFormElement} form - Form element
   * @param {string} message - Error message
   */
  function showErrorMessage(form, message) {
    // Remove existing messages
    const existingMessage = form.querySelector('.newsletter-form__message');
    if (existingMessage) {
      existingMessage.remove();
    }

    // Create error message
    const messageElement = document.createElement('div');
    messageElement.className = 'newsletter-form__message newsletter-form__message_error';
    messageElement.textContent = message;
    form.insertBefore(messageElement, form.firstChild);

    // Remove message after 5 seconds
    setTimeout(() => {
      messageElement.remove();
    }, 5000);
  }

  // Initialize when DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNewsletterForm);
  } else {
    initNewsletterForm();
  }

  // Re-initialize for dynamically added forms
  window.reinitNewsletterForm = initNewsletterForm;
})();

