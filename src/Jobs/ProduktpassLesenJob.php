<?php

namespace Platform\FoodAlchemist\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Platform\FoodAlchemist\Models\FoodAlchemistProduktpass;
use Platform\FoodAlchemist\Services\Ai\KiExternLauf;
use Platform\FoodAlchemist\Services\Ai\KiExternWiederholbar;
use Platform\FoodAlchemist\Services\Produktpass\ProduktpassService;
use Platform\FoodAlchemist\Support\KiVerursacher;
use Platform\FoodAlchemist\Support\Warteschlange;

/**
 * Produktpass lesen (PDF/Foto → Extrakt → direkte Felder). Läuft auf der INTERAKTIVEN Schlange (Rückfall default,
 * {@see \Platform\FoodAlchemist\Support\Warteschlange::interaktiv()}): ein Mensch wartet auf das Ergebnis, der Job darf nicht hinter Massenläufen stehen. Fehler fängt {@see ProduktpassService::lesen()}
 * selbst (Status `fehler` mit Meldung), der Job bricht deshalb nie mit einer Ausnahme ab.
 *
 * KI dual (#1002): Oberfläche → Plattform-KI; per MCP (`produktpass.POST`, `produktpass.LESEN`, `lieferanten_dokument.ENTSCHEIDEN`) mit `extern`
 * → KI-Auftrag `produktpass.extract` mit Verweis auf die Datei (`produktpass.DATEI`), `ki_auftraege.ANTWORT` startet den Job neu.
 * Bis zur Antwort rollt der Lauf zurück, der Pass steht auf `hochgeladen`.
 */
class ProduktpassLesenJob implements KiExternWiederholbar, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 240;

    // Mit Vorgabewert statt im Konstruktor deklariert: Jobs, die beim Deploy schon in der Schlange liegen, kennen diese Felder nicht
    public bool $extern = false;

    /** Team, das den MCP-Aufruf gestellt hat: nur dort ist der KI-Auftrag sichtbar */
    public ?int $teamId = null;

    public int $versuch = 0;

    public function __construct(public int $produktpassId, bool $extern = false, ?int $teamId = null, int $versuch = 0)
    {
        $this->extern = $extern && $teamId !== null;
        $this->teamId = $teamId;
        $this->versuch = $versuch;
    }

    /** Lauf-Schlüssel eines Passes (auch für die Anzeige offener Aufträge in produktpass.GET). */
    public static function laufKey(int $teamId, int $produktpassId): string
    {
        return "produktpass-lesen:{$teamId}:{$produktpassId}";
    }

    // ── #1002 · KiExternWiederholbar ──
    public function externAktiv(): bool
    {
        return $this->extern;
    }

    public function externSchluessel(): string
    {
        return self::laufKey($this->externTeamId(), $this->produktpassId);
    }

    public function externTeamId(): int
    {
        return (int) $this->teamId;
    }

    public function externVersuch(): int
    {
        return $this->versuch;
    }

    public function externNutzlast(): array
    {
        return ['produktpass_id' => $this->produktpassId, 'team_id' => $this->teamId];
    }

    public static function fromExternNutzlast(array $nutzlast, int $versuch): static
    {
        return (new static((int) $nutzlast['produktpass_id'], true, (int) $nutzlast['team_id'], $versuch))->onQueue(Warteschlange::interaktiv());
    }

    public function handle(ProduktpassService $svc): void
    {
        $pass = FoodAlchemistProduktpass::find($this->produktpassId);
        if ($pass === null || in_array($pass->status, ['verworfen', 'gelesen'], true)) {
            return;   // gelöscht/verworfen oder schon gelesen (doppelter Dispatch) → nichts tun
        }
        // KI-Abrechnung: der Lesevorgang gehört dem Besitzer-Team des Produktpasses (Unter-Team → Hauptteam); Pass des globalen Stamms (ohne Team) = Plattform.
        // Extern zählt das aufrufende Team: der KI-Auftrag gehört ihm, sonst findet es ihn nicht.
        $kontext = $this->extern ? $this->externTeamId() : ($pass->team_id !== null ? (int) $pass->team_id : KiVerursacher::KONTEXT_PLATTFORM);
        KiVerursacher::imKontext($kontext, fn () => app(KiExternLauf::class)->fuehreAus($this, fn () => $svc->lesen($pass)));
    }
}
