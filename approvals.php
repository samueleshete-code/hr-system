<?php
/**
 * Wuludebrihan Sunday School Management System
 * Approval Center — Sensitive Change Requests & Leave Approvals
 * Matches reference UI design (media_1795159021038_3abad54b.html)
 */

require_once __DIR__ . '/app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Config\Database;
use App\Services\AuthService;

$user    = Auth::requireLogin();
Auth::rejectVisitor();
$db      = Database::getInstance()->getConnection();
$isAdmin = ($user['user_role'] === 'ADMIN');

// Load sensitive change requests
$stmt = $db->query("SELECT scr.*, m.full_name AS member_name, m.christian_name, m.photo_path, m.department AS member_dept
    FROM sensitive_change_requests scr
    LEFT JOIN members m ON m.id = scr.member_id
    ORDER BY FIELD(scr.status,'PENDING','APPROVED','REJECTED'), scr.requested_at DESC");
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Load leave requests
$lStmt = $db->query("SELECT lr.*, m.full_name AS member_name, m.christian_name, m.photo_path, m.department AS member_dept
    FROM leave_requests lr
    LEFT JOIN members m ON m.id = lr.member_id
    ORDER BY FIELD(lr.status,'PENDING','APPROVED','REJECTED'), lr.submitted_at DESC");
$leaveRequests = $lStmt->fetchAll(PDO::FETCH_ASSOC);

// Counters
$pendingScrCount = count(array_filter($requests, fn($r) => $r['status'] === 'PENDING'));
$approvedScrCount = count(array_filter($requests, fn($r) => $r['status'] === 'APPROVED'));
$rejectedScrCount = count(array_filter($requests, fn($r) => $r['status'] === 'REJECTED'));

$pendingLeaveCount = count(array_filter($leaveRequests, fn($l) => $l['status'] === 'PENDING'));
$totalPendingCount = $pendingScrCount + $pendingLeaveCount;

$lang = $_SESSION['language'] ?? 'am';
$isEn = ($lang === 'en');

$pageVars = ['title' => $isEn ? 'Approval Center' : 'የማጽደቂያ ማዕከል', 'activePage' => 'approvals'];
include APP_DIR . '/views/layout.php';
?>

<style>
/* Approval Center Styles */
.card-wb {
    background: #ffffff;
    border: 1px solid var(--wb-border, #e5dec9);
    border-radius: 14px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.card-wb:hover {
    box-shadow: 0 6px 20px rgba(0,0,0,0.06);
}
.badge-wb-id {
    background-color: var(--wb-primary-light, #f4e7c8);
    color: var(--wb-secondary, #8B4513);
    font-weight: 700;
    font-size: 0.8rem;
    padding: 0.35rem 0.65rem;
    border-radius: 8px;
    border: 1px solid var(--wb-primary, #E6C98E);
}
.kpi-card {
    background: #ffffff;
    border: 1px solid var(--wb-border, #e5dec9);
    border-radius: 14px;
    padding: 1rem 1.25rem;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.02);
}
.kpi-icon-circle {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    flex-shrink: 0;
}
.filter-btn-group .btn {
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 600;
    padding: 0.4rem 0.9rem;
}
.filter-btn-group .btn.active {
    background-color: var(--wb-secondary, #8B4513);
    color: #fff;
    border-color: var(--wb-secondary, #8B4513);
}
.nav-pills-wb .nav-link {
    color: var(--wb-accent, #5D4037);
    font-weight: 600;
    border-radius: 10px;
    padding: 0.55rem 1.25rem;
    border: 1px solid transparent;
}
.nav-pills-wb .nav-link.active {
    background-color: var(--wb-secondary, #8B4513);
    color: #ffffff;
}
.change-box {
    background: #faf8f5;
    border: 1px dashed var(--wb-border, #e5dec9);
    border-radius: 10px;
    padding: 0.75rem 1rem;
}
</style>

<div class="container-fluid px-0">
    <!-- Page Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--wb-accent, #5D4037);" data-i18n="app_title">
                <i class="bi bi-shield-check me-2" style="color: var(--wb-secondary, #8B4513);"></i><?php echo $isEn ? 'Approval Center' : 'የማጽደቂያ ማዕከል (Approval Center)'; ?>
            </h4>
            <p class="text-muted small mb-0" data-i18n="app_subtitle"><?php echo $isEn ? 'Review and approve sensitive member profile changes and leave requests submitted by staff' : 'በHR ባለሙያዎች የቀረቡ ጥንቃቄ የሚሹ የመረጃ ለውጥ እና የፈቃድ ጥያቄዎችን ይገምግሙ እና ያጽድቁ'; ?></p>
        </div>
        <div>
            <span class="badge <?php echo $isAdmin ? 'bg-dark' : 'bg-secondary'; ?> px-3 py-2 fw-semibold shadow-sm" style="font-size: 0.85rem;">
                <i class="bi <?php echo $isAdmin ? 'bi-shield-lock-fill text-warning' : 'bi-person-badge'; ?> me-1"></i>
                <?php echo $isEn ? 'Role: ' : 'ሚና: '; ?><?php echo $isAdmin ? ($isEn ? 'Main Administrator (Can Approve/Reject)' : 'ዋና አስተዳዳሪ (Administrator - Can Approve/Reject)') : ($isEn ? 'HR Officer (View Only)' : 'የHR ባለሙያ (HR Officer - View Only)'); ?>
            </span>
        </div>
    </div>

    <!-- HR Read-Only Notice -->
    <?php if (!$isAdmin): ?>
        <div class="alert alert-warning mb-4 shadow-sm border-warning" style="border-radius: 12px;">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-4 me-3 text-warning"></i>
                <div>
                    <strong class="d-block" data-i18n="hr_restricted_title"><?php echo $isEn ? 'Access Control Notice:' : 'የመዳረሻ ገደብ (Access Control Notice):'; ?></strong>
                    <span data-i18n="hr_restricted_desc"><?php echo $isEn ? 'HR Officers cannot self-approve requests. All approvals and rejections are reserved for the Administrator.' : 'የHR ባለሙያ የራሱን ወይም የሌላ HR ጥያቄ ማጽደቅ አይችልም። ጥያቄዎችን ማጽደቅ ወይም ውድቅ ማድረግ የሚችለው ዋና አስተዳዳሪ (Administrator) ብቻ ነው።'; ?></span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- KPI Summary Row -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="kpi-card">
                <div class="kpi-icon-circle" style="background:#fff3cd; color:#856404;">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold"><?php echo $isEn ? 'Pending Approvals' : 'በመጠባበቅ ላይ (Pending)'; ?></div>
                    <h4 class="fw-bold mb-0 text-warning" id="kpiPendingCount"><?php echo $totalPendingCount; ?></h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card">
                <div class="kpi-icon-circle" style="background:#d4edda; color:#155724;">
                    <i class="bi bi-check2-circle"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold"><?php echo $isEn ? 'Approved' : 'የጸደቁ (Approved)'; ?></div>
                    <h4 class="fw-bold mb-0 text-success"><?php echo $approvedScrCount; ?></h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card">
                <div class="kpi-icon-circle" style="background:#f8d7da; color:#721c24;">
                    <i class="bi bi-x-circle"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold"><?php echo $isEn ? 'Rejected' : 'ውድቅ የተደረጉ (Rejected)'; ?></div>
                    <h4 class="fw-bold mb-0 text-danger"><?php echo $rejectedScrCount; ?></h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card">
                <div class="kpi-icon-circle" style="background:#e2e3e5; color:#383d41;">
                    <i class="bi bi-collection"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">ጠቅላላ የቀረቡ (Total)</div>
                    <h4 class="fw-bold mb-0 text-dark"><?php echo count($requests) + count($leaveRequests); ?></h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Alert Container -->
    <div id="approvalAlertContainer"></div>

    <!-- Tabs & Filter Bar -->
    <div class="card-wb p-3 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <!-- Main Category Tabs -->
            <ul class="nav nav-pills nav-pills-wb" id="approvalTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active" id="tab-sensitive-btn" data-bs-toggle="pill" data-bs-target="#tab-sensitive" type="button" role="tab">
                        <i class="bi bi-shield-lock me-1"></i> የመረጃ ለውጥ ጥያቄዎች
                        <span class="badge bg-warning text-dark ms-2" id="badgeScrCount"><?php echo $pendingScrCount; ?></span>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="tab-leaves-btn" data-bs-toggle="pill" data-bs-target="#tab-leaves" type="button" role="tab">
                        <i class="bi bi-calendar-event me-1"></i> የፈቃድ ጥያቄዎች
                        <span class="badge bg-warning text-dark ms-2" id="badgeLeavesCount"><?php echo $pendingLeaveCount; ?></span>
                    </button>
                </li>
            </ul>

            <!-- Search & Status Filter Group -->
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="input-group input-group-sm" style="width: 240px;">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" id="approvalSearchInput" class="form-control" placeholder="አባል ወይም ጥያቄ መፈለጊያ..." onkeyup="filterApprovalCards()">
                </div>
                <div class="btn-group btn-group-sm filter-btn-group" role="group">
                    <button type="button" class="btn btn-outline-secondary active" onclick="setStatusFilter('ALL', this)">ሁሉም (All)</button>
                    <button type="button" class="btn btn-outline-warning" onclick="setStatusFilter('PENDING', this)">በመጠባበቅ ላይ</button>
                    <button type="button" class="btn btn-outline-success" onclick="setStatusFilter('APPROVED', this)">የጸደቁ</button>
                    <button type="button" class="btn btn-outline-danger" onclick="setStatusFilter('REJECTED', this)">ውድቅ</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Contents -->
    <div class="tab-content" id="approvalTabsContent">
        <!-- Tab 1: Sensitive Change Requests -->
        <div class="tab-pane fade show active" id="tab-sensitive" role="tabpanel">
            <div class="row g-3" id="sensitiveCardsContainer">
                <?php if (empty($requests)): ?>
                    <div class="col-12 text-center py-5">
                        <div class="card-wb p-5 text-muted">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem;"></i>
                            <h5 class="fw-bold mt-3">ምንም የመረጃ ለውጥ ጥያቄ የለም</h5>
                            <p class="small text-muted mb-0">በHR ባለሙያዎች የቀረበ ጥንቃቄ የሚሻ የመረጃ ለውጥ ጥያቄ የለም።</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($requests as $req): 
                        $statusClass = match($req['status']) {
                            'APPROVED' => 'border-success',
                            'REJECTED' => 'border-danger',
                            default    => 'border-warning'
                        };
                        $statusBadge = match($req['status']) {
                            'APPROVED' => '<span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> ጸድቋል (APPROVED)</span>',
                            'REJECTED' => '<span class="badge bg-danger"><i class="bi bi-x-circle-fill me-1"></i> ውድቅ ተደርጓል (REJECTED)</span>',
                            default    => '<span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i> በመጠባበቅ ላይ (PENDING)</span>'
                        };
                        $fieldLabel = htmlspecialchars($req['field_label_am'] ?: ($req['field_key'] ?? ''));
                    ?>
                        <div class="col-12 col-lg-6 approval-card-item" data-status="<?php echo $req['status']; ?>" data-search="<?php echo strtolower(htmlspecialchars($req['id'] . ' ' . $req['member_id'] . ' ' . ($req['member_name'] ?? '') . ' ' . $fieldLabel)); ?>">
                            <div class="card-wb p-3 p-md-4 h-100 border-start border-4 <?php echo $statusClass; ?> d-flex flex-column">
                                <!-- Card Header -->
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="badge badge-wb-id"><?php echo htmlspecialchars($req['id']); ?></span>
                                        <a href="member-profile.php?id=<?php echo urlencode($req['member_id']); ?>" class="badge bg-light text-dark border text-decoration-none" title="የአባሉን ሙሉ መገለጫ ይመልከቱ">
                                            <?php echo htmlspecialchars($req['member_id']); ?> <i class="bi bi-box-arrow-up-right ms-1"></i>
                                        </a>
                                    </div>
                                    <div><?php echo $statusBadge; ?></div>
                                </div>

                                <!-- Member Info -->
                                <div class="mb-2">
                                    <h5 class="fw-bold mb-0 text-dark">
                                        <a href="member-profile.php?id=<?php echo urlencode($req['member_id']); ?>" class="text-dark text-decoration-none hover-primary">
                                            <?php echo htmlspecialchars($req['member_name'] ?: $req['member_id']); ?>
                                        </a>
                                    </h5>
                                    <?php if (!empty($req['christian_name'])): ?>
                                        <small class="text-muted"><i class="bi bi-bookmark-fill me-1 text-warning"></i>የክርስትና ስም፡ <?php echo htmlspecialchars($req['christian_name']); ?></small>
                                    <?php endif; ?>
                                </div>

                                <div class="small text-muted mb-2">
                                    የተጠየቀው መስክ፡ <strong class="text-dark" style="color: var(--wb-secondary, #8B4513);"><?php echo $fieldLabel; ?></strong>
                                </div>

                                <!-- Value Comparison Box -->
                                <div class="change-box mb-3 small">
                                    <div class="row align-items-center">
                                        <div class="col-sm-5 mb-2 mb-sm-0">
                                            <span class="text-muted d-block" style="font-size: 0.78rem;">የቀድሞ ዋጋ (Old Value):</span>
                                            <del class="text-danger fw-semibold d-inline-block text-break">
                                                <?php echo htmlspecialchars($req['old_value'] !== '' && $req['old_value'] !== null ? $req['old_value'] : 'ባዶ (None)'); ?>
                                            </del>
                                        </div>
                                        <div class="col-sm-2 text-center text-muted mb-2 mb-sm-0">
                                            <i class="bi bi-arrow-right-circle-fill text-success fs-5"></i>
                                        </div>
                                        <div class="col-sm-5">
                                            <span class="text-muted d-block" style="font-size: 0.78rem;">አዲስ ዋጋ (Proposed Value):</span>
                                            <span class="badge bg-success-subtle text-success border border-success fw-bold px-2 py-1 text-break" style="font-size: 0.85rem;">
                                                <?php echo htmlspecialchars($req['new_value']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Reason -->
                                <div class="small mb-3 p-2 bg-light rounded border">
                                    <span class="text-muted fw-semibold">የቀረበበት ምክንያት (Reason):</span>
                                    <p class="mb-0 text-dark fst-italic mt-1"><?php echo nl2br(htmlspecialchars($req['reason'])); ?></p>
                                </div>

                                <!-- Footer -->
                                <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-auto">
                                    <div class="text-muted" style="font-size: 0.76rem;">
                                        <div><i class="bi bi-person me-1"></i>የጠየቀው: <strong><?php echo htmlspecialchars($req['requested_by']); ?></strong></div>
                                        <div><i class="bi bi-calendar3 me-1"></i><?php echo date('M j, Y H:i', strtotime($req['requested_at'])); ?></div>
                                    </div>

                                    <?php if ($req['status'] === 'PENDING'): ?>
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-danger fw-semibold" <?php echo !$isAdmin ? 'disabled' : ''; ?> onclick="openRejectModal('<?php echo $req['id']; ?>', 'sensitive')">
                                                <i class="bi bi-x-lg me-1"></i> ውድቅ አድርግ
                                            </button>
                                            <button type="button" class="btn btn-sm btn-success fw-semibold" <?php echo !$isAdmin ? 'disabled' : ''; ?> onclick="processApproval('<?php echo $req['id']; ?>', 'APPROVED')">
                                                <i class="bi bi-check-lg me-1"></i> ፍቀድ እና አጽድቅ
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-end" style="font-size: 0.76rem;">
                                            <span class="text-muted d-block">የተገመገመው በ፡ <strong><?php echo htmlspecialchars($req['reviewed_by'] ?: 'Admin'); ?></strong></span>
                                            <span class="text-muted"><?php echo !empty($req['reviewed_at']) ? date('M j, Y H:i', strtotime($req['reviewed_at'])) : ''; ?></span>
                                            <?php if (!empty($req['review_note'])): ?>
                                                <div class="text-danger mt-1">ማስታወሻ: <?php echo htmlspecialchars($req['review_note']); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tab 2: Leave Requests -->
        <div class="tab-pane fade" id="tab-leaves" role="tabpanel">
            <div class="row g-3" id="leaveCardsContainer">
                <?php if (empty($leaveRequests)): ?>
                    <div class="col-12 text-center py-5">
                        <div class="card-wb p-5 text-muted">
                            <i class="bi bi-calendar-check text-success" style="font-size: 3rem;"></i>
                            <h5 class="fw-bold mt-3">ምንም የፈቃድ ጥያቄ የለም</h5>
                            <p class="small text-muted mb-0">በHR ወይም በአባላት የቀረበ የፈቃድ ጥያቄ አልተገኘም።</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($leaveRequests as $leave): 
                        $lStatusClass = match($leave['status']) {
                            'APPROVED' => 'border-success',
                            'REJECTED' => 'border-danger',
                            default    => 'border-warning'
                        };
                        $lStatusBadge = match($leave['status']) {
                            'APPROVED' => '<span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> ጸድቋል</span>',
                            'REJECTED' => '<span class="badge bg-danger"><i class="bi bi-x-circle-fill me-1"></i> ውድቅ ተደርጓል</span>',
                            default    => '<span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i> በመጠባበቅ ላይ</span>'
                        };
                    ?>
                        <div class="col-12 col-lg-6 approval-card-item" data-status="<?php echo $leave['status']; ?>" data-search="<?php echo strtolower(htmlspecialchars($leave['id'] . ' ' . $leave['member_id'] . ' ' . ($leave['member_name'] ?? '') . ' ' . $leave['leave_type'])); ?>">
                            <div class="card-wb p-3 p-md-4 h-100 border-start border-4 <?php echo $lStatusClass; ?> d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="badge badge-wb-id"><?php echo htmlspecialchars($leave['id']); ?></span>
                                        <a href="member-profile.php?id=<?php echo urlencode($leave['member_id']); ?>" class="badge bg-light text-dark border text-decoration-none">
                                            <?php echo htmlspecialchars($leave['member_id']); ?> <i class="bi bi-box-arrow-up-right ms-1"></i>
                                        </a>
                                    </div>
                                    <div><?php echo $lStatusBadge; ?></div>
                                </div>

                                <div class="mb-2">
                                    <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($leave['member_name'] ?: $leave['member_id']); ?></h5>
                                    <div class="small text-muted">የአገልግሎት ክፍል፡ <strong><?php echo htmlspecialchars($leave['department'] ?: 'አጠቃላይ'); ?></strong></div>
                                </div>

                                <div class="p-2 rounded bg-light border mb-3 small">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted">የፈቃድ ዓይነት፡</span>
                                        <strong class="text-dark"><?php echo htmlspecialchars($leave['leave_type']); ?></strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted">የቀናት ብዛት፡</span>
                                        <span class="badge bg-primary"><?php echo (int)($leave['num_days'] ?? 1); ?> ቀናት</span>
                                    </div>
                                    <?php if (!empty($leave['start_date_eth']) || !empty($leave['end_date_eth'])): ?>
                                        <div class="d-flex justify-content-between">
                                            <span class="text-muted">የፈቃድ ጊዜ፡</span>
                                            <span><?php echo htmlspecialchars($leave['start_date_eth'] ?? ''); ?> - <?php echo htmlspecialchars($leave['end_date_eth'] ?? ''); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="small mb-3">
                                    <span class="text-muted fw-semibold">ምክንያት፡</span> <?php echo nl2br(htmlspecialchars($leave['reason'])); ?>
                                </div>

                                <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-auto">
                                    <div class="text-muted" style="font-size: 0.76rem;">
                                        <div>የጠየቀው: <strong><?php echo htmlspecialchars($leave['submitted_by']); ?></strong></div>
                                        <div><?php echo date('M j, Y H:i', strtotime($leave['submitted_at'])); ?></div>
                                    </div>

                                    <?php if ($leave['status'] === 'PENDING'): ?>
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-danger fw-semibold" <?php echo !$isAdmin ? 'disabled' : ''; ?> onclick="openRejectModal('<?php echo $leave['id']; ?>', 'leave')">
                                                <i class="bi bi-x-lg me-1"></i> ውድቅ
                                            </button>
                                            <button type="button" class="btn btn-sm btn-success fw-semibold" <?php echo !$isAdmin ? 'disabled' : ''; ?> onclick="processLeaveApproval('<?php echo $leave['id']; ?>', 'APPROVED')">
                                                <i class="bi bi-check-lg me-1"></i> ፍቀድ
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-end" style="font-size: 0.76rem;">
                                            <span class="text-muted d-block">የተገመገመው በ፡ <strong><?php echo htmlspecialchars($leave['reviewed_by'] ?: 'Admin'); ?></strong></span>
                                            <span class="text-muted"><?php echo !empty($leave['reviewed_at']) ? date('M j, Y H:i', strtotime($leave['reviewed_at'])) : ''; ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Rejection Reason Modal -->
<div class="modal fade" id="rejectReasonModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title fw-bold" id="rejectModalTitle">
                    <i class="bi bi-x-circle-fill me-2"></i> ጥያቄውን ውድቅ ማድረግ (Reject Request)
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form onsubmit="submitRejection(event)">
                <input type="hidden" id="rejectTargetId">
                <input type="hidden" id="rejectTargetType">
                <div class="modal-body">
                    <p class="small text-muted mb-3">እባክዎ ጥያቄው ውድቅ የሚደረግበትን ምክንያት ያስገቡ። ይህ ማስታወሻ በኦዲት መዝገብ እና ለጠያቂው አካል ይታያል።</p>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">የውድቅ ምክንያት (Rejection Reason) *</label>
                        <textarea class="form-control" id="rejectReasonText" rows="3" required placeholder="ለምሳሌ፡ የቀረበው የደጋፊ ማስረጃ ያልተሟላ ስለሆነ..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">ተመለስ</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-semibold" id="btnConfirmReject">
                        <i class="bi bi-x-circle me-1"></i> ውድቅ አድርግ
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentStatusFilter = 'ALL';

function setStatusFilter(status, btn) {
    currentStatusFilter = status;
    document.querySelectorAll('.filter-btn-group .btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filterApprovalCards();
}

function filterApprovalCards() {
    const q = document.getElementById('approvalSearchInput').value.trim().toLowerCase();
    const cards = document.querySelectorAll('.approval-card-item');

    cards.forEach(c => {
        const itemStatus = c.getAttribute('data-status');
        const itemSearch = c.getAttribute('data-search') || '';

        const matchesStatus = (currentStatusFilter === 'ALL' || itemStatus === currentStatusFilter);
        const matchesSearch = (!q || itemSearch.includes(q));

        if (matchesStatus && matchesSearch) {
            c.style.display = '';
        } else {
            c.style.display = 'none';
        }
    });
}

function showToast(msg, type = 'success') {
    const alertBox = document.getElementById('approvalAlertContainer');
    alertBox.innerHTML = `
        <div class="alert alert-${type} alert-dismissible fade show shadow-sm" role="alert" style="border-radius:10px;">
            <i class="bi ${type==='success'?'bi-check-circle-fill':'bi-exclamation-triangle-fill'} me-2"></i>
            ${msg}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Process Sensitive Change Approval
function processApproval(reqId, decision) {
    <?php if (!$isAdmin): ?>
        showToast('የመዳረሻ ገደብ: ማጽደቅ የሚችለው ዋና አስተዳዳሪ ብቻ ነው!', 'danger');
        return;
    <?php endif; ?>

    if (!confirm('ይህን ጥያቄ ማጽደቅ ይፈልጋሉ? የአባሉ መረጃ ወዲያው ይዘምናል።')) return;

    fetch('api/approvals.php?action=approve', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ request_id: reqId })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            showToast(`ጥያቄ ${reqId} በተሳካ ሁኔታ ጸድቋል፤ የአባሉ ዋና መረጃ ተዘምኗል!`, 'success');
            setTimeout(() => location.reload(), 900);
        } else {
            showToast(d.message || 'ስህተት ተፈጥሯል', 'danger');
        }
    })
    .catch(() => showToast('የመረብ ስህተት ተፈጥሯል', 'danger'));
}

// Open Reject Modal
function openRejectModal(id, type) {
    <?php if (!$isAdmin): ?>
        showToast('የመዳረሻ ገደብ: ጥያቄ ውድቅ ማድረግ የሚችለው ዋና አስተዳዳሪ ብቻ ነው!', 'danger');
        return;
    <?php endif; ?>

    document.getElementById('rejectTargetId').value = id;
    document.getElementById('rejectTargetType').value = type;
    document.getElementById('rejectReasonText').value = '';
    const modal = new bootstrap.Modal(document.getElementById('rejectReasonModal'));
    modal.show();
}

// Submit Rejection
function submitRejection(e) {
    e.preventDefault();
    const id = document.getElementById('rejectTargetId').value;
    const type = document.getElementById('rejectTargetType').value;
    const reason = document.getElementById('rejectReasonText').value.trim();

    if (!reason) {
        alert('እባክዎ የውድቅ ምክንያት ያስገቡ');
        return;
    }

    const btn = document.getElementById('btnConfirmReject');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> በመሰረዝ ላይ...';

    const url = (type === 'sensitive') ? 'api/approvals.php?action=reject' : 'api/leaves.php?action=reject';
    const payload = (type === 'sensitive') ? { request_id: id, note: reason } : { leave_id: id, note: reason };

    fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(d => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-x-circle me-1"></i> ውድቅ አድርግ';
        const modalEl = document.getElementById('rejectReasonModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();

        if (d.success) {
            showToast(`ጥያቄ ${id} ውድቅ ተደርጓል።`, 'warning');
            setTimeout(() => location.reload(), 900);
        } else {
            showToast(d.message || 'ስህተት ተፈጥሯል', 'danger');
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-x-circle me-1"></i> ውድቅ አድርግ';
        showToast('የመረብ ስህተት ተፈጥሯል', 'danger');
    });
}

// Process Leave Approval
function processLeaveApproval(leaveId, decision) {
    <?php if (!$isAdmin): ?>
        showToast('የመዳረሻ ገደብ: ማጽደቅ የሚችለው ዋና አስተዳዳሪ ብቻ ነው!', 'danger');
        return;
    <?php endif; ?>

    if (!confirm('ይህን የፈቃድ ጥያቄ ማጽደቅ ይፈልጋሉ?')) return;

    fetch('api/leaves.php?action=approve', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ leave_id: leaveId })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            showToast(`የፈቃድ ጥያቄ ${leaveId} በተሳካ ሁኔታ ጸድቋል!`, 'success');
            setTimeout(() => location.reload(), 900);
        } else {
            showToast(d.message || 'ስህተት ተፈጥሯል', 'danger');
        }
    })
    .catch(() => showToast('የመረብ ስህተት ተፈጥሯል', 'danger'));
}
</script>

<?php include APP_DIR . '/views/layout_footer.php'; ?>
