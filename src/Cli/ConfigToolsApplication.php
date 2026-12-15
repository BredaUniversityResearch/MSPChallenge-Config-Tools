<?php

namespace MspChallenge\ConfigTools\Cli;

use MspChallenge\ConfigTools\SessionConfigValidator;
use Symfony\Component\Console\Application;

/**
 * The config tools on their own: the app:config:* commands, without the server. There is no kernel, no database and no
 * container, so that it can be packaged (a phar) and used by other programs, such as the config editor, and in the
 * CI of a repository with configs. The MSP Challenge server uses the same commands from this package.
 *
 * The default of --dir is the folder that the tool is run in (the working directory). In the server the commands
 * default to ServerManager/configfiles.
 *
 * Start it with bin/config-tools. See docs/config-tools-cli.md for what the commands tell programs.
 */
final class ConfigToolsApplication extends Application
{
    /** Replaced by the version of the release when the tool is built (Box: git-version). */
    private const string VERSION = '@git-version@';

    /**
     * @param ?string $workingDirectory where relative paths are relative to (default: the working directory)
     */
    public function __construct(?string $workingDirectory = null)
    {
        parent::__construct('config-tools', str_starts_with(self::VERSION, '@') ? 'dev' : self::VERSION);
        $workingDirectory ??= getcwd() ?: '.';
        $validator = new SessionConfigValidator();
        $this->addCommands([
            new ConfigListCommand($workingDirectory, '.'),
            new ConfigValidateCommand($workingDirectory, $validator, '.'),
            new ConfigMergeCommand($workingDirectory, '.'),
            new ConfigMergeAllCommand($workingDirectory, '.'),
            new ConfigNormalizeCommand($workingDirectory, '.'),
            new ConfigVerifyCommand($workingDirectory, '.'),
            new ConfigStripCommand($workingDirectory, $validator, '.'),
            new ConfigSplitCommand($workingDirectory, $validator, '.'),
            new ConfigOverridesCommand($workingDirectory, '.'),
        ]);
    }
}
