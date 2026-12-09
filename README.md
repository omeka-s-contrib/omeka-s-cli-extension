# omeka-s-cli-extension

Interfaces for **extension commands**: commands an Omeka S module adds to
[omeka-s-cli](https://github.com/GhentCDH/Omeka-S-Cli). While the module is active, its commands appear in
`omeka-s-cli` next to the built-in ones, with `--help`, the global options and the same output rules.

The package holds interfaces and two enums, no code. omeka-s-cli implements them; your module only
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
        'api' => '^0.2',
        'commands' => [
            \CodeSnippets\Cli\ListCommand::class,
        ],
    ],
];
```

- `commands`: the command classes, a list of class names.
- `api` (optional): a Composer version constraint on this package. When the omeka-s-cli in use provides a
  version outside it, all of the module's commands are left out with a warning. As in Composer, `^0.2`
  allows 0.2.x but not 0.3.

omeka-s-cli reads this from each active module's own configuration, so a disabled or uninstalled module
adds no commands, and each module's `api` applies to its own commands only. The configuration holds class
names only: the command classes are never loaded in the web interface.

A command omeka-s-cli can't use is left out with a warning on stderr, and everything else keeps working:
a class that is missing, doesn't implement `Command` or can't be created, a definition it refuses, a name
in the wrong form or with a prefix omeka-s-cli uses, a name an earlier module took, or a flag a global option
uses. When you type the name of a command that was left out, "Command … not found" says why, as long as the
name has the `prefix:name` form with a prefix omeka-s-cli doesn't use; others are only in the warnings.
omeka-s-cli's [documentation](https://ghentcdh.github.io/Omeka-S-Cli/extensions/) has a complete example
module.

## Declare it: `Definition`

`configure()` gets a `Definition`; every method returns it, so calls chain.

- `name('prefix:name')`: two words joined by one `:`, each a lowercase letter followed by lowercase letters
  and digits, in parts joined by single hyphens (`code-snippet:list`), the form of omeka-s-cli's own
  commands. The prefix must not be one of omeka-s-cli's own (`module:`, `core:`, `item:`, …).
- `description('…')`: one line, shown in the command list and in `--help`.
- `argument($spec, $description, $filter, $default)`: positional, read in the order declared.
  - `'<file>'` required, `'[file]'` optional (then `$default`), `'<files...>'` / `'[files...]'` repeat (a list);
    only the last argument may repeat. Declare the required arguments first.
  - `$filter` converts a given value (`'intval'`), each value of a repeating argument; it may throw to refuse
    it, and the message is printed. A left-out optional argument gets `$default` as is.
  - The name must differ from `help` and `version`, and from `json`, `table` and `csv` when the command
    offers them.
- `option($spec, $description, $filter, $default)`: never required; one that is not given has its default.
  - `'-f --force'` a switch: `true` when given, `false` when not (a filter or default is not used).
  - `'--level <n>'` a value, which must follow when the option is given.
  - `'--level [n]'` an optional value: `true` when given without one.
  - One value per option (`'<n...>'` is refused). A flag is a plain name: `--no-cache` is the switch
    `noCache`, `true` when given.
  - `$filter` converts a given value (`'intval'`); it may throw to refuse it, and the message is printed.
  - Flags omeka-s-cli already uses are refused: `-h --help`, `-V --version`, the global options
    (`-b --base-path`, `--color`, `--debug`, `--offline`, `--skip-extensions`, `--verbosity`, `-q --quiet`,
    `-v --verbose`, and the hidden `--nested`), and the format flags the command offers (`-j`, `-t`, `-c`).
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
  the first call. `getServiceManager()` holds Omeka's services and your module's own (a Laminas
  `ServiceLocatorInterface`: `get()`, `has()`), `getApi()` is Omeka's API manager, `getPath()` the Omeka S
  root.
- `isOffline()`: whether the user asked not to contact remote services (see Offline mode).

## Messages: `Reporter`

Messages go to **stderr**, one line per call, so they never mix with the data on stdout. Each is shown
from a `Verbosity` level on:

| Method | For | Shown from |
|---|---|---|
| `error()` | an error | always, also with `-q` |
| `warning()` | something that did not stop the command | `Outcomes` |
| `success()` | an outcome | `Outcomes` |
| `note()` | a step | `Outcomes` |
| `section($title, $detail, $status)` | a heading | `Outcomes` |
| `info()` | detail | `Detail`, the default |
| `debug()` | debug output | `Debug` (`-vv`) |

The levels, least to most: `Quiet` (`-q`), `Outcomes`, `Detail` (the default), `Verbose` (`-v`),
`Debug` (`-vv`). `isVerbose(Verbosity::Debug)` tells whether the run is at least that verbose, e.g.
before collecting detail only `debug()` would show. A later release may add a level, so never `match`
every case without a `default` arm. Colour marks status only, and is off when stderr is not a terminal,
with `NO_COLOR`, or with `--color never`.

## Offline mode

`--offline` (or `OMEKA_S_CLI_OFFLINE=1`) asks omeka-s-cli not to contact remote services.
`$context->isOffline()` tells your command; one that calls a remote service of its own should honour it:
skip the call, or fail with a clear message.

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

## Conventions

Commands feel like omeka-s-cli's own when they follow its habits:

- **Not found:** look a resource up with `getApi()->read()` (by ID, or by a unique field such as the email),
  and say "… was not found." yourself rather than passing on Omeka's "entity with criteria … not found".
- **`--ignore-not-found`:** when given, a missing resource is a warning ending in "Nothing to do." and exit 0.
- **Exit codes:** 0 for success, also with warnings; 1 when a check finds problems (an integrity check, a
  validation); an exception exits 255.

omeka-s-cli's [documentation](https://ghentcdh.github.io/Omeka-S-Cli/extensions/) has an example command
that does all three.

## Versions

The package follows semantic versioning; before 1.0, a minor release (0.2) may break the API.

- `Command`, the interface your module implements, never gains a required method: new hooks come as
  separate, optional interfaces.
- The other interfaces are implemented by omeka-s-cli and may gain methods in any release; a test double
  that implements one may need them added.
- Later releases may add global options. A command whose flag then clashes is left out with a warning.

## Changes

- 0.2.0: `Omeka::getServiceManager()` returns Laminas' `ServiceLocatorInterface` instead of the concrete
  `ServiceManager` (a test double no longer needs laminas-servicemanager's class). `Definition::argument()`
  takes a `$filter`, third like in `option()`. A module declaring `'api' => '^0.1'` needs `'^0.2'`.
- 0.1.1: `Verbosity`, `Reporter::isVerbose()`, `Context::isOffline()`. An argument may now be named like a
  global option (`verbose`, `offline`, …): only `help` and `version` (and the format names) are reserved.
  Command names follow one form (lowercase words joined by one `:`). The documented `-v` is now `-vv` for
  `debug()`, and the list of taken flags includes `--nested`.
- 0.1.0: the first release.

## License

MIT, see [LICENSE](LICENSE).
