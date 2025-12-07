export function normalizeHex(hex) {
  if (!hex) return null;

  // Приводим к виду #RRGGBB
  hex = hex.trim();

  // Укораченный формат (#ABC)
  if (/^#([0-9A-Fa-f]{3})$/.test(hex)) {
    const r = hex[1];
    const g = hex[2];
    const b = hex[3];
    hex = `#${r}${r}${g}${g}${b}${b}`;
  }

  // Полный формат (#AABBCC)
  if (/^#([0-9A-Fa-f]{6})$/.test(hex)) {
    return hex.toUpperCase();
  }

  return null;
}

/**
 * Конвертировать цвет в hex формат
 * Поддерживает rgb(r, g, b) → #RRGGBB
 * @param {string} color - Цвет в любом формате (hex, rgb)
 * @returns {string|null} Hex цвет в формате #RRGGBB или null
 */
export function toHex(color) {
  if (!color) return null;

  // rgb(r, g, b)
  const rgbMatch = color.match(/^rgb\((\d+),\s*(\d+),\s*(\d+)\)$/);
  if (rgbMatch) {
    const r = parseInt(rgbMatch[1]).toString(16).padStart(2, '0');
    const g = parseInt(rgbMatch[2]).toString(16).padStart(2, '0');
    const b = parseInt(rgbMatch[3]).toString(16).padStart(2, '0');
    return `#${r}${g}${b}`.toUpperCase();
  }

  // Если уже hex, нормализуем и возвращаем
  if (color.startsWith('#')) {
    return normalizeHex(color);
  }

  return color.toUpperCase();
}

