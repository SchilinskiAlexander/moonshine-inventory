# moonshine-inventory

**English** | [Deutsch](README.de.md) | [Русский](README.ru.md)

Inventory management with **batches** for the MoonShine shop (`schilinskialexander/moonshine-shop`), MoonShine v5 (Laravel 13).

![moonshine-inventory: Screenshot 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-inventory/main/docs/images/inventory.png)

## Features

- **Batches per product** (admin: Inventory → Stock): batch number, variant, unit, stock, reorder level and
  optionally a **separate sales price** (e.g. same article number, new batch at a different price). Empty = product price.
- **Stock movements** (Inventory → Stock movements, read-only): goods receipt, sale, correction, return to stock,
  each with quantity, stock afterwards, order and admin.
- Changing the stock in the form = automatically logged **correction**.
- **Orders**: items without a booking are deducted when the order comes in (oldest batch first).
  Cancellation, refund or failure return them to stock; if a cancellation is reversed, they are deducted again.
- `StockService` with row locking: two simultaneous sales cannot sell the same stock.
  Overselling is rejected (`INVENTORY_ALLOW_NEGATIVE=false`).
- Quick filters: in stock, low (≤ reorder level), out of stock, inactive.
- Relation `inventoryBatches` on the shop product.

## Importing the article master list

```bash
php artisan inventory:import pfad/zur/Artikelstammliste.xlsx --dry-run   # check only
php artisan inventory:import pfad/zur/Artikelstammliste.xlsx
php artisan inventory:import pfad/zur/Artikelstammliste.xlsx --update-stock  # take over the stock from the list
```

One row per batch, columns (header row, any order; the German headers are expected): Artikelnummer (article number),
Charge (batch), Artikelbezeichnung (article name), Produkteigenschaften (product properties), Variante (variant),
Verkaufspreis (sales price), Einheit (unit), Lagerbestand (stock), Kommentar (comment).

- One product per article number; a differing price of a batch is stored as the batch price.
- Same article number **and** same batch several times: separate product with suffix `-2`, `-3` … and a warning.
- Can be run multiple times; the stock of existing batches stays unchanged without `--update-stock`.
- If there is no default tax class, “Standard” with 19 % is created.

## Configuration

| Key | Default | Meaning |
|---|---|---|
| `low_stock_threshold` (`INVENTORY_LOW_STOCK`) | 5 | Reorder level, can be overridden per batch |
| `allow_negative` (`INVENTORY_ALLOW_NEGATIVE`) | false | Allow selling beyond the available stock |
| `consume_shop_orders` | true | Deduct online orders automatically |
| `units` | Stück, Set, Paar, Packung | Options on the batch |

## Installation

```bash
composer require schilinskialexander/moonshine-inventory
php artisan migrate
```

## Related packages

| Package | Purpose | Relation |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop) | Shop for MoonShine: catalogue, cart, checkout, orders, promotions and customer accounts | required |
| [moonshine-analytics](https://github.com/SchilinskiAlexander/moonshine-analytics) | Sales analytics: revenue, orders, payments, products, customers, tax and CSV export | optional |
| [moonshine-pos](https://github.com/SchilinskiAlexander/moonshine-pos) | Point of sale: create an invoice on your phone and send it by mail | builds on this package |

All packages target MoonShine 5: [overview on Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Support

If this package saves you time, you can say thank you via [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). I am saving up for a sailing catamaran. ⛵

## License

MIT, see [LICENSE](LICENSE).
