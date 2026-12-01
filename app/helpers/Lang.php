<?php
/**
 * Wuludebrihan Sunday School Management System
 * Language / Translation Helper
 *
 * Usage:  __('dashboard')           → returns translated string
 *         e(__('dashboard'))        → echo + htmlspecialchars
 *
 * All keys are English identifiers. Values are [amharic, english].
 */

namespace App\Helpers {

if (!class_exists('App\Helpers\Lang', false)) {
class Lang
{
    /** @var array<string, array{0:string, 1:string}> */
    private static array $strings = [

        // ── Navigation ────────────────────────────────────────────────────────
        'nav_dashboard'     => ['ዳሽቦርድ',                           'Dashboard'],
        'nav_members'       => ['የአባላት መዝገብ',                      'Members'],
        'nav_register'      => ['አዲስ አባል ምዝገባ',                   'Register Member'],
        'nav_profile'       => ['የአባል ግለ-ታሪክ',                    'Member Profile'],
        'nav_reports'       => ['የሪፖርት ማዕከል',                      'Reports'],
        'nav_leaves'        => ['Leave Requests — ፈቃዶች',           'Leave Requests'],
        'nav_formfields'    => ['የቅጽ መስኮች አስተዳደር',                'Form Builder'],
        'nav_approvals'     => ['የማጽደቂያ ማዕከል',                    'Approvals'],
        'nav_hrstaff'       => ['አስተዳዳሪ፣ HR እና ፈቃዶች',              'HR & Admin'],
        'nav_settings'      => ['የሲስተም ቅንብሮች',                    'Settings'],
        'nav_menu'          => ['ዋና ማውጫ',                          'MAIN MENU'],
        'nav_session_active'=> ['ንቁ ክፍለ-ጊዜ',                      'Active Session'],
        'nav_logout'        => ['ወጣ (Logout)',                      'Logout'],

        // ── Topbar ────────────────────────────────────────────────────────────
        'role_label'        => ['ሚና / ተጠቃሚ',                       'Role'],
        'role_admin'        => ['ዋና አስተዳዳሪ',                       'Administrator'],
        'role_hr'           => ['HR ባለሙያ',                         'HR Officer'],
        'notifications'     => ['ማሳወቂያዎች',                         'Notifications'],

        // ── Dashboard ─────────────────────────────────────────────────────────
        'dash_title'        => ['የአባላት አስተዳደር ዳሽቦርድ',             'Member Management Dashboard'],
        'dash_subtitle'     => ['ውሉደ ብርሃን ሰንበት ትምህርት ቤት — አጠቃላይ የአባላት እና የአገልግሎት መረጃ',
                                'Wuludebrihan Sunday School — Member & Service Overview'],
        'btn_register_new'  => ['አዲስ አባል መዝግብ',                   'Register New Member'],
        'btn_reports'       => ['ዝርዝር ሪፖርቶች',                     'View Reports'],
        'stat_total'        => ['ጠቅላላ አባላት',                       'Total Members'],
        'stat_active'       => ['ንቁ አባላት',                         'Active Members'],
        'stat_inactive'     => ['ያልተንቀሳቀሱ',                        'Inactive'],
        'stat_male'         => ['ወንድ አባላት',                        'Male Members'],
        'stat_female'       => ['ሴት አባላት',                         'Female Members'],
        'stat_pending'      => ['የሚጸድቁ ጥያቄዎች',                    'Pending Approvals'],
        'review_now'        => ['አሁን ይገምግሙ',                       'Review Now'],
        'chart_by_dept'     => ['አባላት በአገልግሎት ክፍል',               'Members by Department'],
        'chart_by_class'    => ['አባላት በክፍል ደረጃ',                  'Members by Class'],
        'recent_reg'        => ['የቅርብ ጊዜ አባላት ምዝገባ',              'Recent Registrations'],
        'view_all'          => ['ሁሉንም ይመልከቱ →',                    'View All →'],
        'recent_audit'      => ['የቅርብ ጊዜ የሲስተም እንቅስቃሴዎች',         'Recent System Activities'],
        'audit_log'         => ['ኦዲት መዝገብ →',                     'Audit Log →'],
        'no_members_yet'    => ['ምንም አባላት አልተመዘገቡም',              'No members registered yet'],
        'no_audit_yet'      => ['ምንም እንቅስቃሴ አልተመዘገበም',           'No activity recorded yet'],

        // ── Members List ──────────────────────────────────────────────────────
        'members_title'     => ['የአባላት ማውጫ እና መዝገብ',              'Member Directory'],
        'members_subtitle'  => ['ሁሉንም የሰንበት ትምህርት ቤት አባላት ይፈልጉ፣ ያጣሩ እና ያስተዳድሩ',
                                'Search, filter and manage all Sunday School members'],
        'btn_excel_import'  => ['ከኤክሴል አስገባ',                      'Excel Import'],
        'btn_excel_export'  => ['Excel አወርድ',                      'Export Excel'],
        'search_placeholder'=> ['ስም፣ ID፣ ስልክ...',                  'Name, ID, phone...'],
        'filter_dept'       => ['የአገልግሎት ክፍል',                     'Department'],
        'filter_all_depts'  => ['ሁሉም ክፍላት',                        'All Departments'],
        'filter_status'     => ['የአባልነት ሁኔታ',                      'Status'],
        'filter_all_status' => ['ሁሉም ሁኔታዎች',                      'All Statuses'],
        'status_active'     => ['ንቁ (Active)',                      'Active'],
        'status_inactive'   => ['ያልተንቀሳቀሰ (Inactive)',              'Inactive'],
        'status_archived'   => ['የተዘጋ (Archived)',                  'Archived'],
        'btn_search'        => ['ፈልግ',                              'Search'],
        'btn_clear'         => ['አጽዳ',                              'Clear'],
        'col_id'            => ['መለያ ቁጥር',                          'Member ID'],
        'col_name'          => ['ሙሉ ስም',                           'Full Name'],
        'col_gender'        => ['ጾታ',                               'Gender'],
        'col_phone'         => ['ስልክ',                              'Phone'],
        'col_class'         => ['ክፍል',                              'Class'],
        'col_dept'          => ['የአገልግሎት ክፍል',                     'Department'],
        'col_regdate'       => ['የተመዘገበበት',                        'Registered'],
        'col_status'        => ['ሁኔታ',                              'Status'],
        'col_actions'       => ['ተግባራት',                            'Actions'],
        'btn_detail'        => ['ዝርዝር',                             'View'],
        'btn_edit'          => ['ቀይር',                              'Edit'],
        'btn_archive'       => ['ሰርዝ',                              'Archive'],
        'no_members_found'  => ['ምንም አባላት አልተገኙም',                 'No members found'],
        'gender_male'       => ['ወንድ',                              'Male'],
        'gender_female'     => ['ሴት',                               'Female'],
        'secure_notice'     => ['ጥንቃቄ የሚሹ መረጃዎች በደህንነት የተጠበቁ ናቸው', 'Sensitive data is protected'],
        'stat_archived'     => ['የተዘጉ',                             'Archived'],

        // ── Member Profile ────────────────────────────────────────────────────
        'profile_title'     => ['የአባል ሙሉ መረጃ',                    'Member Profile'],
        'btn_back'          => ['ተመለስ',                             'Back'],
        'btn_sensitive'     => ['ጥንቃቄ የሚሹ መረጃዎችን ለውጥ ጠይቅ',      'Request Sensitive Change'],
        'btn_id_card'       => ['መታወቂያ ካርድ (ID Card)',              'ID Card'],
        'btn_print'         => ['አትም (Print)',                      'Print'],
        'tab_details'       => ['ዝርዝር መረጃ እና አድራሻ',               'Details & Address'],
        'tab_service'       => ['የአገልግሎት ታሪክ',                     'Service History'],
        'tab_docs'          => ['የተያያዙ ሰነዶች',                       'Documents'],
        'attendance_title'  => ['የመገኘት ስታቲስቲክስ',                  'Attendance Statistics'],
        'present_rate'      => ['አጠቃላይ መገኘት',                      'Attendance Rate'],
        'present'           => ['ተገኝቷ',                             'Present'],
        'late'              => ['አርፍዷ',                             'Late'],
        'absent'            => ['ቀርቷ',                              'Absent'],
        'id_card_status'    => ['የመታወቂያ ካርድ አሰጣጥ',                'ID Card Status'],
        'card_issued'       => ['ተሰጥቷል',                            'Issued'],
        'card_pending'      => ['አልተሰጠም (Pending)',                 'Not Issued (Pending)'],
        'btn_mark_card'     => ['ካርዱን መውሰዱን አረጋግጥ',              'Mark Card as Issued'],
        'section_personal'  => ['1. የግል መረጃ (Personal Information)', '1. Personal Information'],
        'section_edu'       => ['2. ትምህርት እና ሙያ',                  '2. Education & Employment'],
        'section_sunday'    => ['3. የሰንበት ትምህርት ቤት መረጃ',           '3. Sunday School Info'],
        'service_history'   => ['የአገልግሎት ታሪክ (Service History)',    'Service History'],
        'documents_title'   => ['የተያያዙ ሰነዶች (Attached Documents)',  'Attached Documents'],
        'btn_upload_doc'    => ['ሰነድ አስገባ',                         'Upload Document'],
        'no_history'        => ['ምንም የአገልግሎት ታሪክ አልተመዘገበም',      'No service history recorded'],
        'no_docs'           => ['ምንም ሰነዶች አልተጫኑም',               'No documents uploaded'],
        'docs_protected'    => ['ሰነዶች በተጠበቀ የግል ማከማቻ ውስጥ ተቀምጠዋል', 'Documents stored in private storage'],
        'btn_download'      => ['አውርድ',                             'Download'],
        'current_until_now' => ['እስከ አሁን',                          'Until now'],

        // ── Register Member ───────────────────────────────────────────────────
        'reg_title'         => ['ኦፊሴላዊ የአባልነት መመዝገቢያ ቅጽ',         'Official Member Registration Form'],
        'reg_subtitle'      => ['ውሉደ ብርሃን ሰንበት ትምህርት ቤት — የአባላት መረጃ መመዝገቢያ',
                                'Wuludebrihan Sunday School — Member Registration'],
        'btn_form_builder'  => ['የቅጽ መስኮችን አስተካክል',               'Edit Form Fields'],
        'next_id'           => ['Next ID',                           'Next ID'],
        'excel_autofill'    => ['ቅጹን ከኤክሴል በፍጥነት ይሙሉ',           'Quick Auto-Fill from Excel'],
        'excel_hint'        => ['.xlsx / .xls / .csv ፋይል በመምረጥ ረድፍ ይምረጡና ቅጹን በራስ-ሰር ይሙሉ',
                                'Select an .xlsx/.xls/.csv file, choose a row to auto-fill the form'],
        'btn_choose_file'   => ['ፋይል ምረጥ',                         'Choose File'],
        'section5_title'    => ['5. ፎቶግራፍ፣ ሰነዶች እና ማረጋገጫ',       '5. Photo, Documents & Verification'],
        'photo_label'       => ['የአባል ፎቶግራፍ (Member Passport Photo)', 'Member Passport Photo'],
        'scan_label'        => ['የተሞላ ኦፊሴላዊ ቅጽ (Scanned Form)',   'Scanned Official Form'],
        'registrar_label'   => ['መዝጋቢ ባለሙያ (Registrar Name)',       'Registrar Name'],
        'btn_cancel'        => ['ሰርዝ',                              'Cancel'],
        'btn_save_member'   => ['አባሉን መዝግብ (Save Member)',          'Save Member'],
        'sensitive_field'   => ['ጥንቃቄ የሚሻ መረጃ — ለውጦች ማጽደቂያ ይፈልጋሉ', 'Sensitive — changes require approval'],
        'select_prompt'     => ['— ይምረጡ —',                        '— Select —'],

        // ── Common ───────────────────────────────────────────────────────────
        'male'              => ['ወንድ (Male)',                        'Male'],
        'female'            => ['ሴት (Female)',                      'Female'],
        'save'              => ['አስቀምጥ',                            'Save'],
        'cancel'            => ['ሰርዝ',                              'Cancel'],
        'edit'              => ['አስተካክል',                           'Edit'],
        'delete'            => ['ሰርዝ',                              'Delete'],
        'close'             => ['ዝጋ',                               'Close'],
        'loading'           => ['እየተጫነ...',                         'Loading...'],
        'success'           => ['ተሳክቷል',                            'Success'],
        'error'             => ['ስህተት',                              'Error'],
        'unknown'           => ['—',                                 '—'],
        'in_progress'       => ['አሁን አንቃ',                          'Currently Active'],
        'pending'           => ['Pending',                           'Pending'],
        'approved'          => ['ጸድቋል',                             'Approved'],
        'rejected'          => ['ውድቅ',                              'Rejected'],
    ];

    /**
     * Get translated string for the current language.
     */
    public static function get(string $key): string
    {
        $lang = defined('CURRENT_LANG') ? CURRENT_LANG : 'am';
        $idx  = ($lang === 'en') ? 1 : 0;
        return self::$strings[$key][$idx] ?? $key;
    }

    /**
     * Return both languages as [am, en] for inline dual display.
     */
    public static function both(string $key): array
    {
        return self::$strings[$key] ?? [$key, $key];
    }
}
}

if (!function_exists('App\Helpers\__')) {
    function __(string $key): string
    {
        return Lang::get($key);
    }
}

if (!function_exists('App\Helpers\_e')) {
    function _e(string $key): void
    {
        echo htmlspecialchars(Lang::get($key));
    }
}

}

namespace {

/**
 * Global shorthand: __('key') returns translated string
 */
if (!function_exists('__')) {
    function __(string $key): string
    {
        return \App\Helpers\Lang::get($key);
    }
}

/**
 * Global shorthand: _e('key') echoes htmlspecialchars'd translation
 */
if (!function_exists('_e')) {
    function _e(string $key): void
    {
        echo htmlspecialchars(\App\Helpers\Lang::get($key));
    }
}

}
