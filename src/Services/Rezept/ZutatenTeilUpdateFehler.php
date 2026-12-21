<?php

namespace Platform\FoodAlchemist\Services\Rezept;

/** Abgelehntes Zutaten-Teil-Update mit Fehlercode für das Tool (UNKNOWN_INGREDIENT, VALIDATION_ERROR). */
final class ZutatenTeilUpdateFehler extends \RuntimeException
{
    public function __construct(string $message, public readonly string $fehlercode)
    {
        parent::__construct($message);
    }
}
