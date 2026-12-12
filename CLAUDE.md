# CLAUDE.md — Fix Spark

## Что это за проект

Сайт локальной службы ремонта бытовой техники **Fix Spark** (San Diego County). В проекте
две рабочие зоны, и работа ведётся в обеих:

- `layout/` — статическая вёрстка (HTML + SCSS + vanilla JS), design-driven layout;
  дизайн-система описана как токены в SCSS. Это **источник разметки, стилей и JS**.
- `themes/fixspark/` — тема WordPress, собранная поверх этой вёрстки. Это **рабочая среда
  сайта**: PHP-шаблоны, `functions.php`, `includes/`, подключение ассетов.

Задачи могут быть и по вёрстке, и по теме. Правки внешнего вида и поведения делаются в
`layout/app/`; правки по теме (шаблоны, PHP-логика, вывод контента, настройки WP) —
в `themes/fixspark/`. CSS/JS/шрифты/картинки в теме руками не редактируются: они приходят
из сборки `layout/dist/` (см. «Тема WordPress»).

Разметка и стили должны оставаться переносимыми: компонентные классы, отсутствие завязок
на «одну страницу», никаких абсолютных путей и никакой логики, привязанной к конкретному
месту в документе. Остальное — контекст, читать можно, менять — нет (см. «Границы работ»).

## Карта репозитория

| Путь | Роль | Можно менять |
| --- | --- | --- |
| `layout/` | статическая вёрстка, Gulp-сборка — источник разметки/стилей/JS | да (основная зона) |
| `themes/fixspark/` | тема WordPress: PHP-шаблоны, хуки, подключение ассетов | да (вторая зона) |
| `.vscode/` | локальные настройки, в т.ч. конфиг FTP-выкладки `ftp-kr.json` | нет |
| `DESIGN.md` | дизайн-спека: палитра, типографика, компоненты, правила | только по прямому запросу |
| `prototype/` | экспорт исходного прототипа (`index.html`, `DESIGN-HANDOFF.md`, `DESIGN-MANIFEST.json`, видео, лого) | нет |
| `design/` | PDF-макеты | нет |
| `images/` | исходные картинки/баннеры для контента | нет |

`layout/dist/` и `layout/node_modules/` — генерируемые, в git не нужны, руками не править.
`themes/` и `.vscode/` целиком перечислены в `.gitignore`: тема ведётся вне git этого
репозитория и выкладывается на сервер, поэтому её правки не коммитятся.

Источники истины при конфликте приоритетов:
1. `DESIGN.md` — правила дизайн-системы (цвета, размеры, состояния, запреты).
2. `layout/app/scss/global.scss` — единственное место с реальными hex-значениями токенов.
3. `layout/app/` — источник разметки, SCSS и JS; тема только потребляет его сборку.
4. `prototype/` + `DESIGN-HANDOFF.md` — визуальный контракт (пиксели и поведение прототипа).

## Стек и сборка

Gulp 5 на ESM (`"type": "module"`), сборщика модулей нет — JS минифицируется как есть.

- SCSS → `dart-sass` → PostCSS (`postcss-sort-media-queries`, `autoprefixer`, `cssnano`)
  → `dist/css/style.min.css`
- HTML → `gulp-file-include` (`@@include`) → `gulp-beautify` (табы) → `dist/`
- JS → `gulp-uglify` (весь `app/js/**/*.js`, структура подпапок сохраняется) → `dist/js/`
- Изображения → `sharp` (сжатие JPG/PNG + генерация `webp`/`avif`)
- Шрифты → `wawoff2` (TTF → WOFF2)
- SVG-иконки → `gulp-svg-sprite` (`dist/img/sprites.svg`)
- Dev-сервер → `browser-sync`

Ключевые файлы сборки: `layout/gulpfile.js`, `layout/gulp/config.js`,
`layout/gulp/libs.js`, утилиты `layout/gulp/utilities/*.js`.

### Команды

Все команды выполняются из `layout/`:

```bash
cd layout && npm install     # один раз
cd layout && npx gulp        # сборка + dev-сервер (без открытия браузера)
cd layout && npx gulp open   # сборка + сервер + открыть браузер
cd layout && npx gulp build  # чистая сборка всех ассетов
cd layout && npx gulp clean  # удалить dist/
cd layout && npx gulp zip    # собрать архив dist-папки
cd layout && npx gulp folder # выгрузить собранный проект в папку <name>
```

`<name>` берётся из `package.json` (`fixspark`); если поле пустое, задачи падают
с ошибкой `The project name field is empty`.

Порядок `build` в `gulpfile.js`: `cleanOrphans` + `libsStyles` + `scss` + `js` +
`libsScripts` → `sprites` → `fonts` → `images` → `html` + `htmlComponents`.

`cleanOrphans` удаляет из `dist/` файлы, у которых больше нет источника в `app/`.
Следствие: удаление исходника автоматически чистит артефакты.

## Структура `layout/app`

```text
app/
├── index.html              # главная страница
├── html/
│   ├── header.html         # <head> + <header> + .skip-link + .wrapper
│   └── footer.html         # <footer> + .sticky-bar + скрипты + </body>
├── fonts/                  # TTF (в WOFF2 конвертируются сборкой)
├── img/
│   ├── sprites/*.svg       # иконки для спрайта
│   └── *.mp4|jpg|png       # медиа
├── js/
│   ├── main.js             # entry point: импорты модулей + вызовы init-функций
│   └── modules/*.js        # поведение страницы, по модулю на блок
└── scss/
    ├── style.scss          # точка входа: только @forward-директивы
    ├── libs.scss           # ГЕНЕРИРУЕТСЯ из gulp/libs.js, вручную не править
    ├── reset.scss          # собственный reset поверх modern-normalize
    ├── global.scss         # :root-токены, базовая типографика, .container, .wrapper
    ├── utilities.scss      # .visible-on-mobile/.desktop, .visually-hidden, .image-aspect-ratio
    ├── mixin.scss          # @mixin font()
    ├── components/         # переиспользуемые блоки
    └── pages/
        └── index/*.scss    # по файлу на секцию главной
```

Страница собирается из партиалов так:

```html
@@include("html/header.html", {"title": "...", "description": "..."})

<main class="main" id="main">
  ...
</main>

@@include("html/footer.html")
```

`header.html`/`footer.html` содержат весь каркас документа, поэтому новые страницы
начинаются с этих двух включений, а не с `<!DOCTYPE html>`.
Параметр `@@version` = `Date.now()` (кэш-бастинг для CSS/JS) подставляется сборкой.

## Тема WordPress (`themes/fixspark/`)

Классическая (не блочная) тема: PHP-шаблоны и хуки, без FSE и каталога `templates/`.
Стили и JS в теме не пишутся — они берутся из сборки вёрстки.

```text
themes/fixspark/
├── style.css             # только заголовок темы (Theme Name/Version); стили — в assets/
├── theme.json            # минимальный: пресеты шрифтов, contentSize/wideSize
├── screenshot.png        # превью темы в админке WP
├── functions.php         # константы путей, require includes/*, theme support, меню
├── header.php            # <!DOCTYPE> + wp_head() + <body>
├── footer.php            # admin_ajax_url + wp_footer() + </body>
├── front-page.php        # шаблон главной (Template Name: Home), сейчас пустой <main>
├── index.php             # заглушка обратного шаблона (пустой файл)
├── includes/
│   ├── frontend.php      # enqueue CSS/JS и type="module" для main.js
│   ├── utilities.php     # custom_log(), tag_wrapper(), get_html_link(), get_nav_menu()
│   ├── images.php        # get_image(), get_image_aspect_ratio(), <picture>/webp/avif
│   ├── 404-logger.php    # логгер 404 в wp-content/404-logs (подключён)
│   ├── breadcrumbs.php   # хлебные крошки (require закомментирован)
│   └── custom-post-types.php # CPT/taxonomy (require закомментирован)
├── assets/               # СГЕНЕРИРОВАННЫЕ копии layout/dist — руками не править
│   ├── css/style.min.css
│   ├── js/libs.min.js, main.js, modules/*.js
│   ├── fonts/*.woff2
│   └── img/** (включая sprites.svg, webp/avif)
├── pages/                # зарезервировано, пока пусто
└── parts/                # зарезервировано, пока пусто
```

**Ассеты.** `assets/` — это результат `npx gulp build` из `layout/`, перенесённый в тему
(отдельной сборки темы нет). Поэтому цвет, отступ, иконку, картинку, скрипт меняем в
`layout/app/**`, пересобираем и копируем в тему. Правка `themes/fixspark/assets/**`
напрямую запрещена — при следующем переносе она потеряется. `includes/frontend.php`
подключает `assets/css/style.min.css`, `assets/js/libs.min.js` и `assets/js/main.js`
(версия `1.0` в `wp_enqueue_*`); хэндлу `main` через `script_loader_tag` ставится
`type="module"`.

**Каркас страницы.** `header.php` — `<html>`/`<head>`/`wp_head()`/`<body>`, `footer.php` —
`admin_ajax_url`, `wp_footer()`. Сейчас в них нет разметки шапки/подвала: при переносе
вёрстки в тему `<header>`/`<footer>` и структурные партиалы должны переехать в шаблоны
(`header.php`/`footer.php` или `parts/`), а не дублироваться в каждой странице.

**Шаблоны.** Главная — `front-page.php` (Template Name: Home). Новая страница — файл в
корне темы по иерархии WP (`page-<slug>.php`, `page-<id>.php`, `single.php`, `404.php`
и т.д.), внутри `get_header()` → `<main class="main">` → `get_footer()`. Разметка секций
берётся из `layout/app/`; повторяющиеся блоки выносим в `parts/` и подключаем
`get_template_part()`. `index.php` — обязательный fallback, оставлен пустым намеренно.

**PHP-конвенции.** Пути — только через константы `THEME_PATH`, `THEME_URI`, `ASSETS_PATH`,
`ASSETS_URI` (объявлены в `functions.php`). Функции раскладываем по `includes/` и
подключаем через `require_once` в `functions.php`; новое — отдельный файл + `require_once`
с комментариями-секциями в стиле существующих. Комментарии в новом PHP-коде — на английском.
Бизнес-логику не выдумываем: CPT (`includes/custom-post-types.php`) и хлебные крошки
(`includes/breadcrumbs.php`) отключены заглушками — включаются только по явной задаче.
`includes/404-logger.php` подключён и пишет в `wp-content/404-logs/` (вне темы) — не отключать.

**Токены контента.** `includes/tokens.php` подставляет значения полей в контент: в тексте
или визуальном редакторе пишется `[[diagnostic]]`, на выводе получается `$70`. Группа цен
выводится коротко — текущая цена по имени поля, `[[diagnostic_old]]` — старая.
Синтаксис — `[[путь]]` или `[[путь|фильтр|фильтр]]`; путь идёт от полей страницы настроек
`Theme`, точка — вложенность (`advantages.0.advantage_text`). Алиасы: `phone`, `address`,
`hours`. Виртуальные токены: `year`, `site_name`, `site_url`, `phone_tel` (готовая ссылка
`tel:+1…` из `contacts_phone`: только цифры + префикс `+1`), `google_rating` и
`google_reviews` (рейтинг и количество отзывов из данных плагина Google Reviews; пока
плагин не собрал отзывы, токен остаётся в тексте). Фильтры: `money` (`$` перед
числом), `tel` (`tel:` + цифры), `upper`, `lower`, `br` (`nl2br`), `raw` (без `esc_html`).
Неизвестный токен остаётся в тексте как есть. `{{ }}` не использовать: `tag_wrapper()` в
`includes/utilities.php` превращает их в `<strong>`/`</strong>`. Замена работает через
`the_content`, `acf/format_value` и `render_block`. Сырой токен остаётся только при загрузке
значения в поле формы — `fixspark_is_token_form_load()` (`is_admin()` без AJAX: страница
настроек, экран редактирования). Исключение — рендер превью блока: ACF предзагружает HTML
превью уже в запросе экрана редактирования (до фильтра `render_block`), поэтому при флаге
`acf_doing_block_preview` токены подставляются и в предзагруженном превью. Точечно —
`fixspark_option('footer_about')`.

**Текстовый домен.** В `register_nav_menus()` сейчас `'raft'` (наследие стартовой темы).
Не переименовывать без отдельной задачи.

**Шрифты.** `theme.json` объявляет только Inter 400/500, а собранные `@font-face` в CSS
покрывают Inter 400/500/600 и Plus Jakarta Sans 600/700. При изменении набора шрифтов
синхронизировать `layout/app/fonts/`, `components/fonts.scss`, `theme.json` и ассеты темы.

**Выкладка.** `.vscode/ftp-kr.json` — конфиг FTP-выкладки темы; его не читать без
необходимости, не выводить содержимое и не коммитить. Тема заливается на сервер после
переноса ассетов из `layout/dist/`.

## Язык кода и комментариев

- **Комментарии в коде — только на английском.** Это касается SCSS (`//`, `/* */`),
  JS, HTML-комментариев и пометок `TODO`. Русский — язык документации
  (`CLAUDE.md`, `README.md`, `DESIGN.md`), а не кода.
- Тексты интерфейса и контент сайта — тоже английский (см. «HTML и контент»).

## Правила SCSS

1. **Новый файл стилей не подключается руками.** При создании `app/scss/**/*.scss`
   (имя не начинается с `-`) вотчер добавляет в `style.scss` строку
   `// @forward "путь";` — **закомментированную**, перед маркером `// new`. То есть после
   создания файла нужно снять `//` (при повторном событии `add` вотчер раскомментирует
   сам, но полагаться на это не стоит). При удалении файла вотчер, наоборот, комментарий
   возвращает. Без запущенного вотчера директиву добавляй сам, в правильный раздел:
   `utilities` → `global` → `components/*` → `pages/*`.
2. **Маркер `// new` в конце `style.scss` не удалять** — это точка вставки вотчера.
3. Порядок каскада значим: `libs` → `reset` → `utilities` → `global` → `components` → `pages`.
4. **Цвета, отступы, радиусы, тени, типографика — только через `var(--*)` из `global.scss`.**
   Новых hex вне `global.scss` не бывает. Нужного токена нет — берётся ближайший
   существующий, а не изобретается новый.
5. Вложенность — `&__element` / `&--modifier` (BEM-подобная нотация), состояния —
   `&.is-*` или модификатор блока (`header--scrolled`, `header--menu-open`,
   `is-mobile-nav-active`).
6. Один файл = один блок/секция. Файлы компонентов — `.block { &__el {} }`,
   файлы секций — `.section-name { &__el {} }`.
7. **Медиа-запросы пишутся внутри элемента/блока, а не отдельным блоком в конце файла.**
   `&` в медиа-запросе продолжает текущий селектор:
   `&__media { @media (max-width: 64rem) { display: none; } }` —
   а не `.services__media { … }` отдельной секцией ниже. Брейкпоинты — в `rem`
   (`64rem` = 1024px, `40rem` = 640px). Состояния наведения/активности держим
   в своих группах: `@media (min-width: 64rem)`, `@media (hover: hover) and (pointer: fine)`,
   `@media (prefers-reduced-motion: reduce)`. Порядок внутри элемента — от большего
   экрана к меньшему; итоговую сортировку делает `postcss-sort-media-queries`.
8. Отступы — табы; свойства группируются логическими блоками через пустую строку
   (см. существующие файлы, стиль соблюдаем).
9. `libs.scss` — артефакт: он собирается из `layout/gulp/libs.js` (`libsStyles`).
   Библиотеки подключаются только там, не копированием CSS в проект.
10. **SCSS существует только в `layout/app/scss/`.** В теме WordPress SCSS нет: в неё
    попадает уже собранный `assets/css/style.min.css`. Новых `.scss` в
    `themes/fixspark/` не создаём.

### Реальные брейкпоинты вёрстки

`1200px` — контейнер, `1024px` (сетки, gutter 20px), `900px` (мобильная навигация,
`sticky-bar`, каскад `booking`), `720px` (pricing), `640px`, `560px` (gutter 16px,
мобильные отступы секций). `MENU_BREAKPOINT = 900` в `app/js/modules/utils.js`
должен совпадать с CSS для навигации. В SCSS брейкпоинты записываются в `rem`
(`1024px` = `64rem`, `640px` = `40rem`); px остаются в токенах `global.scss`
и в модулях `app/js`.

## Дизайн-система (инварианты)

Палитра и роли — `DESIGN.md` + `:root` в `global.scss`. Главное, что нельзя нарушать:

- **Harbor Navy `--surface-dark` (#0B2A3C)** — hero, тёмные панели, футер.
- **Spark Amber `--accent` (#F2A93B)** — исключительно телефонный призыв («Call») и звёзды
  рейтинга. Не текст, не ссылка, не бордер, не большая заливка. Текст на amber — только `--accent-on` (navy).
- **Pacific Teal `--link` / `--icon` (#0F7C7A)** — ссылки и иконки **только на светлом**;
  единственная teal-заливка на странице — блок `business`.
- **Steel `--on-dark-muted` (#9DB8C9)** — только на тёмных поверхностях.
- Поверхности: 70% white/mist, ~15% teal, ~10% navy, ≤5% amber. Никаких новых оттенков,
  градиентов между brand-цветами и цветных теней.
- Тёмные секции идут через `data-theme="dark-surface"` — это переопределяет
  foreground/border-токены внутри блока. Ставить на секцию или на вложенную панель
  (как `booking__panel`), не на body.
- Глубина: flat → hairline (1px `--border`) → raised (`--elev-raised`). Тень —
  последнее средство, сначала hairline или смена поверхности.
- Типографика: `--font-display` (Plus Jakarta Sans, 600/700) для заголовков и цен,
  `--font-body` (Inter, 400/500/600) для текста. Размеры — только шаги `--text-*`;
  заголовки ≥32px обязаны иметь отрицательный трекинг. Цены — `tabular-nums`.
- Радиусы: `--radius-sm` (инпуты), `--radius-md` (кнопки), `--radius-lg` (карточки),
  `--radius-xl` (крупные панели), `--radius-pill`.
- Контролы: высота `--control-h` (48px), в `sticky-bar`/хэдере — 44px.
- Анимация: только `opacity`/`transform`, ≤200ms; учитывать `prefers-reduced-motion`
  (глобальный блок в `global.scss` уже это делает). Единственное исключение —
  `--motion-page` (400ms) для cross-document перехода между страницами
  (`components/view-transition.scss`).

## HTML и контент

- Семантика обязательна: `header`/`nav`/`main`/`section`/`footer`, `h1` один на страницу,
  заголовки без пропусков уровней, интерактив — `a`/`button`/`input`, а не `div` с `onclick`.
- Доступность: `aria-label` на иконочных кнопках, `aria-hidden="true"` + `focusable="false"`
  на декоративных SVG, `aria-expanded` у бургера (уже реализовано), `.skip-link`,
  `:focus-visible` не убирается.
- Ссылки-якоря соответствуют `id` секций: `#services`, `#pricing`, `#repairs`, `#areas`,
  `#faq`, `#book`, `#top`. Переименование `id` = правка навигации, футера и модулей `app/js`.
- Контент — реальный, конкретный, «trade business», без маркетингового шума
  (см. «Do's and Don'ts» в `DESIGN.md`). Не заменять специфичный текст заглушками.
- У каждой услуги/кейса есть цена рядом с названием; если цены нет в брифе —
  ставится явный плейсхолдер `$—`, а не пропуск строки.
- Телефон `(619) 555-0142` / `tel:+16195550142` — везде одинаковый.
- Форма бронирования пока демонстрационная: `main.js` перехватывает submit, показывает
  `#form-status` и ничего не отправляет. Реальную отправку (AJAX-обработчик на стороне
  WP, письмо/вебхук) добавляем только по явной задаче и реализуем в теме, а не в вёрстке.

## Иконки, изображения, шрифты

- Иконки: положить `*.svg` в `app/img/sprites/`, сборка сделает `sprites.svg`, где
  `stroke`/`fill` заменены на `currentColor`. В разметке:

```html
<svg width="18" height="18" aria-hidden="true" focusable="false">
  <use href="img/sprites.svg#phone" />
</svg>
```

  Цвет иконки задаётся через `color` родителя, размер — атрибутами `width`/`height`.
  Инлайновые path в компонентах не пишем.
- Изображения — в `app/img/`; сборка сама генерирует `webp`/`avif`. В разметке
  указывать `width`/`height` (для `.image-aspect-ratio` JS выставляет `--aspect-ratio`)
  и `loading="lazy"` ниже первого экрана.
- Шрифты: TTF в `app/fonts/`, `@font-face` — через `@mixin font()` в
  `components/fonts.scss`, только Inter (400/500/600) и Plus Jakarta Sans (600/700).
  Новый вес/семейство = новый файл в `app/fonts/` + `@font-face` + `preload` в `header.html`.

## JS

- Точка входа — `app/js/main.js`: только `import` модулей из `app/js/modules/`
  и вызовы их `init*()`-функций. Поведение сгруппировано по блокам страницы
  (`header.js`, `header-dropdowns.js`, `booking-form.js`, `faq-accordion.js`,
  `faq-page.js`, `anchor-links.js`, `cases-filter.js`, `marquee.js`,
  `view-transition.js`, `scroll-cue.js`, `utils.js`).
- Сборщика модулей нет: `main.js` подключён как `<script type="module">`, а Gulp
  прогоняет каждый файл `app/js/**/*.js` через `gulp-uglify` в `dist/js/` с
  сохранением структуры (`dist/js/modules/*.js`). Импорты остаются относительными.
- Новый модуль: `app/js/modules/<name>.js` экспортирует `init<Name>()`, вызов
  добавляется в `main.js` в том же порядке, в котором блок идёт на странице.
  Общее (брейкпоинт, `reduceMotion`, `lockScrollPosition`) — только в `modules/utils.js`.
- Используются `const`/`function`, `document.querySelector*`, `addEventListener`,
  `classList.toggle`; без jQuery и без фреймворков.
- Сторонние библиотеки — только через `layout/gulp/libs.js`: раскомментировать/добавить
  путь из `node_modules`, затем `npx gulp build`. CSS библиотек автоматически попадает
  в `libs.scss`, JS — в `dist/js/libs.min.js` (подключается до `main.js`).
- Сейчас подключён Swiper (слайдер отзывов). Инициализация обёрнута в проверку
  `if (window.Swiper && ...)` — сохранять этот паттерн.
- Подключён FsLightbox (`a[data-fslightbox]`). Плагин сканирует документ сам; группы
  задаются значением атрибута (одно значение = одна картинка без слайдера). Модуль
  `modules/lightbox.js` ре-синкает его (`window.refreshFsLightbox`) и от него же идут
  класс `is-lightbox-open` на `<html>` и переменная `--scrollbar-width`, которыми
  `components/lightbox.scss` удерживает место под скроллбар при открытии фото.
- Скрипты на страницу подключаются в `footer.html`, поэтому специфичный для страницы JS
  должен сам проверять наличие своих элементов.
- Пользовательские CSS-переменные, вычисляемые в JS: `--height-header`, `--vh`,
  `--scrollbar-width`.
- JS пишется только в `layout/app/js/`. В теме лежат уже собранные `assets/js/libs.min.js`,
  `assets/js/main.js` и `assets/js/modules/*.js`; править их в теме нельзя (см. «Тема WordPress»).

## Как добавлять

**Новая секция главной:** разметка — внутри `<main class="main">` в `index.html`
(`<section class="section ..." id="...">` с `.container`, при чередовании — `section--alt`);
стили — новый файл `app/scss/pages/index/<name>.scss`; навигацию/футер обновить при
необходимости. Заголовок секции — через `.section-head` + `.eyebrow` + `.section-lead`.

**Секции главной — партиалы.** Всё, кроме `hero`, лежит в `app/html/` и подключается
из `index.html` через `@@include("html/<name>.html")`: `trust`, `services`, `pricing`,
`repairs`, `reviews`, `business`, `areas`, `faq`, `brands`, `booking`, `marquee`.
Внутри партиала пути `@@include`/`@@loop` задаются относительно него самого
(`@@loop("service-item.html", …)`), а не от корня `app/`.
Чтобы добавить/переставить секцию главной, правь `index.html`, а не дублируй разметку.

**Local-страница района:** готовые страницы — `app/poway.html`, `app/rancho-bernardo.html`,
`app/mira-mesa.html`, `app/escondido.html`. Каждая
собирается из `@@include("html/area-hero.html", {...})` (page-hero + breadcrumbs + facts),
`trust` и всех секций главной в том же порядке; контент секций не меняется.
На `<main>` ставится `data-current-area="<slug>"`, где slug совпадает с `data-area`
карточки в `html/areas.html`. `initAreas()` в `app/js/modules/areas.js` найдёт карточку,
добавит `.is-current` и `aria-current="page"`; подпись `View →` заменяется на
`Current area` (стили — в `pages/index/areas.scss`).

**Новый компонент:** `app/scss/components/<name>.scss` с `.block`/`&__el`/`&--mod`,
разметка — BEM-классы в HTML.

**Новая страница вёрстки:** `app/<page>.html` с двумя `@@include`; стили — `pages/<page>/*.scss`;
общие блоки не дублировать, а использовать существующие компоненты.

**Новая страница WordPress:** файл-шаблон в корне `themes/fixspark/` по иерархии WP
(`page-<slug>.php`, `page-<id>.php`, `single.php`, `archive.php`, `404.php`); внутри
`get_header()` → `<main class="main">` → `get_footer()`. Повторяющиеся блоки — в `parts/`
через `get_template_part()`. Разметку и стили при этом меняем в `layout/app`, затем
переносим собранные ассеты в тему. Динамические данные (заголовок, контент, меню, картинки)
выводим через WP-функции и хелперы из `includes/`.

**Правка в теме без вёрстки:** если задача про PHP-шаблон, хук или вывод данных —
работаем только в `themes/fixspark/`. Если меняется внешний вид или поведение — источник
в `layout/app/`, а тема получает обновлённые ассеты.

## Границы работ

- Не редактировать `layout/dist/**`, `layout/node_modules/**`, `layout/app/scss/libs.scss`
  (генерируемые).
- **Не редактировать `themes/fixspark/assets/**`** — это копии `layout/dist`; правки
  делаются в `layout/app` и переносятся пересборкой. WordPress core, `wp-content/`
  и `wp-config.php` в репозитории отсутствуют и не трогаются.
- Не менять `.vscode/**` (в частности конфиг FTP-выкладки) и не выводить его содержимое.
- Не менять `DESIGN.md`, `prototype/**`, `design/**`, `images/**` без прямого запроса —
  это входные данные дизайна, а не код.
- Не добавлять `package.json`-зависимости без необходимости; проверка новых библиотек —
  через `gulp/libs.js`. Не менять `overrides` в `package.json` без причины.
- Не переводить контент сайта на другой язык и не менять бизнес-факты
  (цены, телефон, лицензия, гарантия) самостоятельно.
- Не «улучшать» дизайн: любое отклонение от `DESIGN.md` — это ошибка, а не инициатива.
- В теме не создавать дубли разметки: если блок уже есть в `layout/app`, он переносится
  в шаблон/партиал, а не пишется заново по памяти.

## Проверка результата

- По умолчанию результат проверяется **только по коду**: `npx gulp build` без ошибок
  Sass/HTML, чтение сгенерированного CSS, разбор разметки и логики.
- Правки в теме проверяются синтаксически: `php -l` по изменённым файлам (если PHP
  доступен в системе) и вычитывание шаблонной логики. Полноценный рендер возможен только
  в WordPress-окружении, поэтому визуальную проверку темы выполняет пользователь.
- **Скриншоты в браузере не делаем** (headless Chrome, `qlmanage`, dev-сервер ради
  визуальной проверки) — это лишний расход времени и токенов. Визуальную проверку
  выполняет пользователь сам.
- Визуальный анализ и скриншоты допускаются только по прямой просьбе пользователя
  проверить/проанализировать внешний вид.

## Чек-лист перед сдачей правки

1. `cd layout && npx gulp build` проходит без ошибок Sass/HTML.
2. Код проверен на отсутствие горизонтального скролла и переполнений на 360 / 768 /
   1024 / 1440 / 1920 (фиксированные ширины, `min-width`, абсолютное позиционирование);
   визуальная проверка в браузере — на стороне пользователя.
3. Мобильная навигация (бургер, Escape, закрытие по ссылке) и `sticky-bar` работают
   на `< 900px`; телефон и «Call» видны на каждом мобильном экране.
4. Фокус виден на всех интерактивных элементах; `prefers-reduced-motion` уважается.
5. Новые стили используют `var(--*)`; hex не появился вне `global.scss`.
6. Amber используется только для телефона/звёзд; teal — только на светлом; тёмных
   секций подряд нет.
7. Цены отображаются с `tabular-nums`, названия услуг и цены стоят парой.
8. Если правка касается темы: синтаксис каждого изменённого `*.php` проверен
   (`php -l`, если PHP доступен в системе); изменены только `themes/fixspark/**`
   (кроме `assets/**`), а `assets/**` обновлены переносом из `layout/dist/`.
