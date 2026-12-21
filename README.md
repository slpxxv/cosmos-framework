# cosmos

Modularna aplikacja na Laravelu 13 (PHP 8.4): moduły w stylu DDD, ustawienia systemowe, motywy z dziedziczeniem, layouty JSON, panel z użytkownikami i ACL, opcjonalny storefront w React z SSR.

Cosmos to gotowy szkielet aplikacji: klonujesz go, uruchamiasz, a dodatkowe funkcje (CMS, klienci) doinstalowujesz Composerem.

## Wymagania

PHP 8.4, Composer, Node 20+ (dla Reacta), SQLite albo inna baza obsługiwana przez Laravel.

## Instalacja

```bash
git clone git@github.com:slpxxv/cosmos.git sklep && cd sklep
composer setup          # zależności, .env, klucz, baza i administrator, frontend
php artisan serve       # panel: /admin
```

Domyślna baza to SQLite; inną ustaw w `.env` i uruchom `php artisan cosmos:install`.

Przed wdrożeniem ustaw `APP_URL` (z niego powstają linki w e-mailach, sitemap i canonical) oraz `MAIL_*`.

### Storefront

`COSMOS_FRONTEND` w `.env`: `react` (domyślnie, wymaga `npm run build`) albo `blade` (bez Node).

Strona główna to trasa w `routes/web.php` renderująca uchwyt layoutu `home_index_index`; podmień ją albo usuń (np. gdy instalujesz CMS).

## Aktualizacja i wdrożenie

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan cosmos:upgrade      # migracje, cache, pliki statyczne
php artisan optimize
```

Zmiany z nowszej wersji Cosmos pobierasz przez `git pull` z tego repozytorium. Własny kod trzymaj w `modules/<Vendor>/` i `themes/<area>/<Vendor>/`, a zachowanie rdzenia zmieniaj modułem (layouty, `etc/di.php`, zdarzenia) albo motywem – wtedy aktualizacje nie powodują konfliktów.

## Testy

```bash
composer check          # pint + phpunit
```

## Struktura

```
app/                    kod aplikacji w konwencji Laravela
src/Framework/          jądro: moduły, cache, widok, cache stron, segmenty, harmonogram, frontend
modules/Cosmos/         moduły rdzenia
modules/<Vendor>/       moduły projektu
themes/                 motywy: themes/<area>/<Vendor>/<theme>/, area = admin | frontend
resources/js/cosmos/    runtime Reacta; app.tsx i ssr.tsx to punkty wejścia
resources/vite/         wtyczka Vite
config/cosmos.php       ustawienia Cosmos
config/modules.php      włączone/wyłączone moduły (zapisywane przez CLI)
```

Moduł można też dostarczyć jako pakiet Composera: `"type": "cosmos-module"`, `module.json` z polem `name` w katalogu głównym pakietu i autoload PSR-4 dla `Vendor\\Module\\`.

Moduły rdzenia:

| Moduł | Zadanie |
|---|---|
| `Cosmos_Theme` | szablon root, page layouty frontendu, sekcja ustawień *Design* |
| `Cosmos_Backend` | panel: logowanie, menu, dashboard, Grid, cache, lista modułów |
| `Cosmos_Config` | ustawienia: przechowywanie, struktura, ekran w panelu, CLI |
| `Cosmos_User` | administratorzy, role, ACL |
| `Cosmos_UrlRewrite` | przyjazne adresy i przekierowania |
| `Cosmos_Media` | biblioteka plików, skalowanie obrazków |
| `Cosmos_Seo` | sitemap.xml, robots.txt, adresy kanoniczne |
| `Cosmos_Email` | szablony e-maili |

Paczki instalowane osobno:

| Paczka | Zadanie |
|---|---|
| `slpxxv/cosmos-cms` | strony i bloki treści, strona główna |
| `slpxxv/cosmos-customer` | klienci, grupy, logowanie i reset hasła na froncie, segmenty dla full page cache |

```bash
composer config repositories.cosmos-cms vcs git@github.com:slpxxv/cosmos-cms.git
composer require slpxxv/cosmos-cms:dev-main --prefer-source   # repozytorium prywatne: pobieranie przez SSH
php artisan cosmos:upgrade && npm run build
```

## Bezpieczeństwo

- Administrator nie może nadać, zmienić ani usunąć dostępu szerszego niż własny.
- Zmiana hasła kończy pozostałe sesje i unieważnia „remember me”.
- Logowanie: limit prób na konto+IP i na IP.
- Odpowiedzi dostają `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, podstawowe CSP, a po HTTPS także HSTS. Ramki: `COSMOS_FRAME_OPTIONS` (`SAMEORIGIN` domyślnie, `DENY`).

## Moduł

```bash
php artisan cosmos:make:module Acme_Blog --depends=Cosmos_Theme
```

```
modules/Acme/Blog/
├── module.json                 nazwa, wersja, sequence, providers
├── Domain/                     encje, value objects, interfejsy repozytoriów, zdarzenia – czysty PHP
├── Application/                przypadki użycia (Save…, Delete…), DTO, źródła opcji
├── Infrastructure/
│   ├── Persistence/            modele Eloquent + implementacje repozytoriów
│   ├── Database/Migrations/    ładowane automatycznie
│   └── Provider/               opcjonalne service providery (module.json → providers)
├── UI/
│   ├── Http/Controllers/       zwracają Page (widok) albo redirect
│   ├── Block/                  bloki layoutu
│   ├── Grid/                   definicje list w panelu
│   └── Console/                komendy
├── etc/                        deklaracje zbierane ze wszystkich modułów (opis niżej)
├── routes/                     web.php, admin.php, api.php
├── view/<area>/                layout/, page_layout/, templates/, web/  (area: base | frontend | admin)
├── i18n/                       tłumaczenia (JSON + namespace Vendor_Module)
└── Tests/                      uruchamiane przez phpunit (suite „Modules”)
```

**Encje** mają `snapshot()` i `fromSnapshot()`: repozytoria zapisują i odtwarzają cały stan tą parą, a reguły sprawdzane są tylko przy zmianach.

**Zasady warstw.** `Domain` nie zależy od Laravela ani od innych warstw. Zapis zawsze idzie przez `Application` (przypadek użycia waliduje reguły domeny i zapisuje przez interfejs repozytorium). Odczyt na potrzeby UI (gridy, widżety) może czytać `Infrastructure` bezpośrednio. Moduły komunikują się przez kontrakty (`src/Framework/...`, interfejsy w `Domain`) i zdarzenia.

### module.json

```json
{
    "name": "Acme_Blog",
    "version": "1.0.0",
    "sequence": ["Cosmos_Backend"],
    "providers": ["Acme\\Blog\\Infrastructure\\Provider\\BlogServiceProvider"]
}
```

`sequence` – moduły, które muszą być włączone i załadowane wcześniej. Kolejność ładowania decyduje o scalaniu `etc/*.php` i layoutów: późniejszy moduł nadpisuje/rozszerza wcześniejszy. Namespace = `Vendor\Module`, autoload rejestrowany automatycznie.

```bash
php artisan cosmos:module:status
php artisan cosmos:module:enable Acme_Blog     # potem: php artisan migrate
php artisan cosmos:module:disable Acme_Blog
```

### Pliki etc/

| Plik | Zawartość |
|---|---|
| `di.php` | `['singletons' => [Interfejs::class => Implementacja::class], 'bindings' => [...]]` |
| `events.php` | `[Zdarzenie::class => [Listener::class]]` |
| `commands.php` | lista klas komend |
| `config.php` | wartości domyślne ustawień: `'sekcja/grupa/pole' => wartość` |
| `settings.php` | struktura ekranu ustawień (zakładki → sekcje → grupy → pola) |
| `acl.php` | drzewo zasobów ACL |
| `menu.php` | pozycje menu panelu |
| `cache.php` | własne typy cache |
| `schedule.php` | zadania cykliczne: `'Vendor_Module::id' => ['command' lub 'job', 'cron']` |

### Trasy

`routes/web.php` – middleware `web`. `routes/admin.php` – prefiks `/admin`, nazwy `admin.*`, middleware `web` + `admin` (logowanie, area). Dostęp do strony: `->middleware('acl:Acme_Blog::posts')`.

## System szablonów

Strona to zestaw **uchwytów layoutu** (handles). Kontroler zwraca `Page`:

```php
return Page::make('blog_post_view')->title($post->title)->with('post', $post);
// w panelu: AdminPage::make('blog_post_index', __('Posts'), 'Acme_Blog::posts')  // trzeci argument = aktywne menu
```

Ładowane są uchwyty `default` + podane. Dla każdego zbierane są pliki `<handle>.json` w kolejności: moduły (`view/base`, potem `view/<area>`), następnie motywy od najstarszego przodka do aktywnego. Pliki są nakładane po kolei, więc moduł lub motyw może dodawać, zmieniać, przenosić i usuwać elementy innych modułów.

```json
{
    "layout": "1column",
    "update": ["blog_common"],
    "head": {
        "title": "Blog",
        "css": ["Acme_Blog::css/blog.css"],
        "scripts": [{"src": "Acme_Blog::js/blog.js", "defer": true}]
    },
    "body": {"class": "blog"},
    "into": {
        "content": [
            {
                "block": "blog.post",
                "class": "Acme\\Blog\\UI\\Block\\Post",
                "template": "Acme_Blog::post/view",
                "ifconfig": "blog/general/enabled",
                "args": {
                    "title": {"$t": "Post"},
                    "limit": 5,
                    "view_model": {"$object": "Acme\\Blog\\UI\\ViewModel\\PostView"},
                    "back_url": {"$url": "blog.index"},
                    "site": {"$config": "general/site/name"}
                },
                "children": [
                    {"block": "blog.post.meta", "as": "meta", "template": "Acme_Blog::post/meta"}
                ]
            },
            {"container": "blog.aside", "html": {"tag": "aside", "class": "aside"}, "after": "blog.post"}
        ]
    },
    "set": {"blog.post": {"args": {"limit": 10}}},
    "move": [{"element": "blog.aside", "to": "sidebar", "before": "-"}],
    "remove": ["copyright"]
}
```

| Klucz | Znaczenie |
|---|---|
| `layout` | page layout z `page_layout/<nazwa>.json` (`empty`, `1column`, `2columns-left`, `admin-*`); wygrywa ostatni |
| `update` | uchwyty ładowane przed tym plikiem |
| `head`, `body` | tytuł, CSS, skrypty, meta, `remove` zasobów; klasy `<body>` |
| `structure` | elementy główne (używane w page layoutach) |
| `into` | dodaje elementy do istniejącego kontenera/bloku |
| `set` | zmienia istniejący element: `template`, `class`, `args` (scalane), `html`, `before`, `after`, `display` |
| `move`, `remove` | wykonywane na końcu, po wszystkich plikach |

- **Kontener** `{"container": "nazwa", "html": {"tag", "class", "id"}, "children": [...]}` – pusty się nie renderuje (chyba że `renderEmpty`).
- **Blok** `{"block": "nazwa", "class", "template", "args", "children"}` – klasa dziedziczy po `AbstractBlock`, domyślnie `Template`. `acl` i `ifconfig` warunkują wyświetlenie.
- **Argumenty** to zwykłe wartości JSON; obiekty `{"$t"}`, `{"$object"}`, `{"$config"}`, `{"$url", "params"}` są rozwiązywane w trakcie renderowania.
- **Kolejność**: `before`/`after` = nazwa sąsiada albo `-` (pierwszy/ostatni).
- **Walidacja**: nieznany klucz = wyjątek z nazwą pliku. Schemat dla edytora: `src/Framework/View/Layout/layout.schema.json` (w VS Code podpięty przez `.vscode/settings.json`).
- **Szablon** (Blade) dostaje `$block` i każdy argument jako zmienną. `@child('meta')` renderuje dziecko po aliasie, `@child('')` wszystkie; `$block->pageData('post')` – dane z `Page::with()`.
- **Zmiana layoutu w kontrolerze**: `->tap(fn (Layout $l) => $l->getBlock('x')?->setData(...))`.

### Motywy i fallback

```
themes/frontend/Cosmos/orbit/
├── theme.json                       {"title": "Orbit", "parent": "Cosmos/blank"}
├── web/css/orbit.css                pliki motywu:  "css": ["css/orbit.css"]
└── Cosmos_Theme/                    nadpisania dla modułu
    ├── layout/default.json          rozszerza layout modułu
    ├── templates/html/footer.blade.php
    └── web/...
```

Szablon `Vendor_Module::ścieżka` jest szukany: aktywny motyw → motywy nadrzędne → `view/<area>/templates` modułu → `view/base/templates`. Tak samo pliki statyczne. Aktywny motyw: *System → Settings → Design* (`design/theme/frontend|admin`).

Pliki statyczne w trybie deweloperskim serwuje trasa `/static/...`; na produkcji `php artisan cosmos:static:deploy` kopiuje je do `public/static` (z wersją w URL).

Podgląd struktury strony: *Settings → Developer → Template hints* – każdy blok dostaje ramkę z nazwą i ścieżką szablonu.

## Frontend: Inertia + React

`cosmos.frontend.renderer` = `react` (domyślnie w nowych projektach) albo `blade` (domyślnie w rdzeniu, więc starsze instalacje działają bez Node). Panel admina jest zawsze w Blade.

```bash
npm run dev                          # Vite; restart po dodaniu pliku komponentu lub modułu
npm run build                        # klient i SSR
php artisan inertia:start-ssr        # proces SSR (na serwerze pod supervisorem, restart po buildzie)
```

Layouty JSON działają tak samo; blok z `"component": "Vendor_Module::Name"` rysuje komponent React, a jego propsami są `args` (albo `getProps()` bloku). Blok z samym `template` renderuje się na serwerze jako HTML.

- Komponent: `modules/<Vendor>/<Module>/view/frontend/react/<Name>.tsx`; motyw nadpisuje go plikiem `themes/frontend/<V>/<theme>/<Vendor_Module>/react/<Name>.tsx`.
- Dzieci bloku: `children` (wszystkie) i `slot('alias')`.
- Rozszerzenie cudzego komponentu: `view/frontend/react/extensions.tsx` z `registry.wrap(id, ...)` lub `registry.replace(id, ...)` (import z `@cosmos`).
- Kolumny cudzego grida w panelu: `etc/grids.php` → klasa `GridExtension`.

Przełącznik renderera: patrz *Instalacja*.

## Full page cache i segmentacja

```php
return Page::make('catalog_category_view')->cacheable();   // opcjonalnie cacheable(600)
```

Jedna kopia na URL i segment; trafienie omija sesję, bazę i middleware trasy, więc **oznaczaj tylko strony bez danych osobowych**. Strona nie zostanie zapisana, gdy są komunikaty flash lub błędy, zawiera token CSRF, zalogowany jest użytkownik guarda z `page_cache.skip_guards` albo aplikacja dzieli propsy przez `Inertia::share`.

- Segment: klasa `SegmentProvider` wpisana w `etc/segments.php`; w layoucie `"segment": {"customer_group": ["wholesale"]}` (`""` = wartość domyślna).
- Dane odwiedzającego: `PrivateDataProvider` w `etc/private.php`. Trafiają do ciasteczka czytelnego dla JS; w React `<Private name="customer.name"/>`, w Blade `<span data-private="customer.name"></span>`. Nie dawaj tam sekretów.
- Tagi: strona pamięta, z czego powstała – `Page::tag('cms_page:5')`, `AbstractBlock::getCacheTags()` (albo argument `cache_tags`), `PageTags::add()` w serwisie (dodaj tag przed odczytem danych). `CacheManager::flushTags('cms_page:5')` usuwa tylko te strony; model z traitem `FlushesPageCache` robi to sam przy zapisie (tagi `tabela` i `tabela:id`).
- Czyszczenie wszystkiego: `CacheManager::flush('page')`. Ustawienia, layouty i moduły czyszczą go same.
- Segment odwiedzającego odświeża się przy żądaniu spoza cache: po zmianie grupy przez admina stare strony mogą być widoczne do końca życia ciasteczka (`session.lifetime`).

## Przyjazne adresy

```php
$rewriter->assign('cms_page', $page->id, 'o-nas');   // poprzedni adres staje się 301
$rewriter->url('cms_page', $page->id);               // "/o-nas"
$rewriter->freePath('o-nas');                        // "o-nas-2", gdy zajęty
$rewriter->remove('cms_page', $page->id);
```

`Cosmos\UrlRewrite\Application\Service\UrlRewriter`. Stronę pokazuje klasa `UrlHandler` wpisana w `etc/url_handlers.php` (`['cms_page' => PageUrlHandler::class]`). Adresy działają przez `Route::fallback`, więc trasy aplikacji mają pierwszeństwo, a własny fallback w projekcie je wyłącza. Ręczne przekierowania: *System → Tools → URL rewrites*.

## Media

*Content → Media library*: JPEG, PNG, WebP, GIF i PDF (bez SVG), domyślnie do 10 MB (`cosmos.media`; PHP ma osobny limit `upload_max_filesize`, zwykle 2M). Pliki trafiają na dysk `public` (`storage:link` robi `cosmos:install`). W layoucie: blok `Cosmos\Media\UI\Block\Image` z `media_id` (React: `Cosmos_Media::Image`); w formularzu: `MediaField::make('image_id', __('Image'))`; w kodzie: `MediaStorage::url($media, 640)`.

## Formularze w panelu

Klasa `FormDefinition` (`fields`, `load`, `save`) + blok `Cosmos\Backend\UI\Block\Widget\Form`; zapis przez `FormHandler::submit()`. Inny moduł dodaje pola klasą `FormExtension` wpisaną w `etc/forms.php` (`[MediaForm::class => [LicenceFields::class]]`); zapisują się w tej samej transakcji. Formularze użytkowników i ról nie korzystają jeszcze z tego mechanizmu.

## Paczki z modułami

```bash
php artisan cosmos:make:module Acme_Blog --package=../packages   # composer.json, test, phpunit.xml
cd ../packages/acme-blog && composer install && composer test
```

Test paczki dziedziczy po `Cosmos\Framework\Testing\TestCase`. Pakiety npm zadeklaruj w `module.json` (`"npm": {"dayjs": "^1.11"}`); w projekcie `php artisan cosmos:frontend:deps` dopisze je do `package.json`, potem `npm install && npm run build`.

## Zadania cykliczne

```php
// etc/schedule.php
return ['Acme_Blog::publish' => ['command' => 'blog:publish', 'cron' => '*/5 * * * *']];
```

Na serwerze jeden wpis w cronie: `* * * * * php artisan schedule:run`; lista: `php artisan schedule:list`. Uruchomienie jest pomijane, gdy poprzednie jeszcze trwa. Projekt zmienia czas lub wyłącza zadanie w `config/cosmos.php`: `'schedule' => ['Acme_Blog::publish' => false]`.

## SEO

**Ustaw `APP_URL`** – z niego powstają adresy w sitemap i linki canonical (nie z nagłówka Host).

- `/sitemap.xml`: strona główna i wszystkie przyjazne adresy. Szkice ukrywa `SitemapFilter` na `UrlHandler`; inne strony dodaje `SitemapProvider` z `etc/sitemap.php` (po zmianie listy `flushTags('sitemap')`).
- `/robots.txt`: z ustawień *SEO*. Plik `public/robots.txt` ma pierwszeństwo – w starszych projektach usuń go.
- Canonical: automatycznie na stronach `cacheable()` (bez parametrów poza `page`); własny przez `Page::canonical($url)`.

## E-maile i reset hasła

```php
// etc/emails.php
return ['order_placed' => [
    'label' => 'Order placed', 'subject' => 'We got your order',
    'template' => 'Acme_Shop::email/order-placed',          // view/base/templates/email/order-placed.blade.php
    'variables' => ['name', 'order_url'], 'required' => ['order_url'],
]];
```

```php
$sender->send('order_placed', $email, ['name' => $name, 'order_url' => $url]);   // Cosmos\Email\Application\Service\EmailSender
```

Motyw frontendu nadpisuje szablon plikiem `themes/frontend/<V>/<theme>/<Vendor_Module>/templates/email/<nazwa>.blade.php` (ramka: `Cosmos_Email/templates/email/layout.blade.php`). W panelu (*System → Configuration → E-mail templates*) można zastąpić treść zwykłym tekstem z `{{ name }}` – nie jest wykonywany jako szablon – i wysłać sobie test.

Reset hasła: przycisk „Forgot password?” przy logowaniu do panelu (klienci: paczka `cosmos-customer`); link ważny 60 minut i jednorazowy. **Ustaw `APP_URL` i `MAIL_*`** – linki powstają z `APP_URL`, a domyślny `MAIL_MAILER=log` tylko zapisuje wiadomości do logu.

## Wydajność

Serwer WWW musi kompresować odpowiedzi i ustawiać długi `Cache-Control` dla `/build/` i `/static/`:

```nginx
gzip on;
gzip_types text/css application/javascript application/json;
location ~ ^/(build|static)/ { expires 1y; add_header Cache-Control "public, immutable"; }
```

## Ustawienia

`etc/settings.php`:

```php
return [
    'tabs' => ['blog' => ['label' => 'Blog', 'sort' => 30]],
    'sections' => [
        'blog' => [
            'label' => 'Blog', 'tab' => 'blog', 'sort' => 10, 'acl' => 'Acme_Blog::settings',
            'groups' => [
                'general' => [
                    'label' => 'General', 'sort' => 10,
                    'fields' => [
                        'enabled'  => ['label' => 'Enabled', 'type' => 'toggle', 'sort' => 10],
                        'per_page' => ['label' => 'Posts per page', 'type' => 'number', 'rules' => ['integer', 'min:1'],
                                       'depends' => ['enabled' => '1']],
                        'layout'   => ['label' => 'Layout', 'type' => 'select', 'source' => LayoutOptions::class],
                        'api_key'  => ['label' => 'API key', 'type' => 'password'],   // szyfrowane
                    ],
                ],
            ],
        ],
    ],
];
```

Typy: `text textarea number email url select multiselect radios toggle password`. `source` – klasa `Cosmos\Framework\Config\OptionSource`. `processor` – własna konwersja zapisu/odczytu (`Cosmos\Config\Domain\Source\ValueProcessor`). `rules` – reguły walidacji Laravela (tylko stringi, struktura jest cache'owana). Domyślne wartości w `etc/config.php`; `config/cosmos.php → settings` nadpisuje je dla środowiska.

Odczyt:

```php
public function __construct(private ScopeConfig $config) {}   // Cosmos\Framework\Config\ScopeConfig

$this->config->getValue('blog/general/per_page');
$this->config->isSetFlag('blog/general/enabled');
```

Kolejność: wartość zakresu → zakres `default` → `config/cosmos.php` → `etc/config.php`. Magazyn obsługuje zakresy (`scope`, `scope_id`), panel edytuje zakres `default`. Zapis wysyła zdarzenie `SettingsSaved`.

```bash
php artisan cosmos:config:show general/
php artisan cosmos:config:set blog/general/per_page 20
php artisan cosmos:config:set blog/general/per_page --unset
```

## Panel: menu, ACL, listy

```php
// etc/acl.php
return ['Cosmos_Backend::system' => ['children' => [
    'Acme_Blog::posts' => ['label' => 'Posts', 'sort' => 10],
]]];

// etc/menu.php – poziom 1: pozycja w nawigacji, poziom 2 bez trasy: nagłówek grupy w rozwijanej sekcji, poziom 3: link
return [
    'Acme_Blog::blog'  => ['title' => 'Blog', 'icon' => 'content', 'sort' => 50, 'acl' => null],
    'Acme_Blog::posts' => ['title' => 'Posts', 'parent' => 'Acme_Blog::blog', 'route' => 'admin.blog.posts.index'],
];
```

Pozycje menu i bloki z `acl` są ukrywane, gdy rola użytkownika nie ma zasobu (domyślnie `acl` = id pozycji).

Lista w panelu = klasa `GridDefinition` + blok `Grid`:

```php
final class PostsGrid extends GridDefinition
{
    public function query(): Builder { return PostRecord::query(); }
    public function columns(): array
    {
        return [
            Column::make('title', __('Title'))->sortable()->filter(),
            Column::make('status', __('Status'))->filter('select', ['1' => 'On', '0' => 'Off'])
                ->badge([1 => ['On', 'ok'], 0 => ['Off', 'off']]),
            Column::make('created_at', __('Created'))->sortable()->datetime(),
        ];
    }
    public function rowUrl(Model $row): ?string { return route('admin.blog.posts.edit', $row); }
}
```

```json
"into": {"content": [{
    "block": "posts.grid",
    "class": "Cosmos\\Backend\\UI\\Block\\Widget\\Grid",
    "args": {"grid": {"$object": "Acme\\Blog\\UI\\Grid\\PostsGrid"}}
}]}
```

Każdy link z menu trafia też do palety poleceń (⌘K / Ctrl+K). Formularz z atrybutem `data-unsaved-guard` pokazuje pasek „Unsaved changes” i ostrzega przed opuszczeniem strony.

Przyciski akcji strony: blok `Cosmos\Backend\UI\Block\Widget\Button` w kontenerze `page.actions`; podtytuł strony: `Page::with('subtitle', ...)` (argumenty: `label`, `variant`, `route`/`url`, `form`, `method`, `confirm`). Komunikaty po przekierowaniu: `Cosmos\Backend\Application\Service\Messages`.

## Cache

Typy: `config`, `layout`, `structure` (+ z `etc/cache.php`). W kodzie: `CacheManager::remember('typ', 'klucz', fn () => ...)`.

```bash
php artisan cosmos:cache:status
php artisan cosmos:cache:flush [typ…]
php artisan cosmos:cache:toggle off layout     # wygodne przy pracy nad layoutami
```

Po zmianie `etc/*.php` lub plików layoutu wyczyść cache (`structure`, `layout`) albo wyłącz te typy lokalnie.

## Testy

```bash
composer test     # rdzeń, na Orchestra Testbench
composer lint
```

W projekcie: `php artisan test` (testy w `tests/` i `modules/*/*/Tests`).
