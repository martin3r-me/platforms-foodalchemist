<?php

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistMarkupClass;
use Platform\FoodAlchemist\Services\TeamSettingsService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * MCP-Steuerbarkeit · Phase 0: team_settings.PUT — sichere Skalar-Config schreiben.
 * Deckt Registry-Smoke, Happy-Path + Read-back, Allow-List-Härte (unbekannte Keys),
 * Enum-/Zahl-Validierung und die einzige FK (default_markup_class_id) cross-tenant.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    $this->registry = app(ToolRegistry::class);
    $this->kontext = new ToolContext($this->user, $this->rootTeam);
});

it('Registry-Smoke: team_settings.PUT registriert, Schema=object', function () {
    $tool = $this->registry->get('foodalchemist.team_settings.PUT');
    expect($tool)->not->toBeNull();
    expect($tool->getSchema()['type'] ?? null)->toBe('object');
});

it('schreibt Skalar-Config (Allow-List) und settings.GET/Service spiegeln sie', function () {
    $res = $this->registry->get('foodalchemist.team_settings.PUT')->execute([
        'settings' => [
            'ai_active' => false,
            'kitchen_type' => 'catering',
            'target_food_cost_pct' => 30,
            'default_batch_max_pieces' => 80,
            'cooking_loss_defaults' => ['*' => 12.5],
        ],
    ], $this->kontext);

    expect($res->success)->toBeTrue()
        ->and($res->data['updated'])->toContain('ai_active', 'kitchen_type', 'target_food_cost_pct');

    $svc = app(TeamSettingsService::class);
    expect($svc->kiAktiv($this->rootTeam))->toBeFalse()
        ->and($svc->kuechenTyp($this->rootTeam))->toBe('catering')
        ->and($svc->zielWareneinsatzPct($this->rootTeam))->toBe(30.0)
        ->and($svc->defaultTopfDeckelStueck($this->rootTeam))->toBe(80.0)
        ->and($svc->garverlustDefault($this->rootTeam))->toBe(12.5);

    $get = $this->registry->get('foodalchemist.settings.GET')->execute([], $this->kontext);
    expect($get->data['ai_active'])->toBeFalse()
        ->and($get->data['kitchen_type'])->toBe('catering');
});

it('weist unbekannte/nicht erlaubte Keys ab (VALIDATION_ERROR, nicht still geschrieben)', function () {
    $res = $this->registry->get('foodalchemist.team_settings.PUT')->execute([
        'settings' => ['team_id' => 999, 'ai_active' => false],
    ], $this->kontext);
    expect($res->success)->toBeFalse()->and($res->errorCode)->toBe('VALIDATION_ERROR');
});

it('weist ungültigen kitchen_type und negative Zahlen ab', function () {
    $bad1 = $this->registry->get('foodalchemist.team_settings.PUT')->execute(['settings' => ['kitchen_type' => 'foobar']], $this->kontext);
    expect($bad1->success)->toBeFalse()->and($bad1->errorCode)->toBe('VALIDATION_ERROR');

    $bad2 = $this->registry->get('foodalchemist.team_settings.PUT')->execute(['settings' => ['margin_pct' => -5]], $this->kontext);
    expect($bad2->success)->toBeFalse()->and($bad2->errorCode)->toBe('VALIDATION_ERROR');
});

it('leeres settings-Objekt → VALIDATION_ERROR', function () {
    $res = $this->registry->get('foodalchemist.team_settings.PUT')->execute(['settings' => []], $this->kontext);
    expect($res->success)->toBeFalse()->and($res->errorCode)->toBe('VALIDATION_ERROR');
});

it('Tenancy: fremd-Team-Preisklasse als default_markup_class_id blockt (NOT_FOUND, nichts geschrieben)', function () {
    // Preisklasse gehört Kind A — für Root (Sichtbarkeit nur aufwärts/global) NICHT sichtbar.
    $fremd = FoodAlchemistMarkupClass::create([
        'team_id' => $this->childA->id, 'code' => 'FRD', 'label' => 'Fremd', 'is_inactive' => false,
    ]);

    $res = $this->registry->get('foodalchemist.team_settings.PUT')->execute([
        'settings' => ['default_markup_class_id' => $fremd->id],
    ], $this->kontext);
    expect($res->success)->toBeFalse()->and($res->errorCode)->toBe('NOT_FOUND');

    expect(app(TeamSettingsService::class)->defaultMarkupClassId($this->rootTeam))->toBeNull();
});

it('akzeptiert eigene Preisklasse als default_markup_class_id', function () {
    $eigen = FoodAlchemistMarkupClass::create([
        'team_id' => $this->rootTeam->id, 'code' => 'STD', 'label' => 'Standard', 'is_inactive' => false,
    ]);

    $res = $this->registry->get('foodalchemist.team_settings.PUT')->execute([
        'settings' => ['default_markup_class_id' => $eigen->id],
    ], $this->kontext);
    expect($res->success)->toBeTrue();
    expect(app(TeamSettingsService::class)->defaultMarkupClassId($this->rootTeam))->toBe($eigen->id);
});

/*
 * Spec 53/F: Agenten-Modus des Sprachbefehls — Setting-Roundtrip + MCP-Validierung.
 */

it('voice_agent_mode: ungesetzt fällt auf fragen zurück', function () {
    expect(app(TeamSettingsService::class)->voiceAgentModus($this->rootTeam))->toBe('fragen');
});

it('voice_agent_mode: Roundtrip über team_settings.PUT (auto_sicher, nur_lesen)', function () {
    $res = $this->registry->get('foodalchemist.team_settings.PUT')->execute([
        'settings' => ['voice_agent_mode' => 'auto_sicher'],
    ], $this->kontext);
    expect($res->success)->toBeTrue();
    expect(app(TeamSettingsService::class)->voiceAgentModus($this->rootTeam))->toBe('auto_sicher');

    $this->registry->get('foodalchemist.team_settings.PUT')->execute([
        'settings' => ['voice_agent_mode' => 'nur_lesen'],
    ], $this->kontext);
    expect(app(TeamSettingsService::class)->voiceAgentModus($this->rootTeam))->toBe('nur_lesen');
});

it('voice_agent_mode: unbekannter Wert → VALIDATION_ERROR, nichts geschrieben', function () {
    $res = $this->registry->get('foodalchemist.team_settings.PUT')->execute([
        'settings' => ['voice_agent_mode' => 'irgendwas'],
    ], $this->kontext);
    expect($res->success)->toBeFalse()->and($res->errorCode)->toBe('VALIDATION_ERROR');
    expect(app(TeamSettingsService::class)->voiceAgentModus($this->rootTeam))->toBe('fragen');
});

it('voice_agent_dauerhaft_aktiv: Default AUS, Roundtrip über team_settings.PUT', function () {
    expect(app(TeamSettingsService::class)->voiceAgentDauerhaftAktiv($this->rootTeam))->toBeFalse();

    $res = $this->registry->get('foodalchemist.team_settings.PUT')->execute([
        'settings' => ['voice_agent_dauerhaft_aktiv' => true],
    ], $this->kontext);
    expect($res->success)->toBeTrue();
    expect(app(TeamSettingsService::class)->voiceAgentDauerhaftAktiv($this->rootTeam))->toBeTrue();

    $this->registry->get('foodalchemist.team_settings.PUT')->execute([
        'settings' => ['voice_agent_dauerhaft_aktiv' => false],
    ], $this->kontext);
    expect(app(TeamSettingsService::class)->voiceAgentDauerhaftAktiv($this->rootTeam))->toBeFalse();
});

/*
 * Spec 53/F (3): Konversations-Modus — Vorlesen-Schalter + Stimmen-Wahl.
 */

it('voice_tts_vorlesen: Default AUS, Roundtrip über team_settings.PUT', function () {
    expect(app(TeamSettingsService::class)->voiceTtsVorlesen($this->rootTeam))->toBeFalse();

    $res = $this->registry->get('foodalchemist.team_settings.PUT')->execute([
        'settings' => ['voice_tts_vorlesen' => true],
    ], $this->kontext);
    expect($res->success)->toBeTrue();
    expect(app(TeamSettingsService::class)->voiceTtsVorlesen($this->rootTeam))->toBeTrue();
});

it('voice_tts_stimme: ungesetzt fällt auf alloy zurück, Roundtrip + unbekannter Wert → VALIDATION_ERROR', function () {
    expect(app(TeamSettingsService::class)->voiceTtsStimme($this->rootTeam))->toBe('alloy');

    $res = $this->registry->get('foodalchemist.team_settings.PUT')->execute([
        'settings' => ['voice_tts_stimme' => 'nova'],
    ], $this->kontext);
    expect($res->success)->toBeTrue();
    expect(app(TeamSettingsService::class)->voiceTtsStimme($this->rootTeam))->toBe('nova');

    $bad = $this->registry->get('foodalchemist.team_settings.PUT')->execute([
        'settings' => ['voice_tts_stimme' => 'irgendwas'],
    ], $this->kontext);
    expect($bad->success)->toBeFalse()->and($bad->errorCode)->toBe('VALIDATION_ERROR');
    expect(app(TeamSettingsService::class)->voiceTtsStimme($this->rootTeam))->toBe('nova');   // unverändert
});
