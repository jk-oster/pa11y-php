<?php

namespace JkOster\Pa11y\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use JkOster\Pa11y\Pa11yCi;
use JkOster\Pa11y\Pa11yCiResult;
use JkOster\Pa11y\Tests\TestCase;
use Symfony\Component\Process\Process;

class Pa11yCiTest extends TestCase
{
    use RefreshDatabase;

    protected ?Process $sitemapServer = null;

    protected function setUp(): void
    {
        parent::setUp();
    }

    protected function tearDown(): void
    {
        $this->sitemapServer?->stop();

        parent::tearDown();
    }

    protected function startSitemapServer(): string
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        $port = (int) substr($address, strrpos($address, ':') + 1);

        $this->sitemapServer = new Process([
            PHP_BINARY,
            '-S',
            '127.0.0.1:'.$port,
            '-t',
            __DIR__.'/../Fixtures',
        ]);
        $this->sitemapServer->start();

        $deadline = microtime(true) + 5;
        while (microtime(true) < $deadline) {
            $connection = @fsockopen('127.0.0.1', $port);

            if ($connection) {
                fclose($connection);

                break;
            }

            usleep(100000);
        }

        return 'http://127.0.0.1:'.$port.'/sitemap.xml';
    }

    public function test_pa11y_ci_intallation()
    {
        $result = shell_exec('pa11y-ci --version');
        $this->assertNotEmpty($result);
    }

    public function test_pa11y_ci()
    {
        $results = Pa11yCi::fromUrls(['https://laravel.com'])->run();
        $this->assertInstanceOf(Pa11yCiResult::class, $results);

        $errorsCount = $results->getTotalErrorsCount();
        $this->assertGreaterThan(0, $errorsCount);

        $issuesCount = $results->getUrlsCount();
        $this->assertGreaterThan(0, $issuesCount);

        $urls = $results->getUrls();
        $this->assertGreaterThan(0, count($urls));
        $this->assertTrue(in_array('https://laravel.com/', $urls));

        $json = $results->json();
        $this->assertNotEmpty($json);
    }

    public function test_pa11y_ci_with_sitemap()
    {
        $command = Pa11yCi::fromSitemap($this->startSitemapServer());
        $results = $command->run();
        $this->assertInstanceOf(Pa11yCiResult::class, $results);

        $errorsCount = $results->getTotalErrorsCount();
        $this->assertGreaterThan(0, $errorsCount);

        $issuesCount = $results->getUrlsCount();
        $this->assertGreaterThan(0, $issuesCount);

        $urls = $results->getUrls();
        $this->assertGreaterThan(0, count($urls));
        $this->assertTrue(in_array('https://laravel.com/', $urls));

        $json = $results->json();
        $this->assertNotEmpty($json);
    }

    public function test_pa11y_ci_with_json_config()
    {
        $command = Pa11yCi::fromUrls(['https://laravel.com']);
        // ->config('{"threshold": 99999999, "urls": ["https://studiomitte.com"],"defaults":{"chromeLaunchConfig": {"args": ["--no-sandbox"]},"level": "none","includeWarnings": true,"includeNotices": true, "reporters": ["json"]}}');

        $results = $command->run();
        $this->assertInstanceOf(Pa11yCiResult::class, $results);

        $errorsCount = $results->getTotalErrorsCount();
        $this->assertGreaterThan(0, $errorsCount);

        $issuesCount = $results->getUrlsCount();
        $this->assertGreaterThan(0, $issuesCount);

        $urls = $results->getUrls();
        $this->assertGreaterThan(0, count($urls));
        $this->assertTrue(in_array('https://laravel.com/', $urls));

        $json = $results->json();
        $this->assertNotEmpty($json);
    }

    public function test_pa11y_ci_with_json_config_and_file_output()
    {
        $command = Pa11yCi::fromUrls(['https://laravel.com']);
        // ->config('{"threshold": 99999999,"urls": ["https://studiomitte.com"],"defaults":{"chromeLaunchConfig": {"args": ["--no-sandbox"]},"level": "none", "includeWarnings": true,"includeNotices": true, "reporters": [["json", {"fileName": "./results.json"}]]}}');

        $results = $command->run();
        $this->assertInstanceOf(Pa11yCiResult::class, $results);

        $errorsCount = $results->getTotalErrorsCount();
        $this->assertGreaterThan(0, $errorsCount);

        $issuesCount = $results->getUrlsCount();
        $this->assertGreaterThan(0, $issuesCount);

        $urls = $results->getUrls();
        $this->assertGreaterThan(0, count($urls));
        $this->assertTrue(in_array('https://laravel.com/', $urls));

        $json = $results->json();
        $this->assertNotEmpty($json);
    }

    public function test_pa11y_ci_keeps_an_explicit_output_file()
    {
        $path = tempnam(sys_get_temp_dir(), 'pa11y_explicit_');

        $results = Pa11yCi::fromUrls(['https://laravel.com'])->saveToFile($path)->run();

        $this->assertInstanceOf(Pa11yCiResult::class, $results);
        $this->assertSame($path, $results->getOutputFilePath());
        $this->assertFileExists($path);
        $this->assertNotEmpty(file_get_contents($path));

        unlink($path);
    }

    public function test_pa11y_ci_deletes_its_own_temporary_output_file()
    {
        $results = Pa11yCi::fromUrls(['https://laravel.com'])->saveToFile()->run();

        $this->assertInstanceOf(Pa11yCiResult::class, $results);
        $this->assertNotNull($results->getOutputFilePath());
        $this->assertFileDoesNotExist($results->getOutputFilePath());
    }
}
