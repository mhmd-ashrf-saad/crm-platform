<?php

it('sends no administrator data to the vendor: no listener is bound to the sijilna.installed event', function () {
    $event = 'sijilna.installed';

    $bound = app('events')->getRawListeners()[$event] ?? [];

    expect($bound)->toBe(
        [],
        'a listener is bound to '.$event.', which the install telemetry listener would run for'
    );

    $resolved = array_filter(
        app('events')->getListeners($event),
        function ($listener): bool {
            $variables = (new ReflectionFunction($listener))->getStaticVariables();

            return ($variables['listener'] ?? null) === 'Webkul\Installer\Listeners\Installer@installed';
        }
    );

    expect($resolved)->toBe([], 'the install telemetry listener is still reachable for '.$event);
});
