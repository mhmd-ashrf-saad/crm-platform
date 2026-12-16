<?php

use Webkul\Email\Helpers\HtmlFilter;
use Webkul\Email\InboundEmailProcessor\InboundMessageStore;
use Webkul\Email\InboundEmailProcessor\SendgridEmailProcessor;
use Webkul\Email\InboundEmailProcessor\WebklexImapEmailProcessor;

it('strips scripting from a body it is given', function () {
    $filtered = app(HtmlFilter::class)->process(
        '<p>Hello</p><script>alert(document.domain)</script><img src=x onerror=alert(1)>',
        ''
    );

    expect($filtered)->toContain('<p>Hello</p>')
        ->and($filtered)->not->toContain('<script')
        ->and($filtered)->not->toContain('onerror');
});

it('filters the body in the shared store both processors delegate to', function () {
    $storeSource = file_get_contents(
        (new ReflectionClass(InboundMessageStore::class))->getFileName()
    );

    expect($storeSource, 'the shared store must filter the body before storing it')
        ->toContain('htmlFilter->process');

    foreach ([SendgridEmailProcessor::class, WebklexImapEmailProcessor::class] as $processor) {
        $source = file_get_contents((new ReflectionClass($processor))->getFileName());

        expect($source, 'processors must delegate to the shared store')
            ->toContain('InboundMessageStore')
            ->toContain('->store(')
            ->not->toContain("'reply' => \$reply,")
            ->not->toContain("'reply' => \$message->bodies");
    }
});

it('gives the shared store the filter it depends on and both processors the store', function () {
    $storeParameters = (new ReflectionClass(InboundMessageStore::class))->getConstructor()->getParameters();
    $storeTypes = array_map(fn ($parameter) => (string) $parameter->getType(), $storeParameters);

    expect($storeTypes)->toContain(HtmlFilter::class);

    foreach ([SendgridEmailProcessor::class, WebklexImapEmailProcessor::class] as $processor) {
        $parameters = (new ReflectionClass($processor))->getConstructor()->getParameters();

        $types = array_map(fn ($parameter) => (string) $parameter->getType(), $parameters);

        expect($types)->toContain(InboundMessageStore::class);
    }
});
