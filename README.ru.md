# moonshine-inventory

[English](README.md) | [Deutsch](README.de.md) | **Русский**

Складской учет с **партиями** для магазина MoonShine (`schilinskialexander/moonshine-shop`), MoonShine v5 (Laravel 13).

![moonshine-inventory: Снимок экрана 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-inventory/main/docs/images/inventory.png)

## Возможности

- **Партии для каждого товара** (админ-панель: Склад → Складские остатки): номер партии, вариант, единица, остаток, минимальный остаток и
  при необходимости **отдельная цена продажи** (например, тот же артикул, но новая партия по другой цене). Пусто = цена товара.
- **Движения товаров** (Склад → Движения товаров, только чтение): поступление, продажа, корректировка, возврат на склад,
  в каждой записи указаны количество, остаток после, заказ и администратор.
- Изменение остатка в форме = автоматически записанная **корректировка**.
- **Заказы**: позиции без складской проводки списываются при поступлении заказа (сначала самая старая партия).
  При отмене, возврате средств или сбое они возвращаются на склад; если отмена снята, они списываются снова.
- `StockService` с блокировкой строк: две одновременные продажи не могут продать один и тот же остаток.
  Продажа сверх остатка отклоняется (`INVENTORY_ALLOW_NEGATIVE=false`).
- Быстрые фильтры: в наличии, заканчиваются (≤ минимального остатка), распроданы, неактивные.
- Связь `inventoryBatches` у товара магазина.

## Импорт справочника товаров

```bash
php artisan inventory:import pfad/zur/Artikelstammliste.xlsx --dry-run   # только проверка
php artisan inventory:import pfad/zur/Artikelstammliste.xlsx
php artisan inventory:import pfad/zur/Artikelstammliste.xlsx --update-stock  # взять остатки из списка
```

Одна строка на партию, столбцы (строка заголовков, порядок любой; ожидаются немецкие заголовки): Artikelnummer (артикул),
Charge (партия), Artikelbezeichnung (наименование товара), Produkteigenschaften (свойства товара), Variante (вариант),
Verkaufspreis (цена продажи), Einheit (единица), Lagerbestand (остаток), Kommentar (комментарий).

- Один товар на артикул; отличающаяся цена партии сохраняется как цена партии.
- Один и тот же артикул **и** одна и та же партия несколько раз: отдельный товар с суффиксом `-2`, `-3` … и предупреждение.
- Импорт можно запускать многократно; без `--update-stock` остатки существующих партий не меняются.
- Если налоговой ставки по умолчанию нет, создается ставка «Standard» 19 %.

## Настройка

| Ключ | По умолчанию | Значение |
|---|---|---|
| `low_stock_threshold` (`INVENTORY_LOW_STOCK`) | 5 | Минимальный остаток, можно переопределить для каждой партии |
| `allow_negative` (`INVENTORY_ALLOW_NEGATIVE`) | false | Разрешить продажу сверх имеющегося остатка |
| `consume_shop_orders` | true | Автоматически списывать онлайн-заказы |
| `units` | Stück, Set, Paar, Packung | Варианты единиц для партии |

## Установка

```bash
composer require schilinskialexander/moonshine-inventory
php artisan migrate
```

## Связанные пакеты

| Пакет | Назначение | Связь |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.ru.md) | Магазин: каталог, корзина, оформление, заказы, личный кабинет | обязателен |
| [moonshine-analytics](https://github.com/SchilinskiAlexander/moonshine-analytics/blob/main/README.ru.md) | Аналитика продаж: выручка, заказы, клиенты, налоги, CSV | необязателен |
| [moonshine-pos](https://github.com/SchilinskiAlexander/moonshine-pos/blob/main/README.ru.md) | Касса: создание счета на телефоне и отправка по почте | использует этот пакет |

Все пакеты предназначены для MoonShine 5: [обзор на Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Поддержать проект

Если этот пакет экономит вам время, вы можете сказать спасибо через [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). Я коплю на парусный катамаран. ⛵

## Лицензия

MIT, см. [LICENSE](LICENSE).
