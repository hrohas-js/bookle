/**
 * Button Ripple Effect
 * Handles ripple animation on button click
 * If button is hovered, resets to default state before showing ripple
 */

(function() {
  'use strict';

  // Initialize ripple effect on all buttons
  function initButtonRipple() {
    const buttons = document.querySelectorAll('.btn');
    
    buttons.forEach(button => {
      button.addEventListener('click', function(e) {
        handleRippleEffect(this, e);
      });
    });
  }

  /**
   * Handle ripple effect on button click
   * @param {HTMLElement} button - The button element
   * @param {Event} e - Click event
   */
  function handleRippleEffect(button, e) {
    // Get button dimensions and position
    const rect = button.getBoundingClientRect();
    const ripple = button.querySelector('.btn__ripple');
    
    if (!ripple) return;

    // Calculate ripple position (click coordinates relative to button)
    const x = e.clientX - rect.left;
    const y = e.clientY - rect.top;
    
    // Calculate ripple size (diameter should cover the entire button)
    const size = Math.max(rect.width, rect.height) * 2;
    
    // Remove ripple-active class if it exists (cleanup from previous click)
    button.classList.remove('btn--ripple-active');
    
    // Reset ripple styles
    ripple.style.width = size + 'px';
    ripple.style.height = size + 'px';
    ripple.style.left = (x - size / 2) + 'px';
    ripple.style.top = (y - size / 2) + 'px';
    
    // Small delay to ensure the reset is applied before starting animation
    requestAnimationFrame(() => {
      // Add ripple-active class to trigger animation
      button.classList.add('btn--ripple-active');
      
      // Remove the class after animation completes
      setTimeout(() => {
        button.classList.remove('btn--ripple-active');
      }, 600); // Match the animation duration
    });
  }

  // Initialize when DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initButtonRipple);
  } else {
    initButtonRipple();
  }

  // Re-initialize for dynamically added buttons
  window.reinitButtonRipple = initButtonRipple;
})();

