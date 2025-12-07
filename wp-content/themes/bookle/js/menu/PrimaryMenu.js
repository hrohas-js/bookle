/**
 * Primary Menu Handler
 * 
 * Обрабатывает основное меню (menu-1) в хедере
 */
class PrimaryMenu {
  constructor(lineManager) {
    this.lineManager = lineManager;
    this.menuContainer = document.querySelector('.header__menu');
    this.loggingEnabled = window.location.search.includes('menu_debug=1');
    this.init();
  }

  log(message, data = null) {
    if (this.loggingEnabled) {
      const timestamp = new Date().toLocaleTimeString();
      console.log(`[${timestamp}] PrimaryMenu: ${message}`, data || '');
    }
  }

  init() {
    if (!this.menuContainer) return;

    const menuItems = this.menuContainer.querySelectorAll('.header__menu-item');
    
    menuItems.forEach(menuItem => {
      // Пропускаем элемент мега-меню - он обрабатывается отдельно в MegaMenu
      if (menuItem.classList.contains('header__menu-item_mega-menu')) {
        this.log('Пропущен элемент мега-меню (обрабатывается в MegaMenu)');
        return;
      }

      const menuLink = menuItem.querySelector('.header__menu-link');
      if (!menuLink) return;

      // Обработка наведения
      menuItem.addEventListener('mouseenter', () => {
        this.handleMouseEnter(menuLink);
      });

      menuItem.addEventListener('mouseleave', () => {
        this.handleMouseLeave(menuLink);
      });

      // Обработка клика
      menuLink.addEventListener('click', (e) => {
        this.handleClick(e, menuLink);
      });
    });
  }

  /**
   * Обработка наведения на элемент меню
   */
  handleMouseEnter(link) {
    // Проверяем, открыто ли мега-меню - если да, добавляем небольшую задержку
    // чтобы дать время мега-меню закрыться перед добавлением линии от hover
    const megaMenu = document.querySelector('.header__megamenu');
    const isMegaMenuOpen = megaMenu && megaMenu.classList.contains('header__megamenu_visible');
    
    const showHoverLine = () => {
      // Проверяем еще раз после задержки - если мега-меню все еще открыто, не показываем линию
      const stillOpen = megaMenu && megaMenu.classList.contains('header__megamenu_visible');
      if (stillOpen) {
        this.log('Мега-меню все еще открыто - не показываем линию от hover', {
          text: link.textContent.trim()
        });
        return;
      }
      
      const isActive = this.lineManager.isActivePage(link);
      this.log('Наведение на элемент', {
        text: link.textContent.trim(),
        isActivePage: isActive
      });
      
      // Показываем линию при наведении (если страница не активна)
      if (!isActive) {
        this.lineManager.showLine(link, 'hover');
      } else {
        this.log('Элемент активен, линия уже показана');
      }
    };
    
    if (isMegaMenuOpen) {
      this.log('Мега-меню открыто - добавляем задержку перед показом линии от hover', {
        text: link.textContent.trim()
      });
      // Добавляем небольшую задержку, чтобы дать время мега-меню закрыться
      setTimeout(showHoverLine, 50);
    } else {
      showHoverLine();
    }
  }

  /**
   * Обработка ухода курсора с элемента меню
   */
  handleMouseLeave(link) {
    // Скрываем линию от наведения (но оставляем если страница активна)
    this.lineManager.hideLine(link, 'hover');
  }

  /**
   * Обработка клика на элемент меню
   */
  handleClick(event, link) {
    // Если это внешняя ссылка (соцсети) или обычная ссылка
    // Линия должна остаться после клика
    const isExternal = link.href && (
      link.href.startsWith('http') && 
      !link.href.includes(window.location.hostname)
    );

    if (isExternal) {
      // Для внешних ссылок линия остается
      // Она уже показана через hover или active-page
      return;
    }

    // Для обычных ссылок линия управляется через active-page класс
    // который устанавливается сервером при загрузке страницы
  }
}

// Инициализация при загрузке DOM
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => {
    if (window.menuLineManager) {
      new PrimaryMenu(window.menuLineManager);
    }
  });
} else {
  if (window.menuLineManager) {
    new PrimaryMenu(window.menuLineManager);
  }
}

