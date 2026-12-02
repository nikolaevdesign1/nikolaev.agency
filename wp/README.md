# Тема WordPress для nikolaev.agency

Сайт на WordPress = тема `wp/theme/nikolaev`. Внешний вид — тот же React-код, что и в Next.js-проекте
(`components/`, `app/`, `lib/`), собранный в `assets/app.js` и `assets/app.css`. WordPress хранит контент и отдаёт SEO.

## Что где правится

| Что | Где |
|---|---|
| Проекты | Админка → Projects. Поля кейса — в блоке «Case page». Порядок — поле «Order» (Page Attributes). Обложка — Featured image или поле «Cover image URL». |
| Статьи (Media) | Админка → Posts. Рубрика = категория, обложка = Featured image, описание для поиска и карточек = Excerpt. Адрес: /media/<slug>. |
| Заявки с формы и подписки | Админка → Messages (плюс письмо на nikolaev.design1@gmail.com). |
| Другие страницы | Админка → Pages. Страницы home, media, about, contact, privacy, cookies, terms, accessibility рисуются кодом; любая новая страница выводит то, что написано в редакторе. |
| Вёрстка, тексты блоков, анимации | Код в `components/`, `app/`, `lib/` → пересобрать и залить (ниже). |

## Пересобрать и залить

```bash
node wp/build.mjs
rsync -az --delete -e ssh wp/theme/nikolaev/ nikolaev-hostinger:domains/nikolaev.agency/public_html/wp-content/themes/nikolaev/
```

Сервер: `ssh nikolaev-hostinger` (ключ `~/.ssh/nikolaev_hostinger`).

## Устройство

- `wp/build.mjs` — сборка: esbuild подменяет модули Next (`next/link`, `next/navigation`, `next/image`…) шимами из `wp/src/shims`, Tailwind компилируется из `app/globals.css`.
- `wp/src/main.tsx` — оболочка как `app/layout.tsx` и выбор экрана по маршруту, который передаёт WordPress.
- `wp/theme/nikolaev/index.php` — единый шаблон: `<head>` с SEO, текстовая копия страницы для поисковиков, JSON с данными, затем app.js.
- `inc/content.php` — тип записи «Project» и его поля; `inc/data.php` — перевод записей WP в формат фронтенда; `inc/route.php` — какой экран рисовать; `inc/seo.php` — title, description, canonical, OG, JSON-LD, sitemap; `inc/forms.php` — /api/contact и /api/subscribe; `inc/setup.php` — страницы, адреса, .htaccess для статики; `inc/cli.php` — импорт (`wp nikolaev import`).
- Статика из `public/` (видео, обложки, модели) лежит в `theme/nikolaev/public` и отдаётся по старым адресам через правила в `.htaccess` (блок «nikolaev.agency»).
