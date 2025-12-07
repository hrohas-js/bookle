/**
 * Menu Line Manager
 * 
 * Управляет декоративной линией подчеркивания для элементов меню
 * Линия показывается если:
 * - Активна страница элемента меню (current)
 * - Открыто мега-меню для элемента
 * - Наведен курсор на элемент (hover)
 */
class MenuLineManager {
  constructor() {
    this.activeLines = new Map(); // Хранит причины показа линии для каждого элемента
    this.loggingEnabled = window.location.search.includes('menu_debug=1');
    this.init();
  }

  init() {
    // Инициализация при загрузке DOM
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => this.initializeActivePages());
    } else {
      this.initializeActivePages();
    }
  }

  /**
   * Логирование
   */
  log(message, data = null) {
    if (this.loggingEnabled) {
      const timestamp = new Date().toLocaleTimeString();
      const logMessage = `[${timestamp}] MenuLineManager: ${message}`;
      console.log(logMessage, data || '');
    }
  }

  /**
   * Инициализация линий для активных страниц
   */
  initializeActivePages() {
    const menuLinks = document.querySelectorAll('.header__menu-link, .footer__menu-link');
    this.log('Инициализация активных страниц', { totalLinks: menuLinks.length });
    
    menuLinks.forEach(link => {
      // Пропускаем мега-меню ("Услуги") - это не обычная ссылка, а переключатель меню
      if (this.isMegaMenuLink(link)) {
        this.log('Пропущен элемент мега-меню (не является активной страницей)', {
          text: link.textContent.trim()
        });
        return;
      }
      
      const isActive = this.isActivePage(link);
      if (isActive) {
        this.showLine(link, 'active-page');
        this.log('Активная страница найдена', {
          text: link.textContent.trim(),
          href: link.href,
          hasActiveClass: link.classList.contains('header__menu-link_active') || 
                         link.classList.contains('footer__menu-link_active'),
          detectedByUrl: !link.classList.contains('header__menu-link_active') && 
                        !link.classList.contains('footer__menu-link_active')
        });
      } else {
        // Логируем для отладки почему страница не активна
        if (this.loggingEnabled) {
          this.log('Страница не активна', {
            text: link.textContent.trim(),
            href: link.href,
            currentUrl: window.location.href,
            hasActiveClass: link.classList.contains('header__menu-link_active') || 
                           link.classList.contains('footer__menu-link_active')
          });
        }
      }
    });

    this.logCurrentState();
  }

  /**
   * Показать линию для элемента меню
   * @param {HTMLElement} link - Элемент ссылки меню
   * @param {string} reason - Причина показа ('active-page', 'mega-menu-open', 'hover')
   */
  showLine(link, reason) {
    if (!link) return;

    // Получаем текущие причины или создаем новый Set
    const reasons = this.activeLines.get(link) || new Set();
    const hadLine = reasons.size > 0;
    reasons.add(reason);
    this.activeLines.set(link, reasons);

    // Добавляем класс только если его еще нет
    if (!link.classList.contains('menu-link_has-line')) {
      link.classList.add('menu-link_has-line');
      const hasClassAfter = link.classList.contains('menu-link_has-line');
      this.log(`Показана линия`, {
        text: link.textContent.trim(),
        href: link.href,
        reason: reason,
        hadLineBefore: hadLine,
        allReasons: Array.from(reasons),
        classAdded: hasClassAfter,
        computedStyle: window.getComputedStyle(link, '::before').display
      });
    } else {
      this.log(`Линия уже показана, добавлена причина`, {
        text: link.textContent.trim(),
        reason: reason,
        allReasons: Array.from(reasons)
      });
    }
  }

  /**
   * Скрыть линию для элемента меню
   * @param {HTMLElement} link - Элемент ссылки меню
   * @param {string} reason - Причина скрытия
   */
  hideLine(link, reason) {
    if (!link) return;

    const reasons = this.activeLines.get(link);
    if (reasons) {
      const hadLine = reasons.size > 0;
      reasons.delete(reason);

      // Если больше нет причин для показа линии, скрываем её
      if (reasons.size === 0) {
        link.classList.remove('menu-link_has-line');
        this.activeLines.delete(link);
        this.log(`Скрыта линия`, {
          text: link.textContent.trim(),
          href: link.href,
          reason: reason,
          hadLineBefore: hadLine
        });
      } else {
        this.log(`Убрана причина, линия остается`, {
          text: link.textContent.trim(),
          reason: reason,
          remainingReasons: Array.from(reasons)
        });
      }
    }
  }

  /**
   * Проверить, есть ли линия у элемента
   * @param {HTMLElement} link - Элемент ссылки меню
   * @returns {boolean}
   */
  hasLine(link) {
    if (!link) return false;
    
    // Проверяем наличие класса
    const hasClass = link.classList.contains('menu-link_has-line');
    
    // Для мега-меню: также проверяем реальное визуальное состояние
    // чтобы убедиться, что CSS не показывает линию через ::after
    if (this.isMegaMenuLink(link)) {
      const computedStyle = window.getComputedStyle(link, '::after');
      const afterWidth = parseFloat(computedStyle.width) || 0;
      const afterDisplay = computedStyle.display;
      
      // Если ::after показывает линию (width > 0), но класса нет - это проблема
      if (afterWidth > 0 && afterDisplay !== 'none' && !hasClass) {
        this.log('Обнаружена визуальная линия без класса menu-link_has-line', {
          text: link.textContent.trim(),
          afterWidth: afterWidth,
          afterDisplay: afterDisplay,
          hasClass: hasClass
        });
        // Принудительно скрываем ::after
        link.style.setProperty('--after-width', '0', 'important');
      }
    }
    
    return hasClass;
  }

  /**
   * Проверить, является ли элемент мега-меню (переключатель, а не обычная ссылка)
   * @param {HTMLElement} link - Элемент ссылки меню
   * @returns {boolean}
   */
  isMegaMenuLink(link) {
    if (!link) return false;
    // Проверяем, находится ли ссылка внутри элемента с классом mega-menu
    const menuItem = link.closest('.header__menu-item_mega-menu');
    return menuItem !== null;
  }

  /**
   * Проверить, активна ли страница для элемента
   * @param {HTMLElement} link - Элемент ссылки меню
   * @returns {boolean}
   */
  isActivePage(link) {
    if (!link) return false;
    
    // "Услуги" (мега-меню) не является активной страницей - это переключатель меню
    if (this.isMegaMenuLink(link)) {
      return false;
    }
    
    // Проверка по классу (основной способ)
    const hasActiveClass = link.classList.contains('header__menu-link_active') || 
                          link.classList.contains('footer__menu-link_active');
    
    if (hasActiveClass) {
      return true;
    }
    
    // Дополнительная проверка по URL (на случай если класс не установлен)
    if (link.href) {
      try {
        const linkUrl = new URL(link.href);
        const currentUrl = new URL(window.location.href);
        
        // Нормализуем пути (убираем trailing slash)
        const linkPath = linkUrl.pathname.replace(/\/$/, '');
        const currentPath = currentUrl.pathname.replace(/\/$/, '');
        
        // Сравниваем пути
        if (linkPath === currentPath && linkPath !== '') {
          this.log('Активная страница определена по URL', {
            text: link.textContent.trim(),
            linkPath: linkPath,
            currentPath: currentPath
          });
          return true;
        }
        
        // Также проверяем если текущий путь начинается с пути ссылки (для подстраниц)
        if (currentPath.startsWith(linkPath) && linkPath !== '' && linkPath !== '/') {
          this.log('Активная страница определена по URL (подстраница)', {
            text: link.textContent.trim(),
            linkPath: linkPath,
            currentPath: currentPath
          });
          return true;
        }
      } catch (e) {
        // Если не удалось распарсить URL, игнорируем ошибку
      }
    }
    
    return false;
  }

  /**
   * Получить причины показа линии для элемента
   * @param {HTMLElement} link - Элемент ссылки меню
   * @returns {Array}
   */
  getLineReasons(link) {
    if (!link) return [];
    const reasons = this.activeLines.get(link);
    return reasons ? Array.from(reasons) : [];
  }

  /**
   * Логировать текущее состояние всех линий
   */
  logCurrentState() {
    if (!this.loggingEnabled) return;

    // Синхронизируем состояние линии мега-меню с реальным состоянием перед выводом
    const megaMenuElement = document.querySelector('.header__megamenu');
    const megaMenuLink = document.querySelector('.header__menu-item_mega-menu .header__menu-link');
    if (megaMenuElement && megaMenuLink) {
      const isMegaMenuActuallyOpen = megaMenuElement.classList.contains('header__megamenu_visible');
      
      // Если мега-меню закрыто, но линия есть - принудительно удаляем
      if (!isMegaMenuActuallyOpen && this.hasLine(megaMenuLink)) {
        this.hideLine(megaMenuLink, 'mega-menu-open');
        this.hideLine(megaMenuLink, 'hover');
        this.hideLine(megaMenuLink, 'click');
        
        // Принудительно удаляем класс
        if (megaMenuLink.classList.contains('menu-link_has-line')) {
          megaMenuLink.classList.remove('menu-link_has-line');
          this.log('Автосинхронизация: удален класс menu-link_has-line (мега-меню закрыто)');
        }
      }
    }

    const allLinks = document.querySelectorAll('.header__menu-link, .footer__menu-link');
    const state = [];
    
    // Проверяем реальное состояние мега-меню
    const megaMenu = document.querySelector('.header__megamenu');
    const isMegaMenuOpen = megaMenu ? megaMenu.classList.contains('header__megamenu_visible') : false;

    allLinks.forEach(link => {
      const hasLine = this.hasLine(link);
      const isActive = this.isActivePage(link);
      const reasons = this.getLineReasons(link);
      const isMegaMenuLink = this.isMegaMenuLink(link);
      
      // Для мега-меню: линия должна быть только если мега-меню реально открыто
      // Для остальных: линия если активная страница или есть причины
      let expected;
      if (isMegaMenuLink) {
        expected = isMegaMenuOpen; // Для мега-меню проверяем реальное состояние
      } else {
        expected = isActive || reasons.length > 0;
      }

      state.push({
        text: link.textContent.trim(),
        href: link.href,
        hasLine: hasLine,
        isActivePage: isActive,
        isMegaMenuLink: isMegaMenuLink,
        isMegaMenuOpen: isMegaMenuLink ? isMegaMenuOpen : null,
        reasons: reasons,
        expected: expected,
        status: hasLine === expected ? 'OK' : 'MISMATCH'
      });
    });

    console.group('📊 Текущее состояние линий меню');
    state.forEach(item => {
      const icon = item.status === 'OK' ? '✅' : '❌';
      
      // Форматируем вывод для лучшей читаемости
      const lineInfo = `${icon} ${item.text}`;
      let details = `Есть линия: ${item.hasLine ? 'ДА' : 'НЕТ'} | Ожидается: ${item.expected ? 'ДА' : 'НЕТ'} | Активная страница: ${item.isActivePage ? 'ДА' : 'НЕТ'}`;
      if (item.isMegaMenuLink) {
        details += ` | Мега-меню открыто: ${item.isMegaMenuOpen ? 'ДА' : 'НЕТ'}`;
      }
      details += ` | Причины: ${item.reasons.length > 0 ? item.reasons.join(', ') : 'нет'} | Статус: ${item.status}`;
      
      if (item.status === 'MISMATCH') {
        console.warn(lineInfo);
        console.warn(`  ⚠️ ${details}`);
        console.warn(`  URL: ${item.href}`);
        
        // Проверяем CSS
        const linkElement = Array.from(document.querySelectorAll('.header__menu-link, .footer__menu-link')).find(link => link.textContent.trim() === item.text);
        if (linkElement) {
          const hasClass = linkElement.classList.contains('menu-link_has-line');
          const beforeStyle = window.getComputedStyle(linkElement, '::before');
          console.warn(`  CSS проверка:`, {
            'Класс menu-link_has-line': hasClass,
            '::before display': beforeStyle.display,
            '::before opacity': beforeStyle.opacity,
            '::before width': beforeStyle.width
          });
        }
      } else {
        console.log(lineInfo, details);
      }
    });
    console.groupEnd();
  }

  /**
   * Очистить все линии (кроме активных страниц)
   */
  clearAllLines() {
    this.activeLines.forEach((reasons, link) => {
      // Удаляем все причины кроме 'active-page'
      const activePageReason = reasons.has('active-page');
      reasons.clear();
      
      if (activePageReason) {
        reasons.add('active-page');
      } else {
        link.classList.remove('menu-link_has-line');
        this.activeLines.delete(link);
      }
    });
  }
}

// Экспорт глобального экземпляра
window.MenuLineManager = MenuLineManager;
window.menuLineManager = new MenuLineManager();

// Периодическая проверка состояния (только в debug режиме)
if (window.location.search.includes('menu_debug=1')) {
  setInterval(() => {
    if (window.menuLineManager) {
      window.menuLineManager.logCurrentState();
    }
  }, 5000); // Каждые 5 секунд
}
