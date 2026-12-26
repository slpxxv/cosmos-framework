# Changelog

## 0.1.1 (2026-12-26)

Przed aktualizacją: wymagane jest rozszerzenie PHP `intl`.

- Błąd bazy nie utrwala już w cache domyślnych ustawień. Po aktualizacji wyczyść cache.
- Listy w panelu ignorują parametry adresu w postaci tablic zamiast zwracać błąd 500.
- Wyszukiwanie i filtry na listach nie rozróżniają wielkości liter na PostgreSQL, a `%` i `_` są traktowane dosłownie.
- Formularz użytkownika i `cosmos:admin:create` stosują reguły `Password::defaults()`.
- Stopka motywu orbit nie pokazuje już nazwy motywu.
- Lepszy kontrast tekstów pomocniczych w panelu.
- `ext-intl` jest wymagane, `ext-gd` sugerowane.

## 0.1.0 (2026-12-21)

- Aplikacja Laravel 13 z systemem modułów (DDD), motywami z dziedziczeniem i layoutami JSON.
- Panel: użytkownicy, role i ACL, ustawienia, cache, reset hasła, szablony e-maili.
- Frontend: Blade albo Inertia + React z SSR.
- Full page cache z segmentacją i tagami, przyjazne adresy, media, sitemap, robots, canonical.
- Harmonogram zadań modułów, narzędzia dla autorów paczek.
- Licencja MIT.

Klienci są w osobnej paczce `slpxxv/cosmos-customer`, strony i bloki CMS w `slpxxv/cosmos-cms`.
