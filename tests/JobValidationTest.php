<?php
declare(strict_types=1);

use App\Models\Job;
use PHPUnit\Framework\TestCase;

final class JobValidationTest extends TestCase
{
    public function testTrimsInputAndDefaultsStatusToSaved(): void
    {
        $job = Job::validate(['company' => '  Careaxiom ', 'title' => 'Associate Software Engineer']);
        $this->assertSame('Careaxiom', $job['company']);
        $this->assertSame('saved', $job['status']);
        $this->assertNull($job['applied_on']);
    }

    public function testReportsEveryProblemAtOnce(): void
    {
        try {
            Job::validate(['company' => '', 'title' => '', 'status' => 'hired', 'applied_on' => '2027-02-30']);
            $this->fail('Expected validation to fail');
        } catch (InvalidArgumentException $e) {
            foreach (['Company', 'Title', 'Unknown status', 'Applied date'] as $part) {
                $this->assertStringContainsString($part, $e->getMessage());
            }
        }
    }

    public function testRejectsTooLongCompany(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Job::validate(['company' => str_repeat('a', 121), 'title' => 'Engineer']);
    }
}
