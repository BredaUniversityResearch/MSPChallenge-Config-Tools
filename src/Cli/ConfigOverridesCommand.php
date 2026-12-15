<?php

namespace MspChallenge\ConfigTools\Cli;

use MspChallenge\ConfigTools\ConfigDirectory;
use MspChallenge\ConfigTools\ConfigParents;
use MspChallenge\ConfigTools\Merge\ConfigOverrides;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Path;

#[AsCommand(
    name: 'app:config:overrides',
    description: 'Lists what the configs that have a parent override of it: the json path of every value that a '
        . 'config gives and its parent gives too, and that is different. Per field, and (--paths) per config.'
)]
final class ConfigOverridesCommand extends ConfigCommand
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
        private readonly string $defaultDir = 'ServerManager/configfiles'
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'dir',
                null,
                InputOption::VALUE_REQUIRED,
                'Config root: the configs and the parents are anywhere below it. Absolute, or relative to the project '
                . 'dir',
                $this->defaultDir
            )
            ->addOption(
                'pattern',
                null,
                InputOption::VALUE_REQUIRED,
                'File name pattern of the configs, anywhere below --dir',
                '*.json'
            )
            ->addOption(
                'paths',
                null,
                InputOption::VALUE_NONE,
                'Also list every override with its path, per config (always in the JSON)'
            )
            ->addExcludeOption()
            ->addFormatOption();
    }

    protected function perform(InputInterface $input, ConfigReport $report): int
    {
        $root = Path::makeAbsolute((string)$input->getOption('dir'), $this->projectDir);
        if (!is_dir($root)) {
            return $report->fail("Config directory not found: $root", 'dir_not_found');
        }
        $directory = new ConfigDirectory($root, $this->excludesOf($input));
        $skipped = [];
        $files = $directory->configFiles((string)$input->getOption('pattern'), $skipped);
        $stop = $this->skippedFiles($report, $directory, $skipped, false);
        if ($stop !== null) {
            return $stop;
        }
        if ($files === []) {
            $report->warning("No configs found in $root", 'no_configs');
            return Command::SUCCESS;
        }
        $parents = ConfigParents::fromDirectory($directory);
        $analyser = new ConfigOverrides();
        $results = [];
        $fields = []; // field => ['count' => n, 'configs' => [id => n]]
        $errors = [];
        foreach ($files as $id => $path) {
            try {
                $config = $directory->read($path);
                $parentName = ConfigParents::parentOf($config);
                if ($parentName === null) {
                    continue; // a complete config overrides nothing
                }
                $overrides = $analyser->of($parents->poolOf($config, '"' . $id . '"'), $config);
            } catch (\Throwable $e) {
                $errors[] = ConfigReport::describe($e, $id);
                continue;
            }
            foreach ($overrides as $override) {
                $fields[$override['field']]['count'] = ($fields[$override['field']]['count'] ?? 0) + 1;
                $fields[$override['field']]['configs'][$id] = ($fields[$override['field']]['configs'][$id] ?? 0) + 1;
            }
            $results[] = [
                'id' => $id,
                'path' => $directory->relativePath($path),
                'parent' => $parentName,
                'count' => count($overrides),
                'overrides' => $overrides,
            ];
        }
        if ($errors !== []) {
            return $report->failWith($errors);
        }
        ksort($fields);
        $report->data = [
            'root' => $root,
            'paths' => (bool)$input->getOption('paths'),
            'fields' => array_map(
                static fn(string $field, array $f) => [
                    'field' => $field,
                    'count' => $f['count'],
                    'configs' => array_map(
                        static fn(string $id, int $n) => ['id' => $id, 'count' => $n],
                        array_keys($f['configs']),
                        $f['configs']
                    ),
                ],
                array_keys($fields),
                $fields
            ),
            'results' => $results,
        ];
        return Command::SUCCESS;
    }
}
