<h1>Your projects</h1>
<?php if (empty($projects)): ?>
    <p class="muted">No projects yet. <a href="<?= e(url('/projects/create')) ?>">Create one</a>.</p>
<?php else: ?>
    <div class="project-list">
        <?php foreach ($projects as $p): ?>
            <div class="card project-item">
                <div>
                    <span class="color-dot" style="background:<?= e($p['color']) ?>"></span>
                    <a href="<?= e(url('/projects/' . $p['id'])) ?>"><strong><?= e($p['name']) ?></strong></a>
                    <span class="muted"> · <?= e($p['type'] === 'crm' ? 'CRM pipeline' : 'Task board') ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
