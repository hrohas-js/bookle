/**
 * Custom Range Slider
 * Кастомный слайдер диапазона цен
 * 
 * @class CustomRangeSlider
 */
class CustomRangeSlider {
  constructor(element, options = {}) {
    this.element = element;
    this.options = {
      start: options.start || [0, 100],
      connect: options.connect !== false, // По умолчанию true
      range: options.range || { min: 0, max: 100 },
      step: options.step || 1,
      tooltips: options.tooltips || false,
      format: options.format || {
        to: (value) => value,
        from: (value) => Number(value)
      },
      ...options
    };
    
    this.handles = [];
    this.connect = null;
    this.isDragging = false;
    this.activeHandle = null;
    this.startX = 0;
    this.startValue = 0;
    this.currentValues = [...this.options.start];
    
    // Привязываем обработчики к экземпляру для корректного removeEventListener
    this.onHandleMove = this.onHandleMove.bind(this);
    this.onHandleEnd = this.onHandleEnd.bind(this);
    this.onTrackClick = this.onTrackClick.bind(this);
    
    // Валидация опций
    this.validateOptions();
    
    // Инициализация
    this.init();
  }
  
  validateOptions() {
    // Валидация диапазона
    if (this.options.range.min >= this.options.range.max) {
      console.warn('CustomRangeSlider: min >= max, используем значения по умолчанию');
      this.options.range = { min: 0, max: 100 };
    }
    
    // Валидация start значений
    if (!Array.isArray(this.options.start) || this.options.start.length !== 2) {
      console.warn('CustomRangeSlider: start должен быть массивом из 2 элементов');
      this.options.start = [this.options.range.min, this.options.range.max];
    }
    
    // Убеждаемся, что start значения в диапазоне
    this.options.start[0] = Math.max(
      this.options.range.min,
      Math.min(this.options.start[0], this.options.range.max)
    );
    this.options.start[1] = Math.max(
      this.options.range.min,
      Math.min(this.options.start[1], this.options.range.max)
    );
    
    // Убеждаемся, что min < max
    if (this.options.start[0] >= this.options.start[1]) {
      const midPoint = (this.options.range.min + this.options.range.max) / 2;
      this.options.start[0] = Math.max(
        this.options.range.min,
        Math.min(midPoint - (this.options.range.max - this.options.range.min) * 0.1, this.options.range.max)
      );
      this.options.start[1] = Math.min(
        this.options.range.max,
        Math.max(midPoint + (this.options.range.max - this.options.range.min) * 0.1, this.options.range.min)
      );
    }
    
    this.currentValues = [...this.options.start];
  }
  
  init() {
    // Очищаем элемент
    this.element.innerHTML = '';
    this.element.classList.add('custom-range-slider');
    
    // Создаем структуру
    this.createStructure();
    
    // Устанавливаем начальные значения
    this.set(this.options.start, false);
    
    // Добавляем обработчики событий
    this.attachEvents();
    
    // Сохраняем ссылку на экземпляр
    this.element.customRangeSlider = this;
  }
  
  createStructure() {
    // Базовый контейнер
    const base = document.createElement('div');
    base.className = 'custom-range-slider__base';
    this.base = base;
    
    // Connect (заполненная часть)
    if (this.options.connect) {
      this.connect = document.createElement('div');
      this.connect.className = 'custom-range-slider__connect';
      base.appendChild(this.connect);
    }
    
    // Origin для минимального значения
    const originMin = document.createElement('div');
    originMin.className = 'custom-range-slider__origin';
    originMin.dataset.handleIndex = '0';
    const handleMin = this.createHandle(0);
    originMin.appendChild(handleMin);
    this.handles.push({ element: handleMin, origin: originMin, index: 0 });
    base.appendChild(originMin);
    
    // Origin для максимального значения
    const originMax = document.createElement('div');
    originMax.className = 'custom-range-slider__origin';
    originMax.dataset.handleIndex = '1';
    const handleMax = this.createHandle(1);
    originMax.appendChild(handleMax);
    this.handles.push({ element: handleMax, origin: originMax, index: 1 });
    base.appendChild(originMax);
    
    this.element.appendChild(base);
  }
  
  createHandle(index) {
    const handle = document.createElement('div');
    handle.className = 'custom-range-slider__handle';
    handle.dataset.handleIndex = index;
    handle.setAttribute('role', 'slider');
    handle.setAttribute('tabindex', '0');
    handle.setAttribute('aria-valuemin', this.options.range.min);
    handle.setAttribute('aria-valuemax', this.options.range.max);
    return handle;
  }
  
  attachEvents() {
    // Обработчики для каждой ручки
    this.handles.forEach(({ element, index }) => {
      // Mouse events
      element.addEventListener('mousedown', (e) => this.onHandleStart(e, index));
      
      // Touch events
      element.addEventListener('touchstart', (e) => this.onHandleStart(e, index), { passive: false });
      
      // Keyboard events
      element.addEventListener('keydown', (e) => this.onHandleKeyDown(e, index));
    });
    
    // Глобальные обработчики для отслеживания движения
    document.addEventListener('mousemove', this.onHandleMove);
    document.addEventListener('mouseup', this.onHandleEnd);
    document.addEventListener('touchmove', this.onHandleMove, { passive: false });
    document.addEventListener('touchend', this.onHandleEnd);
    
    // Обработчик клика по контейнеру
    this.element.addEventListener('mousedown', this.onTrackClick);
    this.element.addEventListener('touchstart', this.onTrackClick, { passive: false });
  }
  
  onTrackClick(e) {
    // stopPropagation в onHandleStart предотвращает попадание сюда при клике на ручку
    // Но на всякий случай проверим
    if (e.target.closest('.custom-range-slider__handle')) return;
    
    // Если базовый элемент уже уничтожен (после destroy / AJAX), выходим
    if (!this.base) return;
    
    e.preventDefault();
    
    const clientX = e.touches ? e.touches[0].clientX : e.clientX;
    const rect = this.base.getBoundingClientRect();
    const width = rect.width;
    
    // Если ширина 0 (элемент скрыт), выходим
    if (width === 0) return;
    
    // Вычисляем клик относительно базы
    let clickX = clientX - rect.left;
    
    // Ограничиваем в пределах [0, width]
    clickX = Math.max(0, Math.min(width, clickX));
    
    // Вычисляем значение клика
    const percent = Math.max(0, Math.min(100, (clickX / width) * 100));
    const range = this.options.range.max - this.options.range.min;
    let clickValue = this.options.range.min + (percent / 100) * range;
    
    // Применяем step
    clickValue = Math.round(clickValue / this.options.step) * this.options.step;
    
    // Определяем, какая ручка ближе
    const dist0 = Math.abs(clickValue - this.currentValues[0]);
    const dist1 = Math.abs(clickValue - this.currentValues[1]);
    
    const targetHandleIndex = dist0 <= dist1 ? 0 : 1;
    
    // Проверяем ограничения (чтобы ползунки не пересекались)
    if (targetHandleIndex === 0) {
      // Двигаем левый ползунок, он не должен быть больше правого
      if (clickValue >= this.currentValues[1]) {
        clickValue = this.currentValues[1] - this.options.step;
      }
    } else {
      // Двигаем правый ползунок, он не должен быть меньше левого
      if (clickValue <= this.currentValues[0]) {
        clickValue = this.currentValues[0] + this.options.step;
      }
    }
    
    // Обновляем значение
    this.currentValues[targetHandleIndex] = clickValue;
    this.updateUI();
    
    // Вызываем события
    this.fireEvent('start', this.currentValues, targetHandleIndex);
    this.fireEvent('update', this.currentValues, targetHandleIndex);
    this.fireEvent('set', this.currentValues, targetHandleIndex);
    
    // Анимируем нажатие (опционально)
    const handle = this.handles[targetHandleIndex].element;
    handle.classList.add('custom-range-slider__handle--active');
    setTimeout(() => handle.classList.remove('custom-range-slider__handle--active'), 200);
  }
  
  onHandleStart(e, index) {
    e.preventDefault();
    e.stopPropagation();
    
    this.isDragging = true;
    this.activeHandle = index;
    
    const clientX = e.touches ? e.touches[0].clientX : e.clientX;
    this.startX = clientX;
    this.startValue = this.currentValues[index];
    
    this.handles[index].element.classList.add('custom-range-slider__handle--active');
    this.handles[index].element.focus();
    
    this.fireEvent('start', this.currentValues, index);
  }
  
  onHandleMove(e) {
    if (!this.isDragging || this.activeHandle === null) return;
    
    // Если базовый элемент уже уничтожен (например, после AJAX и destroy), выходим
    if (!this.base) return;
    
    e.preventDefault();
    
    const clientX = e.touches ? e.touches[0].clientX : e.clientX;
    const deltaX = clientX - this.startX;
    const rect = this.base.getBoundingClientRect();
    const width = rect.width;
    
    // Вычисляем изменение в процентах
    const deltaPercent = (deltaX / width) * 100;
    
    // Вычисляем изменение значения
    const range = this.options.range.max - this.options.range.min;
    const deltaValue = (deltaPercent / 100) * range;
    
    // Новое значение
    let newValue = this.startValue + deltaValue;
    
    // Применяем step
    newValue = Math.round(newValue / this.options.step) * this.options.step;
    
    // Ограничиваем диапазоном
    newValue = Math.max(this.options.range.min, Math.min(newValue, this.options.range.max));
    
    // Убеждаемся, что значения не пересекаются
    if (this.activeHandle === 0) {
      // Минимальная ручка не должна быть больше максимальной
      newValue = Math.min(newValue, this.currentValues[1] - this.options.step);
    } else {
      // Максимальная ручка не должна быть меньше минимальной
      newValue = Math.max(newValue, this.currentValues[0] + this.options.step);
    }
    
    // Обновляем значение
    this.currentValues[this.activeHandle] = newValue;
    this.updateUI();
    
    this.fireEvent('update', this.currentValues, this.activeHandle);
  }
  
  onHandleEnd() {
    if (!this.isDragging) return;
    
    this.isDragging = false;
    
    if (this.activeHandle !== null) {
      this.handles[this.activeHandle].element.classList.remove('custom-range-slider__handle--active');
      this.fireEvent('set', this.currentValues, this.activeHandle);
      this.activeHandle = null;
    }
  }
  
  onHandleKeyDown(e, index) {
    let newValue = this.currentValues[index];
    const step = this.options.step;
    
    switch (e.key) {
      case 'ArrowRight':
      case 'ArrowUp':
        e.preventDefault();
        newValue += step;
        break;
      case 'ArrowLeft':
      case 'ArrowDown':
        e.preventDefault();
        newValue -= step;
        break;
      case 'Home':
        e.preventDefault();
        newValue = this.options.range.min;
        break;
      case 'End':
        e.preventDefault();
        newValue = this.options.range.max;
        break;
      default:
        return;
    }
    
    // Ограничиваем диапазоном
    newValue = Math.max(this.options.range.min, Math.min(newValue, this.options.range.max));
    
    // Убеждаемся, что значения не пересекаются
    if (index === 0) {
      newValue = Math.min(newValue, this.currentValues[1] - step);
    } else {
      newValue = Math.max(newValue, this.currentValues[0] + step);
    }
    
    this.currentValues[index] = newValue;
    this.updateUI();
    this.fireEvent('update', this.currentValues, index);
    this.fireEvent('set', this.currentValues, index);
  }
  
  updateUI() {
    const range = this.options.range.max - this.options.range.min;
    const minPercent = ((this.currentValues[0] - this.options.range.min) / range) * 100;
    const maxPercent = ((this.currentValues[1] - this.options.range.min) / range) * 100;
    
    // Обновляем позицию минимальной ручки
    this.handles[0].origin.style.left = `${minPercent}%`;
    this.handles[0].element.setAttribute('aria-valuenow', this.options.format.to(this.currentValues[0]));
    
    // Обновляем позицию максимальной ручки
    this.handles[1].origin.style.left = `${maxPercent}%`;
    this.handles[1].element.setAttribute('aria-valuenow', this.options.format.to(this.currentValues[1]));
    
    // Обновляем connect (заполненная часть)
    if (this.connect) {
      this.connect.style.left = `${minPercent}%`;
      this.connect.style.width = `${maxPercent - minPercent}%`;
    }
  }
  
  // Публичные методы API
  
  get() {
    return this.options.format.to ? 
      [this.options.format.to(this.currentValues[0]), this.options.format.to(this.currentValues[1])] :
      [...this.currentValues];
  }
  
  set(values, fireEvents = true) {
    if (!Array.isArray(values) || values.length !== 2) {
      console.warn('CustomRangeSlider.set: values должен быть массивом из 2 элементов');
      return;
    }
    
    // Обрабатываем null значения (null означает "не изменять")
    let newValues = [...this.currentValues];
    
    if (values[0] !== null && values[0] !== undefined) {
      newValues[0] = this.options.format.from ? this.options.format.from(values[0]) : Number(values[0]);
    }
    if (values[1] !== null && values[1] !== undefined) {
      newValues[1] = this.options.format.from ? this.options.format.from(values[1]) : Number(values[1]);
    }
    
    // Валидация
    newValues[0] = Math.max(
      this.options.range.min,
      Math.min(newValues[0], this.options.range.max)
    );
    newValues[1] = Math.max(
      this.options.range.min,
      Math.min(newValues[1], this.options.range.max)
    );
    
    // Убеждаемся, что min < max
    if (newValues[0] >= newValues[1]) {
      const midPoint = (this.options.range.min + this.options.range.max) / 2;
      newValues[0] = Math.max(
        this.options.range.min,
        Math.min(midPoint - (this.options.range.max - this.options.range.min) * 0.1, this.options.range.max)
      );
      newValues[1] = Math.min(
        this.options.range.max,
        Math.max(midPoint + (this.options.range.max - this.options.range.min) * 0.1, this.options.range.min)
      );
    }
    
    this.currentValues = newValues;
    this.updateUI();
    
    if (fireEvents) {
      this.fireEvent('update', this.currentValues);
      this.fireEvent('set', this.currentValues);
    }
  }
  
  updateOptions(newOptions) {
    // Сохраняем старый диапазон ДО обновления
    const prevRange = { ...this.options.range };

    // Обновляем опции
    this.options = { ...this.options, ...newOptions };
    
    if (newOptions.range) {
      // Обновляем range
      this.options.range = { ...prevRange, ...newOptions.range };
      
      const oldRangeSize = prevRange.max - prevRange.min;
      const newRangeSize = this.options.range.max - this.options.range.min;
      
      if (oldRangeSize > 0 && newRangeSize > 0) {
        // Процентные позиции относительно старого диапазона
        const minPercent = (this.currentValues[0] - prevRange.min) / oldRangeSize;
        const maxPercent = (this.currentValues[1] - prevRange.min) / oldRangeSize;
        
        // Пересчитываем значения в новый диапазон
        this.currentValues[0] = this.options.range.min + (minPercent * newRangeSize);
        this.currentValues[1] = this.options.range.min + (maxPercent * newRangeSize);
      }
    }
    
    this.validateOptions();
    this.updateUI();
  }
  
  destroy() {
    try {
      // Снимаем глобальные обработчики
      document.removeEventListener('mousemove', this.onHandleMove);
      document.removeEventListener('mouseup', this.onHandleEnd);
      document.removeEventListener('touchmove', this.onHandleMove);
      document.removeEventListener('touchend', this.onHandleEnd);

      // Снимаем обработчики с контейнера
      if (this.element) {
        this.element.removeEventListener('mousedown', this.onTrackClick);
        this.element.removeEventListener('touchstart', this.onTrackClick);
      }
    
      // Очищаем DOM (обработчики ручек автоматически удалятся при удалении элементов)
      if (this.element) {
        this.slider?.destroy?.();
    this.element.innerHTML = '';
    this.element.classList.remove('custom-range-slider');
    delete this.element.customRangeSlider;
      }
    
      // Обнуляем ссылки, чтобы GC мог всё собрать
      this.handles = [];
      this.base = null;
      this.connect = null;
    this.eventHandlers = {};
    } catch (e) {
      console.error('CustomRangeSlider: error on destroy', e);
    }
  }
  
  // Система событий
  eventHandlers = {};
  
  on(event, handler) {
    if (!this.eventHandlers[event]) {
      this.eventHandlers[event] = [];
    }
    this.eventHandlers[event].push(handler);
  }
  
  off(event, handler) {
    if (!this.eventHandlers[event]) return;
    
    if (handler) {
      const index = this.eventHandlers[event].indexOf(handler);
      if (index > -1) {
        this.eventHandlers[event].splice(index, 1);
      }
    } else {
      delete this.eventHandlers[event];
    }
  }
  
  fireEvent(event, values, handle) {
    if (!this.eventHandlers[event]) return;
    
    const formattedValues = this.get();
    
    this.eventHandlers[event].forEach(handler => {
      try {
        handler(formattedValues, handle);
      } catch (error) {
        console.error(`CustomRangeSlider: ошибка в обработчике события ${event}:`, error);
      }
    });
  }
}

// Глобальная функция для создания слайдера
window.customRangeSlider = {
  create: (element, options) => {
    return new CustomRangeSlider(element, options);
  }
};

// Экспорт для использования в модулях
if (typeof module !== 'undefined' && module.exports) {
  module.exports = CustomRangeSlider;
}

