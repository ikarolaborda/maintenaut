<?php

declare(strict_types=1);

use App\Enums\Urgency;

it('has correct sla hours for each urgency level', function () {
    expect(Urgency::Emergency->slaHours())->toBe(4);
    expect(Urgency::Urgent->slaHours())->toBe(24);
    expect(Urgency::Standard->slaHours())->toBe(72);
    expect(Urgency::Low->slaHours())->toBe(168);
});

it('has labels for all urgency levels', function () {
    foreach (Urgency::cases() as $urgency) {
        expect($urgency->label())->toBeString()->not->toBeEmpty();
    }
});
