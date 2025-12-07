/**
 * Contact Form Handler
 * Обработчик формы обратной связи
 */

(function() {
  'use strict';

  /**
   * Initialize contact form
   */
  function initContactForm() {
    const forms = document.querySelectorAll('.contact-form__form');
    
    forms.forEach(form => {
      // Skip if already initialized
      if (form.dataset.initialized === 'true') {
        return;
      }
      
      form.dataset.initialized = 'true';
      
      // Handle form submission
      form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Add class to form to enable CSS validation styles
        form.classList.add('form-submitted');
        
        // Check checkbox
        const checkbox = form.querySelector('#contact-privacy');
        if (!checkbox || !checkbox.checked) {
          // Show error for checkbox
          const checkboxWrapper = form.querySelector('.contact-form__checkbox-wrapper');
          const checkboxContent = form.querySelector('.contact-form__checkbox-content');
          if (checkboxWrapper && checkboxContent) {
            checkboxWrapper.classList.add('contact-form__checkbox-wrapper_error');
            
            // Create or show error message
            let errorMsg = checkboxContent.querySelector('.contact-form__checkbox-error');
            if (!errorMsg) {
              errorMsg = document.createElement('span');
              errorMsg.className = 'contact-form__checkbox-error';
              errorMsg.textContent = 'Необходимо согласиться с политикой конфиденциальности';
              checkboxContent.appendChild(errorMsg);
            }
            errorMsg.style.display = 'block';
          }
          
          // Scroll to checkbox
          if (checkboxWrapper) {
            checkboxWrapper.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
          return false;
        } else {
          // Remove error if checkbox is checked
          const checkboxWrapper = form.querySelector('.contact-form__checkbox-wrapper');
          const checkboxContent = form.querySelector('.contact-form__checkbox-content');
          if (checkboxWrapper && checkboxContent) {
            checkboxWrapper.classList.remove('contact-form__checkbox-wrapper_error');
            const errorMsg = checkboxContent.querySelector('.contact-form__checkbox-error');
            if (errorMsg) {
              errorMsg.style.display = 'none';
            }
          }
        }
        
        // Validate form using the validation function
        if (window.validateInputForm && typeof window.validateInputForm === 'function') {
          const isValid = window.validateInputForm(form);
          
          if (!isValid) {
            // Scroll to first error
            const firstError = form.querySelector('.input-wrapper_error, .textarea-wrapper_error');
            if (firstError) {
              firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            return false;
          }
        }
        
        // If validation passed, submit the form
        form.submit();
      });
      
      // Remove checkbox error when checkbox is checked
      const checkbox = form.querySelector('#contact-privacy');
      if (checkbox) {
        checkbox.addEventListener('change', function() {
          if (this.checked) {
            const checkboxWrapper = form.querySelector('.contact-form__checkbox-wrapper');
            const checkboxContent = form.querySelector('.contact-form__checkbox-content');
            if (checkboxWrapper && checkboxContent) {
              checkboxWrapper.classList.remove('contact-form__checkbox-wrapper_error');
              const errorMsg = checkboxContent.querySelector('.contact-form__checkbox-error');
              if (errorMsg) {
                errorMsg.style.display = 'none';
              }
            }
          }
        });
      }
    });
  }

  // Initialize when DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initContactForm);
  } else {
    initContactForm();
  }
  
  // Инициализируем lazy-image для изображения в форме контактов
  // Используем небольшую задержку, чтобы убедиться, что все изображения в DOM
  function initContactFormLazyImage() {
    setTimeout(() => {
      if (window.WBFF_LazyImage && typeof window.WBFF_LazyImage.reInit === 'function') {
        window.WBFF_LazyImage.reInit();
      } else if (window.WBFF_LazyImage && typeof window.WBFF_LazyImage.init === 'function') {
        window.WBFF_LazyImage.init();
      }
    }, 100);
  }
  
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initContactFormLazyImage);
  } else {
    initContactFormLazyImage();
  }

  // Re-initialize for dynamically added forms
  window.reinitContactForm = initContactForm;
})();

