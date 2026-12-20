<?php

use Illuminate\Support\Facades\Queue;
use Platform\FoodAlchemist\Jobs\PreiseTeamNeuJob;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

it('stellt die Team-Preiskaskade als Queue-Job ein statt im Web-Prozess', function () {
    Queue::fake();
    PreiseTeamNeuJob::versenden(1);
    Queue::assertPushed(PreiseTeamNeuJob::class, fn ($job) => $job->teamId === 1 && $job->timeout >= 1800);
});

it('rechnet die Kaskade im Job für das Team', function () {
    $mock = Mockery::mock(\Platform\FoodAlchemist\Services\PricingCascadeService::class);
    $this->seedTeamHierarchy();
    $team = \Platform\Core\Models\Team::query()->firstOrFail();
    $mock->shouldReceive('recomputeTeam')->once()->andReturn(['presentations' => 0, 'concepts' => 0, 'offers' => 0]);
    app()->instance(\Platform\FoodAlchemist\Services\PricingCascadeService::class, $mock);
    (new PreiseTeamNeuJob((int) $team->id))->handle($mock);
});
