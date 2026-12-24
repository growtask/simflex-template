# Журнал изменений

Все заметные изменения шаблона сайта Simflex CMS (`simflex-template`). Формат —
[Keep a Changelog](https://keepachangelog.com/ru/1.1.0/), версии — [SemVer](https://semver.org/lang/ru/).
Журнал ведётся с версии 4.0. Изменения ядра — в `CHANGELOG.md` пакета `simflex/core`
(`vendor/simflex/core/CHANGELOG.md`).

## [4.0.0] — не выпущена

- Тесты: файл лога сайта выбирается по дате в часовом поясе сайта (`TIMEZONE`, `tests/Support/SiteLog.php`), а не
  консоли тестов (UTC): с полуночи сайта до полуночи UTC тесты, которые ждут записи в логе, падали.
- Тесты компонентов каталога и магазина перенесены в пакеты `simflex/catalog` и `simflex/ecom` (unit
  `*ComponentsTest`, acceptance `Catalog*Cest`, `Market*Cest`). Тесты витрины `/ui` создают страницу сами:
  `AcceptanceTester::haveUiShowcasePage()` и `removeUiShowcasePage()`.
- Тесты HTTPS за прокси (`Request::isHttps()` ядра): unit `Core/RequestHttpsTest` — `X-Forwarded-Proto` только от
  доверенного прокси, последнее значение списка, регистр, пустые и неверные значения, пустой `trustedProxies`,
  флаг `Secure` cookie «Запомнить меня» и сессии; acceptance `Admin/LoginCest::tryToSetSecureCookiesBehindTrustedProxy`
  — `Secure`, `HttpOnly`, `SameSite=Lax` у `PHPSESSID` и cookie «Запомнить меня» при входе за прокси.

- Миграция `63_login_attempt.php`: журнал попыток входа `login_attempt` для защиты от перебора
  (`Simflex\Core\Auth\LoginThrottle` ядра). На существующих сайтах — скопировать миграцию со следующим номером
  и выполнить `./sf migrate/up`; сайту, у которого такая таблица уже есть с теми же колонками, миграция не нужна.
- Тесты входа: `Admin/LoginCest::tryToRenewSessionAndRevokeRememberTokens` (новый идентификатор сессии при входе,
  входе по cookie и выходе; флаги cookie «Запомнить меня»; отзыв токена при новом входе и выходе; продление записи
  `user_auth`), `tryToLockLoginAfterFailures` (остаток попыток, блокировка и одна строка журнала на блокировку);
  unit-тесты `Core/LoginThrottleTest`, `Core/RequestIpTest` (доверенные прокси, подсети), безопасный адрес возврата
  и флаги cookie в `Admin/AuthTest`, `Where::bind()` в `Core/QueryTest`.

- Роль пользователя обязательна: `user.role_id` — `NOT NULL`. Миграция `62_user_role_not_null.php` назначает роль
  «user» записям без роли (без роли вход по сессии, cookie и Basic Auth больше не проходит) и останавливается, если
  такие записи есть, а роли «user» нет. На существующих сайтах — скопировать миграцию.

- Новые начальные пароли сохраняются через `password_hash()`. Миграция `60_revoke_remember_tokens.php`
  отзывает выпущенные токены «Запомнить меня» сайта и админки. После окончания сессии потребуется войти заново.

- Тесты проходят на чистом шаблоне без расширений. `AdminLayoutCest` создаёт свои страницы для проверок списка
  (вместо страницы «Корзина» магазина и второй строки, которых в чистом шаблоне нет). Тесты полей ядра, которые
  есть только в разделах каталога (`FormFieldsCest::tryToEditTags`, фильтр даты в `AdminLayoutCest`,
  `FieldVirtualTable` в `TableEditorCest`), без каталога пропускаются — `AcceptanceTester::skipWithoutTable()`.
- `simflex/file-manager` убран из `require`: файловый менеджер (1.0.0) и редактор texted ставятся с ядром
  (`simflex/core` требует `simflex/file-manager ^1.0` и `simflex/texted ^1.0`). Сайтам: строку
  `"simflex/file-manager": "dev-master"` из `composer.json` удалить, затем `composer update simflex/core`.
- `Unit/Core/FileManagerTest`: пакет `simflex/file-manager` без ядра — свой запрос, ответ `process()`, только POST
  со своего сайта с токеном, корень и системные папки не удаляются, без доступа — 401.
- `Admin/FileManagerCest::tryToDeleteOnlyWhatIsShown`: системные папки не удаляются, не переименовываются и не
  перемещаются (API — 403, в меню нет пунктов); Delete удаляет карточку под фокусом, а не выбранную раньше;
  подтверждение называет файл. Тесты ждут, пока «Удалить», «Применить» и «Переместить сюда» станут доступны
  (идёт поиск ссылок); `tryToConfirmAboveWindow` — на своей папке. `Unit/Core/AssetsTest` — копия статики.
- `Admin/FileManagerCest::tryToRejectForgedAndUnsafeRequests`: символическая ссылка из `uf` на соседнюю папку —
  список, удаление и переименование через неё отвечают 400, ссылка и папка остаются.
- Acceptance-тест `Admin/FileManagerCest::tryToMoveFilesAndFolders`: «Переместить» нескольких отмеченных через
  окно выбора папки, ошибки API `move` (в саму себя, имя занято, корень, без токена); `tryToCheckSeveral`
  проверяет, что галочка выбранного кликом файла не ставится сама.
- В образе PHP (`docker/php/Dockerfile`) — ffmpeg: файловый менеджер сжимает видео при загрузке (по согласию
  пользователя). Сайтам: добавить `RUN apt-get install -y ffmpeg --no-install-recommends` в свой Dockerfile,
  без него видео загружается как есть.
- Acceptance-тесты `Admin/FileManagerCest`: режим отметки (`tryToCheckSeveral`), вопрос о сжатии при загрузке
  через окно, загрузка через API с `compress=1` и без него.
- Acceptance-тесты открывают сайт по `http://simflex-site/` — псевдониму сервиса `app` в `docker-compose.yml`.
  Свежий Chrome (образ `selenium/standalone-chrome:latest`) открывает хост `app` только по https: `.app` —
  домен из списка HSTS preload, и `http://app/` давал `ERR_CONNECTION_REFUSED`. Сайтам: добавить сервису `app`
  `networks: default: aliases: [simflex-site]` и сменить `url` в `tests/Acceptance.suite.yml`.
- `public/uf/.htaccess`: в каталоге загруженных файлов не выполняются скрипты (`php_flag engine off`, запрет
  `.php`, `.phtml`, `.cgi` и т. п.), `nosniff`, CSP `sandbox` — HTML или SVG, открытые напрямую, не выполняют
  скрипты. Сайтам: скопировать файл в `public/uf/` и добавить `!/public/uf/.htaccess` в `.gitignore`.
- Образ Apache включает `mod_headers`, чтобы применять заголовки `nosniff` и CSP `sandbox` из `public/uf/.htaccess`.
  Для существующего контейнера пересоберите образ и перезапустите `app`.
- Acceptance-тест `Admin/FileManagerCest::tryToWarnAboutUsage`: ссылка на файл в записи — API `usage` находит таблицу,
  подтверждение удаления предупреждает. Тесты менеджера — под его свой интерфейс (`fm-*`, окна `<dialog>`).
- Acceptance-тесты `Admin/FileManagerCest`: изменяющие действия API — только POST с CSRF-токеном (GET
  и картинка в тексте ничего не меняют), корень и соседние с `uf` папки недоступны, загрузка не перезаписывает
  файл и сжимает картинку в WebP.
- Acceptance-тесты `Admin/FileManagerCest`: отмена выбора (Esc, крестик, подложка, повторный `open()`,
  `close()`), фильтр `accept` (неподходящий файл не выбирается и не загружается), подтверждение поверх окна
  менеджера и Esc только для верхнего окна.
- Тесты визуального редактора texted (ядро, `simflex/texted`) — `Acceptance/Admin/TextEditorCest`: редактор
  поля открывается без ошибок в консоли, текст сохраняется в базу (Ctrl+S редактора — как «Применить»),
  HTML в обход редактора очищается сервером, картинка выбирается в файловом менеджере и сохраняется,
  закрытое без выбора окно менеджера не блокирует редактор, картинка загружается с компьютера
  (`/admin/text-editor-upload`, WebP в папке записи), без CSRF-токена загрузка не принимается.
  `ExtensionsCest` проверяет редактор texted в параметрах модуля; тест кнопки «Файлы» TinyMCE из `FileManagerCest` заменён тестом выбора картинки в texted.


- `LayoutStylesTest`: каждая CSS-переменная цвета без запасного значения объявлена в палитре.
- Тесты компонентов магазина (часть 6c, чек корзины): `MarketCheckComponentsTest` (3), `MarketCheckCest` (1).
- Тесты компонентов магазина (часть 6b, строки корзины): `MarketCartComponentsTest` (3), `MarketCartCest` (1).
- Тесты компонентов магазина (часть 6a, формы): `MarketFormComponentsTest` (3), `MarketFormCest` (2).
- Тесты компонентов каталога (часть 5f, сравнение): `CompareComponentsTest` (4), `CatalogCompareCest` (1).
- Тесты компонентов каталога (часть 5e, остальные блоки страницы товара): `ProductPageExtraComponentsTest` (5), в
  `CatalogProductPageCest` «Поделиться», магазины и набор.
- Тесты компонентов каталога (часть 5e, информация о товаре): `ProductPageInfoComponentsTest` (3), в
  `CatalogProductPageCest` вкладки и окно.
- Тесты компонентов каталога (часть 5e, блок покупки): `ProductPageBuyComponentsTest` (4), в `CatalogProductPageCest`
  выбор опции и корзина.
- Тесты компонентов каталога (часть 5e, галерея): `ProductPageGalleryComponentsTest` (4), `CatalogProductPageCest`.
- Тесты компонентов каталога (часть 5d): `SpecVariantComponentsTest` (6), `CatalogSpecVariantCest` (вкладки и поиск
  характеристик, копирование, выбор варианта, таблица размеров).
- Тесты компонентов каталога (часть 5c): `FilterListingComponentsTest` (6), `CatalogFilterCest` (раскрытие и сброс группы,
  поиск и «Показать ещё», быстрый фильтр, сортировка, теги панели, вид списка).
- Тесты компонентов каталога (часть 5a): `CatalogComponentsTest`, `CatalogBehaviorCest` (окно поиска, «Показать все»
  в карточке категории, мега-меню, уровни меню телефона); `LayoutStylesTest` проверяет и стили компонентов расширений.
- Витрина UI: разделы компонентов расширений, блоки по ключу «раздел/группа» (`/ui?block=Services/Card`), метка
  пакета компонента; тест `LayoutShowcaseTest::testExtensionSectionComponents`.
- Витрина UI: колонка «На странице» убрана, боковое меню шире (340px) и короче: разделы сворачиваются, открыт один
  раздел и в нём одна группа; общее начало имён (`MarketCheckout…`) приглушено; поиск не прокручивается со списком,
  заголовок открытого раздела остаётся на виду. Кнопка «Свернуть всё» убрана.
- Витрина UI: боковое меню — разделы с группами, свёрнутыми по умолчанию (раскрыта группа текущей страницы),
  счётчики, поиск по названиям и описаниям Figma с клавиатуры (`/`, стрелки, Enter), меню не прыгает после
  перехода, на телефоне прячется за кнопку «Меню». Колонка содержимого занимает всю ширину.
- Тесты компонентов Services: `ServicesComponentsTest` (разметка и доступность), `ServicesBehaviorCest` (фокус карточки,
  период тарифов, тариф в таблице на телефоне, галерея, слайдер шагов).
- Тесты Layout: `LayoutStylesTest` (правила стилей компонентов: переходы на токенах движения, `prefers-reduced-motion`,
  цвета токенами, фокус), `UiMotionA11yTest` (разметка и aria компонентов UI), acceptance `UiBehaviorCest` (поведение
  компонентов на витрине `/ui`).
- Исправлено: acceptance-тесты падали с `ERR_CONNECTION_REFUSED` — Chrome 155 открывал `https://app/` (имя `app`
  совпадает с доменом `.app` из списка HSTS preload). Адрес сайта в `tests/Acceptance.suite.yml` — `http://site.test/`,
  браузер отправляет его на сервис `app` (`--host-resolver-rules`).
- Тесты: `AcceptanceTester::dontSeeLogProblems()` принимает ожидаемые записи лога (`FormCallbackCest` — заявка без токена
  отклонена защитой от ботов); список закрывается с анимацией — `PrivilegeAssignCest` ждёт скрытия; `FileManagerCest`
  ждёт ответа сервера до 10 с; `FormFieldsCest` ждёт ухода удалённого тега (анимация); `PublicRootCest` создаёт
  `public/uf/files`, если его нет. Главная (`Extensions/Content/tpl/index.tpl`) — на `Base/BaseItems/BaseItemsBenefit`.

- Спрайт иконок `public/assets/default/icons/icons.svg`: внутри разделов (`group-action`, `group-direction`…) иконки
  разложены по подгруппам из Figma — вложенные `<g id="group-<раздел>-<подгруппа>" data-title="…">` (`rotate`, `save`,
  `arrow`, `chevron`, `shield`…), иконки без рамки лежат в разделе; соцсети — `social` и `social-monochrome`. Набор
  символов и их id не менялись (1686), `<use href="…#icon-имя">` работает как раньше. Страница UI «Иконки» показывает
  разделы и подгруппы с переключателем «Обычные / Тонкие».
- Витрина UI-компонентов: шаблон страницы `ui` («Витрина UI», `Extensions/Content/tpl/ui.tpl`, только при
  `DEVELOPER=1`) — страница на компонент с примером, всеми вариантами в светлой и тёмной темах, списком файлов и
  разделом «Переопределение»; логика страницы — Alpine.js (`public/assets/default/ui-showcase/`). Чтобы
  открыть витрину, создайте в админке страницу с шаблоном «Витрина UI» (например, адрес `/ui`); компонент
  выбирается параметром `?component=UI/UIBadges/UIBadgesMain`. Страница выводится без шапки, подвала и окна заявки: шаблон `ui.tpl` ставит флаг `Container::set('themeBare', true)`, а `theme/default/index.tpl` по нему пропускает их (свою тему сайта — доработайте так же). Тест `tests/Unit/Layout/LayoutShowcaseTest.php`.
- Спрайт иконок темы `default` (`public/assets/default/icons/icons.svg`) заменён набором из дизайн-системы:
  обычные иконки, `-slim` и соцсети.
- Сервис `cron` в `docker-compose.yml` выполняет `php sf cron/worker` вместо shell-цикла с `sleep`
  и останавливается SIGTERM (`stop_signal`: образ php:apache по умолчанию шлёт SIGWINCH для Apache).
  Сайтам: заменить `command` сервиса `cron` и добавить `stop_signal: SIGTERM`.
- Образ PHP (`docker/php/Dockerfile`) работает без root: служебные каталоги Apache (`/var/run/apache2`,
  `/var/lock/apache2`, `/var/log/apache2`) доступны на запись любому пользователю — контейнер можно запускать
  от любого UID (`user` в compose). Рабочие настройки PHP — `php.ini-production` (ошибки не выводятся в страницу).
  Сайтам: перенести эти строки в свой `docker/php/Dockerfile`.
- Ошибка начальной миграции сохраняет исходное исключение (`previous`) установщика.
- Регрессия страниц проверяет отправку заголовков Response до обычной темы, печати и AJAX-тела.


- Установщик не перезаписывает `.env` при недоступной БД. Ошибки подключения и начальной миграции
  завершают команду с ненулевым кодом; DB_* настраиваются через окружение до запуска.

- `provider/services.php`: убрана группа `api` (окружение `Location::Api` удалено из ядра). Сайтам: удалить группу
  `api` и её строку в комментарии.

- Форма «Связаться с нами»: `Extensions/Form/Components/CallbackForm` и `AjaxForm` — `ApiController`, ответ —
  конверт JSON API. `CallbackHandler::handle()` возвращает пустой массив и бросает `ApiException` (ошибки полей —
  422 с `error.errors`, защита от ботов и неверный метод — 400, не ушла ни по одному каналу — 500) вместо
  `{success, errors, message}`; `AjaxForm`: ошибки каналов — `error.errors` (`mail`). Скрипт формы отправляет JSON.
  Тесты: `FormCallbackCest` (ответы `/form/callback`), `TableActionsCest` (ajax-действия раздела), `CallbackHandlerTest`.

- Docker (`docker/php/Dockerfile`): в контейнере команда `sf` работает из любого каталога (без `./`,
  `/usr/local/bin/sf`); ответы без заголовка `X-Powered-By` (`expose_php = Off`) и без версии Apache в `Server`
  (`ServerTokens Prod`, `ServerSignature Off`). Нужна пересборка образа: `docker compose up -d --build`.

- `user.email` в `04_user.php` — nullable с уникальным индексом: у нескольких пользователей e-mail может быть не
  задан (раньше `''` у двух пользователей давало `Duplicate entry ''`). Пустой e-mail сохраняется как NULL
  (ядро: `Account`). Для существующей БД: `ALTER TABLE user MODIFY email VARCHAR(255) NULL;
  UPDATE user SET email = NULL WHERE email = '';`.

- `composer create-project` очищает `CHANGELOG.md`, `AGENTS.md` и `CLAUDE.md` нового сайта
  (`post-create-project-cmd`): журнал и правила для агентов шаблона сайту не нужны. Команда создания сайта —
  `composer create-project --no-install --ignore-platform-reqs growtask/simflex-template {sitename} 4.0.x-dev`,
  без `--no-scripts`.
- `composer create-project` убирает `composer.lock` из `.gitignore` нового сайта: у шаблона lock-файла нет,
  а сайт хранит его в репозитории и на проде ставит зависимости только `composer install`.
- `public/assets/default/css/site.css` использует новые имена токенов цветов ядра (`--color-main-gray-black`,
  `--color-main-color1-lighter`, `--color-main-gray-white`).
- Unit-тест `Admin/AdminAssetsTest`: стили админки (px на десктопе, отдельный кеш), спрайт иконок админки,
  `renderIcon()` в админке, скрипты-модули.
- Тесты: «Редактор страниц» — `/admin/content/page`; `MenuTest` проверяет исключение на третьем уровне меню.
- Acceptance-тест `Admin/AdminLayoutCest`: сворачивание меню, панель действий списка по числу выбранных строк,
  фильтр через окно и теги на телефоне (карточки списка), тост после сохранения, ошибка обязательного поля.
  `PrivilegeCest` проверяет тост ошибки вместо всплывающего окна старого `app.js`.
- Acceptance-тест `Admin/FormFieldsCest`: поле даты с календарём (клавиатура, год → месяц → день, сохранение
  в формате БД), поле тегов, картинка «Из библиотеки». `ContentCest` — загрузка картинки через `Uploader`.
- Acceptance-тест `Admin/FileManagerCest`: файловый менеджер — папка, загрузка, выбор «Готово», переименование
  из меню, недопустимое имя, удаление с подтверждением; «Из библиотеки» в окне строки поля-таблицы (окно поверх окна);
  кнопка «Файлы» TinyMCE вставляет картинку с адресом от корня.
- Acceptance-тест `Admin/TableEditorCest`: поля-таблицы в форме — строки `FieldTable` (добавление, изменение,
  удаление, сохранение с формой), `FieldVirtualTable` (действия `vtAdd`, `vtEdit`, `vtDelete`), уведомление у новой
  записи. `LoginCest` проверяет текст ошибки входа и отправку формы POST, `ExtensionsCest` — загрузку параметров модуля
  с визуальным редактором и их смену при выборе другого модуля.
- Telegram API поддерживает необязательный прокси: `telegram['proxy']` (в шаблоне — `TELEGRAM_PROXY`). Без значения используется прямое подключение.
- `sf` завершается с кодом, который возвращает `Kernel::runConsole()`: `exit(new \Simflex\Core\Kernel(__DIR__)->runConsole())`.
  Ошибка команды (исключение, неизвестная команда, нет аргумента) даёт ненулевой код и сообщение в stderr.
  Что сделать на сайте: заменить последнюю строку `sf` так же.

Изменения относительно 3.6.2. Шаблон переведён на ядро 4.0: структура админки, меню, привилегии, шаблоны страниц,
компоненты, модули и задачи cron объявляются в коде сайта, а не в базе.

### Несовместимые изменения

- **`ExtensionConfig`:** в `provider/extensions/*.php` свойство `$handlers` → `$adminHandlers`.
- **`time_create`, `time_update`:** миграции таблиц сущностей (пользователи, роли, меню, модули, страницы, настройки, задачи cron, SEO, виджеты) получили колонки автоматически (`createTable()`), таблицы связей, кэшей и журналов — `noTimestamps()`; в `user_auth` колонка `time_create` стала общей.
- **Пути без конечного «/»:** миграции страниц контента (`/catalog`, `/cart`, `/user`, `/blog` и др.) и тесты; адрес со слэшем на конце — 404.
- **Ядро — пакет `simflex/core`** (было `growtask/simflex`, промежуточно — `growtask/simflex-core`):
  `"simflex/core": "dev-master"` в `composer.json`; файловый менеджер — `"simflex/file-manager": "dev-master"`
  (было `growtask/simflex-file-manager`); пути `vendor/simflex/core` в `phpstan.neon` и `PackageInstaller`.
- **PHP 8.4:** образ `php:8.4-apache-bookworm`, `"php": "^8.4"` в `composer.json`.
- **Корень веб-сервера — `public/`:** единственная точка входа `public/index.php` (сайт, админка и файловый
  менеджер `{adminPath}/fm`), статика сайта — `public/assets/<тема>` (`default`), загруженные файлы — `public/uf`. Удалены `index.php`,
  `Admin/index.php`, `fm.php` в корне; `.htaccess` перенесён в `public/`.
- **Миграции без структуры в базе:** удалены миграции `struct_*`, `component`, `component_param`, `module`,
  `module_param`, `admin_menu`, `content_template`, `content_template_param`.
- **Сидеров больше нет:** `database/seeders` удалён, начальные данные пишет `$s->seed()` в миграции, создающей
  таблицу (роли — `02_user_role`, их привилегии — `03_user_role_privilege` и т.д.); таблица `seeder` и запуск
  сидеров при установке и `composer update` убраны.
- **Настройки расширений** — `provider/extensions/` (было `provider/extension/`).
- **Привилегии по имени:** `user_role`, `user_role_privilege`, `user_privilege_personal`, `admin_widget` хранят
  имя привилегии (колонка `privilege`); у ролей нет `npp`.

### Добавлено

- Реальные ресурсы из Figma вместо заглушек: знаки бренда `public/assets/default/images/brand/` (`logo`, `made-in`, `made-by` и варианты `*-dark`), картинки баннера и блока r-form `public/assets/default/images/banner/` (webp до 10 КБ; сидер `19_content.php` ссылается на них; водяной знак макета в картинку формы не попал, взят его градиент), иконки `icon-error` и `icon-alert` в `icons.svg` выгружены из Figma.
- Иконки соцсетей в `public/assets/default/icons/icons.svg` по Figma (наборы `social`, `social-monochrome`): `icon-social-<сеть>`
  (цветные) и `icon-social-monochrome-<сеть>` (`currentColor`) для figma, google, instagram, max, rutube, telegram,
  vkontakte, whatsapp, yandex, yandex-zen, youtube; их использует компонент `Social`. Старые `icon-social-mono-*` оставлены.
- Шапка сайта: ключи настроек `header_banner_text`, `header_banner_button`, `header_banner_link` (строка над шапкой,
  `28_settings.php`), вёрстка модуля «Меню» (`Extensions/Menu/tpl`: `Tab` и `UIDropdownTab`), раздел `header`
  в `public/assets/default/css/site.css` (поля шапки 250 / 45 / 16).
- Стили блоков `fs` (баннер) и `features` (преимущества, сетка 4 / 4 / 2 / 1) и поля страницы `--page-gutter`
  в `public/assets/default/css/site.css`.
- Подвал: раздел `footer` в `public/assets/default/css/site.css` (поля 250 / 45 / 16 / 16, нижний отступ
  `--footer-indent-bottom`: 80 на fullhd и hd, 150 на tablet и mobile как в макете — место под нижнюю панель
  расширений каталога и магазина).
- Миграция `23_menu.php`: колонка `place` (`main` / `footer`) для меню подвала; шаблон сидирует только «Главная»,
  колонки подвала (Информация, FAQ, Правовая информация, Контакты) добавят страницы, когда они появятся в шаблоне,
  и расширения своими миграциями.
- Спрайт `public/assets/default/icons/icons.svg`: иконки `error` и `alert`. Отдельный css сайта
  `public/assets/default/css/site.css` (заготовка для расстановки блоков), подключён в `theme/default/index.tpl`
  после стилей компонентов.
- `provider/components.php`, `provider/modules.php` — компоненты и модули сайта; `provider/cron.php` — задачи cron;
  `provider/templates.php` — шаблоны страниц и их поля (шаблон «Главная»).
- `App\Core\Privilege` — привилегии сайта (`manager`), `config.php`: `privilegeClass`.
- `App\Admin\Menu` — меню админки сайта поверх меню ядра, `config.php`: `adminMenuClass`.
- Разделы админки сайта — классы в `Admin/Handlers/`, реестр — `Admin/handlers.php` (создаются, когда нужны;
  см. документацию «Новый раздел в админке», «Подмена обработчика раздела ядра»).
- Адрес админки из окружения: `ADMIN_PATH`.
- Модели формы обратной связи `ModelCallback`, `ModelCallbackEmail`, `ModelCatalogProduct`.
- Тесты Codeception по подсистемам: acceptance — админка (вход, адрес, меню, привилегии, роли и пользователи,
  CRUD, действия и фильтры списка, «Редактор страниц» с загрузкой изображения, модули и компоненты, cron), сайт,
  доступность только `public/`; unit — ядро (запросы, схема, хелперы, вывод, почта, sms, картинки), админка,
  расширения, код шаблона. Общие шаги в `AcceptanceTester`, `MockDb` для unit-тестов без БД.
- `.php-cs-fixer.php` и `make cs-fix` — проверка стиля ядра и шаблона (в том числе лишних `use`).
- PHPStan (`phpstan.neon`, `make phpstan`) — статический анализ шаблона, ядра и тестов.
- **Приём формы «Связаться с нами».** `POST /form/callback` (`provider/routes.php`, компонент
  `Extensions/Form/Components/CallbackForm`, обработчик `Extensions/Form/CallbackHandler`): проверка на сервере
  (имя, телефон, почта, комментарий до 300 знаков, согласие обязательно), защита от ботов (`FormGuard` ядра),
  отправка по настроенным каналам — почта `form_email` и Telegram `form_tg_token` + `form_tg_chat_id`
  (`Extensions/Form/Notifiers`, каналы подменяются в тестах). Без настроенных каналов заявка пишется в журнал.
- **Блок `r-form`** в `public/assets/default/css/site.css`: рамка, форма слева, картинка справа, вертикально
  на tablet и mobile.
- Тесты: `tests/Unit/App/CallbackHandlerTest.php`, `tests/Unit/Layout/FormComponentsTest.php`,
  `tests/Acceptance/FormCallbackCest.php` (работает на главной, когда в ней есть блок `.r-form` и окно `#callback`).

### Изменено

- Сверка главной с Figma: `site.css` — размеры mobile в `vw` пересчитаны на базу 414; `r-form` — две равные колонки
  (650 + 650), карточка и картинка высотой 638, на mobile рамка во всю ширину, заголовок tablet и mobile 24;
  окно «Связаться с нами» — размер `s` (560) с пояснением (`theme/default/index.tpl`); картинка `r-form` в обёртке.

- `./sf layout/generate` печатает код полей компонентов страницы для `provider/templates.php` вместо записи в БД.
- **Layout — в ядре** (`Simflex\Core\Layout`): `Layout/LayoutBase.php`, `LayoutManager.php`, компоненты, `assetsGlobal`
  и команда `layout` (`Extensions/Layout`) удалены из шаблона. `Layout/` сайта — для своих компонентов (`App\Layout`)
  и переопределения глобальных стилей (`Layout/assetsGlobal`).
- `functions.php` — пустой файл для функций сайта; `url()`, `renderIcon()`, `buildAttrs()`, как и `env()`,
  `asset()`, `getSimflexVersion()`, — в ядре.
- `provider/commands.php` — только команды сайта: `migrate`, `layout` и `cron` объявляет ядро.
- **Загрузка сайта — в ядре:** `Core/Simflex.php`, `console.php`, `cron.php`, `constants.php` удалены.
  `public/index.php` и консоль `sf` (теперь PHP-скрипт) подключают автозагрузчик и создают ядро с корнем сайта:
  `new \Simflex\Core\Kernel(dirname(__DIR__))->runHttp()`, `new \Simflex\Core\Kernel(__DIR__)->runConsole()`. Пути
  и окружение — `Container::getPaths()`, `Container::getLocation()` вместо `SF_*`. Cron: `./sf cron/run` вместо
  `php cron.php`, `--job=<key>` — одна задача сейчас.
- Тема сайта: страница — переменная `$page` (`$page->getMeta()` — заголовок, description, keywords и стили,
  `getContent()`, `getMetaJs()`), настройки сайта — `System\Settings::get()`; `config.php` не задаёт `files`
  (по умолчанию — `provider/*.php`).
- Модели формы без префикса `Model`: `Extensions\Form\Models\Callback`, `CallbackEmail`, `CatalogProduct`;
  `AjaxForm` читает заявку из `Request`.
- **Docker: сервис `php` → `app`** (`docker compose exec app ...`, адрес сайта для acceptance-тестов —
  `http://app/`); том `/var/www:/var/www` убран; порт сайта на хосте — `APP_PORT` в `.env` (по умолчанию 480).
  `db` и `selenium` — в профиле `dev`, его включает `COMPOSE_PROFILES=dev` в `.env`: на сервере (`COMPOSE_PROFILES=`
  или `cron`) `docker compose up -d` запускает только `app` и, по желанию, `cron`.
- Тесты задают запрос `Request::create()`, а не суперглобальными массивами; `ApplicationTest` → `KernelTest`.
- Сервис `cron` в `docker-compose.yml` (профиль `cron`): `./sf cron/run` в начале каждой минуты.
- Модуль «Меню» — из ядра: `App\Extensions\Menu\Menu` — пустой наследник `Simflex\Core\Extensions\Menu\Menu` для своей
  вёрстки, добавлен в `provider/modules.php`.
- Пример контроллера `Extensions/Example` и маршрут `/example` удалены: как сделать компонент и контроллер —
  в документации («Компоненты и модули»).
- Модули «Код» и «Текстовый блок» — из ядра (`Simflex\Core\Extensions\Code`, `Simflex\Core\Extensions\Block`).
- Компоненты и модули сайта возвращают HTML строкой вместо `echo`.
- Комментарии в коде — на русском.
- `docker-compose.yml` без устаревшего `version`.
- `config.php` не собирает объявления расширений сам (`loadExtensions()`, `loadFiles()`, кэш `cache/extensions.php`,
  `cache/files.php`, `CONFIG_DEBUG` убраны): маршруты, события, сервисы и команды расширений объединяет
  `ConfigBase` ядра — сервисы расширения, которых нет у сайта, и слушатели одного события из расширения и сайта
  больше не теряются.

### Исправлено

- Миграции `05_user_privilege_personal` и `06_user_auth`: внешний ключ на `user` с `ON DELETE CASCADE` — пользователь
  с токеном «запомнить меня» или личной привилегией не удалялся.
- Имя класса `App\Extensions\Install\PackageInstaller`: composer-скрипты не находили его.
- Закрыта отдача каталогов `.git` и `.idea` по HTTP.
