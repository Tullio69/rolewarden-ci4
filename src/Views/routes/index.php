<?php
/**
 * Routes (Mappa degli accessi, module A): the application's defined routes,
 * with their "before" filters, the permission that protects each and its
 * status. Read only. Status words stay neutral: green and red belong to
 * permissions granted and denied.
 *
 * @var list<array{method: string, path: string, name: ?string, handler: string, filters: list<string>, permissions: list<string>, groups: list<string>, origin: string, status: string}> $rows
 * @var int                                                                         $total
 * @var array<string, int>                                                          $counts
 * @var array{q: string, method: string, origin: string, status: string, permission: string} $filters
 * @var list<string>                                                                $methods
 * @var list<string>                                                                $origins
 * @var list<string>                                                                $permissions
 * @var bool                                                                        $autoRouting
 */

use RoleWarden\Access\RouteList;

$filtered = array_filter($filters, static fn (string $v): bool => $v !== '') !== [];
$originLabel = static fn (string $origin): string => $origin === 'app' ? lang('RoleWarden.panel.routes.app') : $origin;
?>
<div class="rw-page-head">
  <div>
    <div class="rw-header"><?= lang('RoleWarden.panel.nav.groups.security') ?></div>
    <h1><?= lang('RoleWarden.panel.routes.title') ?></h1>
    <p><?= lang('RoleWarden.panel.routes.intro') ?></p>
  </div>
  <dl class="rw-facts">
    <div><dt><?= lang('RoleWarden.panel.routes.matching') ?></dt><dd class="rw-fig-sm"><?= (int) $total ?></dd></div>
    <div><dt><?= lang('RoleWarden.panel.routes.open') ?></dt><dd class="rw-fig-sm"><?= (int) ($counts['open'] ?? 0) ?></dd></div>
  </dl>
</div>

<?php if ($autoRouting) : ?>
  <div class="rw-dash-notice" role="status">
    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square" aria-hidden="true"><path d="M8 1.8l5.2 2v4.1c0 3-2.2 5.3-5.2 6.3-3-1-5.2-3.3-5.2-6.3V3.8z"/><path d="M8 5.5v3M8 10.5v.5"/></svg>
    <ul><li><?= lang('RoleWarden.panel.routes.autoRouting') ?></li></ul>
  </div>
<?php endif ?>

<form class="rw-toolbar" method="get" action="<?= esc(site_url('rolewarden/routes')) ?>">
  <div class="rw-field">
    <label class="rw-label" for="rw-routes-q"><?= lang('RoleWarden.panel.search.field') ?></label>
    <input class="rw-input" id="rw-routes-q" name="q" type="search" value="<?= esc($filters['q'], 'attr') ?>" placeholder="<?= esc(lang('RoleWarden.panel.routes.search'), 'attr') ?>" autocomplete="off">
  </div>
  <div class="rw-field">
    <label class="rw-label" for="rw-routes-method"><?= lang('RoleWarden.panel.routes.method') ?></label>
    <select class="rw-select" id="rw-routes-method" name="method">
      <option value=""><?= lang('RoleWarden.panel.routes.anyMethod') ?></option>
      <?php foreach ($methods as $method) : ?>
        <option value="<?= esc($method, 'attr') ?>"<?= $filters['method'] === $method ? ' selected' : '' ?>><?= esc($method) ?></option>
      <?php endforeach ?>
    </select>
  </div>
  <div class="rw-field">
    <label class="rw-label" for="rw-routes-origin"><?= lang('RoleWarden.panel.routes.origin') ?></label>
    <select class="rw-select" id="rw-routes-origin" name="origin">
      <option value=""><?= lang('RoleWarden.panel.routes.anyOrigin') ?></option>
      <?php foreach ($origins as $origin) : ?>
        <option value="<?= esc($origin, 'attr') ?>"<?= $filters['origin'] === $origin ? ' selected' : '' ?>><?= esc($originLabel($origin)) ?></option>
      <?php endforeach ?>
    </select>
  </div>
  <div class="rw-field">
    <label class="rw-label" for="rw-routes-status"><?= lang('RoleWarden.panel.routes.status') ?></label>
    <select class="rw-select" id="rw-routes-status" name="status">
      <option value=""><?= lang('RoleWarden.panel.routes.anyStatus') ?></option>
      <?php foreach (RouteList::STATUSES as $status) : ?>
        <option value="<?= $status ?>"<?= $filters['status'] === $status ? ' selected' : '' ?>><?= lang('RoleWarden.panel.routes.statuses.' . $status) ?></option>
      <?php endforeach ?>
    </select>
  </div>
  <div class="rw-field">
    <label class="rw-label" for="rw-routes-permission"><?= lang('RoleWarden.panel.routes.permission') ?></label>
    <select class="rw-select" id="rw-routes-permission" name="permission">
      <option value=""><?= lang('RoleWarden.panel.routes.anyPermission') ?></option>
      <?php foreach ($permissions as $permission) : ?>
        <option value="<?= esc($permission, 'attr') ?>"<?= $filters['permission'] === $permission ? ' selected' : '' ?>><?= esc($permission) ?></option>
      <?php endforeach ?>
    </select>
  </div>
  <?php if ($filtered) : ?>
    <a class="rw-btn rw-btn--ghost" href="<?= esc(site_url('rolewarden/routes')) ?>"><?= lang('RoleWarden.panel.users.clearFilters') ?></a>
  <?php endif ?>
  <button class="rw-btn rw-btn--secondary" type="submit"><?= lang('RoleWarden.panel.filter') ?></button>
</form>

<table class="rw-t-users rw-t-routes">
  <thead>
    <tr>
      <th class="rw-m-num" scope="col"></th>
      <th class="rw-header" scope="col"><?= lang('RoleWarden.panel.routes.method') ?></th>
      <th class="rw-header" scope="col"><?= lang('RoleWarden.panel.routes.path') ?></th>
      <th class="rw-header" scope="col"><?= lang('RoleWarden.panel.routes.handler') ?></th>
      <th class="rw-header" scope="col"><?= lang('RoleWarden.panel.routes.filters') ?></th>
      <th class="rw-header" scope="col"><?= lang('RoleWarden.panel.routes.protection') ?></th>
      <th class="rw-anno rw-header" scope="col" style="color:var(--ink-faint)"><?= lang('RoleWarden.panel.routes.origin') ?></th>
    </tr>
  </thead>
  <tbody>
    <?php if ($rows === []) : ?>
      <tr class="rw-t-empty"><td colspan="7"><?= $filtered ? lang('RoleWarden.panel.routes.noMatch') : lang('RoleWarden.panel.routes.empty') ?></td></tr>
    <?php endif ?>
    <?php foreach ($rows as $i => $row) : ?>
      <tr>
        <td class="rw-m-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></td>
        <td><?= esc($row['method']) ?></td>
        <td>
          <code class="rw-mono"><?= esc($row['path']) ?></code>
          <?php if ($row['name'] !== null) : ?><br><span class="rw-note"><?= lang('RoleWarden.panel.routes.name') ?>: <?= esc($row['name']) ?></span><?php endif ?>
        </td>
        <td><span class="rw-note"><?= esc($row['handler']) ?></span></td>
        <td><?php foreach ($row['filters'] as $k => $filter) : ?><?= $k > 0 ? ' ' : '' ?><code class="rw-mono"><?= esc($filter) ?></code><?php endforeach ?></td>
        <td>
          <span title="<?= esc(lang('RoleWarden.panel.routes.statusHelp.' . $row['status']), 'attr') ?>"><?= lang('RoleWarden.panel.routes.statuses.' . $row['status']) ?></span>
          <?php foreach ($row['permissions'] as $permission) : ?><br><code class="rw-mono"><?= esc($permission) ?></code><?php endforeach ?>
          <?php foreach ($row['groups'] as $group) : ?><br><span class="rw-note"><?= esc(lang('RoleWarden.panel.routes.groupLabel', [$group])) ?></span><?php endforeach ?>
        </td>
        <td class="rw-anno"><span class="rw-note"><?= esc($originLabel($row['origin'])) ?></span></td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<p class="rw-note"><?= lang('RoleWarden.panel.routes.hiding') ?></p>
