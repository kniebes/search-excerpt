# search-excerpt

Erzeugt aus einem HTML-Text einen kurzen Auszug rund um die Fundstellen eines
Suchbegriffs und hebt die Treffer mit `<mark>` hervor.

## Installation

Das Package liegt nicht auf Packagist. Das Repo muss daher zuerst in der
`composer.json` des Projekts hinterlegt werden:

```json
{
    "repositories": [
        {
            "type": "git",
            "url": "git@github.com:kniebes/search-excerpt.git"
        }
    ]
}
```

```bash
composer require kniebes/search-excerpt:dev-main
```

Benötigt PHP 8.3+ mit `ext-intl` und `ext-mbstring`.

## Verwendung

```php
use Kniebes\SearchExcerpt\SearchExcerpt;

$searchExcerpt = new SearchExcerpt('cafe');

echo $searchExcerpt->create('<p>Das Café am Markt.</p>');
```

```html
Das <mark>Café</mark> am Markt.
```

Eine Instanz lässt sich für beliebig viele Texte wiederverwenden.

## Verhalten

- Der Auszug umfasst maximal 45 Wörter und beginnt bis zu 10 Wörter vor einem
  Treffer. Gekürzte Stellen werden mit `…` markiert.
- Bei mehreren Suchwörtern gewinnt der Ausschnitt, der die meisten
  verschiedenen Suchwörter enthält.
- Gesucht wird am Wortanfang, unabhängig von Groß-/Kleinschreibung und
  Akzenten: `cafe` findet auch `Cafés`.
- Suchwörter mit weniger als 3 Zeichen werden ignoriert.
- Ohne Treffer wird der Textanfang zurückgegeben, ohne Text ein leerer String.
- HTML-Tags werden entfernt, ebenso die Inhalte von `figcaption`, `script` und
  `style`. Die Ausgabe ist bis auf `<mark>` escaped.
