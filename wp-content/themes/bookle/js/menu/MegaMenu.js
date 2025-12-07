/**
 * Mega Menu Handler
 * 
 * Обрабатывает мега-меню для элемента "Услуги"
 * Особые правила:
 * - При открытии мега-меню показывается линия
 * - При клике на "Услуги" когда мега-меню открыто - меню закрывается, линия уходит
 * - При клике на другие элементы - линия остается
 */
class MegaMenu {
  constructor(lineManager) {
    this.lineManager = lineManager;
    this.megaMenuItem = document.querySelector('.header__menu-item_mega-menu');
    this.megaMenu = document.querySelector('.header__megamenu');
    this.menuLink = this.megaMenuItem ? this.megaMenuItem.querySelector('.header__menu-link') : null;
    this.isOpen = false;
    this.closeTimeout = null;
    this.hoverBlocked = false; // Флаг для блокировки hover эффекта после клика
    this.hoverBlockTimeout = null;
    this.loggingEnabled = window.location.search.includes('menu_debug=1');
    
    if (this.megaMenuItem && this.megaMenu && this.menuLink) {
      this.init();
    }
  }

  log(message, data = null) {
    if (this.loggingEnabled) {
      const timestamp = new Date().toLocaleTimeString();
      console.log(`[${timestamp}] MegaMenu: ${message}`, data || '');
    }
  }

  init() {
    // Проверяем начальное состояние
    this.isOpen = this.megaMenu.classList.contains('header__megamenu_visible');
    if (this.isOpen) {
      this.lineManager.showLine(this.menuLink, 'mega-menu-open');
    }

    // Обработка клика на элемент "Услуги"
    this.menuLink.addEventListener('click', (e) => {
      this.handleClick(e);
    });

    // Обработка наведения
    this.megaMenuItem.addEventListener('mouseenter', () => {
      this.handleMouseEnter();
    });

    this.megaMenuItem.addEventListener('mouseleave', (e) => {
      this.handleMouseLeave(e);
    });

    // Обработка наведения на само мега-меню
    this.megaMenu.addEventListener('mouseenter', () => {
      this.handleMegaMenuEnter();
    });

    this.megaMenu.addEventListener('mouseleave', (e) => {
      this.handleMegaMenuLeave(e);
    });

    // Обработка наведения на другие пункты меню - закрываем мега-меню
    this.setupOtherMenuItemsHandlers();

    // Отслеживание изменений видимости мега-меню
    this.observeMegaMenu();
  }

  /**
   * Обработка клика на элемент "Услуги"
   * "Услуги" - это переключатель мега-меню (button), не обычная ссылка
   */
  handleClick(event) {
    // Для button не нужно preventDefault, но оставляем для совместимости если это ссылка
    if (this.menuLink.tagName === 'A') {
      event.preventDefault();
    }
    event.stopPropagation();

    const hadLineBefore = this.lineManager.hasLine(this.menuLink);

    this.log('Клик на "Услуги" (переключатель мега-меню)', {
      isOpen: this.isOpen,
      hadLineBefore: hadLineBefore,
      elementType: this.menuLink.tagName
    });

    if (this.isOpen) {
      // Если мега-меню открыто - закрываем его и убираем линию
      this.closeMegaMenu();
      
      // Принудительно удаляем все причины линии для "Услуги"
      // (для "Услуги" нет активной страницы, поэтому линия должна полностью уйти)
      this.lineManager.hideLine(this.menuLink, 'mega-menu-open');
      this.lineManager.hideLine(this.menuLink, 'hover');
      this.lineManager.hideLine(this.menuLink, 'click');
      
      // Принудительно удаляем класс, если он все еще есть
      if (this.menuLink.classList.contains('menu-link_has-line')) {
        this.menuLink.classList.remove('menu-link_has-line');
        this.log('Принудительно удален класс menu-link_has-line после клика на "Услуги"');
      }
      
      // Блокируем hover эффект на короткое время после клика, чтобы предотвратить добавление линии через hover
      this.hoverBlocked = true;
      if (this.hoverBlockTimeout) {
        clearTimeout(this.hoverBlockTimeout);
      }
      this.hoverBlockTimeout = setTimeout(() => {
        this.hoverBlocked = false;
        this.log('Блокировка hover снята после клика на "Услуги"');
      }, 300); // Блокируем hover на 300ms после клика
      
      // Дополнительная проверка после небольшой задержки
      setTimeout(() => {
        const hasLineAfter = this.lineManager.hasLine(this.menuLink);
        if (hasLineAfter) {
          this.log('Предупреждение: линия все еще присутствует после закрытия мега-меню, принудительно удаляем', {
            hasLineAfter: hasLineAfter
          });
          // Принудительно удаляем все причины и класс
          this.lineManager.hideLine(this.menuLink, 'mega-menu-open');
          this.lineManager.hideLine(this.menuLink, 'hover');
          this.lineManager.hideLine(this.menuLink, 'click');
          if (this.menuLink.classList.contains('menu-link_has-line')) {
            this.menuLink.classList.remove('menu-link_has-line');
          }
        }
      }, 100);
      
      const hasLineAfter = this.lineManager.hasLine(this.menuLink);
      this.log('Мега-меню закрыто', {
        hasLineAfter: hasLineAfter,
        expected: false, // Для "Услуги" линия всегда должна уйти при закрытии
        status: hasLineAfter === false ? 'OK' : 'MISMATCH'
      });
    } else {
      // Если мега-меню закрыто - открываем его и показываем линию
      // openMegaMenu() уже показывает линию, поэтому не нужно вызывать showLine дважды
      this.openMegaMenu();
      
      const hasLineAfter = this.lineManager.hasLine(this.menuLink);
      this.log('Мега-меню открыто', {
        hasLineAfter: hasLineAfter,
        expected: true,
        status: hasLineAfter ? 'OK' : 'MISMATCH'
      });
    }
  }

  /**
   * Обработка наведения на элемент "Услуги"
   */
  handleMouseEnter() {
    // Если hover заблокирован (после клика), не открываем мега-меню
    if (this.hoverBlocked) {
      this.log('Hover заблокирован после клика - не открываем мега-меню');
      return;
    }
    
    // Очищаем таймер закрытия если есть
    if (this.closeTimeout) {
      clearTimeout(this.closeTimeout);
      this.closeTimeout = null;
    }

    // Открываем мега-меню при наведении
    this.openMegaMenu();
    // Линия будет показана в openMegaMenu
  }

  /**
   * Обработка ухода курсора с элемента "Услуги"
   */
  handleMouseLeave(event) {
    const relatedTarget = event.relatedTarget;
    
    // Если курсор переходит в мега-меню - не закрываем
    if (relatedTarget && this.megaMenu.contains(relatedTarget)) {
      return;
    }

    // Если курсор переходит обратно на элемент "Услуги" - не закрываем
    if (relatedTarget && this.megaMenuItem.contains(relatedTarget)) {
      return;
    }

    // Во всех остальных случаях закрываем с задержкой
    this.scheduleClose();
  }

  /**
   * Обработка наведения на мега-меню
   */
  handleMegaMenuEnter() {
    // Очищаем таймер закрытия
    if (this.closeTimeout) {
      clearTimeout(this.closeTimeout);
      this.closeTimeout = null;
    }

    // Убеждаемся что меню открыто
    this.openMegaMenu();
  }

  /**
   * Обработка ухода курсора с мега-меню
   */
  handleMegaMenuLeave(event) {
    const relatedTarget = event.relatedTarget;
    
    // Если курсор переходит обратно на элемент "Услуги" - не закрываем
    if (relatedTarget && this.megaMenuItem.contains(relatedTarget)) {
      return;
    }

    // Если курсор переходит обратно на мега-меню - не закрываем
    if (relatedTarget && this.megaMenu.contains(relatedTarget)) {
      return;
    }

    // Во всех остальных случаях закрываем с задержкой
    this.scheduleClose();
  }

  /**
   * Открыть мега-меню
   */
  openMegaMenu() {
    if (this.isOpen) return;

    this.isOpen = true;
    const header = document.querySelector('.header');
    const arrowIcon = this.megaMenuItem.querySelector('.header__menu-arrow');

    // Добавляем классы
    this.megaMenuItem.classList.add('header__menu-item_open');
    this.megaMenuItem.classList.add('header__menu-item_active');
    
    if (header) {
      header.classList.add('header_megamenu-open');
    }

    if (arrowIcon) {
      arrowIcon.style.transform = 'rotate(0deg)';
    }
    
    // Обновляем aria-expanded для доступности
    if (this.menuLink) {
      this.menuLink.setAttribute('aria-expanded', 'true');
    }

    // Показываем линию при открытии мега-меню
    this.lineManager.showLine(this.menuLink, 'mega-menu-open');

    // Показываем мега-меню
    requestAnimationFrame(() => {
      this.megaMenu.classList.add('header__megamenu_visible');
      // Убеждаемся, что состояние синхронизировано после добавления класса
      this.isOpen = true;
    });
  }

  /**
   * Синхронизировать состояние линии с реальным состоянием мега-меню
   * Если мега-меню закрыто - линия должна быть удалена независимо от причин
   */
  syncLineWithMegaMenuState() {
    const isActuallyOpen = this.megaMenu.classList.contains('header__megamenu_visible');
    
    if (!isActuallyOpen) {
      // Мега-меню закрыто - принудительно удаляем все причины и класс
      this.lineManager.hideLine(this.menuLink, 'mega-menu-open');
      this.lineManager.hideLine(this.menuLink, 'hover');
      this.lineManager.hideLine(this.menuLink, 'click');
      
      // Принудительно удаляем класс если он все еще есть
      if (this.menuLink.classList.contains('menu-link_has-line')) {
        this.menuLink.classList.remove('menu-link_has-line');
        this.log('Синхронизация: принудительно удален класс menu-link_has-line (мега-меню закрыто)');
      }
    } else {
      // Мега-меню открыто - убеждаемся что линия показана
      if (!this.lineManager.hasLine(this.menuLink)) {
        this.lineManager.showLine(this.menuLink, 'mega-menu-open');
        this.log('Синхронизация: показана линия (мега-меню открыто)');
      }
    }
  }

  /**
   * Закрыть мега-меню
   */
  closeMegaMenu() {
    if (!this.isOpen) return;

    this.isOpen = false;
    const header = document.querySelector('.header');
    const arrowIcon = this.megaMenuItem.querySelector('.header__menu-arrow');

    // Убираем классы
    this.megaMenu.classList.remove('header__megamenu_visible');
    
    if (header) {
      header.classList.remove('header_megamenu-open');
    }

    // Сразу удаляем классы активного состояния, чтобы CSS не показывал линию через ::after
    this.megaMenuItem.classList.remove('header__menu-item_open');
    this.megaMenuItem.classList.remove('header__menu-item_active');
    
    if (arrowIcon) {
      arrowIcon.style.transform = 'rotate(180deg)';
    }
    
    // Обновляем aria-expanded для доступности
    if (this.menuLink) {
      this.menuLink.setAttribute('aria-expanded', 'false');
    }

    // Синхронизируем состояние линии с реальным состоянием мега-меню
    // Это гарантирует, что линия будет удалена независимо от причин
    this.syncLineWithMegaMenuState();
    
    // Дополнительная синхронизация после небольшой задержки (на случай асинхронных обновлений)
    setTimeout(() => {
      this.syncLineWithMegaMenuState();
    }, 50);
  }

  /**
   * Настройка обработчиков для других пунктов меню
   * При наведении на другие пункты меню закрываем мега-меню
   */
  setupOtherMenuItemsHandlers() {
    const menuContainer = document.querySelector('.header__menu');
    if (!menuContainer) return;

    const allMenuItems = menuContainer.querySelectorAll('.header__menu-item');
    
    allMenuItems.forEach(menuItem => {
      // Пропускаем элемент мега-меню
      if (menuItem === this.megaMenuItem || menuItem.classList.contains('header__menu-item_mega-menu')) {
        return;
      }

      // При наведении на другой пункт меню закрываем мега-меню
      menuItem.addEventListener('mouseenter', (e) => {
        // Проверяем реальное состояние мега-меню (не только this.isOpen, но и класс)
        const isMegaMenuActuallyOpen = this.megaMenu.classList.contains('header__megamenu_visible');
        
        if (isMegaMenuActuallyOpen || this.isOpen) {
          this.log('Наведение на другой пункт меню - закрываем мега-меню', {
            menuItem: menuItem.textContent.trim(),
            isOpen: this.isOpen,
            isMegaMenuActuallyOpen: isMegaMenuActuallyOpen
          });
          
          // Очищаем таймер закрытия если есть
          if (this.closeTimeout) {
            clearTimeout(this.closeTimeout);
            this.closeTimeout = null;
          }
          
          // Закрываем мега-меню немедленно
          this.closeMegaMenu();
          
          // Синхронизируем состояние линии
          this.syncLineWithMegaMenuState();
          
          // Важно: останавливаем распространение события, чтобы PrimaryMenu не добавил линию от hover
          // до того, как мега-меню закроется
          e.stopImmediatePropagation();
        }
      }, true); // Используем capture phase для раннего перехвата
    });
  }

  /**
   * Запланировать закрытие мега-меню
   */
  scheduleClose() {
    if (this.closeTimeout) {
      clearTimeout(this.closeTimeout);
    }

    this.closeTimeout = setTimeout(() => {
      // Проверяем, что курсор действительно не на "Услуги" и не на мега-меню
      const isHoveringMegaMenuItem = this.megaMenuItem.matches(':hover');
      const isHoveringMegaMenu = this.megaMenu.matches(':hover');
      
      if (!isHoveringMegaMenuItem && !isHoveringMegaMenu) {
        this.log('Закрытие мега-меню: курсор не на "Услуги" и не на мега-меню');
        this.closeMegaMenu();
        // Дополнительная синхронизация после закрытия
        setTimeout(() => {
          this.syncLineWithMegaMenuState();
        }, 50);
      } else {
        this.log('Мега-меню остается открытым: курсор на "Услуги" или на мега-меню', {
          isHoveringMegaMenuItem: isHoveringMegaMenuItem,
          isHoveringMegaMenu: isHoveringMegaMenu
        });
      }
    }, 200);
  }

  /**
   * Отслеживание изменений видимости мега-меню через MutationObserver
   */
  observeMegaMenu() {
    const observer = new MutationObserver((mutations) => {
      mutations.forEach((mutation) => {
        if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
          const isVisible = this.megaMenu.classList.contains('header__megamenu_visible');
          
          if (isVisible !== this.isOpen) {
            this.isOpen = isVisible;
            
            // Синхронизируем состояние линии с реальным состоянием мега-меню
            this.syncLineWithMegaMenuState();
          }
        }
      });
    });

    observer.observe(this.megaMenu, {
      attributes: true,
      attributeFilter: ['class']
    });
  }
}

// Инициализация при загрузке DOM
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => {
    if (window.menuLineManager) {
      new MegaMenu(window.menuLineManager);
    }
  });
} else {
  if (window.menuLineManager) {
    new MegaMenu(window.menuLineManager);
  }
}

