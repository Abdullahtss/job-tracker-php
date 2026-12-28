<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\View;
use App\Models\Job;
use InvalidArgumentException;

/** Controller: turns requests into model calls and picks the view or JSON to return. */
final class JobController
{
    public function __construct(private Job $jobs)
    {
    }

    public function page(): Response
    {
        return Response::html(View::render('jobs/index', [
            'jobs' => $this->jobs->all(),
            'counts' => $this->jobs->countByStatus(),
            'statuses' => Job::STATUSES,
        ]));
    }

    public function index(?string $status): Response
    {
        return $this->guard(fn() => Response::json($this->jobs->all($status ?: null)));
    }

    public function counts(): Response
    {
        return Response::json($this->jobs->countByStatus());
    }

    public function store(array $input): Response
    {
        return $this->guard(fn() => Response::json($this->jobs->create($input), 201));
    }

    public function updateStatus(int $id, array $input): Response
    {
        return $this->guard(function () use ($id, $input) {
            $job = $this->jobs->updateStatus($id, (string) ($input['status'] ?? ''));
            return $job ? Response::json($job) : Response::json(['error' => 'Job not found'], 404);
        });
    }

    public function destroy(int $id): Response
    {
        return $this->jobs->delete($id) ? new Response(204, '')
                                        : Response::json(['error' => 'Job not found'], 404);
    }

    private function guard(callable $action): Response
    {
        try {
            return $action();
        } catch (InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        }
    }
}
