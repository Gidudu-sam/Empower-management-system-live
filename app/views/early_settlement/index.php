<?php
/**
 * Early Loan Settlements - Main Listing Page
 * Shows all settlements grouped by status with filtering
 */

$pageTitle = 'Early Loan Settlements';
?>

<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-0">Early Loan Settlements</h2>
                    <p class="text-muted">Manage early loan settlement requests and approvals</p>
                </div>
                <div>
                    <a href="/loans" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Loans
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Pending Approval</h6>
                            <h3 class="mb-0"><?= $stats['pending'] ?? 0 ?></h3>
                        </div>
                        <div class="text-warning">
                            <i class="fas fa-clock fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card border-success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Approved</h6>
                            <h3 class="mb-0"><?= $stats['approved'] ?? 0 ?></h3>
                        </div>
                        <div class="text-success">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card border-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Completed</h6>
                            <h3 class="mb-0"><?= $stats['completed'] ?? 0 ?></h3>
                        </div>
                        <div class="text-primary">
                            <i class="fas fa-check-double fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card border-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Total Amount</h6>
                            <h3 class="mb-0">UGX <?= number_format($stats['total_amount'] ?? 0) ?></h3>
                        </div>
                        <div class="text-info">
                            <i class="fas fa-money-bill-wave fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Tabs -->
    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item">
            <a class="nav-link <?= !isset($_GET['status']) || $_GET['status'] === 'all' ? 'active' : '' ?>" 
               href="?status=all">
                All Settlements
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= isset($_GET['status']) && $_GET['status'] === 'pending' ? 'active' : '' ?>" 
               href="?status=pending">
                Pending Approval <span class="badge bg-warning text-dark"><?= $stats['pending'] ?? 0 ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= isset($_GET['status']) && $_GET['status'] === 'approved' ? 'active' : '' ?>" 
               href="?status=approved">
                Approved <span class="badge bg-success"><?= $stats['approved'] ?? 0 ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= isset($_GET['status']) && $_GET['status'] === 'completed' ? 'active' : '' ?>" 
               href="?status=completed">
                Completed <span class="badge bg-primary"><?= $stats['completed'] ?? 0 ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= isset($_GET['status']) && $_GET['status'] === 'rejected' ? 'active' : '' ?>" 
               href="?status=rejected">
                Rejected <span class="badge bg-danger"><?= $stats['rejected'] ?? 0 ?></span>
            </a>
        </li>
    </ul>

    <!-- Settlements List -->
    <div class="card">
        <div class="card-body">
            <?php if (empty($settlements)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No settlements found</h5>
                    <p class="text-muted">There are no early loan settlement requests matching your criteria.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Settlement ID</th>
                                <th>Loan Number</th>
                                <th>Member</th>
                                <th>Settlement Amount</th>
                                <th>Interest Waived</th>
                                <th>Status</th>
                                <th>Requested Date</th>
                                <th>Approval Expires</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($settlements as $settlement): ?>
                                <?php
                                    // Status badge classes
                                    $statusClasses = [
                                        'pending' => 'bg-warning text-dark',
                                        'approved' => 'bg-success',
                                        'completed' => 'bg-primary',
                                        'rejected' => 'bg-danger',
                                        'cancelled' => 'bg-secondary',
                                        'expired' => 'bg-dark'
                                    ];
                                    $badgeClass = $statusClasses[$settlement['status']] ?? 'bg-secondary';
                                    
                                    // Check if approval is expiring soon (within 24 hours)
                                    $expiryWarning = false;
                                    if ($settlement['status'] === 'approved' && $settlement['approval_expiry']) {
                                        $expiryTime = strtotime($settlement['approval_expiry']);
                                        $hoursRemaining = ($expiryTime - time()) / 3600;
                                        $expiryWarning = ($hoursRemaining > 0 && $hoursRemaining < 24);
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <strong>#<?= str_pad($settlement['settlement_id'], 6, '0', STR_PAD_LEFT) ?></strong>
                                    </td>
                                    <td>
                                        <a href="/loans/view/<?= $settlement['loan_id'] ?>">
                                            <?= htmlspecialchars($settlement['loan_number'] ?? 'N/A') ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($settlement['member_name'] ?? 'N/A') ?>
                                        <br>
                                        <small class="text-muted"><?= htmlspecialchars($settlement['member_number'] ?? '') ?></small>
                                    </td>
                                    <td>
                                        <strong>UGX <?= number_format($settlement['settlement_amount'], 2) ?></strong>
                                    </td>
                                    <td>
                                        <?php if ($settlement['interest_waived'] > 0): ?>
                                            <span class="text-success">
                                                UGX <?= number_format($settlement['interest_waived'], 2) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $badgeClass ?>">
                                            <?= ucfirst($settlement['status']) ?>
                                        </span>
                                        <?php if ($expiryWarning): ?>
                                            <br><small class="text-danger"><i class="fas fa-exclamation-triangle"></i> Expiring soon</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= date('d M Y', strtotime($settlement['created_at'])) ?>
                                        <br>
                                        <small class="text-muted"><?= date('H:i', strtotime($settlement['created_at'])) ?></small>
                                    </td>
                                    <td>
                                        <?php if ($settlement['approval_expiry']): ?>
                                            <?= date('d M Y H:i', strtotime($settlement['approval_expiry'])) ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="/early-settlement/view/<?= $settlement['settlement_id'] ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                            <?php if ($settlement['status'] === 'pending' && $canApprove): ?>
                                                <a href="/early-settlement/approve/<?= $settlement['settlement_id'] ?>" 
                                                   class="btn btn-sm btn-outline-success" 
                                                   title="Approve"
                                                   onclick="return confirm('Approve this settlement request?')">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                                <a href="/early-settlement/reject/<?= $settlement['settlement_id'] ?>" 
                                                   class="btn btn-sm btn-outline-danger" 
                                                   title="Reject"
                                                   onclick="return confirm('Reject this settlement request?')">
                                                    <i class="fas fa-times"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($settlement['status'] === 'approved' && $canProcessPayment): ?>
                                                <a href="/early-settlement/payment/<?= $settlement['settlement_id'] ?>" 
                                                   class="btn btn-sm btn-outline-success" 
                                                   title="Process Payment">
                                                    <i class="fas fa-money-bill-wave"></i> Pay
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if (isset($pagination) && $pagination['total_pages'] > 1): ?>
                    <nav aria-label="Settlements pagination" class="mt-3">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?= $pagination['current_page'] <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?status=<?= $_GET['status'] ?? 'all' ?>&page=<?= $pagination['current_page'] - 1 ?>">
                                    Previous
                                </a>
                            </li>
                            
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                <li class="page-item <?= $i === $pagination['current_page'] ? 'active' : '' ?>">
                                    <a class="page-link" href="?status=<?= $_GET['status'] ?? 'all' ?>&page=<?= $i ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <li class="page-item <?= $pagination['current_page'] >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                                <a class="page-link" href="?status=<?= $_GET['status'] ?? 'all' ?>&page=<?= $pagination['current_page'] + 1 ?>">
                                    Next
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Help Text -->
    <div class="alert alert-info mt-4">
        <h6><i class="fas fa-info-circle"></i> Early Settlement Process</h6>
        <ol class="mb-0">
            <li><strong>Request:</strong> Treasurer/Cashier/Loans Officer creates settlement request from loan page</li>
            <li><strong>Approval:</strong> Different user with approval rights reviews and approves (valid for 3 days)</li>
            <li><strong>Payment:</strong> Cashier processes payment with exact settlement amount</li>
            <li><strong>Completion:</strong> System posts journal entries, discharges remaining installments, closes loan</li>
        </ol>
    </div>
</div>
