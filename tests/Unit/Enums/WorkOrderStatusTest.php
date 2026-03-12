<?php

declare(strict_types=1);

use App\Enums\WorkOrderStatus;

it('allows valid transitions from new', function () {
    $status = WorkOrderStatus::New;

    expect($status->canTransitionTo(WorkOrderStatus::Triaged))->toBeTrue();
    expect($status->canTransitionTo(WorkOrderStatus::AwaitingTenant))->toBeTrue();
    expect($status->canTransitionTo(WorkOrderStatus::Escalated))->toBeTrue();
    expect($status->canTransitionTo(WorkOrderStatus::Cancelled))->toBeTrue();
});

it('blocks invalid transitions from new', function () {
    $status = WorkOrderStatus::New;

    expect($status->canTransitionTo(WorkOrderStatus::Completed))->toBeFalse();
    expect($status->canTransitionTo(WorkOrderStatus::InProgress))->toBeFalse();
    expect($status->canTransitionTo(WorkOrderStatus::Scheduled))->toBeFalse();
});

it('blocks all transitions from terminal statuses', function () {
    $closed = WorkOrderStatus::Closed;
    $cancelled = WorkOrderStatus::Cancelled;

    expect($closed->allowedTransitions())->toBeEmpty();
    expect($cancelled->allowedTransitions())->toBeEmpty();
});

it('identifies terminal statuses', function () {
    expect(WorkOrderStatus::Closed->isTerminal())->toBeTrue();
    expect(WorkOrderStatus::Cancelled->isTerminal())->toBeTrue();
    expect(WorkOrderStatus::New->isTerminal())->toBeFalse();
    expect(WorkOrderStatus::InProgress->isTerminal())->toBeFalse();
});

it('identifies active statuses', function () {
    expect(WorkOrderStatus::New->isActive())->toBeTrue();
    expect(WorkOrderStatus::Triaged->isActive())->toBeTrue();
    expect(WorkOrderStatus::Closed->isActive())->toBeFalse();
});

it('has labels for all statuses', function () {
    foreach (WorkOrderStatus::cases() as $status) {
        expect($status->label())->toBeString()->not->toBeEmpty();
    }
});

it('allows full happy path transition sequence', function () {
    $sequence = [
        WorkOrderStatus::New,
        WorkOrderStatus::Triaged,
        WorkOrderStatus::Dispatching,
        WorkOrderStatus::AwaitingVendor,
        WorkOrderStatus::Scheduled,
        WorkOrderStatus::InProgress,
        WorkOrderStatus::Completed,
        WorkOrderStatus::Closed,
    ];

    for ($i = 0; $i < count($sequence) - 1; $i++) {
        expect($sequence[$i]->canTransitionTo($sequence[$i + 1]))->toBeTrue(
            "Expected {$sequence[$i]->value} -> {$sequence[$i + 1]->value} to be valid"
        );
    }
});
