<?php
/**
 * Environment Variables Loader
 *
 * Загружает переменные окружения из .env файла используя vlucas/phpdotenv
 * Использование: require_once в functions.php перед другими настройками
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Загружает переменные окружения из .env файла используя Dotenv
 *
 * @param string $env_file Путь к .env файлу
 * @return bool Успешно ли загружен файл
 */
function bookle_load_env( $env_file = null ) {
	// Проверяем, доступна ли библиотека Dotenv
	if ( ! class_exists( '\Dotenv\Dotenv' ) ) {
		// Fallback: простая загрузка без Dotenv (для случаев когда Composer не установлен)
		return bookle_load_env_simple( $env_file );
	}

	if ( null === $env_file ) {
		$env_file = get_template_directory() . '/.env';
	}

	$env_dir = dirname( $env_file );
	$env_name = basename( $env_file );

	if ( ! file_exists( $env_file ) ) {
		return false;
	}

	try {
		$dotenv = \Dotenv\Dotenv::createImmutable( $env_dir, $env_name );
		$dotenv->load();
		$dotenv->required( [ 'APP_ENV' ] )->notEmpty();
		return true;
	} catch ( \Dotenv\Exception\InvalidPathException $e ) {
		// Файл не найден - это нормально, не критично
		return false;
	} catch ( \Dotenv\Exception\ValidationException $e ) {
		// Ошибка валидации - логируем, но не прерываем работу
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'Dotenv validation error: ' . $e->getMessage() );
		}
		return false;
	} catch ( Exception $e ) {
		// Другие ошибки
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'Dotenv error: ' . $e->getMessage() );
		}
		return false;
	}
}

/**
 * Простая загрузка .env без Dotenv (fallback)
 * Используется если библиотека Dotenv недоступна
 *
 * @param string $env_file Путь к .env файлу
 * @return bool Успешно ли загружен файл
 */
function bookle_load_env_simple( $env_file = null ) {
	if ( null === $env_file ) {
		$env_file = get_template_directory() . '/.env';
	}

	if ( ! file_exists( $env_file ) ) {
		return false;
	}

	$lines = file( $env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
	
	if ( false === $lines ) {
		return false;
	}

	foreach ( $lines as $line ) {
		// Пропускаем комментарии
		if ( strpos( trim( $line ), '#' ) === 0 ) {
			continue;
		}

		// Пропускаем пустые строки
		if ( empty( trim( $line ) ) ) {
			continue;
		}

		// Парсим KEY=VALUE
		if ( strpos( $line, '=' ) !== false ) {
			list( $key, $value ) = explode( '=', $line, 2 );
			$key   = trim( $key );
			$value = trim( $value );

			// Удаляем кавычки если есть
			$value = trim( $value, '"\'"' );

			// Устанавливаем переменную окружения если еще не установлена
			if ( ! getenv( $key ) ) {
				putenv( "$key=$value" );
				$_ENV[ $key ] = $value;
				$_SERVER[ $key ] = $value;
			}
		}
	}

	return true;
}

/**
 * Получает значение переменной окружения
 *
 * @param string $key Ключ переменной
 * @param mixed  $default Значение по умолчанию
 * @return mixed Значение переменной или значение по умолчанию
 */
function bookle_env( $key, $default = null ) {
	// Сначала проверяем getenv (стандартный способ)
	$value = getenv( $key );
	
	// Если не найдено, проверяем $_ENV
	if ( false === $value ) {
		$value = isset( $_ENV[ $key ] ) ? $_ENV[ $key ] : $default;
	}

	// Если все еще не найдено, возвращаем default
	if ( false === $value && null !== $default ) {
		return $default;
	}

	// Преобразуем строковые булевы значения
	if ( is_string( $value ) ) {
		$lower_value = strtolower( $value );
		if ( 'true' === $lower_value ) {
			return true;
		}
		if ( 'false' === $lower_value ) {
			return false;
		}
		// Преобразуем пустую строку в null для consistency
		if ( '' === $value && null === $default ) {
			return null;
		}
	}

	return $value;
}

/**
 * Проверяет, является ли текущее окружение указанным
 *
 * @param string $env Окружение для проверки (development, staging, production)
 * @return bool
 */
function bookle_is_env( $env ) {
	return bookle_env( 'APP_ENV' ) === $env;
}

/**
 * Проверяет, является ли текущее окружение production
 *
 * @return bool
 */
function bookle_is_production() {
	return bookle_is_env( 'production' );
}

/**
 * Проверяет, является ли текущее окружение development
 *
 * @return bool
 */
function bookle_is_development() {
	return bookle_is_env( 'development' );
}

/**
 * Проверяет, является ли текущее окружение staging
 *
 * @return bool
 */
function bookle_is_staging() {
	return bookle_is_env( 'staging' );
}

/**
 * Apply environment settings to WordPress constants
 * This function applies settings from .env file to WordPress constants
 */
if ( ! function_exists( 'bookle_apply_env_settings' ) ) {
	/**
	 * Apply environment settings from .env file to WordPress constants
	 */
	function bookle_apply_env_settings() {
		// Debug settings
		if ( ! defined( 'WP_DEBUG' ) && function_exists( 'bookle_env' ) && bookle_env( 'WP_DEBUG' ) !== null ) {
			define( 'WP_DEBUG', bookle_env( 'WP_DEBUG', false ) );
		}
		
		if ( ! defined( 'WP_DEBUG_LOG' ) && function_exists( 'bookle_env' ) && bookle_env( 'WP_DEBUG_LOG' ) !== null ) {
			define( 'WP_DEBUG_LOG', bookle_env( 'WP_DEBUG_LOG', false ) );
		}
		
		if ( ! defined( 'WP_DEBUG_DISPLAY' ) && function_exists( 'bookle_env' ) && bookle_env( 'WP_DEBUG_DISPLAY' ) !== null ) {
			define( 'WP_DEBUG_DISPLAY', bookle_env( 'WP_DEBUG_DISPLAY', false ) );
		}
		
		if ( ! defined( 'SCRIPT_DEBUG' ) && function_exists( 'bookle_env' ) && bookle_env( 'SCRIPT_DEBUG' ) !== null ) {
			define( 'SCRIPT_DEBUG', bookle_env( 'SCRIPT_DEBUG', false ) );
		}
		
		// Security settings
		if ( ! defined( 'DISALLOW_FILE_EDIT' ) && function_exists( 'bookle_env' ) && bookle_env( 'DISALLOW_FILE_EDIT' ) !== null ) {
			define( 'DISALLOW_FILE_EDIT', bookle_env( 'DISALLOW_FILE_EDIT', false ) );
		}
		
		if ( ! defined( 'WP_AUTO_UPDATE_CORE' ) && function_exists( 'bookle_env' ) && bookle_env( 'WP_AUTO_UPDATE_CORE' ) !== null ) {
			define( 'WP_AUTO_UPDATE_CORE', bookle_env( 'WP_AUTO_UPDATE_CORE', false ) );
		}
		
		// Cache settings
		if ( ! defined( 'WP_CACHE' ) && function_exists( 'bookle_env' ) && bookle_env( 'WP_CACHE' ) !== null ) {
			define( 'WP_CACHE', bookle_env( 'WP_CACHE', false ) );
		}
	}
}

// Автоматически загружаем .env файл при подключении этого файла
// Это работает только внутри темы, для wp-config.php нужна отдельная настройка
bookle_load_env();

/**
 * Получает email адрес для отправки форм
 * 
 * Логика:
 * - Если установлена переменная FORM_EMAIL в .env - использует её
 * - Если APP_ENV=development или dev - использует hrohas@gmail.com
 * - В production - использует email администратора сайта
 * 
 * @return string Email адрес для отправки форм
 */
if ( ! function_exists( 'bookle_get_form_email' ) ) {
	function bookle_get_form_email() {
		// Если установлена переменная FORM_EMAIL в .env - используем её
		$form_email = bookle_env( 'FORM_EMAIL' );
		if ( ! empty( $form_email ) && is_email( $form_email ) ) {
			return $form_email;
		}
		
		// Если окружение development или dev - используем тестовый email
		if ( bookle_is_development() || bookle_is_env( 'dev' ) ) {
			return 'hrohas@gmail.com';
		}
		
		// В production используем email администратора сайта
		return get_option( 'admin_email' );
	}
}
