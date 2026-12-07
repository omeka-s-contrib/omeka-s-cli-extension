<?php
// Smoke test for the contracts: every type loads, and each interface can be implemented as declared.
// Not shipped (export-ignored). Run: php tests/smoke.php

declare(strict_types=1);

namespace OSC\Extension\Tests;

use OSC\Extension\Command;
use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;
use OSC\Extension\Omeka;
use OSC\Extension\Output;
use OSC\Extension\OutputFormat;
use OSC\Extension\Reporter;

foreach (['Command', 'Definition', 'Input', 'Context', 'Reporter', 'Output', 'Omeka', 'OutputFormat'] as $type) {
    require __DIR__ . "/../src/{$type}.php";
}

function check(bool $condition, string $what): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$what}\n");
        exit(1);
    }
}

$definition = new class implements Definition {
    public function name(string $name): static { return $this; }
    public function description(string $description): static { return $this; }
    public function argument(string $spec, string $description = '', mixed $default = null): static { return $this; }
    public function option(string $spec, string $description = '', ?callable $filter = null, mixed $default = null): static { return $this; }
    public function usage(string $text): static { return $this; }
    public function outputFormats(OutputFormat ...$formats): static { return $this; }
};
$input = new class implements Input {
    public function value(string $name): mixed { return null; }
    public function values(): array { return []; }
};
$reporter = new class implements Reporter {
    public function note(string $message): void {}
    public function info(string $message): void {}
    public function success(string $message): void {}
    public function warning(string $message): void {}
    public function error(string $message): void {}
    public function debug(string $message): void {}
    public function section(string $title, ?string $detail = null, ?string $status = null): void {}
};
$output = new class implements Output {
    public function format(OutputFormat $default): OutputFormat { return $default; }
    public function formatted(mixed $data, OutputFormat $default = OutputFormat::Json): void {}
    public function raw(string $text): void {}
};
$context = new class ($reporter, $output) implements Context {
    public function __construct(private Reporter $reporter, private Output $output) {}
    public function reporter(): Reporter { return $this->reporter; }
    public function output(): Output { return $this->output; }
    public function omeka(): Omeka { throw new \LogicException('no Omeka S in the smoke test'); }
};
$command = new class implements Command {
    public function configure(Definition $definition): void
    {
        $definition->name('demo:list')->description('List demos')->option('-f --force')->outputFormats(OutputFormat::Json);
    }
    public function execute(Input $input, Context $context): int
    {
        $context->reporter()->success('done');
        $context->output()->formatted([]);
        return 0;
    }
};

$command->configure($definition);
check($command->execute($input, $context) === 0, 'a command runs');
check(interface_exists(Omeka::class), 'Omeka is an interface');
check(OutputFormat::from('csv') === OutputFormat::Csv, "OutputFormat::from('csv')");
check(
    array_map(fn (OutputFormat $format) => $format->value, OutputFormat::cases()) === ['json', 'table', 'csv'],
    'the OutputFormat values are json, table, csv'
);

echo "ok\n";
