<?php

function avatarComponentSource(): string
{
    return file_get_contents(dirname(__DIR__, 2).'/packages/Webkul/Admin/src/Resources/views/components/avatar/index.blade.php');
}

/**
 * Extract the shipped `colorIndex()` method by brace matching, so the test
 * executes the exact function the blade renders rather than a copy of its
 * arithmetic kept in PHP (crm-122).
 */
function avatarColorIndexFunction(string $source): string
{
    $start = strpos($source, 'colorIndex() {');

    expect($start)->not->toBeFalse('the avatar component must define colorIndex()');

    $open = strpos($source, '{', $start);

    $depth = 0;

    $length = strlen($source);

    for ($i = $open; $i < $length; $i++) {
        if ($source[$i] === '{') {
            $depth++;
        } elseif ($source[$i] === '}') {
            $depth--;

            if ($depth === 0) {
                return substr($source, $start, $i - $start + 1);
            }
        }
    }

    throw new RuntimeException('colorIndex() body never closed');
}

function avatarColorIndices(array $names): ?array
{
    $node = trim((string) shell_exec('command -v node 2>/dev/null'));

    if ($node === '') {
        return null;
    }

    $function = avatarColorIndexFunction(avatarComponentSource());

    $harness = 'const names = '.json_encode($names).';'
        .'const out = names.map((name) => {'
        .'  const comp = { name, colors: { background: new Array(8) }, '.$function.' };'
        .'  return comp.colorIndex();'
        .'});'
        .'console.log(JSON.stringify(out));';

    $output = shell_exec($node.' -e '.escapeshellarg($harness).' 2>&1');

    $decoded = json_decode(trim((string) $output), true);

    expect($decoded)->toBeArray("executing the shipped colorIndex() with node failed: {$output}");

    return $decoded;
}

/**
 * @param  mixed  $test  the bound Pest test case, for the skip below
 */
function avatarColorIndicesOrSkip($test, array $names): array
{
    $indices = avatarColorIndices($names);

    if ($indices === null) {
        $test->markTestSkipped('node is not available to execute the avatar colour function');
    }

    return $indices;
}

it('derives the avatar colour from the name instead of a random pick', function () {
    $source = avatarComponentSource();

    expect($source)
        ->not->toContain('Math.random')
        ->toContain('colorIndex()')
        ->toContain("(this.name || '').trim()");
});

it('gives the same name the same palette index on every call', function () {
    $indices = avatarColorIndicesOrSkip($this, [
        'Mohamed Ashraf',
        'Mohamed Ashraf',
        '  Mohamed Ashraf  ',
        'منى سعيد',
        'منى سعيد',
        'Jane Smith',
        '',
        'A',
    ]);

    expect($indices)->toHaveCount(8)
        ->and($indices[0])->toBe($indices[1])
        ->and($indices[0])->toBe($indices[2], 'surrounding whitespace must not change the colour')
        ->and($indices[3])->toBe($indices[4]);
});

it('keeps every index inside the palette, empty names included', function () {
    $names = ['Mohamed Ashraf', 'Jane Smith', 'منى سعيد', 'A', '', '   ', 'Zoë Ñoño', 'x'];

    foreach (avatarColorIndicesOrSkip($this, $names) as $index) {
        expect($index)->toBeInt()
            ->and($index)->toBeGreaterThanOrEqual(0)
            ->and($index)->toBeLessThan(8);
    }
});

it('spreads names across the palette instead of collapsing them onto one pair', function () {
    $names = [
        'Mohamed Ashraf', 'Jane Smith', 'منى سعيد', 'Anna Kowalska', 'Pierre Dubois',
        'يوسف حسن', 'Maria Garcia', 'John Doe', 'سارة أحمد', 'Ken Watanabe',
        'Olga Petrova', 'Ahmed Ali', 'Fatima Noor', 'Lars Nilsen', 'Priya Sharma',
        'Omar Farouk', 'Emma Wilson', 'خالد منصور', 'Sofia Rossi', 'David Cohen',
    ];

    $indices = avatarColorIndicesOrSkip($this, $names);

    expect(array_unique($indices))->toHaveCount(8);
});

it('keeps the eight background and text palette pairs the component shipped with', function () {
    $source = avatarComponentSource();

    expect($source)
        ->toContain("'bg-yellow-200'")
        ->toContain("'bg-red-200'")
        ->toContain("'bg-lime-200'")
        ->toContain("'bg-blue-200'")
        ->toContain("'bg-orange-200'")
        ->toContain("'bg-green-200'")
        ->toContain("'bg-pink-200'")
        ->toContain("'bg-yellow-400'")
        ->toContain("'text-yellow-900'")
        ->toContain("'text-red-900'")
        ->toContain("'text-lime-900'")
        ->toContain("'text-blue-900'")
        ->toContain("'text-orange-900'")
        ->toContain("'text-green-900'")
        ->toContain("'text-pink-900'");
});
