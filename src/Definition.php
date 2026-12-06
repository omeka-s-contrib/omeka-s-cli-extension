<?php

namespace OSC\Extension;

/** What configure() declares. Every method returns the definition, so calls can be chained. */
interface Definition
{
    /**
     * The command name as typed, always 'prefix:name', e.g. 'code-snippet:list'. The prefix must not be
     * one that omeka-s-cli's own commands use (module:, core:, item:, …).
     */
    public function name(string $name): static;

    /** One line, shown in the command list and in --help. */
    public function description(string $description): static;

    /**
     * A positional argument.
     *
     * @param string $raw     '<file>' required, '[file]' optional, '[files...]' optional and repeatable
     *                        (only the last argument may repeat).
     * @param mixed  $default Value when an optional argument is left out.
     */
    public function argument(string $raw, string $description = '', mixed $default = null): static;

    /**
     * An option. Options are never required: one that is not given has its default.
     *
     * @param string        $raw     The flags, short form optional, then what the option takes:
     *                               - '-f --force': a switch, true when given, false when not;
     *                               - '--level <n>': a value, which must follow when the option is given;
     *                               - '--level [n]': an optional value, true when given without one.
     *                               Must not reuse a flag omeka-s-cli already uses: the global options
     *                               (-h --help, -V --version, -v --verbose, --verbosity, -b --base-path,
     *                               -q --quiet, --offline, --color, --debug) and the format flags the
     *                               command offers (-j, -t, -c).
     * @param callable|null $filter  Converts the given value, e.g. 'intval'.
     * @param mixed         $default Value when the option is not given (a switch: false).
     */
    public function option(string $raw, string $description = '', ?callable $filter = null, mixed $default = null): static;

    /** One example invocation, shown in --help; call it again for more. */
    public function usage(string $text): static;

    /** The data formats the command offers; each adds its flag (-j, -t, -c). */
    public function outputFormats(OutputFormat ...$formats): static;
}
