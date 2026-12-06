<?php

namespace PhpAssumptions;

use League\CLImate\CLImate;
use PhpAssumptions\Output\PrettyOutput;
use PhpAssumptions\Output\XmlOutput;
use PhpAssumptions\Parser\NodeVisitor;
use PhpParser\NodeTraverser;
use PhpParser\ParserFactory;

class Cli
{
    const VERSION = '1.0.0';

    /**
     * @var CLImate
     */
    private $cli;

    /**
     * @var \PhpParser\Parser
     */
    private $parser;

    /**
     * @var string[]
     */
    private $extensions = ['php'];

    private function createParser()
    {
        $parser = (new ParserFactory)->createForNewestSupportedVersion();
        return $parser;
    }

    public function __construct(CLImate $cli)
    {
        $this->cli = $cli;
        $this->cli->arguments->add(
            [
                'path' => [
                    'description' => 'The path to analyse',
                    'required' => false,
                ],
                'format' => [
                    'prefix' => 'f',
                    'longPrefix' => 'format',
                    'description' => 'Format (pretty, xml)',
                    'defaultValue' => 'pretty',
                ],
                'exclude' => [
                    'prefix' => 'e',
                    'longPrefix' => 'exclude',
                    'description' => 'List of files/directories (separate by ",") to exclude from the analyse',
                    'defaultValue' => ''
                ],
                'extensions' => [
                    'prefix' => 'x',
                    'longPrefix' => 'extensions',
                    'description' => 'List of file extensions (separate by ",") to analyse',
                    'defaultValue' => 'php',
                ],
                'output' => [
                    'prefix' => 'o',
                    'longPrefix' => 'output',
                    'description' => 'Output file',
                    'defaultValue' => 'phpa.xml',
                ],
                'version' => [
                    'longPrefix' => 'version',
                    'description' => 'Show the version'
                ],
            ]
        );
        $this->parser = self::createParser();
    }

    /**
     * @param array $args
     * @return int
     */
    public function handle(array $args)
    {
        try {
            $this->cli->arguments->parse($args);
        } catch (\Exception $e) {
            $this->cli->usage($args);
            return 100;
        }

        if ($this->cli->arguments->defined('version')) {
            $this->cli->out(Cli::VERSION);
            return 0;
        }

        $this->cli->out(sprintf('PHPAssumptions analyser v%s by @rskuipers', Cli::VERSION))->br();

        $target = $this->cli->arguments->get('path');

        if (!is_string($target)) {
            $this->cli->error('Missing target path')->br();
            $this->cli->usage($args);
            return 100;
        }

        if (!file_exists($target)) {
            $this->cli->error(sprintf('Target path "%s" does not exist', $target))->br();
            return 100;
        }

        $extensions = array_filter(array_map('trim', explode(',', (string) $this->cli->arguments->get('extensions'))));
        if ($extensions !== []) {
            $this->extensions = $extensions;
        }

        switch ($this->cli->arguments->get('format')) {
            case 'xml':
                $output = new XmlOutput($this->cli, $this->cli->arguments->get('output'));
                break;
            default:
                $output = new PrettyOutput($this->cli);
                break;
        }

        $excludes = $this->getPathsFromList((string) $this->cli->arguments->get('exclude'));

        $nodeTraverser = new NodeTraverser();

        $analyser = new Analyser(
            $this->parser,
            $nodeTraverser,
            $excludes
        );

        $nodeTraverser->addVisitor(new NodeVisitor($analyser, new Detector()));

        $target = $this->cli->arguments->get('path');
        $targets = $this->getPaths($target);

        $result = $analyser->analyse($targets);

        $output->output($result);

        if ($result->getAssumptionsCount() > 0) {
            return 110;
        }

        return 0;
    }

    /**
     * @param string $list
     * @return array
     */
    private function getPathsFromList($list)
    {
        $paths = [];
        if ($list !== '') {
            $items = explode(',', $list);
            foreach ($items as $item) {
                $paths = array_merge($paths, $this->getPaths($item));
            }
        }

        return $paths;
    }

    /**
     * @param string $fromPath
     * @return array
     */
    private function getPaths($fromPath)
    {
        $paths = [];
        if (is_file($fromPath)) {
            $paths[] = $fromPath;
        } elseif (is_dir($fromPath)) {
            $pattern = sprintf(
                '/^.+\.(%s)$/i',
                implode('|', array_map(static fn (string $extension): string => preg_quote($extension, '/'), $this->extensions))
            );
            $directory = new \RecursiveDirectoryIterator($fromPath);
            $iterator = new \RecursiveIteratorIterator($directory);
            $regex = new \RegexIterator($iterator, $pattern, \RecursiveRegexIterator::GET_MATCH);

            foreach ($regex as $file) {
                $paths[] = $file[0];
            }
        }

        return $paths;
    }
}
