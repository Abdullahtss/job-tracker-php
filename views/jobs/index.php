<?php use App\Core\View; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Job Tracker</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 860px; margin: 2rem auto; padding: 0 1rem; }
        form, .counts { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: 1rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: .4rem; border-bottom: 1px solid #ddd; }
        .error { color: #b00020; }
    </style>
</head>
<body>
<h1>Job Tracker</h1>
<p class="counts">
    <?php foreach ($counts as $status => $n): ?>
        <span><?= View::escape(ucfirst($status)) ?>: <strong data-count="<?= $status ?>"><?= $n ?></strong></span>
    <?php endforeach; ?>
</p>
<form id="new-job">
    <label>Company <input name="company" required maxlength="120"></label>
    <label>Title <input name="title" required maxlength="160"></label>
    <label>Location <input name="location" maxlength="120"></label>
    <button type="submit">Add job</button>
</form>
<p id="message" class="error" role="alert"></p>
<label>Show
    <select id="filter">
        <option value="">All</option>
        <?php foreach ($statuses as $status): ?>
            <option value="<?= $status ?>"><?= View::escape(ucfirst($status)) ?></option>
        <?php endforeach; ?>
    </select>
</label>
<table>
    <thead><tr><th>Company</th><th>Title</th><th>Location</th><th>Status</th><th></th></tr></thead>
    <tbody id="jobs">
    <?php foreach ($jobs as $job): ?>
        <tr data-id="<?= (int) $job['id'] ?>">
            <td><?= View::escape($job['company']) ?></td>
            <td><?= View::escape($job['title']) ?></td>
            <td><?= View::escape($job['location']) ?></td>
            <td><?= View::escape($job['status']) ?></td>
            <td></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<script>window.JOB_STATUSES = <?= json_encode($statuses) ?>;</script>
<script src="/js/app.js"></script>
</body>
</html>
