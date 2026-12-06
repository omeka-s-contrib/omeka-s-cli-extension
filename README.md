# omeka-s-cli-extension

Interfaces for **extension commands**: commands an Omeka S module adds to
[omeka-s-cli](https://github.com/GhentCDH/Omeka-S-Cli). While the module is active, its commands appear in
`omeka-s-cli` next to the built-in ones, with `--help`, the global options and the same output rules.

The package holds interfaces and one enum, no code. omeka-s-cli implements them; your module only
implements `OSC\Extension\Command`.

## Install

```bash
composer require --dev omeka-s-contrib/omeka-s-cli-extension
```

Development only (autocompletion and static analysis): never bundle it with your module. omeka-s-cli brings
its own copy.

## Write a command

```php
namespace CodeSnippets\Cli;

use OSC\Extension\{Command, Context, Definition, Input, OutputFormat};

final class ListCommand implements Command
{
    public function configure(Definition $definition): void
    {
        $definition
            ->name('code-snippet:list')
            ->description('List the code snippets')
            ->option('--active-only', 'Only list active snippets')
            ->outputFormats(OutputFormat::Table, OutputFormat::Json);
    }

    public function execute(Input $input, Context $context): int
    {
        $snippets = $context->omeka()->getServiceManager()
            ->get('CodeSnippets\Manager')   // illustrative service name
            ->all($input->value('activeOnly'));
        if (!$snippets) {
            $context->reporter()->warning('No snippets found.');   // stderr
        }
        // always output the result, so `-j` gives [] rather than nothing
        $context->output()->formatted($snippets, OutputFormat::Table);
        return 0;
    }
}
```

The class is instantiated without constructor arguments.

## Register it

In your module's `config/module.config.php`:

```php
return [
    // ...
    'omeka_s_cli' => [
        'commands' => [
            \CodeSnippets\Cli\ListCommand::class,
        ],
    ],
];
```

Omeka S merges only the configuration of active modules, so a disabled or uninstalled module adds no
commands. The configuration holds class names only: the command classes are never loaded in the web
interface.

## Rules

- **Names** are `prefix:name`. The prefix must not be one of omeka-s-cli's own (`module:`, `core:`,
  `item:`, …); a clash, or a name another module already took, is skipped with a warning.
- **Options** never reuse a flag omeka-s-cli already uses: the global options (`-h --help`,
  `-V --version`, `-v --verbose`, `--verbosity`, `-b --base-path`, `-q --quiet`, `--offline`, `--color`,
  `--debug`) and the format flags the command offers (`-j`, `-t`, `-c`).
- **Messages go to stderr, data to stdout.** Use `reporter()` for messages (they follow `-q`/`-v`) and
  `output()` for the result, so `omeka-s-cli code-snippet:list -j | jq` always works.
- **Exit codes:** return 0 for success. Return a non-zero code, or throw, to fail; an exception is
  printed as an error.
- Code that must know it runs inside omeka-s-cli can test `defined('OMEKA_S_CLI_VERSION')`.

## License

MIT, see [LICENSE](LICENSE).
