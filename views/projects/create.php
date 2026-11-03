<h1>New project</h1>
<div class="card" style="max-width:480px">
    <form method="post" action="<?= e(url('/projects')) ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="name">Name</label><input type="text" id="name" name="name" required autofocus></div>
        <div class="field">
            <label for="type">Type</label>
            <select id="type" name="type">
                <option value="task">Task Management (Kanban)</option>
                <option value="crm">CRM Pipeline</option>
            </select>
        </div>
        <div class="field"><label for="description">Description</label><textarea id="description" name="description"></textarea></div>
        <div class="field"><label for="color">Color</label><input type="text" id="color" name="color" value="#3B82F6"></div>
        <div class="field"><label for="currency">Currency (CRM only)</label><input type="text" id="currency" name="currency" value="USD" maxlength="3"></div>
        <button type="submit" class="primary">Create project</button>
    </form>
</div>
