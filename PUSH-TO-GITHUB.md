# 🚀 Отправка кода на GitHub

Коммит создан успешно! Теперь нужно отправить код в удаленный репозиторий.

## ✅ Что уже сделано

- ✅ Файлы добавлены в Git (255 файлов)
- ✅ Создан первый коммит: "Initial commit: Add bookle theme and test dependencies"
- ✅ Удаленный репозиторий подключен: `https://github.com/hrohas-js/bookle.git`

## 🔐 Отправка кода

Для отправки кода на GitHub выполните одну из команд ниже:

### Вариант 1: HTTPS (рекомендуется)

```bash
cd /Applications/MAMP/htdocs
git push -u origin main
```

При запросе введите:
- **Username**: ваш GitHub username (hrohas-js)
- **Password**: используйте Personal Access Token (не пароль!)

> **Важно:** GitHub больше не принимает пароли для HTTPS. Нужно использовать [Personal Access Token](https://github.com/settings/tokens)

### Вариант 2: Personal Access Token

Если у вас есть токен доступа:

```bash
cd /Applications/MAMP/htdocs
git push -u origin main
# При запросе username: введите ваш GitHub username
# При запросе password: вставьте ваш Personal Access Token
```

### Вариант 3: SSH (если настроен)

Если у вас настроен SSH ключ для GitHub:

```bash
cd /Applications/MAMP/htdocs
git remote set-url origin git@github.com:hrohas-js/bookle.git
git push -u origin main
```

## 📝 Создание Personal Access Token

Если у вас нет токена:

1. Перейдите на https://github.com/settings/tokens
2. Нажмите "Generate new token" → "Generate new token (classic)"
3. Дайте токену имя (например, "bookle-project")
4. Выберите срок действия
5. Отметьте scope: `repo` (полный доступ к репозиториям)
6. Нажмите "Generate token"
7. **Скопируйте токен** (он показывается только один раз!)

Используйте этот токен вместо пароля при `git push`.

## ✅ Проверка результата

После успешной отправки:

1. Откройте https://github.com/hrohas-js/bookle
2. Убедитесь, что там есть:
   - ✅ Директория `wp-content/themes/bookle/`
   - ✅ Файлы `package.json`, `package-lock.json`
   - ✅ Файлы `README.md`, `.gitignore`
   - ❌ НЕТ плагинов, WordPress core, `node_modules`, `vendor`

## 🔍 Текущий статус

```bash
# Проверить статус
cd /Applications/MAMP/htdocs
git status

# Проверить коммиты
git log --oneline

# Проверить удаленный репозиторий
git remote -v
```

---

**Готово к отправке!** Выполните `git push -u origin main` с вашими учетными данными GitHub.

