<?php
declare(strict_types=1);

use App\Controllers\JobController;
use App\Core\Database;
use App\Models\Job;
use PHPUnit\Framework\TestCase;

/** Runs the whole request flow (router, controller, model) against a real MySQL database. */
final class JobApiMySqlTest extends TestCase
{
    private static PDO $db;
    private JobController $controller;

    public static function setUpBeforeClass(): void
    {
        $config = Database::configFromEnvironment();
        $server = new PDO(sprintf('mysql:host=%s;port=%d', $config['host'], $config['port']),
            $config['user'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $server->exec("CREATE DATABASE IF NOT EXISTS `{$config['name']}`");
        self::$db = Database::connect($config);
        self::$db->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
    }

    protected function setUp(): void
    {
        self::$db->exec('TRUNCATE TABLE jobs');
        $this->controller = new JobController(new Job(self::$db));
    }

    private function request(string $method, string $path, array $body = [], array $query = []): array
    {
        $routes = require dirname(__DIR__) . '/src/routes.php';
        $response = $routes($this->controller, $query, $body)->dispatch($method, $path);
        return [$response->status, json_decode($response->body ?: 'null', true)];
    }

    public function testCreatesAndListsAJob(): void
    {
        [$status, $job] = $this->request('POST', '/api/jobs', ['company' => 'Careaxiom', 'title' => 'Associate SE', 'location' => 'Lahore']);
        $this->assertSame(201, $status);
        $this->assertSame('saved', $job['status']);

        [, $jobs] = $this->request('GET', '/api/jobs');
        $this->assertCount(1, $jobs);
        $this->assertSame('Careaxiom', $jobs[0]['company']);
    }

    public function testInvalidJobIsRejectedAndNothingIsSaved(): void
    {
        [$status, $body] = $this->request('POST', '/api/jobs', ['company' => '', 'title' => '']);
        $this->assertSame(422, $status);
        $this->assertStringContainsString('Company is required', $body['error']);
        $this->assertSame(0, (int) self::$db->query('SELECT COUNT(*) FROM jobs')->fetchColumn());
    }

    public function testMovingToAppliedRecordsTodaysDateOnce(): void
    {
        [, $job] = $this->request('POST', '/api/jobs', ['company' => 'A', 'title' => 'B']);
        [$status, $applied] = $this->request('PATCH', "/api/jobs/{$job['id']}", ['status' => 'applied']);
        $this->assertSame(200, $status);
        $this->assertSame(date('Y-m-d'), $applied['applied_on']);

        self::$db->exec("UPDATE jobs SET applied_on = '2026-12-01'");
        [, $again] = $this->request('PATCH', "/api/jobs/{$job['id']}", ['status' => 'applied']);
        $this->assertSame('2026-12-01', $again['applied_on']);
    }

    public function testFiltersByStatusAndCounts(): void
    {
        foreach (['saved', 'applied', 'applied', 'interview'] as $i => $state) {
            $this->request('POST', '/api/jobs', ['company' => "C$i", 'title' => 'T', 'status' => $state]);
        }
        [, $applied] = $this->request('GET', '/api/jobs', [], ['status' => 'applied']);
        $this->assertCount(2, $applied);
        [$status, $counts] = $this->request('GET', '/api/jobs/counts');
        $this->assertSame(200, $status);
        $this->assertSame(['saved' => 1, 'applied' => 2, 'interview' => 1, 'offer' => 0, 'rejected' => 0], $counts);
    }

    public function testUnknownStatusFilterIsRejected(): void
    {
        [$status] = $this->request('GET', '/api/jobs', [], ['status' => 'hired']);
        $this->assertSame(422, $status);
    }

    public function testDeleteAndMissingJobs(): void
    {
        [, $job] = $this->request('POST', '/api/jobs', ['company' => 'A', 'title' => 'B']);
        $this->assertSame(204, $this->request('DELETE', "/api/jobs/{$job['id']}")[0]);
        $this->assertSame(404, $this->request('DELETE', "/api/jobs/{$job['id']}")[0]);
        $this->assertSame(404, $this->request('PATCH', '/api/jobs/999', ['status' => 'offer'])[0]);
    }

    public function testStoredTextIsReturnedAsIsAndEscapedOnThePage(): void
    {
        $this->request('POST', '/api/jobs', ['company' => '<script>x</script>', 'title' => 'T']);
        $html = $this->controller->page()->body;
        $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>x</script>', $html);
    }
}
