<?php
/**
 * Journal Entries Listing Page
 * Complete view of all journal entries with filters
 */

$base = APP_URL . '/index.php';
$icon = 'bi-journal-text text-primary';
$title = 'Journal Entries';
$subtitle = 'View all accounting transactions';
$cta = '<a href="' . $base . '?page=journal-export-csv&' . http_build_query($filters) . '" class="btn btn-outline-success btn-sm"><i class="bi bi-download me-1"></i>Export CSV</a>';

require VIEW_PATH . '/layouts/page-title.php';
?>

<style>
.journal-entry-row { cursor: pointer; transition: background-color 0.2s; }
.journal-entry-row:hover { background-color: #f8f9fa; }
.module-badge { font-size: 0.75rem; padding: 0.25rem 0.5rem; }
.amount-col { font-family: 'Courier New', monospace; font-weight: 600; }
</style>

<?php if (Session::has('success')): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars(Session::flash('success')) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-header py-2">
        <h6 class="mb-0 fw-semibold small"><i class="bi bi-funnel me-2"></i>Filters</h6>
    </div>
    <div class="card-body">
        <form method="GET" action="<?= $base ?>" id="filterForm">
            <input type="hidden" name="page" value="journal-entries">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">From Date</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_from']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">To Date</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_to']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Module</label>
                    <select name="module" class="form-select form-select-sm">
                        <option value="">All Modules</option>
                        <?php foreach ($modules as $module): ?>
                            <option value="<?= htmlspecialchars($module) ?>" <?= $filters['module'] === $module ? 'selected' : '' ?>>
                                <?= htmlspecialchars(ucfirst($module)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Account</label>
                    <select name="account_id" class="form-select form-select-sm">
                        <option value="">All Accounts</option>
                        <?php foreach ($accounts as $account): ?>
                            <option value="<?= $account['id'] ?>" <?= $filters['account_id'] == $account['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($account['account_number'] . ' - ' . $account['account_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-9">
                    <label class="form-label small fw-semibold mb-1">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Entry number or description..." value="<?= htmlspecialchars($filters['search']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">&nbsp;</label>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                            <i class="bi bi-search me-1"></i>Filter
                        </button>
                        <a href="<?= $base ?>?page=journal-entries" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-x-circle"></i>
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Journal Entries Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center py-2">
        <h6 class="mb-0 fw-semibold small">
            <i class="bi bi-list-ul me-2"></i>Journal Entries
            <span class="badge bg-primary ms-2"><?= number_format($pagination['total']) ?></span>
        </h6>
        <div class="small text-muted">
            Showing <?= count($entries) ?> of <?= number_format($pagination['total']) ?>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($entries)): ?>
            <div class="p-4 text-center text-muted">
                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                <p class="mb-0">No journal entries found for the selected criteria.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0 align-middle">
                    <thead class="table-light">
                        <tr style="font-size:0.75rem;">
                            <th style="width:90px;">Date</th>
                            <th style="width:120px;">Entry Number</th>
                            <th>Description</th>
                            <th style="width:120px;">Module / Type</th>
                            <th class="text-end" style="width:120px;">Amount</th>
                        </tr>
                    </thead>
                    <tbody style="font-size:0.85rem;">
                        <?php foreach ($entries as $entry): ?>
                        <tr class="journal-entry-row" onclick="window.location.href='<?= $base ?>?page=journal-view&id=<?= $entry['id'] ?>'">
                            <td><?= date('d M Y', strtotime($entry['entry_date'])) ?></td>
                            <td>
                                <code class="text-primary"><?= htmlspecialchars($entry['entry_number']) ?></code>
                            </td>
                            <td>
                                <?= htmlspecialchars(substr($entry['description'], 0, 60)) ?>
                                <?= strlen($entry['description']) > 60 ? '...' : '' ?>
                                
                                <?php if (!empty($entry['is_reversed'])): ?>
                                    <span class="badge bg-warning text-dark ms-2" style="font-size:0.65rem;">
                                        <i class="bi bi-x-circle"></i> Reversed
                                    </span>
                                <?php endif; ?>
                                
                                <?php if (!empty($entry['reverses_entry_id'])): ?>
                                    <span class="badge bg-info ms-2" style="font-size:0.65rem;">
                                        <i class="bi bi-arrow-counterclockwise"></i> Reversal
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $module = $entry['source_module'] ?? 'manual';
                                $type = $entry['source_reference_type'] ?? 'N/A';
                                $colors = [
                                    'loans' => 'primary',
                                    'insurance' => 'success',
                                    'savings' => 'info',
                                    'reversal' => 'danger',
                                    'manual' => 'warning',
                                    'default' => 'secondary'
                                ];
                                $color = $colors[$module] ?? $colors['default'];
                                ?>
                                <span class="badge bg-<?= $color ?> module-badge">
                                    <?= htmlspecialchars(ucfirst($module)) ?>
                                </span>
                                <div class="small text-muted"><?= htmlspecialchars($type) ?></div>
                            </td>
                            <td class="text-end amount-col">
                                Shs <?= number_format($entry['total_amount'], 0) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
            <div class="card-footer bg-light py-2">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="small text-muted">
                        Page <?= $pagination['page'] ?> of <?= $pagination['total_pages'] ?>
                    </div>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <?php if ($pagination['has_prev']): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?= $base ?>?page=journal-entries&pg=<?= $pagination['page'] - 1 ?>&<?= http_build_query(array_filter($filters, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <?php
                            $start = max(1, $pagination['page'] - 2);
                            $end = min($pagination['total_pages'], $pagination['page'] + 2);
                            for ($i = $start; $i <= $end; $i++):
                            ?>
                            <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>">
                                <a class="page-link" href="<?= $base ?>?page=journal-entries&pg=<?= $i ?>&<?= http_build_query(array_filter($filters, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if ($pagination['has_next']): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?= $base ?>?page=journal-entries&pg=<?= $pagination['page'] + 1 ?>&<?= http_build_query(array_filter($filters, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script>
// Auto-submit form on date/module/account change
document.querySelectorAll('select[name="module"], select[name="account_id"], input[type="date"]').forEach(el => {
    el.addEventListener('change', () => {
        document.getElementById('filterForm').submit();
    });
});
</script>
