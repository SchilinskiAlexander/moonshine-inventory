# moonshine-inventory

[English](README.md) | **Deutsch** | [Русский](README.ru.md)

Lagerverwaltung mit **Chargen** für den MoonShine-Shop (`schilinskialexander/moonshine-shop`), MoonShine v5 (Laravel 13).

![moonshine-inventory: Bildschirmfoto 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-inventory/main/docs/images/inventory.png)

## Funktionen

- **Chargen je Produkt** (Admin: Lager → Lagerbestand): Chargennummer, Variante, Einheit, Bestand, Meldebestand und
  optional ein **eigener Verkaufspreis** (z. B. gleiche Artikelnummer, neue Charge zu anderem Preis). Leer = Produktpreis.
- **Lagerbewegungen** (Lager → Lagerbewegungen, nur lesend): Wareneingang, Verkauf, Korrektur, Rückbuchung,
  jeweils mit Menge, Bestand danach, Bestellung und Admin.
- Bestand im Formular ändern = automatisch protokollierte **Korrektur**.
- **Bestellungen**: Positionen ohne Buchung werden beim Bestelleingang abgebucht (älteste Charge zuerst).
  Storno, Erstattung oder Fehlschlag buchen zurück; wird ein Storno aufgehoben, wird erneut abgebucht.
- `StockService` mit Zeilensperre: zwei gleichzeitige Verkäufe können nicht denselben Bestand verkaufen.
  Überverkauf wird abgelehnt (`INVENTORY_ALLOW_NEGATIVE=false`).
- Schnellfilter: auf Lager, knapp (≤ Meldebestand), ausverkauft, inaktiv.
- Relation `inventoryBatches` am Shop-Produkt.

## Import der Artikelstammliste

```bash
php artisan inventory:import pfad/zur/Artikelstammliste.xlsx --dry-run   # nur prüfen
php artisan inventory:import pfad/zur/Artikelstammliste.xlsx
php artisan inventory:import pfad/zur/Artikelstammliste.xlsx --update-stock  # Bestand aus der Liste übernehmen
```

Eine Zeile je Charge, Spalten (Kopfzeile, Reihenfolge egal): Artikelnummer, Charge, Artikelbezeichnung,
Produkteigenschaften, Variante, Verkaufspreis, Einheit, Lagerbestand, Kommentar.

- Ein Produkt je Artikelnummer; abweichender Preis einer Charge wird als Chargenpreis gespeichert.
- Gleiche Artikelnummer **und** gleiche Charge mehrfach: eigenes Produkt mit Suffix `-2`, `-3` … und Warnung.
- Mehrfach ausführbar; der Bestand vorhandener Chargen bleibt ohne `--update-stock` unverändert.
- Fehlt eine Standard-Steuerklasse, wird „Standard“ mit 19 % angelegt.

## Konfiguration

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `low_stock_threshold` (`INVENTORY_LOW_STOCK`) | 5 | Meldebestand, je Charge überschreibbar |
| `allow_negative` (`INVENTORY_ALLOW_NEGATIVE`) | false | Verkauf über den Bestand hinaus erlauben |
| `consume_shop_orders` | true | Online-Bestellungen automatisch abbuchen |
| `units` | Stück, Set, Paar, Packung | Auswahl an der Charge |

## Installation

```bash
composer require schilinskialexander/moonshine-inventory
php artisan migrate
```

## Verwandte Pakete

| Paket | Zweck | Beziehung |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.de.md) | Shop: Katalog, Warenkorb, Kasse, Bestellungen, Kundenkonto | erforderlich |
| [moonshine-analytics](https://github.com/SchilinskiAlexander/moonshine-analytics/blob/main/README.de.md) | Verkaufsauswertungen: Umsatz, Bestellungen, Kunden, Steuern, CSV | optional |
| [moonshine-pos](https://github.com/SchilinskiAlexander/moonshine-pos/blob/main/README.de.md) | Kasse: Rechnung am Handy erstellen und per Mail senden | baut auf diesem Paket auf |

Alle Pakete sind für MoonShine 5: [Übersicht auf Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Unterstützen

Wenn dir dieses Paket Zeit spart, kannst du dich über [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander) bedanken. Ich spare auf einen Segelkatamaran. ⛵

## Lizenz

MIT, siehe [LICENSE](LICENSE).
