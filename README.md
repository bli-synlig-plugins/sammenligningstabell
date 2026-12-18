# Sammenligningstabell

WordPress-plugin for sammenligningstabeller (forsikring m.m.) med nivåkolonner, utvidbare rader, horisontal scroll på smale skjermer, shortcode og Flatsome UX Builder-element.

**Versjon:** 1.4.0 · **Forfatter:** Benjamin Pedersen

## Krav

- WordPress 6.4+
- PHP 8.1+
- Flatsome 3.18+ (kun for UX Builder-elementet)

Shortcode og admin fungerer uten Flatsome.

## Installasjon

1. Last ned release-zip, eller legg mappen `sammenligningstabell` i `wp-content/plugins/`.
2. Aktiver **Sammenligningstabell** under Plugins.

## Admin (engelsk)

Menypunktet **Comparison tables** bruker komponenter fra [kodekassa-ui](https://ui.kodekassa.no).

- Sidebar med alle tabeller, **New table**, og **Settings**.
- **Levels**: kolonnene i tabellen, med rekkefølge og valgfritt bilde fra mediebiblioteket over navnet (media-field fra kodekassa-ui). PNG fungerer rett ut av boksen. SVG krever at WordPress tillater SVG-opplasting.
- **Rows**: etikett, forklaring med rik tekst (fet, kursiv, liste, lenke) og en verdi per nivå:
  Check, Cross, Add-on, Text/price eller Empty. Prikkene i radhodet viser status og kan klikkes for å bytte.
- **Duplicate table**, **Delete table** og en shortcode-boks.
- **Settings**: farger (standardverdier er fargesett A, WCAG AA-kontrast), tekst for tillegg og tomme celler, skjermlesertekst for check/cross, antall synlige kolonner på mobil og desktop, og sticky tabellhode (av/på, med velger for sitt eget fixed/sticky sidehode) og kantlinje under tabellhodet (av/på, farge og tykkelse), hjørneavrunding og om nivåbilder skal bli hvite.

## Frontend

- Fast første kolonne (rad-label) og nivåkolonner med fast bredde, slik at neste kolonne titter fram.
- Scroll-snap, fade på høyre kant og pilknapper ved nivåhodene. Knappene vises bare når tabellen kan scrolles.
- Ingen kortvisning. Labels brytes ikke midt i ord.
- Forklaringen under en rad er like bred som det synlige området og står stille mens tabellen scroller.

### Shortcode

```
[sammenligningstabell id="12"]
[sammenligningstabell id="12" class="min-klasse"]
```

### UX Builder

Elementet **Comparison table** ligger under Content. Velg tabell fra listen.

## Utvikling

Admin-komponentene ligger i `ui/` og er kopiert inn med `wpui` (prefiks `smtui`, tekstdomene `sammenligningstabell`, registeret v1.5.0). Oppdater med:

```bash
npx @kodekassa/ui diff
npx @kodekassa/ui update --to vX.Y.Z
```

Struktur:

```
sammenligningstabell.php        Plugin-header og oppstart
includes/class-smt-*.php        Plugin, repository, settings, admin, frontend, UX Builder
assets/admin.{css,js}           Cellemeny, statusprikker, rik tekst
assets/frontend.{css,js}        Tabell, scroll og utvidbare rader
ui/                             kodekassa-ui (generert, rediger ikke for hånd)
```

## Sticky tabellhode

Slå på «Sticky header» under Settings. Tabellhodet (med pilknappene) står da fast øverst i vinduet mens du scroller forbi tabellen, og første kolonne og pilnavigasjon fungerer som før. Pluginet måler høyden på et fast/sticky sidehode via CSS-selektoren i «Theme header selector» (standard `header#header .header-wrapper`, passer Flatsome) og på WordPress-adminbaren når den er synlig og fast. Merk: `position: sticky` virker ikke hvis en forelder til tabellen har `overflow: hidden/auto`.

## Tabs-variant

Under Settings velger du «Default layout»: **Scroll table** (dagens tabell) eller **Tabs**. Ett enkelt element kan overstyre med `[sammenligningstabell id="4" layout="tabs"]` (eller `layout="scroll"`), og UX Builder-elementet har samme valg. Med tabs blir hvert nivå en tab, og radene viser verdien for valgt nivå, med samme avkrysning/kryss/Tillägg/tekst og utvidbare forklaringer. Tittelen vises over tabs (skjul med `title="hide"` eller i Settings), og hele boksen kan vises som kort med kantlinje og skygge («Tabs: card box»). Tilgjengelighet: tablist/tab/tabpanel, piltaster, Home og End, og første tab vises uten JavaScript. Mange nivåer gir en sidelengs scrollbar tabliste. Sticky header gjelder bare scroll-varianten.

### Responsive layout og tabs-farger

«Default layout» har også valget **Tabs on small screens, scroll table on large**. Brytpunktet (standard 768 px) settes i Settings, eller per element med `breakpoint="700"`: `[sammenligningstabell id="4" layout="responsive" breakpoint="700"]`. Begge variantene ligger i siden, og en media query viser riktig en. Tabs har egne fargevalg i kortet «Tabs colors» (kort, tablinje, tabtekst, aktiv tab og tekst, avkrysning og skillelinjer).

### Tab-baren når tabsene ikke får plass

Under Settings («Tabs: when they do not fit») velger du om tab-baren **scroller sidelengs** eller **wrapper til flere linjer**. Per element: `tabbar="scroll"` eller `tabbar="wrap"` (også i UX Builder).
