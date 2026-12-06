<?php

namespace OSC\Extension;

/**
 * A command provided by an Omeka S module.
 *
 * Register it in the module's config/module.config.php:
 *     'omeka_s_cli' => ['commands' => [\MyModule\Cli\ListCommand::class]]
 * While the module is active, omeka-s-cli lists and runs it like its own commands. The class is
 * instantiated without constructor arguments.
 *
 * Lifecycle: omeka-s-cli calls configure() to learn the name, arguments and options, parses the command
 * line (adding the global options --base-path, -q, -v, --offline, --color), then calls execute().
 */
interface Command
{
    /** Declare the command's name, description, arguments, options and output formats. */
    public function configure(Definition $definition): void;

    /**
     * Run the command.
     *
     * @return int The exit code: 0 for success. An exception thrown from here is printed as an error
     *             and exits non-zero.
     */
    public function execute(Input $input, Context $context): int;
}
