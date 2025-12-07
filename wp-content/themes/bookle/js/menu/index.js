/**
 * Menu System Entry Point
 * 
 * Инициализирует всю систему меню
 * Загружает скрипты в правильном порядке
 */
(function() {
  'use strict';

  // Загружаем скрипты последовательно
  function loadScript(src, callback) {
    // Проверяем, не загружен ли уже скрипт
    const existingScript = document.querySelector(`script[src="${src}"]`);
    if (existingScript) {
      if (callback) callback();
      return;
    }

    const script = document.createElement('script');
    script.src = src;
    script.onload = callback;
    script.onerror = function() {
      console.error('Failed to load menu script:', src);
    };
    document.head.appendChild(script);
  }

  const menuScriptsPath = '/wp-content/themes/bookle/js/menu/';
  
  // Загружаем в правильном порядке
  loadScript(menuScriptsPath + 'MenuLineManager.js', function() {
    loadScript(menuScriptsPath + 'PrimaryMenu.js', function() {
      loadScript(menuScriptsPath + 'MegaMenu.js', function() {
        loadScript(menuScriptsPath + 'FooterMenu.js');
      });
    });
  });
})();

