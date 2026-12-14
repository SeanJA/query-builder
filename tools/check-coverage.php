<?php

declare(strict_types=1);

/**
 * Fail unless the Clover coverage report shows 100% statement and method
 * coverage for the library source.
 *
 * Usage: php tools/check-coverage.php [clover.xml]
 */

$path = $argv[1] ?? 'clover.xml';

if (!is_file($path)) {
    fwrite(STDERR, 'Coverage report not found: ' . $path . PHP_EOL);
    exit(1);
}

$xml = simplexml_load_file($path);

if ($xml === false) {
    fwrite(STDERR, 'Could not parse coverage report: ' . $path . PHP_EOL);
    exit(1);
}

$metrics = $xml->xpath('/coverage/project/metrics');

if ($metrics === [] || !isset($metrics[0])) {
    fwrite(STDERR, 'Coverage report has no project metrics: ' . $path . PHP_EOL);
    exit(1);
}

$metrics = $metrics[0];

$statements = (int) $metrics['statements'];
$coveredStatements = (int) $metrics['coveredstatements'];
$methods = (int) $metrics['methods'];
$coveredMethods = (int) $metrics['coveredmethods'];

$percent = static function (int $covered, int $total): string {
    if ($total === 0) {
        return 'n/a';
    }
    return sprintf('%.2f%%', 100 * $covered / $total);
};

printf(
    'Coverage: %d/%d statements (%s), %d/%d methods (%s)%s',
    $coveredStatements,
    $statements,
    $percent($coveredStatements, $statements),
    $coveredMethods,
    $methods,
    $percent($coveredMethods, $methods),
    PHP_EOL
);

$problems = [];
if ($statements === 0) {
    $problems[] = 'no measurable statements were found';
} elseif ($coveredStatements !== $statements) {
    $problems[] = sprintf(
        'statements are %d/%d (%s), expected 100%%',
        $coveredStatements,
        $statements,
        $percent($coveredStatements, $statements)
    );
}
if ($coveredMethods !== $methods) {
    $problems[] = sprintf(
        'methods are %d/%d (%s), expected 100%%',
        $coveredMethods,
        $methods,
        $percent($coveredMethods, $methods)
    );
}

if ($problems === []) {
    echo 'Coverage is at 100%.' . PHP_EOL;
    exit(0);
}

fwrite(STDERR, 'Coverage is below 100%:' . PHP_EOL);
foreach ($problems as $problem) {
    fwrite(STDERR, '  - ' . $problem . PHP_EOL);
}

$uncovered = [];
foreach ($xml->xpath('//file[line[@count="0"]]') ?: [] as $file) {
    $name = (string) $file['name'];
    foreach ($file->line as $line) {
        if ((int) $line['count'] === 0) {
            $uncovered[] = $name . ':' . $line['num'] . ' (' . $line['type'] . ')';
        }
    }
}

if ($uncovered !== []) {
    fwrite(STDERR, 'Uncovered lines:' . PHP_EOL);
    foreach ($uncovered as $line) {
        fwrite(STDERR, '  ' . $line . PHP_EOL);
    }
}

exit(1);
