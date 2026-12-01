<?php
/**
 * Wuludebrihan Sunday School Management System
 * Form Field Builder — manage configurable registration form fields
 * 100% faithful to reference UI design (media_1795159021038_3abad54b.html)
 */

require_once __DIR__ . '/app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Config\Database;

$user    = Auth::requireLogin();
Auth::rejectVisitor();
$db      = Database::getInstance()->getConnection();
$isAdmin = ($user['user_role'] === 'ADMIN');

// Admin-only page
if (!$isAdmin) {
    header('Location: dashboard.php?error=forbidden');
    exit;
}

// ── Load fields ───────────────────────────────────────────────────────────────
$stmt = $db->query("SELECT * FROM form_fields ORDER BY section, display_order ASC");
$fields = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Map database fields to standard schema
$formFieldsSchema = [];
foreach ($fields as $f) {
    $options = [];
    if (!empty($f['options_json'])) {
        $decoded = json_decode($f['options_json'], true);
        if (is_array($decoded)) $options = $decoded;
    }

    $formFieldsSchema[] = [
        'id'          => (int)$f['id'],
        'key'         => $f['field_key'],
        'section'     => $f['section'],
        'labelAm'     => $f['label_am'] ?: $f['field_key'],
        'labelEn'     => $f['label_en'] ?: $f['field_key'],
        'type'        => $f['field_type'],
        'options'     => $options,
        'placeholder' => $f['placeholder'] ?? '',
        'colSpan'     => $f['col_span'] ?: 'col-md-4',
        'required'    => (bool)$f['is_required'],
        'showInTable' => (bool)$f['show_in_table'],
        'sensitive'   => (bool)$f['is_sensitive'],
        'core'        => (bool)$f['is_core'],
        'isActive'    => (bool)$f['is_active']
    ];
}

$lang = $_SESSION['language'] ?? 'am';
$isEn = ($lang === 'en');

$pageVars = ['title' => $isEn ? 'Form Builder' : 'የቅጽ መስኮች አስተዳደር (Form Builder)', 'activePage' => 'formfields'];
include APP_DIR . '/views/layout.php';
?>

<style>
/* Exact styling matching reference design */
.card-wb {
    background: #ffffff;
    border: 1px solid var(--wb-border, #e5dec9);
    border-radius: 14px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
}

.btn-wb-gold {
    background-color: var(--wb-primary, #E6C98E);
    color: var(--wb-accent, #5D4037);
    border: 1px solid #d4b574;
    transition: all 0.2s ease;
}
.btn-wb-gold:hover {
    background-color: #d8b873;
    color: #3e2923;
}

.btn-wb-primary {
    background-color: var(--wb-secondary, #8B4513);
    color: #ffffff;
    border: none;
    transition: all 0.2s ease;
}
.btn-wb-primary:hover {
    background-color: #70360e;
    color: #ffffff;
}

.table-wb th {
    background-color: #faf7f0;
    color: var(--wb-accent, #5D4037);
    font-weight: 700;
    border-bottom: 2px solid var(--wb-border, #e5dec9);
    white-space: nowrap;
}
.table-wb td {
    vertical-align: middle;
}
</style>

<!-- ============================================================================
     VIEW: FORM BUILDER (DYNAMIC FIELDS)
     ============================================================================ -->
<div class="container-fluid px-0" id="page-formbuilder">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--wb-accent, #5D4037);" data-i18n="fb_title"><?php echo $isEn ? 'Member Registration Form Builder' : 'የአባላት መመዝገቢያ ቅጽ መስኮች አስተዳደር (Form Builder)'; ?></h4>
            <p class="text-muted small mb-0" data-i18n="fb_subtitle"><?php echo $isEn ? 'Configure, reorder, and add custom fields to the official member registration form' : 'አስተዳዳሪው አዲስ መስኮችን (ለምሳሌ፡ የደም ዓይነት / Blood Type) መጨመር፣ ማስተካከል ወይም አላስፈላጊ መስኮችን (ለምሳሌ፡ ፋይዳ ቁጥር) መሰረዝ ይችላል'; ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-wb-gold btn-sm fw-semibold shadow-sm" id="btnAddBloodTypePreset" onclick="quickAddBloodTypePreset()">
                <i class="bi bi-droplet-fill text-danger me-1"></i> <span data-i18n="btn_preset_blood"><?php echo $isEn ? '+ Add Blood Group Preset' : '+ የደም ዓይነት (Blood Type) ጨምር'; ?></span>
            </button>
            <button class="btn btn-wb-primary btn-sm fw-semibold shadow-sm" id="btnOpenAddFieldModal" onclick="openFieldEditorModal()">
                <i class="bi bi-plus-circle-fill me-1"></i> <span data-i18n="btn_add_custom_field"><?php echo $isEn ? '+ Add Custom Field' : '+ አዲስ መስክ ጨምር (Add Field)'; ?></span>
            </button>
        </div>
    </div>

    <!-- HR Read-Only Warning Banner -->
    <div class="alert alert-warning <?php echo $isAdmin ? 'd-none' : ''; ?> mb-4 shadow-sm border-warning" id="hrFormBuilderNotice" style="border-radius: 12px;">
        <i class="bi bi-shield-lock-fill me-2 fs-5"></i>
        <strong><?php echo $isEn ? 'Access Control:' : 'የመዳረሻ ገደብ (Access Control):'; ?></strong>
        <span data-i18n="hr_fb_restricted_desc"><?php echo $isEn ? 'Only the Administrator can add, modify, or delete form schema fields.' : 'የቅጽ መስኮችን መጨመር፣ ማስተካከል ወይም መሰረዝ የሚችለው ዋና አስተዳዳሪ (Administrator) ብቻ ነው።'; ?></span>
    </div>

    <!-- Toast / Alert Container -->
    <div id="formBuilderAlert"></div>

    <!-- Section Filter & Quick Stats -->
    <div class="card-wb p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-funnel"></i></span>
                    <select class="form-select" id="fbSectionFilter" onchange="renderFormBuilderTable()">
                        <option value="ALL">ሁሉም ክፍሎች (All Form Sections)</option>
                        <option value="personal">1. የግል መረጃ (Personal Information)</option>
                        <option value="address">2. አድራሻ እና መገናኛ (Address & Contact)</option>
                        <option value="education">3. ትምህርት እና ሥራ (Education & Employment)</option>
                        <option value="sundayschool">4. የሰንበት ትምህርት ቤት መረጃ (Sunday School Info)</option>
                    </select>
                </div>
            </div>
            <div class="col-md-7 text-md-end small text-muted">
                <span class="me-3"><i class="bi bi-check-circle-fill text-success me-1"></i> ጠቅላላ ንቁ መስኮች: <strong id="fbTotalFieldsCount" class="text-dark">0</strong></span>
                <span><i class="bi bi-table text-secondary me-1"></i> በመዝገብ ሰንጠረዥ የሚታዩ: <strong id="fbTableFieldsCount" class="text-dark">0</strong></span>
            </div>
        </div>
    </div>

    <!-- Fields Management Table -->
    <div class="card-wb overflow-hidden shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-wb mb-0 small">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th>ክፍል (Section)</th>
                        <th>የአማርኛ ስያሜ (Amharic Label)</th>
                        <th>የእንግሊዝኛ ስያሜ (English Label)</th>
                        <th>የመስክ ዓይነት (Input Type)</th>
                        <th>ግዴታ (Required)</th>
                        <th>በመዝገብ ይታይ</th>
                        <th class="text-end">ተግባራት (Edit / Delete)</th>
                    </tr>
                </thead>
                <tbody id="formBuilderTableBody"></tbody>
            </table>
        </div>
    </div>
</div>

<!-- ============================================================================
     MODAL: FIELD EDITOR (ADD / EDIT FORM FIELD DEFINITION)
     ============================================================================ -->
<div class="modal fade" id="fieldEditorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header" style="background: var(--wb-primary-light, #f4e7c8); border-bottom: 1px solid var(--wb-primary, #E6C98E);">
                <h6 class="modal-title fw-bold" style="color: var(--wb-accent, #5D4037);" id="fieldEditorModalTitle">
                    <i class="bi bi-ui-checks me-2"></i> አዲስ የቅጽ መስክ መጨመሪያ (Add Form Field)
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form onsubmit="saveFormFieldDefinition(event)">
                <input type="hidden" id="editFieldKeyHidden">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">የቅጽ ክፍል (Section) *</label>
                            <select class="form-select form-select-sm" id="feSection" required>
                                <option value="personal">1. የግል መረጃ (Personal Info)</option>
                                <option value="address">2. አድራሻ እና መገናኛ (Address & Contact)</option>
                                <option value="education">3. ትምህርት እና ሥራ (Education & Work)</option>
                                <option value="sundayschool">4. የሰንበት ት/ቤት መረጃ (Sunday School)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">የመስክ ዓይነት (Input Type) *</label>
                            <select class="form-select form-select-sm" id="feType" onchange="toggleFieldOptionsInput()" required>
                                <option value="text">ጽሑፍ (Text Input)</option>
                                <option value="select">ተመራጭ ዝርዝር (Dropdown Select)</option>
                                <option value="number">ቁጥር (Number)</option>
                                <option value="tel">ስልክ ቁጥር (Phone)</option>
                                <option value="email">ኢሜይል (Email)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">የአማርኛ ስያሜ (Amharic Label) *</label>
                            <input type="text" class="form-control form-control-sm" id="feLabelAm" placeholder="ምሳሌ፡ የደም ዓይነት" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">የእንግሊዝኛ ስያሜ (English Label) *</label>
                            <input type="text" class="form-control form-control-sm" id="feLabelEn" placeholder="e.g. Blood Type" required>
                        </div>
                        <div class="col-12 d-none" id="feOptionsWrapper">
                            <label class="form-label small fw-bold">የተመራጭ ዝርዝር አማራጮች (በኮማ ይለዩ / Comma-separated) *</label>
                            <input type="text" class="form-control form-control-sm" id="feOptions" placeholder="A+, A-, B+, B-, AB+, AB-, O+, O-">
                            <div class="form-text small" style="font-size: 0.75rem;">ለDropdown የሚታዩ ምርጫዎችን በኮማ (,) ለይተው ያስገቡ።</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">ማሳያ ምሳሌ (Placeholder)</label>
                            <input type="text" class="form-control form-control-sm" id="fePlaceholder" placeholder="ምሳሌ...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">ስፋት (Grid Width)</label>
                            <select class="form-select form-select-sm" id="feColSpan">
                                <option value="col-md-3">ሩብ መስመር (Quarter - 3 cols)</option>
                                <option value="col-md-4" selected>ሲሶ መስመር (Third - 4 cols)</option>
                                <option value="col-md-6">ግማሽ መስመር (Half - 6 cols)</option>
                                <option value="col-md-12">ሙሉ መስመር (Full - 12 cols)</option>
                            </select>
                        </div>
                        <div class="col-12 d-flex flex-wrap gap-3 pt-2 border-top">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="feRequired">
                                <label class="form-check-label small fw-semibold" for="feRequired">ግዴታ መስክ (Required)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="feShowInTable" checked>
                                <label class="form-check-label small fw-semibold" for="feShowInTable">በመዝገብ ሰንጠረዥ ይታይ (Show in Table)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="feSensitive">
                                <label class="form-check-label small fw-semibold text-danger" for="feSensitive">ጥንቃቄ የሚሻ (Sensitive / Approval Required)</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">ሰርዝ</button>
                    <button type="submit" class="btn btn-sm btn-wb-primary fw-bold px-3" id="btnSubmitFieldModal">
                        <i class="bi bi-check-lg me-1"></i> <span>መስኩን አስቀምጥ</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Load schema directly from MySQL PHP database
let formFieldsSchema = <?php echo json_encode($formFieldsSchema, JSON_UNESCAPED_UNICODE); ?>;
const currentRole = '<?php echo $user['user_role']; ?>';
const isAdmin = <?php echo $isAdmin ? 'true' : 'false'; ?>;

// Toast helper
function showToast(msg, type = 'success') {
    const alertBox = document.getElementById('formBuilderAlert');
    alertBox.innerHTML = `
        <div class="alert alert-${type} alert-dismissible fade show shadow-sm" role="alert" style="border-radius:10px;">
            <i class="bi ${type==='success'?'bi-check-circle-fill':'bi-exclamation-triangle-fill'} me-2"></i>
            ${msg}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

/**
 * ============================================================================
 * 7. FORM BUILDER (DYNAMIC FIELDS) ENGINE
 * ============================================================================
 */
function renderFormBuilderTable() {
    const tbody = document.getElementById('formBuilderTableBody');
    if (!tbody) return;

    const filterSec = document.getElementById('fbSectionFilter').value;

    document.getElementById('fbTotalFieldsCount').textContent = formFieldsSchema.filter(f => f.isActive !== false).length;
    document.getElementById('fbTableFieldsCount').textContent = formFieldsSchema.filter(f => f.showInTable && f.isActive !== false).length;

    const filtered = formFieldsSchema.filter(f => filterSec === 'ALL' || f.section === filterSec);

    const secBadgeMap = {
        personal: '<span class="badge bg-primary-subtle text-primary border">1. Personal</span>',
        address: '<span class="badge bg-info-subtle text-dark border">2. Address</span>',
        education: '<span class="badge bg-success-subtle text-success border">3. Education</span>',
        sundayschool: '<span class="badge bg-warning-subtle text-dark border">4. Sunday School</span>'
    };

    if (filtered.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">ምንም መስኮች አልተገኙም።</td></tr>`;
        return;
    }

    tbody.innerHTML = filtered.map((f, idx) => {
        const isLockedCore = (f.core === true);
        const typeLabel = f.type === 'select'
            ? `Dropdown (${(f.options || []).length} options)`
            : f.type.toUpperCase();

        return `
            <tr class="${f.isActive === false ? 'table-light opacity-75' : ''}">
                <td class="text-muted fw-semibold">${idx + 1}</td>
                <td>${secBadgeMap[f.section] || f.section}</td>
                <td class="fw-bold">${f.labelAm} ${f.sensitive ? '<i class="bi bi-shield-lock-fill text-warning ms-1" title="ጥንቃቄ የሚሻ (Sensitive)"></i>' : ''}</td>
                <td>${f.labelEn} <code class="small text-muted">(${f.key})</code></td>
                <td><span class="badge bg-light text-dark border">${typeLabel}</span></td>
                <td>${f.required ? '<span class="badge bg-danger-subtle text-danger">Yes</span>' : '<span class="text-muted">No</span>'}</td>
                <td>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" ${f.showInTable ? 'checked' : ''} ${!isAdmin || f.key === 'id' ? 'disabled' : ''} onchange="toggleFieldTableVisibility('${f.key}')">
                    </div>
                </td>
                <td class="text-end text-nowrap">
                    <button class="btn btn-sm btn-outline-primary me-1" ${!isAdmin || f.type === 'readonly_id' || f.type === 'eth_dob' ? 'disabled' : ''} onclick="openFieldEditorModal('${f.key}')" title="Edit Field">
                        <i class="bi bi-pencil-fill"></i>
                    </button>
                    ${isLockedCore
                        ? `<button class="btn btn-sm btn-light border text-muted" disabled title="መሰረታዊ የመረጃ መስክ ስለሆነ አይሰረዝም (Core system field)"><i class="bi bi-lock-fill"></i></button>`
                        : `<button class="btn btn-sm btn-outline-danger" ${!isAdmin ? 'disabled' : ''} onclick="deleteFormField('${f.key}')" title="መስኩን ሰርዝ (Delete Field)"><i class="bi bi-trash-fill"></i></button>`
                    }
                </td>
            </tr>
        `;
    }).join('');
}

function toggleFieldOptionsInput() {
    const type = document.getElementById('feType').value;
    const wrapper = document.getElementById('feOptionsWrapper');
    wrapper.classList.toggle('d-none', type !== 'select');
}

function openFieldEditorModal(fieldKey = null) {
    if (!isAdmin) {
        showToast('የመዳረሻ ገደብ: የቅጽ መስኮችን ማስተካከል የሚችለው ዋና አስተዳዳሪ ብቻ ነው።', 'danger');
        return;
    }

    const modalTitle = document.getElementById('fieldEditorModalTitle');
    const hiddenKey = document.getElementById('editFieldKeyHidden');

    if (fieldKey) {
        const field = formFieldsSchema.find(f => f.key === fieldKey);
        if (!field) return;

        modalTitle.innerHTML = `<i class="bi bi-pencil-square me-2"></i> የቅጽ መስክ ማስተካከያ (Edit Field: ${field.labelAm})`;
        hiddenKey.value = field.key;
        document.getElementById('feSection').value = field.section;
        document.getElementById('feType').value = field.type;
        document.getElementById('feLabelAm').value = field.labelAm;
        document.getElementById('feLabelEn').value = field.labelEn;
        document.getElementById('feOptions').value = (field.options || []).map(o => o.includes('|') ? o.split('|')[0] : o).join(', ');
        document.getElementById('fePlaceholder').value = field.placeholder || '';
        document.getElementById('feColSpan').value = field.colSpan || 'col-md-4';
        document.getElementById('feRequired').checked = !!field.required;
        document.getElementById('feShowInTable').checked = !!field.showInTable;
        document.getElementById('feSensitive').checked = !!field.sensitive;
    } else {
        modalTitle.innerHTML = `<i class="bi bi-ui-checks me-2"></i> አዲስ የቅጽ መስክ መጨመሪያ (Add Form Field)`;
        hiddenKey.value = '';
        document.getElementById('feSection').value = 'personal';
        document.getElementById('feType').value = 'text';
        document.getElementById('feLabelAm').value = '';
        document.getElementById('feLabelEn').value = '';
        document.getElementById('feOptions').value = '';
        document.getElementById('fePlaceholder').value = '';
        document.getElementById('feColSpan').value = 'col-md-4';
        document.getElementById('feRequired').checked = false;
        document.getElementById('feShowInTable').checked = true;
        document.getElementById('feSensitive').checked = false;
    }

    toggleFieldOptionsInput();
    const modalEl = document.getElementById('fieldEditorModal');
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
}

function saveFormFieldDefinition(e) {
    e.preventDefault();
    if (!isAdmin) return;

    const existingKey = document.getElementById('editFieldKeyHidden').value;
    const section = document.getElementById('feSection').value;
    const type = document.getElementById('feType').value;
    const labelAm = document.getElementById('feLabelAm').value.trim();
    const labelEn = document.getElementById('feLabelEn').value.trim();
    const rawOptions = document.getElementById('feOptions').value.trim();
    const placeholder = document.getElementById('fePlaceholder').value.trim();
    const colSpan = document.getElementById('feColSpan').value;
    const required = document.getElementById('feRequired').checked;
    const showInTable = document.getElementById('feShowInTable').checked;
    const sensitive = document.getElementById('feSensitive').checked;

    const parsedOptions = type === 'select'
        ? rawOptions.split(',').map(s => s.trim()).filter(Boolean)
        : null;

    const btn = document.getElementById('btnSubmitFieldModal');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> በማስቀመጥ ላይ...';

    if (existingKey) {
        // Update existing field
        const field = formFieldsSchema.find(f => f.key === existingKey);
        const payload = {
            id: field ? field.id : undefined,
            field_key: existingKey,
            section: section,
            field_type: type,
            label_am: labelAm,
            label_en: labelEn,
            options_json: parsedOptions ? JSON.stringify(parsedOptions) : null,
            placeholder: placeholder,
            col_span: colSpan,
            is_required: required ? 1 : 0,
            show_in_table: showInTable ? 1 : 0,
            is_sensitive: sensitive ? 1 : 0
        };

        fetch('api/form-fields.php?action=update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(d => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> መስኩን አስቀምጥ';
            if (d.success) {
                if (field) {
                    field.section = section;
                    field.type = type;
                    field.labelAm = labelAm;
                    field.labelEn = labelEn;
                    field.options = parsedOptions || [];
                    field.placeholder = placeholder;
                    field.colSpan = colSpan;
                    field.required = required;
                    field.showInTable = showInTable;
                    field.sensitive = sensitive;
                }
                bootstrap.Modal.getInstance(document.getElementById('fieldEditorModal')).hide();
                renderFormBuilderTable();
                showToast(`መስኩ "${labelAm}" በተሳካ ሁኔታ ተዘምኗል!`, 'success');
            } else {
                showToast(d.message || 'ስህተት ተፈጥሯል', 'danger');
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> መስኩን አስቀምጥ';
            showToast('የመረብ ስህተት ተፈጥሯል', 'danger');
        });
    } else {
        // Create new field
        let slug = labelEn.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '') || 'custom_field';
        if (formFieldsSchema.some(f => f.key === slug)) {
            slug = `${slug}_${Date.now().toString().slice(-3)}`;
        }

        const payload = {
            field_key: slug,
            section: section,
            field_type: type,
            label_am: labelAm,
            label_en: labelEn,
            options_json: parsedOptions ? JSON.stringify(parsedOptions) : null,
            placeholder: placeholder,
            col_span: colSpan,
            is_required: required ? 1 : 0,
            show_in_table: showInTable ? 1 : 0,
            is_sensitive: sensitive ? 1 : 0
        };

        fetch('api/form-fields.php?action=create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(d => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> መስኩን አስቀምጥ';
            if (d.success) {
                formFieldsSchema.push({
                    id: d.data ? d.data.id : Date.now(),
                    key: slug,
                    section,
                    labelAm,
                    labelEn,
                    type,
                    options: parsedOptions || [],
                    placeholder,
                    colSpan,
                    required,
                    showInTable,
                    sensitive,
                    core: false,
                    isActive: true
                });
                bootstrap.Modal.getInstance(document.getElementById('fieldEditorModal')).hide();
                renderFormBuilderTable();
                showToast(`አዲስ መስክ "${labelAm}" ወደ ቅጹ ተጨምሯል!`, 'success');
            } else {
                showToast(d.message || 'ስህተት ተፈጥሯል', 'danger');
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> መስኩን አስቀምጥ';
            showToast('የመረብ ስህተት ተፈጥሯል', 'danger');
        });
    }
}

function quickAddBloodTypePreset() {
    if (!isAdmin) {
        showToast('የመዳረሻ ገደብ: መስክ መጨመር የሚችለው ዋና አስተዳዳሪ ብቻ ነው።', 'danger');
        return;
    }

    if (formFieldsSchema.some(f => f.key === 'bloodType' || f.key === 'blood_type')) {
        showToast('የደም ዓይነት (Blood Type) መስክ አስቀድሞ በቅጹ ላይ ተጨምሯል!', 'warning');
        return;
    }

    const payload = {
        field_key: 'bloodType',
        section: 'personal',
        label_am: 'የደም ዓይነት',
        label_en: 'Blood Type',
        field_type: 'select',
        options_json: JSON.stringify(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']),
        col_span: 'col-md-3',
        is_required: 0,
        show_in_table: 1,
        is_sensitive: 0
    };

    fetch('api/form-fields.php?action=create', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            formFieldsSchema.splice(6, 0, {
                id: d.data ? d.data.id : Date.now(),
                key: 'bloodType',
                section: 'personal',
                labelAm: 'የደም ዓይነት',
                labelEn: 'Blood Type',
                type: 'select',
                options: ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'],
                colSpan: 'col-md-3',
                required: false,
                showInTable: true,
                sensitive: false,
                core: false,
                isActive: true
            });
            renderFormBuilderTable();
            showToast('የደም ዓይነት (Blood Type) መስክ ወደ ምዝገባ ቅጹ እና ወደ አባላት ሰንጠረዥ ተጨምሯል!', 'success');
        } else {
            showToast(d.message || 'ስህተት ተፈጥሯል', 'danger');
        }
    })
    .catch(() => showToast('የመረብ ስህተት ተፈጥሯል', 'danger'));
}

function toggleFieldTableVisibility(fieldKey) {
    if (!isAdmin) return;
    const field = formFieldsSchema.find(f => f.key === fieldKey);
    if (!field) return;

    const nextVal = !field.showInTable;
    field.showInTable = nextVal;

    fetch('api/form-fields.php?action=update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: field.id, show_in_table: nextVal ? 1 : 0 })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            renderFormBuilderTable();
            showToast(`መስኩ "${field.labelAm}" በመዝገብ ሰንጠረዥ ${nextVal ? 'እንዲታይ' : 'እንዳይታይ'} ተደርጓል።`, 'success');
        } else {
            field.showInTable = !nextVal;
            renderFormBuilderTable();
            showToast(d.message || 'ስህተት ተፈጥሯል', 'danger');
        }
    })
    .catch(() => {
        field.showInTable = !nextVal;
        renderFormBuilderTable();
        showToast('የመረብ ስህተት ተፈጥሯል', 'danger');
    });
}

function deleteFormField(fieldKey) {
    if (!isAdmin) {
        showToast('የመዳረሻ ገደብ: መስክ መሰረዝ የሚችለው ዋና አስተዳዳሪ ብቻ ነው።', 'danger');
        return;
    }
    const idx = formFieldsSchema.findIndex(f => f.key === fieldKey);
    if (idx === -1) return;
    const removed = formFieldsSchema[idx];
    if (removed.core) return;

    if (!confirm(`እርግጠኛ ነዎት መስኩን "${removed.labelAm} (${removed.labelEn})" መሰረዝ ይፈልጋሉ?`)) return;

    fetch('api/form-fields.php?action=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: removed.id, field_key: removed.key })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            formFieldsSchema.splice(idx, 1);
            renderFormBuilderTable();
            showToast(`መስኩ "${removed.labelAm}" ከመመዝገቢያ ቅጹ እና ከሰንጠረዡ ተሰርዟል!`, 'warning');
        } else {
            showToast(d.message || 'ስህተት ተፈጥሯል', 'danger');
        }
    })
    .catch(() => showToast('የመረብ ስህተት ተፈጥሯል', 'danger'));
}

// Initial render on page load
document.addEventListener('DOMContentLoaded', function() {
    renderFormBuilderTable();
});
</script>

<?php include APP_DIR . '/views/layout_footer.php'; ?>
