# Button Animation Documentation

## Overview
This document describes the advanced animation effects implemented for the button component in the Bookle theme.

## Features

### 1. Hover Effect - Triangle Fill Animation
When the user hovers over a button, a black triangle emerges from the **bottom-left corner** and gradually fills the entire button area.

**Technical Details:**
- Animation duration: `0.4s`
- Easing: `cubic-bezier(0.4, 0, 0.2, 1)` (smooth acceleration)
- The triangle is created using CSS borders
- Text color transitions to white during the animation
- The effect is reversed when hover ends

### 2. Click Effect - Ripple Animation
When the user clicks a button, a ripple effect emanates from the click position, similar to Material Design ripples.

**Technical Details:**
- Animation duration: `0.6s`
- Easing: `ease-out`
- The ripple expands from scale(0) to scale(4)
- Opacity fades from 0.6 to 0
- Works on both regular and primary button variants

### 3. Smart State Handling
**Important:** If the user clicks the button while hovering:
1. The button **immediately resets** from the hover state to the default state
2. The triangle collapses quickly (`0.15s`)
3. Then the ripple animation plays from the click position

This ensures smooth visual feedback and prevents animation conflicts.

## Implementation

### HTML Structure (Twig)
```twig
{% include 'partials/button.twig' with {
  text: 'Click Me',
  url: '#',
  modifier: 'primary'  // optional
} %}
```

The component automatically renders:
- `.btn__triangle` - for hover animation
- `.btn__text` - the button text
- `.btn__ripple` - for click animation

### CSS Classes
- `.btn` - Base button class
- `.btn_primary` - Primary button variant (inverted colors)
- `.btn--ripple-active` - Applied during click animation

### JavaScript
The `button-ripple.js` script automatically initializes all `.btn` elements on page load.

**For dynamically added buttons:**
```javascript
window.reinitButtonRipple();
```

## Browser Support
- Modern browsers (Chrome, Firefox, Safari, Edge)
- CSS animations and transitions
- CSS custom properties (CSS variables)
- ES6 JavaScript

## Customization

### Animation Speed
Edit `assets/scss/btn.scss`:

```scss
// Hover triangle speed
.btn__triangle {
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

// Ripple animation
@keyframes ripple {
  // Duration controlled in animation property: 0.6s
}
```

### Colors
Colors use CSS custom properties from `variables.scss`:
- `--color-black` - Triangle and text colors
- `--color-white` - Hover text color
- `--color-border` - Border color

### Triangle Size
Adjust the max size in `btn.scss`:

```scss
.btn:hover .btn__triangle {
  border-left-width: 300px;  // Increase for larger buttons
  border-right-width: 300px;
  border-bottom-width: 300px;
}
```

## Files Modified

### Created:
- `/js/button-ripple.js` - Ripple effect logic
- `/BUTTON-ANIMATION.md` - This documentation

### Updated:
- `/views/partials/button.twig` - Added animation elements
- `/assets/scss/btn.scss` - Added animation styles
- `/functions.php` - Enqueued button-ripple.js script

## Testing

1. **Hover Test:** Hover over a button and watch the triangle fill animation
2. **Click Test:** Click a button and observe the ripple effect
3. **Hover + Click Test:** Hover, then click while hovering - the button should reset before showing ripple
4. **Primary Variant Test:** Test with `modifier: 'primary'` buttons

## Notes

- The ripple effect automatically calculates its position based on click coordinates
- The effect works on both `<a>` and `<button>` elements
- Disabled buttons do not show animations
- The z-index layering ensures text stays visible above animations

