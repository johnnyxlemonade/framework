<?php

declare(strict_types=1);

namespace Lemonade\Framework\Tests\Unit\Core;

use Lemonade\Framework\Api\Config\ApiConfig;
use Lemonade\Framework\Cli\CommandContext;
use Lemonade\Framework\Cli\CommandInput;
use Lemonade\Framework\Cli\CommandInterface;
use Lemonade\Framework\Cli\CommandOutput;
use Lemonade\Framework\Core\CliKernel;
use Lemonade\Framework\Core\CliKernelFactory;
use Lemonade\Framework\Core\Context\ApplicationContext;
use Lemonade\Framework\Core\Context\DebugMode;
use Lemonade\Framework\Core\Context\Environment;
use Lemonade\Framework\Core\Context\Path;
use PHPUnit\Framework\TestCase;

final class CliKernelTest extends TestCase
{
    private string $root = '';
    /** @var resource|null */
    private $stdout = null;
    /** @var resource|null */
    private $stderr = null;

    protected function setUp(): void
    {
        $this->root = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'lemonade-cli-' . uniqid('', true);
        CliKernelRecorderCommand::reset();
        CliKernelFailingCommand::reset();
        CliKernelApiConfigProbeCommand::$lastPrefix = null;
        CliKernelLazyAlphaCommand::reset();
        CliKernelLazyZuluCommand::reset();
        CliKernelScopedCommand::reset();
        CliKernelBootstrapFailureProbe::reset();
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\nhttp: []\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'App.yaml',
            "module: app\nconfig: {}\n",
        );
    }

    protected function tearDown(): void
    {
        if (is_resource($this->stdout)) {
            fclose($this->stdout);
        }
        if (is_resource($this->stderr)) {
            fclose($this->stderr);
        }
        $this->deleteRecursive($this->root);
    }

    public function testHandleWithoutCommandPrintsListAndReturnsZero(): void
    {
        $this->writeCommandsConfig([CliKernelRecorderCommand::class]);
        $kernel = $this->kernel();

        $exit = $kernel->handle(['bin/lemonade']);

        self::assertSame(0, $exit);
        self::assertStringContainsString('Available commands:', $this->stdoutContents());
        self::assertStringContainsString('recorder', $this->stdoutContents());
    }

    public function testHandleListPrintsListAndReturnsZero(): void
    {
        $this->writeCommandsConfig([CliKernelRecorderCommand::class]);
        $kernel = $this->kernel();

        $exit = $kernel->handle(['bin/lemonade', 'list']);

        self::assertSame(0, $exit);
        self::assertStringContainsString('Available commands:', $this->stdoutContents());
        self::assertStringContainsString('recorder', $this->stdoutContents());
    }

    public function testDefinitionConfigListsAndHelpsWithoutInstantiatingCommands(): void
    {
        $this->writeConfigFile('Commands.yaml', "module: commands\nconfig:\n  commands:\n    - name: lazy:alpha\n      class: " . CliKernelLazyAlphaCommand::class . "\n      description: Lazy alpha command\n    - name: lazy:zulu\n      class: " . CliKernelLazyZuluCommand::class . "\n      description: Lazy zulu command\n");
        $kernel = $this->kernel();

        self::assertSame(0, $kernel->handle(['bin/lemonade', 'list']));
        self::assertSame(0, $kernel->handle(['bin/lemonade', '--help']));
        self::assertStringContainsString('lazy:alpha', $this->stdoutContents());
        self::assertSame(0, CliKernelLazyAlphaCommand::$instances);
        self::assertSame(0, CliKernelLazyZuluCommand::$instances);
    }

    public function testDefinitionConfigInstantiatesOnlyTheSelectedCommandWhenRun(): void
    {
        $this->writeConfigFile('Commands.yaml', "module: commands\nconfig:\n  commands:\n    - name: lazy:alpha\n      class: " . CliKernelLazyAlphaCommand::class . "\n      description: Lazy alpha command\n    - name: lazy:zulu\n      class: " . CliKernelLazyZuluCommand::class . "\n      description: Lazy zulu command\n");
        $kernel = $this->kernel();

        self::assertSame(17, $kernel->handle(['bin/lemonade', 'lazy:alpha']));
        self::assertSame(1, CliKernelLazyAlphaCommand::$instances);
        self::assertSame(1, CliKernelLazyAlphaCommand::$runCount);
        self::assertSame(0, CliKernelLazyZuluCommand::$instances);
    }

    public function testKnownCommandRunsInCommandScopeWithKernelStreams(): void
    {
        $this->writeConfigFile('Commands.yaml', "module: commands\nconfig:\n  commands:\n    - name: scope:kernel\n      class: " . CliKernelScopedCommand::class . "\n      description: Scoped kernel command\n");
        $kernel = $this->kernel();

        self::assertSame(29, $kernel->handle(['bin/lemonade', 'scope:kernel', 'first']));
        self::assertSame('scope:kernel', CliKernelScopedCommand::$context?->commandName);
        self::assertSame('first', CliKernelScopedCommand::$input?->argument(0));
        self::assertStringContainsString("scoped stdout\n", $this->stdoutContents());
        self::assertStringContainsString("scoped stderr\n", $this->stderrContents());
    }

    public function testUnknownCommandDoesNotInstantiateDefinitionCommand(): void
    {
        $this->writeConfigFile('Commands.yaml', "module: commands\nconfig:\n  commands:\n    - name: lazy:alpha\n      class: " . CliKernelLazyAlphaCommand::class . "\n      description: Lazy alpha command\n");
        $kernel = $this->kernel();

        self::assertSame(1, $kernel->handle(['bin/lemonade', 'unknown']));
        self::assertSame(0, CliKernelLazyAlphaCommand::$instances);
    }

    public function testHandleHelpPrintsListAndReturnsZero(): void
    {
        $this->writeCommandsConfig([CliKernelRecorderCommand::class]);
        $kernel = $this->kernel();

        self::assertSame(0, $kernel->handle(['bin/lemonade', '--help']));
        self::assertSame(0, $kernel->handle(['bin/lemonade', '-h']));
        self::assertStringContainsString('Available commands:', $this->stdoutContents());
        self::assertStringContainsString('recorder', $this->stdoutContents());
    }

    public function testRouteBootstrapFailureIsFinalAndKeepsTheOriginalCliError(): void
    {
        $this->writeCommandsConfig([]);
        $this->writeConfigFile(
            'Routing.php',
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Routing\\Router;\nuse Lemonade\\Framework\\Tests\\Unit\\Core\\CliKernelBootstrapFailureProbe;\n\nreturn static function (Router \$router): void {\n    unset(\$router);\n    CliKernelBootstrapFailureProbe::fail();\n};\n",
        );
        $kernel = $this->kernel();

        $exitCodes = [
            $kernel->handle(['bin/lemonade', 'list']),
            $kernel->handle(['bin/lemonade', 'list']),
        ];

        $stderr = $this->stderrContents();
        self::assertSame([1, 1], $exitCodes);
        self::assertSame(2, substr_count($stderr, 'CLI error: CLI route registration failed'), $stderr);
        self::assertStringNotContainsString('ContainerFrozenException', $stderr);
        self::assertSame(1, CliKernelBootstrapFailureProbe::$attempts);
    }

    public function testUnknownCommandReturnsOne(): void
    {
        $this->writeCommandsConfig([CliKernelRecorderCommand::class]);
        $kernel = $this->kernel();

        $exit = $kernel->handle(['bin/lemonade', 'unknown']);

        self::assertSame(1, $exit);
        self::assertStringContainsString('Unknown command: unknown', $this->stderrContents());
    }

    public function testKnownCommandRunsWithArgsAndReturnsItsExitCode(): void
    {
        $this->writeCommandsConfig([CliKernelRecorderCommand::class]);
        $kernel = $this->kernel();

        $exit = $kernel->handle(['bin/lemonade', 'recorder', 'first', 'second']);

        self::assertSame(12, $exit);
        self::assertSame(['first', 'second'], CliKernelRecorderCommand::$lastArgs);
        self::assertSame(1, CliKernelRecorderCommand::$runCount);
    }

    public function testCommandsConfigFileMustReturnDefinition(): void
    {
        $this->writeConfigFile('Commands.yaml', "module: commands\nconfig: invalid\n");
        $kernel = $this->kernel();

        self::assertSame(1, $kernel->handle(['bin/lemonade', 'list']));
        self::assertStringContainsString('CLI error: YAML config file', $this->stderrContents());
        self::assertStringContainsString('must define "config" as a mapping', $this->stderrContents());
    }

    public function testConfiguredCommandMustBeString(): void
    {
        $this->writeConfigFile(
            'Commands.yaml',
            "module: commands\nconfig:\n  commands:\n    - 123\n",
        );
        $kernel = $this->kernel();

        self::assertSame(1, $kernel->handle(['bin/lemonade', 'list']));
        self::assertStringContainsString('Commands config payload must contain only non-empty command class strings.', $this->stderrContents());
    }

    public function testConfiguredCommandMustExistAndImplementInterface(): void
    {
        $this->writeConfigFile(
            'Commands.yaml',
            "module: commands\nconfig:\n  commands:\n    - Missing\\\\Command\n",
        );
        $kernelMissing = $this->kernel();
        self::assertSame(1, $kernelMissing->handle(['bin/lemonade', 'list']));
        self::assertStringContainsString('must implement Lemonade\Framework\Cli\CommandInterface.', $this->stderrContents());

        $this->writeConfigFile(
            'Commands.yaml',
            "module: commands\nconfig:\n  commands:\n    - " . CliKernelNotACommand::class . "\n",
        );
        $kernelInvalid = $this->kernel();
        self::assertSame(1, $kernelInvalid->handle(['bin/lemonade', 'list']));
        self::assertStringContainsString(
            sprintf('CLI error: Configured command "%s" must implement', CliKernelNotACommand::class),
            $this->stderrContents(),
        );
    }

    public function testManifestFilesAreUsedWhenManifestExists(): void
    {
        $this->writeConfigFile('Config.yaml', "shared: []\nhttp: []\ncli:\n  - AltCommands\n");
        $this->writeConfigFile(
            'AltCommands.yaml',
            "module: commands\nconfig:\n  commands:\n    - " . CliKernelRecorderCommand::class . "\n",
        );

        $kernel = $this->kernel();
        $exit = $kernel->handle(['bin/lemonade', 'recorder']);

        self::assertSame(12, $exit);
    }

    public function testMissingManifestUsesFrameworkDefaults(): void
    {
        $configPath = $this->root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config';
        @unlink($configPath . DIRECTORY_SEPARATOR . 'Config.yaml');
        $kernel = $this->kernel();

        $exit = $kernel->handle(['bin/lemonade', 'list']);

        self::assertSame(0, $exit);
        self::assertStringContainsString('Available commands:', $this->stdoutContents());
    }

    public function testCliKernelLoadsApiConfigDefinition(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - Api\nhttp: []\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  prefix: /api-cli\n",
        );
        $this->writeCommandsConfig([CliKernelApiConfigProbeCommand::class]);

        $kernel = $this->kernel();
        $exit = $kernel->handle(['bin/lemonade', 'config:api-probe']);

        self::assertSame(0, $exit);
        self::assertSame('/api-cli', CliKernelApiConfigProbeCommand::$lastPrefix);
    }

    public function testManifestIsAuthoritativeAndDoesNotAutoAddCommandsPhp(): void
    {
        $this->writeConfigFile('Config.yaml', "shared:\n  - App\nhttp: []\ncli: []\n");
        $this->writeConfigFile(
            'App.yaml',
            "module: app\nconfig:\n  base_url: https://demo.test\n",
        );
        $this->writeConfigFile(
            'Commands.yaml',
            "module: commands\nconfig:\n  commands:\n    - " . CliKernelRecorderCommand::class . "\n",
        );

        $kernel = $this->kernel();
        $exit = $kernel->handle(['bin/lemonade', 'recorder']);

        self::assertSame(1, $exit);
        self::assertStringContainsString('Unknown command: recorder', $this->stderrContents());
    }

    public function testInvalidManifestNotReturningArrayReturnsOne(): void
    {
        $this->writeConfigFile('Config.yaml', "invalid\n");
        $kernel = $this->kernel();

        self::assertSame(1, $kernel->handle(['bin/lemonade', 'list']));
    }

    public function testUnknownManifestKeyReturnsOne(): void
    {
        $this->writeConfigFile('Config.yaml', "invalid: []\n");
        $kernel = $this->kernel();

        self::assertSame(1, $kernel->handle(['bin/lemonade', 'list']));
    }

    public function testInvalidManifestFileNameReturnsOne(): void
    {
        $this->writeConfigFile('Config.yaml', "shared:\n  - ''\nhttp: []\ncli: []\n");
        $kernel = $this->kernel();

        self::assertSame(1, $kernel->handle(['bin/lemonade', 'list']));
    }

    public function testExceptionFromCommandIsLoggedAndReturnsOne(): void
    {
        $this->writeCommandsConfig([CliKernelFailingCommand::class]);
        $kernel = $this->kernel();

        $exit = $kernel->handle(['bin/lemonade', 'failing']);

        self::assertSame(1, $exit);
        self::assertStringContainsString('CLI error: Command failed hard', $this->stderrContents());

        $logPath = $this->root
            . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'writable'
            . DIRECTORY_SEPARATOR . 'logs'
            . DIRECTORY_SEPARATOR . 'error-' . date('Y-m-d') . '.log';
        self::assertFileExists($logPath);
        $contents = file_get_contents($logPath);
        self::assertIsString($contents);
        self::assertStringContainsString('Command failed hard', $contents);
    }

    public function testDiscoverySitemapGenerateCommandUsesNamedRoutesInCliRuntime(): void
    {
        $this->writeConfigFile('App.yaml', "module: app\nconfig:\n  base_url: https://example.test\n");
        $this->writeConfigFile('Config.yaml', "shared:\n  - App\n  - Discovery\nhttp: []\ncli: []\n");
        $this->writeConfigFile('Discovery.yaml', <<<'YAML'
module: discovery
config:
  sitemap:
    enabled: true
    route: /sitemap.xml
    mode: cache
    cli_output: false
    base_url: https://example.test
    routes:
      - home.index
    providers: []
    cache_path: storage/cache/discovery
    filename: sitemap.xml
    index_filename: sitemap.xml
    gzip: false
    max_urls_per_file: 50000
    max_uncompressed_bytes: 52428800
    deduplicate: false
    on_invalid_url: fail
YAML);

        $this->writeConfigFile('Routing.php', <<<'PHP'
<?php

declare(strict_types=1);

use Lemonade\Framework\Routing\Router;

return static function (Router $router): void {
    $router->getNamed('home.index', '/', \Lemonade\Framework\Routing\ControllerAction::for('HomeController', 'index'));
};
PHP);

        $kernel = $this->kernel();
        $exit = $kernel->handle(['bin/lemonade', 'discovery:sitemap:generate']);

        self::assertSame(0, $exit);

        $sitemapPath = $this->root
            . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'cache'
            . DIRECTORY_SEPARATOR . 'discovery'
            . DIRECTORY_SEPARATOR . 'sitemap.xml';

        self::assertFileExists($sitemapPath);

        $contents = file_get_contents($sitemapPath);
        self::assertIsString($contents);
        self::assertStringContainsString('<loc>https://example.test/</loc>', $contents);
    }

    public function testRepeatedCommandsDoNotActivateHttpOrSqlMeasurements(): void
    {
        $this->writeCommandsConfig([CliKernelRecorderCommand::class]);
        $container = new \Lemonade\Framework\Container\Container();
        $context = new ApplicationContext(Environment::Testing, new Path($this->root, $this->root . '/public'), DebugMode::disabled());
        $this->stdout = $this->createTempStream();
        $this->stderr = $this->createTempStream();
        $kernel = (new CliKernelFactory($container, $this->stdout, $this->stderr))->create($context);
        foreach (['first', 'second'] as $argument) {
            self::assertSame(12, $kernel->handle(['bin/lemonade', 'recorder', $argument]));
            self::assertNull($container->get(\Lemonade\Framework\Observability\Http\Internal\HttpInstrumentation::class)->observer());
        }
        self::assertSame(2, CliKernelRecorderCommand::$runCount);
        $container->get(\Lemonade\Framework\Database\Instrumentation\Internal\DatabaseInstrumentation::class)->collect(
            static function (\Lemonade\Framework\Database\Instrumentation\Internal\DatabaseMeasurements $measurements): void {
                self::assertSame(0, $measurements->queryCount());
            },
        );
    }

    private function kernel(): CliKernel
    {
        $this->stdout ??= $this->createTempStream();
        $this->stderr ??= $this->createTempStream();

        $context = new ApplicationContext(
            Environment::Testing,
            new Path($this->root, $this->root . '/public'),
            DebugMode::disabled(),
        );

        return (new CliKernelFactory(stdout: $this->stdout, stderr: $this->stderr))->create($context);
    }

    /**
     * @return resource
     */
    private function createTempStream()
    {
        $stream = fopen('php://temp', 'w+b');
        if (!is_resource($stream)) {
            throw new \RuntimeException('Unable to create temp stream.');
        }

        return $stream;
    }

    private function stdoutContents(): string
    {
        if (!is_resource($this->stdout)) {
            return '';
        }

        rewind($this->stdout);
        $contents = stream_get_contents($this->stdout);

        return is_string($contents) ? $contents : '';
    }

    private function stderrContents(): string
    {
        if (!is_resource($this->stderr)) {
            return '';
        }

        rewind($this->stderr);
        $contents = stream_get_contents($this->stderr);

        return is_string($contents) ? $contents : '';
    }

    /**
     * @param list<class-string<CommandInterface>> $commands
     */
    private function writeCommandsConfig(array $commands): void
    {
        $lines = array_map(static fn(string $command): string => '    - ' . $command, $commands);
        $this->writeConfigFile(
            'Commands.yaml',
            "module: commands\nconfig:\n" . ($lines !== [] ? "  commands:\n" . implode("\n", $lines) . "\n" : "  commands: []\n"),
        );
    }

    private function writeConfigFile(string $file, string $contents): void
    {
        $configDir = $this->root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config';
        if (!is_dir($configDir)) {
            mkdir($configDir, 0775, true);
        }

        file_put_contents($configDir . DIRECTORY_SEPARATOR . $file, $contents);
    }

    private function deleteRecursive(string $path): void
    {
        if (!file_exists($path)) {
            return;
        }

        if (is_file($path) || is_link($path)) {
            @unlink($path);
            return;
        }

        $items = scandir($path);
        if (!is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $this->deleteRecursive($path . DIRECTORY_SEPARATOR . $item);
        }

        @rmdir($path);
    }
}

final class CliKernelRecorderCommand implements CommandInterface
{
    /** @var list<string>|null */
    public static ?array $lastArgs = null;
    public static int $runCount = 0;

    public static function reset(): void
    {
        self::$lastArgs = null;
        self::$runCount = 0;
    }

    public function name(): string
    {
        return 'recorder';
    }

    public function description(): string
    {
        return 'Records args.';
    }

    public function run(array $args): int
    {
        self::$runCount++;
        self::$lastArgs = array_values($args);

        return 12;
    }
}

final class CliKernelFailingCommand implements CommandInterface
{
    public static int $runCount = 0;

    public static function reset(): void
    {
        self::$runCount = 0;
    }

    public function name(): string
    {
        return 'failing';
    }

    public function description(): string
    {
        return 'Always fails.';
    }

    public function run(array $args): int
    {
        self::$runCount++;
        throw new \RuntimeException('Command failed hard');
    }
}

final class CliKernelNotACommand
{
}

final class CliKernelApiConfigProbeCommand implements CommandInterface
{
    public static ?string $lastPrefix = null;

    public function __construct(
        private readonly ApiConfig $config,
    ) {
    }

    public function name(): string
    {
        return 'config:api-probe';
    }

    public function description(): string
    {
        return 'Reads api config prefix.';
    }

    public function run(array $args): int
    {
        unset($args);
        self::$lastPrefix = $this->config->prefix();

        return 0;
    }
}

final class CliKernelLazyAlphaCommand implements CommandInterface
{
    public static int $instances = 0;
    public static int $runCount = 0;

    public static function reset(): void
    {
        self::$instances = 0;
        self::$runCount = 0;
    }

    public function __construct()
    {
        self::$instances++;
    }

    public function name(): string
    {
        return 'lazy:alpha';
    }

    public function description(): string
    {
        return 'Lazy alpha command';
    }

    public function run(array $args): int
    {
        self::$runCount++;

        return 17;
    }
}

final class CliKernelLazyZuluCommand implements CommandInterface
{
    public static int $instances = 0;

    public static function reset(): void
    {
        self::$instances = 0;
    }

    public function __construct()
    {
        self::$instances++;
    }

    public function name(): string
    {
        return 'lazy:zulu';
    }

    public function description(): string
    {
        return 'Lazy zulu command';
    }

    public function run(array $args): int
    {
        return 0;
    }
}

final class CliKernelScopedCommand implements CommandInterface
{
    public static ?CommandContext $context = null;
    public static ?CommandInput $input = null;

    public static function reset(): void
    {
        self::$context = null;
        self::$input = null;
    }

    public function __construct(
        CommandContext $context,
        CommandInput $input,
        private readonly CommandOutput $output,
    ) {
        self::$context = $context;
        self::$input = $input;
    }

    public function name(): string
    {
        return 'scope:kernel';
    }

    public function description(): string
    {
        return 'Scoped kernel command';
    }

    public function run(array $args): int
    {
        unset($args);
        $this->output->writeln('scoped stdout');
        $this->output->errorln('scoped stderr');

        return 29;
    }
}

final class CliKernelBootstrapFailureProbe
{
    public static int $attempts = 0;
    public static ?\RuntimeException $failure = null;

    public static function reset(): void
    {
        self::$attempts = 0;
        self::$failure = new \RuntimeException('CLI route registration failed');
    }

    public static function fail(): never
    {
        self::$attempts++;

        throw self::$failure ?? new \RuntimeException('CLI route registration failed');
    }
}
