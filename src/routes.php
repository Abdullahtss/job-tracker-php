<?php
declare(strict_types=1);

use App\Controllers\JobController;
use App\Core\Router;

return function (JobController $jobs, array $query, array $body): Router {
    $router = new Router();
    $router->add('GET', '/', fn() => $jobs->page());
    $router->add('GET', '/api/jobs', fn() => $jobs->index($query['status'] ?? null));
    $router->add('GET', '/api/jobs/counts', fn() => $jobs->counts());
    $router->add('POST', '/api/jobs', fn() => $jobs->store($body));
    $router->add('PATCH', '/api/jobs/{id}', fn(int $id) => $jobs->updateStatus($id, $body));
    $router->add('DELETE', '/api/jobs/{id}', fn(int $id) => $jobs->destroy($id));
    return $router;
};
