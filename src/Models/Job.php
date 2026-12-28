<?php
declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;
use PDO;

/** Model: validation rules and all SQL for the jobs table. */
final class Job
{
    public const STATUSES = ['saved', 'applied', 'interview', 'offer', 'rejected'];

    public function __construct(private PDO $db)
    {
    }

    public function all(?string $status = null): array
    {
        if ($status === null) {
            return $this->db->query('SELECT * FROM jobs ORDER BY created_at DESC, id DESC')->fetchAll();
        }
        self::assertStatus($status);
        $query = $this->db->prepare('SELECT * FROM jobs WHERE status = ? ORDER BY created_at DESC, id DESC');
        $query->execute([$status]);
        return $query->fetchAll();
    }

    public function find(int $id): ?array
    {
        $query = $this->db->prepare('SELECT * FROM jobs WHERE id = ?');
        $query->execute([$id]);
        return $query->fetch() ?: null;
    }

    public function create(array $input): array
    {
        $job = self::validate($input);
        $query = $this->db->prepare(
            'INSERT INTO jobs (company, title, location, status, applied_on, notes)
             VALUES (:company, :title, :location, :status, :applied_on, :notes)');
        $query->execute($job);
        return $this->find((int) $this->db->lastInsertId());
    }

    public function updateStatus(int $id, string $status): ?array
    {
        self::assertStatus($status);
        $query = $this->db->prepare(
            "UPDATE jobs SET status = :status,
                 applied_on = IF(:status2 = 'applied' AND applied_on IS NULL, CURDATE(), applied_on)
             WHERE id = :id");
        $query->execute(['status' => $status, 'status2' => $status, 'id' => $id]);
        return $this->find($id);
    }

    public function delete(int $id): bool
    {
        $query = $this->db->prepare('DELETE FROM jobs WHERE id = ?');
        $query->execute([$id]);
        return $query->rowCount() === 1;
    }

    public function countByStatus(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach ($this->db->query('SELECT status, COUNT(*) AS n FROM jobs GROUP BY status') as $row) {
            $counts[$row['status']] = (int) $row['n'];
        }
        return $counts;
    }

    /** Returns a clean record or throws with every problem found. */
    public static function validate(array $input): array
    {
        $clean = fn(string $key) => trim((string) ($input[$key] ?? ''));
        $job = [
            'company' => $clean('company'),
            'title' => $clean('title'),
            'location' => $clean('location'),
            'status' => $clean('status') ?: 'saved',
            'applied_on' => $clean('applied_on') ?: null,
            'notes' => $clean('notes') ?: null,
        ];
        $errors = [];
        if ($job['company'] === '' || mb_strlen($job['company']) > 120) {
            $errors[] = 'Company is required (up to 120 characters).';
        }
        if ($job['title'] === '' || mb_strlen($job['title']) > 160) {
            $errors[] = 'Title is required (up to 160 characters).';
        }
        if (mb_strlen($job['location']) > 120) {
            $errors[] = 'Location can be up to 120 characters.';
        }
        if (!in_array($job['status'], self::STATUSES, true)) {
            $errors[] = 'Unknown status.';
        }
        if ($job['applied_on'] !== null) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $job['applied_on']);
            if (!$date || $date->format('Y-m-d') !== $job['applied_on']) {
                $errors[] = 'Applied date must look like 2027-01-15.';
            }
        }
        if ($errors) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }
        return $job;
    }

    private static function assertStatus(string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Unknown status.');
        }
    }
}
