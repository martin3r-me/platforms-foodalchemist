<?php

namespace Platform\FoodAlchemist\Exceptions;

/** Rezept-Kategorie mit diesem Namen gibt es in der Hauptgruppe schon — trägt die vorhandene ID, damit der Aufrufer sie nutzen kann. */
final class KategorieDubletteException extends \RuntimeException
{
    public function __construct(public readonly int $vorhandeneId, string $meldung)
    {
        parent::__construct($meldung);
    }
}
