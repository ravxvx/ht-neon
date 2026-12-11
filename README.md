# HT Neon

Wtyczka WordPress, która nakłada ciemny, fioletowo-różowy wygląd na motyw **ListingPro** na stronie holistictherapists.ie. Nie zmienia plików motywu, wizytówek ani treści stron. Po wyłączeniu wtyczki strona wraca do poprzedniego wyglądu.

## Zrzuty ekranu

Wyrenderowane lokalnie na stylach ListingPro z przykładowymi danymi.

**Strona główna**

![Strona główna](screenshots/home.jpg)

**Podstrona**

![Podstrona](screenshots/inner-page.jpg)

**Telefon**

<img src="screenshots/mobile.jpg" alt="Widok na telefonie" width="320">

Cała strona główna: [screenshots/home-full.jpg](screenshots/home-full.jpg)

## Co robi

- **Nagłówek z logo** (lotos + „Holistic Therapists — Ireland —"), menu, „Log In" i przycisk „Join as a Therapist". Zastępuje nagłówek motywu.
- **Nowa strona główna**: baner z wyszukiwarką podpiętą pod wyszukiwanie ListingPro, cztery zalety, kafelki kategorii, dwa boksy z zachętą, liczniki, ostatnio dodane wizytówki i wpisy z bloga. Dotychczasowa strona główna (Elementor) zostaje nietknięta.
- **Podstrony**: ciemny wygląd całego ListingPro (generowany automatycznie z arkuszy motywu), baner „Are You a Holistic Therapist?" przed stopką. Ciemne podstrony można wyłączyć w ustawieniach.
- **Stopka** z logo, linkami i mediami społecznościowymi z opcji motywu. Zastępuje stopkę motywu.
- **Nadchodzące wydarzenia** (typ wpisu `events` z ListingPro) na stronie głównej.
- **Liczniki** pokazują prawdziwą liczbę opublikowanych wizytówek i kategorii.

## Instalacja

1. Pobierz repozytorium jako ZIP (*Code → Download ZIP*).
2. W WordPressie: *Wtyczki → Dodaj nową → Wyślij wtyczkę na serwer*, wybierz plik ZIP, potem *Włącz*.

Wymagania: WordPress 6.0+, PHP 7.4+, aktywny motyw ListingPro. Przy innym motywie wtyczka nic nie zmienia.

## Tryb podglądu

Po włączeniu wtyczka działa w trybie **Podgląd**: nowy wygląd widzą tylko zalogowani administratorzy. Bez logowania podgląd działa pod adresem `/?ht_preview=1`.

Ustawienia są w *Wygląd → HT Neon*:

- tryb: Podgląd / Włączony / Wyłączony,
- włączanie i wyłączanie nagłówka, stopki, strony głównej, ciemnych podstron, wydarzeń, liczników, banera i paska rejestracji,
- napis i adres przycisku rejestracji (domyślnie `/pricing-plan/`),
- własne zdjęcie w banerze.

Własne menu w nagłówku: *Wygląd → Menu → Zarządzaj położeniem*, pozycja „HT Neon – menu w nagłówku". Bez tego nagłówek pokazuje menu wbudowane we wtyczkę (`htn_natural_nav()`): Find a Therapist, Events, For Practitioners, Resources, Shop (DuoLife), Contact.

## Struktura

- `ht-neon.php` – ustawienia, nagłówek, podmiana szablonu strony głównej, baner rejestracji
- `templates/home.php` – strona główna
- `assets/css/colors.css` – kolor akcentu podmieniony w selektorach ListingPro
- `assets/css/dark-auto.css` – ciemne nadpisania wygenerowane z arkuszy ListingPro, Bootstrapa i bibliotek
- `assets/css/dark.css` – paleta i podstawy ciemnych podstron
- `assets/css/skin.css` – kształty, czcionki i karty na podstronach
- `assets/css/pages.css` – ciemna mapa, lista terapeutów, wizytówka, kontakt, blog, okna logowania
- `assets/css/dashboard.css` + `assets/js/dashboard.js` – ciemny panel użytkownika (sidebar z lotosem, kafelki statystyk, wysuwane menu na telefonie)
- `assets/css/neon.css` – nagłówek, stopka, strona główna, baner
- `assets/js/neon.js` – menu mobilne, okienko logowania, pasek rejestracji
- `assets/img/` – zdjęcia banera, kafelków i boksów

## Status

Aktualna wersja: **3.18.2**. Wtyczka działa na stronie https://www.holistictherapists.ie (serwer CyberPanel / OpenLiteSpeed) w stylu **Natural**.

Wdrożenie: zmiana w `ht-neon.php` → podbicie `Version` i `HTN_VERSION` → spakowanie `ht-neon/{ht-neon.php,assets,templates}` do `dist/ht-neon.zip` → commit → instalacja ZIP-a z `dist/` (nadpisanie). Po instalacji serwer przez ok. 60–90 s może zwracać błąd 500/503 (opcache).

## 3.0.0 — styl „Natural”

Wtyczka ma teraz dwa style do wyboru w **Ustawienia → HT Neon → Styl**:

- **Natural** (domyślny) — jasny, zielono‑złoty, zdjęcie irlandzkich klifów w hero, kafelki „Are you a Therapist? / Running an Event?”, „Browse by Therapy”, karuzele Featured Therapists / Upcoming Events, zielony pasek zaufania. Jasne podstrony ListingPro, zielono‑złota stopka i dashboard.
- **Neon** — dotychczasowy ciemny fiolet/róż.

![Natural – strona główna](screenshots/natural-home.png)

## Zmiany od 3.0

- **3.10–3.12 — cennik:** plany roczne (Standard, Premium +), wyróżniona karta, widok cennika dla niezalogowanych z przełącznikiem Monthly/Annually, linki do cennika w menu, stopce i przycisku „Add a listing”.
- **3.13 — SEO wpisów:** obrazek wyróżniający w treści, brakujące teksty alt, H1 → H2, sekcja „More on…” z linkami wewnętrznymi; wyłączona nakładka Rank Math na obrazkach do social media.
- **3.14 — udostępnianie i marka:** pasek „Share” (LinkedIn, Facebook, X, WhatsApp, e-mail, kopiuj link) na blogu, wydarzeniach i wizytówkach; nowe logo w mailach AffiliateWP i w Rank Math; w stopce „Website by SmartSite.ie”.
- **3.15–3.17 — maile:** jednolity szablon wszystkich maili (ListingPro, WordPress, nowa wizytówka, rejestracja dla użytkownika i admina); ukryte reklamy ListingPro w panelu.
- **3.18 — strony kategorii i miast:** nagłówek H1, tekst wstępu (34 kategorie), licznik wizytówek, własny tytuł i opis SEO.
- **3.18.2 — menu:** pozycja **Shop** → https://www.duolife.ie/ (nowa karta, `rel="noopener sponsored"`).
