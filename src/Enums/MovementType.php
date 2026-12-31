<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\Enums;

use MoonShine\Support\Enums\Color;

enum MovementType: string
{
    /** Wareneingang (auch Anfangsbestand beim Anlegen oder Import). */
    case Receipt = 'receipt';

    /** Verkauf (Kasse oder Online-Bestellung). */
    case Sale = 'sale';

    /** Bestand manuell korrigiert (Inventur, Bruch, Schwund). */
    case Correction = 'correction';

    /** Rückbuchung nach Storno oder Erstattung einer Bestellung. */
    case Cancellation = 'cancellation';

    public function toString(): string
    {
        return (string) __('moonshine-inventory::messages.movement_types.'.$this->value);
    }

    public function getColor(): Color
    {
        return match ($this) {
            self::Receipt => Color::GREEN,
            self::Sale => Color::BLUE,
            self::Correction => Color::YELLOW,
            self::Cancellation => Color::PURPLE,
        };
    }
}
