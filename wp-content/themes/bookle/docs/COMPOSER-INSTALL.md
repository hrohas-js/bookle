# 📦 Установка Composer для MAMP

## 🔍 Проблема

Composer не найден в системе, но нужен для установки зависимостей темы (включая `vlucas/phpdotenv`).

## ✅ Решение

### Вариант 1: Использовать PHP из MAMP (Рекомендуется)

#### Шаг 1: Найти путь к PHP в MAMP

```bash
# Обычно PHP находится здесь (для MAMP):
/Applications/MAMP/bin/php/php8.x.x/bin/php

# Или проверьте версию:
ls -la /Applications/MAMP/bin/php/
```

#### Шаг 2: Установить Composer глобально

```bash
# Скачайте установщик Composer
cd ~
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"

# Установите Composer (используя PHP из MAMP)
/Applications/MAMP/bin/php/php8.2.0/bin/php composer-setup.php

# Переместите в глобальную директорию
sudo mv composer.phar /usr/local/bin/composer

# Удалите установщик
php -r "unlink('composer-setup.php');"
```

**Или используйте Homebrew (проще):**

```bash
# Установите Homebrew если еще не установлен
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"

# Установите Composer
brew install composer
```

#### Шаг 3: Настроить PATH для MAMP PHP (опционально)

Добавьте в `~/.zshrc`:

```bash
# MAMP PHP
export PATH="/Applications/MAMP/bin/php/php8.2.0/bin:$PATH"
```

Затем:
```bash
source ~/.zshrc
```

---

### Вариант 2: Использовать локальный Composer (без глобальной установки)

#### Шаг 1: Скачать Composer локально

```bash
cd /Applications/MAMP/htdocs/wp-content/themes/bookle

# Скачать Composer
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php composer-setup.php
php -r "unlink('composer-setup.php');"
```

#### Шаг 2: Использовать локальный Composer

```bash
# Вместо `composer install` используйте:
php composer.phar install

# Или создайте алиас:
alias composer='php composer.phar'
```

---

### Вариант 3: Использовать существующий vendor (если зависимости уже установлены)

Если директория `vendor/` уже существует и содержит зависимости, возможно они были установлены ранее. Проверьте:

```bash
cd /Applications/MAMP/htdocs/wp-content/themes/bookle
ls -la vendor/vlucas/phpdotenv/ 2>/dev/null && echo "✅ Dotenv уже установлен" || echo "❌ Нужно установить"
```

Если Dotenv уже установлен, можно пропустить установку Composer (но рекомендуется установить для будущих обновлений).

---

## 🚀 Автоматическая установка (Самый простой способ)

Используйте готовый скрипт:

```bash
cd /Applications/MAMP/htdocs/wp-content/themes/bookle
bash install-composer.sh
```

Скрипт автоматически:
- Найдет PHP в MAMP
- Установит Composer локально
- Установит все зависимости темы

---

## 🚀 Установка через Homebrew (Альтернатива)

```bash
# 1. Установите Homebrew (если еще не установлен)
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"

# 2. Установите Composer
brew install composer

# 3. Проверьте установку
composer --version

# 4. Установите зависимости темы
cd /Applications/MAMP/htdocs/wp-content/themes/bookle
composer install
```

---

## 🔧 Настройка для работы с MAMP

После установки Composer, убедитесь что он использует правильную версию PHP:

```bash
# Проверьте версию PHP
composer --version
php -v

# Если версии не совпадают, настройте Composer:
composer config -g php-path /Applications/MAMP/bin/php/php8.2.0/bin/php
```

---

## ✅ Проверка установки

После установки Composer:

```bash
# Проверьте версию
composer --version

# Установите зависимости темы
cd /Applications/MAMP/htdocs/wp-content/themes/bookle
composer install

# Проверьте что Dotenv установлен
ls -la vendor/vlucas/phpdotenv/
```

---

## 🐛 Решение проблем

### Проблема: "composer: command not found"

**Решение:** Composer не в PATH. Используйте полный путь:
```bash
/usr/local/bin/composer install
```

Или добавьте в `~/.zshrc`:
```bash
export PATH="/usr/local/bin:$PATH"
source ~/.zshrc
```

### Проблема: "PHP version does not satisfy"

**Решение:** Composer использует системный PHP вместо MAMP. Настройте:
```bash
composer config -g php-path /Applications/MAMP/bin/php/php8.2.0/bin/php
```

### Проблема: "Permission denied"

**Решение:** Нужны права sudo для глобальной установки:
```bash
sudo mv composer.phar /usr/local/bin/composer
sudo chmod +x /usr/local/bin/composer
```

---

## 📝 Альтернатива: Использовать готовый vendor

Если установка Composer проблематична, можно:

1. **Скачать готовый vendor** (не рекомендуется для production):
   - Попросить коллегу с установленным Composer выполнить `composer install`
   - Скопировать директорию `vendor/`

2. **Использовать без Dotenv** (fallback режим):
   - Текущий `env-loader.php` поддерживает fallback без Dotenv
   - Но функциональность будет ограничена

---

## 🎯 Рекомендуемый путь

1. Установите Homebrew (если еще не установлен)
2. Установите Composer через Homebrew: `brew install composer`
3. Установите зависимости: `composer install`
4. Готово!

---

**Последнее обновление:** 2024-12-19

