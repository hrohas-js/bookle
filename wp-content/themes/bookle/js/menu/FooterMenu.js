/**
 * Footer Menu Handler
 * 
 * Обрабатывает меню в футере
 */
class FooterMenu {
  constructor(lineManager) {
    this.lineManager = lineManager;
    this.menuContainers = document.querySelectorAll('.footer__menu');
    this.init();
  }

  init() {
    if (!this.menuContainers.length) return;

    this.menuContainers.forEach(menuContainer => {
      const menuItems = menuContainer.querySelectorAll('.footer__menu-item');
      
      menuItems.forEach(menuItem => {
        const menuLink = menuItem.querySelector('.footer__menu-link');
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
    });
  }

  /**
   * Обработка наведения на элемент меню
   */
  handleMouseEnter(link) {
    // Показываем линию при наведении (если страница не активна)
    if (!this.lineManager.isActivePage(link)) {
      this.lineManager.showLine(link, 'hover');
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
    // Для футера линия управляется через active-page класс
    // который устанавливается сервером при загрузке страницы
  }
}

// Инициализация при загрузке DOM
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => {
    if (window.menuLineManager) {
      new FooterMenu(window.menuLineManager);
    }
  });
} else {
  if (window.menuLineManager) {
    new FooterMenu(window.menuLineManager);
  }
}

