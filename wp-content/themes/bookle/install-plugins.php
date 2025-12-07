<?php
/**
 * Скрипт автоматической установки плагинов для темы Bookle
 * 
 * Использование: php install-plugins.php
 * Или через браузер: http://yoursite.com/wp-content/themes/bookle/install-plugins.php
 * 
 * @package bookle
 */

// Защита от прямого доступа через браузер (опционально)
if ( ! defined( 'ABSPATH' ) ) {
    // Если запускается через CLI, загружаем WordPress
    if ( php_sapi_name() === 'cli' ) {
        // Находим wp-load.php
        $wp_load = dirname( __FILE__ ) . '/../../../wp-load.php';
        if ( file_exists( $wp_load ) ) {
            require_once $wp_load;
        } else {
            die( "WordPress не найден. Убедитесь, что скрипт запускается из директории темы.\n" );
        }
    } else {
        // Если через браузер, проверяем права доступа
        die( 'Прямой доступ запрещен. Используйте WP-CLI или запустите через командную строку.' );
    }
}

// Путь к файлу с плагинами
$theme_dir = dirname( __FILE__ );
$plugins_json = $theme_dir . '/plugins.json';

if ( ! file_exists( $plugins_json ) ) {
    die( "Файл plugins.json не найден!\n" );
}

// Загружаем JSON
$plugins_data = json_decode( file_get_contents( $plugins_json ), true );

if ( ! $plugins_data ) {
    die( "Ошибка парсинга plugins.json!\n" );
}

echo "========================================\n";
echo "Установка плагинов для темы Bookle\n";
echo "========================================\n\n";

// Функция для установки плагина из WordPress.org
function install_plugin_from_wp_org( $slug, $name ) {
    echo "📦 Устанавливаю $name ($slug)...\n";
    
    if ( is_plugin_installed( $slug ) ) {
        echo "  ⚠ Плагин уже установлен\n";
        if ( ! is_plugin_active( $slug ) ) {
            echo "  → Активирую...\n";
            activate_plugin( $slug );
            echo "  ✓ Активирован\n";
        } else {
            echo "  ✓ Уже активирован\n";
        }
    } else {
        // Используем WordPress API для установки
        $api = plugins_api( 'plugin_information', array( 'slug' => $slug ) );
        
        if ( is_wp_error( $api ) ) {
            echo "  ✗ Ошибка получения информации о плагине: " . $api->get_error_message() . "\n";
            return false;
        }
        
        // Скачиваем плагин
        $upgrader = new Plugin_Upgrader();
        $result = $upgrader->install( $api->download_link );
        
        if ( is_wp_error( $result ) ) {
            echo "  ✗ Ошибка установки: " . $result->get_error_message() . "\n";
            return false;
        }
        
        // Активируем
        activate_plugin( $slug );
        echo "  ✓ Установлен и активирован\n";
    }
    
    echo "\n";
    return true;
}

// Функция проверки установки плагина
function is_plugin_installed( $slug ) {
    $plugins = get_plugins();
    foreach ( $plugins as $plugin_file => $plugin_data ) {
        if ( strpos( $plugin_file, $slug . '/' ) === 0 ) {
            return true;
        }
    }
    return false;
}

// Функция проверки активации плагина
function is_plugin_active( $slug ) {
    if ( ! function_exists( 'is_plugin_active' ) ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    
    $plugins = get_plugins();
    foreach ( $plugins as $plugin_file => $plugin_data ) {
        if ( strpos( $plugin_file, $slug . '/' ) === 0 ) {
            return is_plugin_active( $plugin_file );
        }
    }
    return false;
}

// Функция активации плагина
function activate_plugin( $slug ) {
    if ( ! function_exists( 'activate_plugin' ) ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    
    $plugins = get_plugins();
    foreach ( $plugins as $plugin_file => $plugin_data ) {
        if ( strpos( $plugin_file, $slug . '/' ) === 0 ) {
            activate_plugin( $plugin_file );
            return true;
        }
    }
    return false;
}

// Установка обязательных плагинов
echo "Установка обязательных плагинов...\n\n";

foreach ( $plugins_data['required'] as $plugin ) {
    $slug = $plugin['slug'];
    $name = $plugin['name'];
    $source = $plugin['source'];
    
    if ( $source === 'wordpress.org' ) {
        install_plugin_from_wp_org( $slug, $name );
    } else {
        echo "⚠ $name требует ручной установки\n";
        echo "   См. документацию: $theme_dir/docs/REQUIRED-PLUGINS.md\n\n";
    }
}

// Проверка рекомендуемых плагинов
echo "Проверка рекомендуемых плагинов...\n\n";

foreach ( $plugins_data['recommended'] as $plugin ) {
    $slug = $plugin['slug'];
    $name = $plugin['name'];
    $source = $plugin['source'];
    $required = isset( $plugin['required'] ) ? $plugin['required'] : false;
    
    if ( $source === 'wordpress.org' && ! $required ) {
        if ( ! is_plugin_installed( $slug ) ) {
            echo "? $name не установлен (рекомендуемый)\n";
        } else {
            echo "✓ $name установлен\n";
        }
    } else {
        if ( is_plugin_installed( $slug ) ) {
            echo "✓ $name установлен\n";
        } else {
            echo "✗ $name не установлен";
            if ( $required ) {
                echo " (требуется ручная установка)";
            }
            echo "\n";
        }
    }
    echo "\n";
}

// Проверка кастомных плагинов
echo "Проверка кастомных плагинов...\n\n";

foreach ( $plugins_data['custom'] as $plugin ) {
    $slug = $plugin['slug'];
    $name = $plugin['name'];
    
    if ( is_plugin_installed( $slug ) ) {
        echo "✓ $name установлен\n";
    } else {
        echo "✗ $name не установлен (требуется ручная установка)\n";
        echo "  Путь: wp-content/plugins/$slug/\n";
    }
    echo "\n";
}

// Итоговая проверка
echo "========================================\n";
echo "Итоговая проверка\n";
echo "========================================\n\n";

// Проверка Timber
if ( is_plugin_installed( 'timber-library' ) && is_plugin_active( 'timber-library' ) ) {
    echo "✓ Timber установлен и активирован\n";
} else {
    echo "✗ Timber не установлен! Тема не будет работать.\n";
}
echo "\n";

// Проверка ACF
if ( is_plugin_installed( 'advanced-custom-fields-pro' ) || is_plugin_installed( 'advanced-custom-fields' ) ) {
    echo "✓ ACF установлен\n";
} else {
    echo "✗ ACF Pro не установлен (требуется ручная установка)\n";
    echo "  См. $theme_dir/docs/REQUIRED-PLUGINS.md\n";
}
echo "\n";

echo "========================================\n";
echo "Готово!\n";
echo "========================================\n\n";

echo "Следующие шаги:\n";
echo "1. Установите ACF Pro вручную (если еще не установлен)\n";
echo "2. Установите кастомные плагины (curcor-framework, wb-facet-filters)\n";
echo "3. Активируйте тему в WordPress админке\n";
echo "4. Настройте ACF поля (если требуется)\n";
echo "\n";

