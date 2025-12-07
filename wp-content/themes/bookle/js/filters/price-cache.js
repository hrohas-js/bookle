/**
 * Price Cache Manager
 * Управление кешированием ценовых диапазонов в хеш-таблице и cookies
 */

(function() {
  'use strict';

  class PriceCacheManager {
    constructor() {
      this.cookieName = 'bookle_price_cache';
      this.cookieExpiryDays = 1;
      this.cache = new Map(); // Хеш-таблица для хранения цен
      this.currentKey = null; // Текущий ключ кеша
      
      // Загружаем данные из cookies при инициализации
      this.loadFromCookies();
    }

    /**
     * Генерирует ключ для кеша на основе массива ID категорий
     * @param {Array<number>} categoryIds - Массив ID категорий
     * @returns {string} Ключ для кеша
     */
    generateCacheKey(categoryIds) {
      // Сортируем ID для консистентности
      const sortedIds = [...categoryIds].sort((a, b) => a - b);
      return sortedIds.length > 0 ? sortedIds.join(',') : 'all';
    }

    /**
     * Получить ценовой диапазон из кеша
     * @param {Array<number>} categoryIds - Массив ID категорий
     * @returns {Object|null} Объект с min и max или null если не найдено
     */
    get(categoryIds) {
      const key = this.generateCacheKey(categoryIds);
      return this.cache.get(key) || null;
    }

    /**
     * Сохранить ценовой диапазон в кеш
     * @param {Array<number>} categoryIds - Массив ID категорий
     * @param {Object} priceRange - Объект с min и max
     */
    set(categoryIds, priceRange) {
      const key = this.generateCacheKey(categoryIds);
      this.currentKey = key; // Сохраняем текущий ключ
      
      // Валидация данных
      if (!priceRange || typeof priceRange.min === 'undefined' || typeof priceRange.max === 'undefined') {
        console.warn('PriceCache: Попытка сохранить невалидные данные', priceRange);
        return;
      }

      // Сохраняем в хеш-таблицу
      this.cache.set(key, {
        min: parseInt(priceRange.min, 10),
        max: parseInt(priceRange.max, 10),
        timestamp: Date.now()
      });

      // Сохраняем в cookies
      this.saveToCookies();
    }

    /**
     * Проверить, есть ли данные в кеше
     * @param {Array<number>} categoryIds - Массив ID категорий
     * @returns {boolean}
     */
    has(categoryIds) {
      const key = this.generateCacheKey(categoryIds);
      return this.cache.has(key);
    }

    /**
     * Очистить весь кеш
     */
    clear() {
      this.cache.clear();
      this.deleteCookies();
    }

    /**
     * Сохранить кеш в cookies
     */
    saveToCookies() {
      try {
        // Конвертируем Map в объект для JSON
        const cacheObject = {};
        this.cache.forEach((value, key) => {
          cacheObject[key] = value;
        });

        const data = {
          cache: cacheObject,
          timestamp: Date.now(),
          version: '1.0'
        };

        const jsonString = JSON.stringify(data);
        
        // Устанавливаем cookie с сроком действия 1 день
        const expiryDate = new Date();
        expiryDate.setTime(expiryDate.getTime() + (this.cookieExpiryDays * 24 * 60 * 60 * 1000));
        
        document.cookie = `${this.cookieName}=${encodeURIComponent(jsonString)}; expires=${expiryDate.toUTCString()}; path=/; SameSite=Lax`;
        
        console.log('PriceCache: Данные сохранены в cookies', {
          entries: this.cache.size,
          timestamp: new Date(data.timestamp).toLocaleString()
        });
      } catch (error) {
        console.error('PriceCache: Ошибка при сохранении в cookies', error);
      }
    }

    /**
     * Загрузить кеш из cookies
     */
    loadFromCookies() {
      try {
        const cookies = document.cookie.split(';');
        let cookieData = null;

        for (let cookie of cookies) {
          cookie = cookie.trim();
          if (cookie.startsWith(this.cookieName + '=')) {
            const cookieValue = cookie.substring(this.cookieName.length + 1);
            cookieData = JSON.parse(decodeURIComponent(cookieValue));
            break;
          }
        }

        if (!cookieData || !cookieData.cache) {
          console.log('PriceCache: Cookies не найдены или пусты');
          return;
        }

        // Проверяем срок действия (1 день)
        const now = Date.now();
        const cookieAge = now - cookieData.timestamp;
        const maxAge = this.cookieExpiryDays * 24 * 60 * 60 * 1000;

        if (cookieAge > maxAge) {
          console.log('PriceCache: Cookies устарели, очищаем кеш');
          this.clear();
          return;
        }

        // Загружаем данные в хеш-таблицу
        let loadedCount = 0;
        for (const [key, value] of Object.entries(cookieData.cache)) {
          // Валидация данных перед загрузкой
          if (value && typeof value.min !== 'undefined' && typeof value.max !== 'undefined') {
            this.cache.set(key, {
              min: parseInt(value.min, 10),
              max: parseInt(value.max, 10),
              timestamp: value.timestamp || cookieData.timestamp
            });
            loadedCount++;
          }
        }

        console.log('PriceCache: Загружено из cookies', {
          entries: loadedCount,
          age: Math.round(cookieAge / (60 * 60 * 1000)) + ' часов назад'
        });
      } catch (error) {
        console.error('PriceCache: Ошибка при загрузке из cookies', error);
        // Очищаем поврежденные cookies
        this.deleteCookies();
      }
    }

    /**
     * Удалить cookies
     */
    deleteCookies() {
      document.cookie = `${this.cookieName}=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;`;
    }

    /**
     * Получить статистику кеша
     * @returns {Object} Статистика кеша
     */
    getStats() {
      return {
        size: this.cache.size,
        keys: Array.from(this.cache.keys()),
        hasCookies: this.hasCookies()
      };
    }

    /**
     * Проверить наличие cookies
     * @returns {boolean}
     */
    hasCookies() {
      return document.cookie.indexOf(this.cookieName + '=') !== -1;
    }

    /**
     * Invalidate current combination cache
     * Used when category/color filters change
     */
    invalidateCurrentCombination() {
      const key = this.currentKey;
      if (!key) return;
      this.cache.delete(key);
      this._save();
    }

    /**
     * Save cache to cookies (internal method)
     */
    _save() {
      this.saveToCookies();
    }
  }

  // Создаем глобальный экземпляр
  window.priceCacheManager = new PriceCacheManager();

  // Экспортируем для использования в других модулях
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = PriceCacheManager;
  }
})();

