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

## Declare it: `Definition`

`configure()` gets a `Definition`; every method returns it, so calls chain.

- `name('prefix:name')`: the prefix must not be one of omeka-s-cli's own (`module:`, `core:`, `item:`, …).
- `description('…')`: one line, shown in the command list and in `--help`.
- `argument($spec, $description, $default)`: positional, read in the order declared.
  - `'<file>'` required, `'[file]'` optional (then `$default`), `'<files...>'` / `'[files...]'` repeat (a list);
    only the last argument may repeat. Declare the required arguments first.
  - The name must differ from omeka-s-cli's own option names: `help`, `version`, `verbose`, `verbosity`,
    `basePath`, `quiet`, `offline`, `color`, and `json`, `table`, `csv` when the command offers them.
- `option($spec, $description, $filter, $default)`: never required; one that is not given has its default.
  - `'-f --force'` a switch: `true` when given, `false` when not (a filter or default is not used).
  - `'--level <n>'` a value, which must follow when the option is given.
  - `'--level [n]'` an optional value: `true` when given without one.
  - One value per option (`'<n...>'` is refused). A flag is a plain name: `--no-cache` is the switch
    `noCache`, `true` when given.
  - `$filter` converts a given value (`'intval'`); it may throw to refuse it, and the message is printed.
  - Flags omeka-s-cli already uses are refused: `-h --help`, `-V --version`, `-v --verbose`, `--verbosity`,
    `-b --base-path`, `-q --quiet`, `--offline`, `--color`, `--debug`, `--skip-extensions`, and the format
    flags the command offers (`-j`, `-t`, `-c`).
- `usage('…')`: an example invocation for `--help`; call it again for more.
- `outputFormats(OutputFormat::Table, …)`: the formats the command offers; each adds its flag
  (`-j --json`, `-t --table`, `-c --csv`).

A command whose definition omeka-s-cli can't use (a reserved name or flag, a name another module
already took) is left out with a warning; everything else keeps working.

## Read the command line: `Input`

`execute()` gets the command's own arguments and options, never the global ones, by camelCase name:
`--active-only` is `activeOnly`, `[file]` is `file`.

- `value('activeOnly')`: one value. A name the command did not declare throws
  `InvalidArgumentException`, so a typo fails at once.
- `values()`: all of them, in declaration order, each with its default when not given.

## Use the rest: `Context`

- `reporter()`: messages for the user (`Reporter`).
- `output()`: the command's result (`Output`).
- `omeka()`: the running Omeka S (`Omeka`): installed, bootstrapped, with administrator rights, started on
  the first call. `getServiceManager()` holds Omeka's services and your module's own, `getApi()` is
  Omeka's API manager, `getPath()` the Omeka S root.

## Messages: `Reporter`

Messages go to **stderr**, one line per call, so they never mix with the data on stdout.
`note()` a step, `info()` detail, `success()` an outcome, `warning()` something that did not stop the
command, `error()` an error, `debug()` only with `-v`, and `section($title, $detail, $status)` a heading.
`-q` leaves only errors. Colour marks status only, and is off when stderr is not a terminal, with
`NO_COLOR`, or with `--color never`.

## Data: `Output`

Data goes to **stdout** and is never silenced by `-q`, so `omeka-s-cli code-snippet:list -j | jq` always works.

- `formatted($data, OutputFormat::Table)`: prints `$data` in the format the user chose with `-j`/`-t`/`-c`,
  or the default you pass. A table or CSV takes a list of rows (arrays of columns); other data is printed
  as JSON. Print the result even when it is empty, so `-j` gives `[]` rather than nothing.
- `format(OutputFormat::Table)`: the chosen format, when you render the data yourself.
- `raw($text)`: text exactly as given, such as an exported document.

## Exit codes and errors

Return 0 for success, or a non-zero exit code to fail. An exception thrown from `execute()` prints its
message as an error (the trace only with `--debug`) and exits 255. Code that must know it runs inside
omeka-s-cli can test `defined('OMEKA_S_CLI_VERSION')`.

## Versions

The package follows semantic versioning; before 1.0, a minor release (0.2) may break the API.

- `Command`, the interface your module implements, never gains a required method: new hooks come as
  separate, optional interfaces.
- The other interfaces are implemented by omeka-s-cli and may gain methods in a minor release; a test
  double that implements one may need them added.
- Later releases may add global options. A command whose flag then clashes is left out with a warning.

## License

MIT, see [LICENSE](LICENSE).
