<h1>Projects</h1>
<p><a class="btn primary" href="<?= e(url('/projects/create')) ?>">New project</a></p>
<div class="project-list">
    <?php foreach ($projects as $p): ?>
        <div class="card project-item">
            <div>
                <span class="color-dot" style="background:<?= e($p['color']) ?>"></span>
                <a href="<?= e(url('/projects/' . $p['id'])) ?>"><strong><?= e($p['name']) ?></strong></a>
                <span class="muted"> · <?= e($p['type'] === 'crm' ? 'CRM' : 'Task') ?><?= $p['is_archived'] ? ' · archived' : '' ?></span>
            </div>
            <div>
                <a href="<?= e(url('/projects/' . $p['id'] . '/members')) ?>">Members</a> ·
                <a href="<?= e(url('/projects/' . $p['id'] . '/edit')) ?>">Edit</a>
            </div>
        </div>
    <?php endforeach; ?>
</div>
