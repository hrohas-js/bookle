/**
 * Input & Textarea Validation
 * Handles client-side validation for input and textarea fields
 * Supports: email, phone (tel), text inputs, and textarea
 * Security: Sanitizes input to prevent XSS attacks
 */

(function() {
  'use strict';

  // Validation patterns
  const patterns = {
    email: /^[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}$/i,
    tel: /^[\d\s\+\-\(\)]+$/,
    text: /^.+$/
  };

  // Error messages
  const errorMessages = {
    email: 'Введите корректный email адрес',
    tel: 'Введите корректный номер телефона',
    text: 'Поле не может быть пустым',
    textarea: 'Поле не может быть пустым',
    required: 'Это поле обязательно для заполнения',
    pattern: 'Неверный формат данных',
    minlength: 'Текст слишком короткий',
    maxlength: 'Текст слишком длинный'
  };

  /**
   * Sanitize input value to prevent XSS
   * @param {string} value - Input value
   * @returns {string} Sanitized value
   */
  function sanitizeInput(value) {
    if (typeof value !== 'string') return '';
    
    // Remove potentially dangerous characters
    return value
      .replace(/[<>]/g, '') // Remove < and >
      .trim();
  }

  /**
   * Validate email address
   * @param {string} email - Email to validate
   * @returns {boolean} Is valid
   */
  function validateEmail(email) {
    if (!email) return false;
    return patterns.email.test(email);
  }

  /**
   * Validate phone number
   * @param {string} phone - Phone to validate
   * @returns {boolean} Is valid
   */
  function validatePhone(phone) {
    if (!phone) return false;
    // Remove spaces, dashes, parentheses for validation
    const cleaned = phone.replace(/[\s\-\(\)]/g, '');
    // Check if contains only digits and + at the start
    return /^\+?\d{10,15}$/.test(cleaned) && patterns.tel.test(phone);
  }

  /**
   * Validate text input
   * @param {string} text - Text to validate
   * @returns {boolean} Is valid
   */
  function validateText(text) {
    if (!text) return false;
    return text.trim().length > 0;
  }

  /**
   * Validate textarea
   * @param {string} text - Text to validate
   * @param {HTMLElement} textarea - Textarea element
   * @returns {boolean} Is valid
   */
  function validateTextarea(text, textarea) {
    if (!text) return false;
    
    const trimmed = text.trim();
    if (trimmed.length === 0) return false;
    
    // Check minlength
    const minlength = textarea.getAttribute('minlength');
    if (minlength && trimmed.length < parseInt(minlength, 10)) {
      return false;
    }
    
    // Check maxlength
    const maxlength = textarea.getAttribute('maxlength');
    if (maxlength && trimmed.length > parseInt(maxlength, 10)) {
      return false;
    }
    
    return true;
  }

  /**
   * Get validation function based on input type or element tag
   * @param {string} type - Input type or element tagName
   * @param {HTMLElement} element - Input or textarea element
   * @returns {Function} Validation function
   */
  function getValidator(type, element) {
    // Check if it's a textarea
    if (element && element.tagName === 'TEXTAREA') {
      return (value) => validateTextarea(value, element);
    }
    
    switch (type) {
      case 'email':
        return validateEmail;
      case 'tel':
        return validatePhone;
      case 'text':
      default:
        return validateText;
    }
  }

  /**
   * Get error message based on input type and validation state
   * @param {HTMLElement} input - Input or textarea element
   * @param {boolean} isValid - Validation result
   * @returns {string} Error message
   */
  function getErrorMessage(input, isValid) {
    if (isValid) return '';
    
    const isTextarea = input.tagName === 'TEXTAREA';
    const type = isTextarea ? 'textarea' : (input.type || 'text');
    const isRequired = input.hasAttribute('required');
    const value = input.value.trim();
    
    if (!value && isRequired) {
      return errorMessages.required;
    }
    
    // Check minlength for textarea
    if (isTextarea) {
      const minlength = input.getAttribute('minlength');
      if (minlength && value.length < parseInt(minlength, 10)) {
        return errorMessages.minlength;
      }
      
      // Check maxlength for textarea
      const maxlength = input.getAttribute('maxlength');
      if (maxlength && value.length > parseInt(maxlength, 10)) {
        return errorMessages.maxlength;
      }
    }
    
    return errorMessages[type] || errorMessages.pattern;
  }

  /**
   * Show error message
   * @param {HTMLElement} input - Input or textarea element
   * @param {string} message - Error message
   */
  function showError(input, message) {
    const isTextarea = input.tagName === 'TEXTAREA';
    const wrapper = input.closest(isTextarea ? '.textarea-wrapper' : '.input-wrapper');
    if (!wrapper) return;

    // Remove existing error
    removeError(input);

    // Add error class
    wrapper.classList.add(isTextarea ? 'textarea-wrapper_error' : 'input-wrapper_error');
    input.setAttribute('aria-invalid', 'true');

    // Create or update error message
    const errorId = input.id + '-error';
    let errorElement = document.getElementById(errorId);
    
    if (!errorElement) {
      errorElement = document.createElement('span');
      errorElement.className = isTextarea ? 'textarea__error' : 'input__error';
      errorElement.id = errorId;
      errorElement.setAttribute('role', 'alert');
      
      const fieldWrapper = input.closest(isTextarea ? '.textarea__field-wrapper' : '.input__field-wrapper');
      if (fieldWrapper) {
        fieldWrapper.appendChild(errorElement);
      }
    }
    
    errorElement.textContent = message;
    input.setAttribute('aria-describedby', errorId);
  }

  /**
   * Remove error message
   * @param {HTMLElement} input - Input or textarea element
   */
  function removeError(input) {
    const isTextarea = input.tagName === 'TEXTAREA';
    const wrapper = input.closest(isTextarea ? '.textarea-wrapper' : '.input-wrapper');
    if (!wrapper) return;

    wrapper.classList.remove(isTextarea ? 'textarea-wrapper_error' : 'input-wrapper_error');
    input.setAttribute('aria-invalid', 'false');

    const errorId = input.id + '-error';
    const errorElement = document.getElementById(errorId);
    
    if (errorElement) {
      errorElement.remove();
    }
    
    input.removeAttribute('aria-describedby');
  }

  /**
   * Validate input or textarea field
   * @param {HTMLElement} input - Input or textarea element
   * @returns {boolean} Is valid
   */
  function validateInput(input) {
    const isTextarea = input.tagName === 'TEXTAREA';
    const type = isTextarea ? 'textarea' : (input.type || 'text');
    const value = sanitizeInput(input.value);
    const isRequired = input.hasAttribute('required');
    
    // If not required and empty, it's valid
    if (!isRequired && !value) {
      removeError(input);
      return true;
    }
    
    // Get validator function
    const validator = getValidator(type, input);
    const isValid = validator(value);
    
    // Show or remove error
    if (isValid) {
      removeError(input);
    } else {
      const errorMessage = getErrorMessage(input, isValid);
      showError(input, errorMessage);
    }
    
    return isValid;
  }

  /**
   * Handle input event (real-time validation)
   * @param {Event} e - Input event
   */
  function handleInput(e) {
    const input = e.target;
    
    // Only validate if field has been touched (user has interacted)
    if (input.dataset.touched !== 'true') {
      return;
    }
    
    validateInput(input);
  }

  /**
   * Handle blur event (validate on blur)
   * @param {Event} e - Blur event
   */
  function handleBlur(e) {
    const input = e.target;
    // Only validate on blur if form has been submitted or field has been touched
    if (input.form && input.form.dataset.submitted !== 'true' && input.dataset.touched !== 'true') {
      return;
    }
    input.dataset.touched = 'true';
    validateInput(input);
  }

  /**
   * Handle invalid event (HTML5 validation)
   * @param {Event} e - Invalid event
   */
  function handleInvalid(e) {
    e.preventDefault();
    const input = e.target;
    // Only validate if form has been submitted
    if (input.form && input.form.dataset.submitted !== 'true') {
      return;
    }
    input.dataset.touched = 'true';
    validateInput(input);
  }

  /**
   * Initialize validation for all input and textarea fields
   */
  function initInputValidation() {
    // Initialize input fields
    const inputs = document.querySelectorAll('.input-wrapper .input');
    
    inputs.forEach(input => {
      // Skip if already initialized
      if (input.dataset.validated === 'true') {
        return;
      }
      
      input.dataset.validated = 'true';
      
      // Add event listeners
      input.addEventListener('input', handleInput);
      input.addEventListener('blur', handleBlur);
      input.addEventListener('invalid', handleInvalid);
    });
    
    // Initialize textarea fields
    const textareas = document.querySelectorAll('.textarea-wrapper .textarea');
    
    textareas.forEach(textarea => {
      // Skip if already initialized
      if (textarea.dataset.validated === 'true') {
        return;
      }
      
      textarea.dataset.validated = 'true';
      
      // Add event listeners
      textarea.addEventListener('input', handleInput);
      textarea.addEventListener('blur', handleBlur);
      textarea.addEventListener('invalid', handleInvalid);
    });
  }

  /**
   * Validate form before submission
   * @param {HTMLFormElement} form - Form element
   * @returns {boolean} Is valid
   */
  function validateForm(form) {
    // Mark form as submitted to enable validation
    form.dataset.submitted = 'true';
    
    const inputs = form.querySelectorAll('.input-wrapper .input[required], .textarea-wrapper .textarea[required]');
    let isValid = true;
    
    inputs.forEach(input => {
      input.dataset.touched = 'true';
      if (!validateInput(input)) {
        isValid = false;
      }
    });
    
    return isValid;
  }

  // Initialize when DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initInputValidation);
  } else {
    initInputValidation();
  }

  // Re-initialize for dynamically added inputs
  window.reinitInputValidation = initInputValidation;

  // Export validation function for form submission
  window.validateInputForm = validateForm;

  // Export individual validation function
  window.validateInputField = validateInput;
})();

