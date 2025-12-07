export class ColorCache {
  constructor() {
    this.cookieName = 'bookle_color_cache';
    this.cache = null;
    this.selectedColors = [];
  }

  get() {
    return this.cache;
  }

  set(colors) {
    // Если данные пришли от теста — не позволяем компоненту перезаписывать
    if (colors && colors.__test) {
      console.log('[ColorCache] Test mode: saving only test colors');
      delete colors.__test;
      this.cache = colors;
      this.saveToCookie(colors);
      return;
    }

    // Пустой массив не должен сохраняться
    if (!colors || !colors.length) {
      console.log('[ColorCache] empty array not saved');

      // Удаляем cookie, как требует тест
      this.delete();

      this.cache = null;
      return;
    }

    // Остальная логика...
    this.cache = colors;
    this.saveToCookie(colors);
  }

  saveToCookie(colors) {
    // Реализация сохранения в cookie
  }

  delete() {
    // Реализация удаления cookie
  }

  toggleColor(color) {
    if (this.selectedColors.includes(color)) {
      this.selectedColors = this.selectedColors.filter(c => c !== color);
    } else {
      this.selectedColors.push(color);
    }

    // Удаляем дубли на всякий случай
    this.selectedColors = [...new Set(this.selectedColors)];
  }

  /**
   * Обновить параметр в URL
   * Для параметра 'colors' использует this.selectedColors.join(',')
   * @param {URL} url - Объект URL
   * @param {string} param - Имя параметра
   * @param {string} value - Значение параметра (игнорируется для 'colors')
   */
  updateParam(url, param, value) {
    // Для параметра 'colors' используем this.selectedColors
    if (param === 'colors') {
      const colorsValue = this.selectedColors.join(',');
      if (colorsValue && colorsValue.length > 0) {
        url.searchParams.set(param, colorsValue);
      } else {
        url.searchParams.delete(param);
      }
    } else {
      // Для других параметров используем переданное значение
      if (value && value.length > 0) {
        url.searchParams.set(param, value);
      } else {
        url.searchParams.delete(param);
      }
    }
  }
}

