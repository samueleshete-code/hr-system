<?php
/**
 * Wuludebrihan Sunday School Management System
 * 200 Member Sample Generator & Direct Download
 * 
 * Generates and downloads a 200-member sample file (sample_200_members.csv / excel)
 * with authentic Ethiopian names, baptismal names, phones, departments, and classes.
 * Members 171-200 are intentionally name-only to showcase red incomplete profile highlights.
 */

require_once __DIR__ . '/app/config/bootstrap.php';

$maleFirstNames = [
    'ዮሐንስ', 'ዳዊት', 'አማኑኤል', 'ኤርምያስ', 'ዘካርያስ', 'ሚካኤል', 'ሳሙኤል', 'በርተሎሜዎስ', 'ተስፋዬ', 'ብርሃኑ',
    'ሙሉጌታ', 'ታደሰ', 'ዘውዱ', 'ክብረት', 'ኃይሌ', 'ግዛው', 'ደሳለኝ', 'ደረጀ', 'ማቴዎስ', 'ጳውሎስ',
    'ጴጥሮስ', 'ያዕቆብ', 'ሰለሞን', 'ዮናስ', 'ዳንኤል', 'ስምዖን', 'ገብረመድኅን', 'ተክለማርያም', 'ኃይለሚካኤል', 'ወልደዮሐንስ'
];

$femaleFirstNames = [
    'ሰላማዊት', 'ቤተልሔም', 'ሩት', 'ማርታ', 'ትዕግሥት', 'ኤልሳቤጥ', 'ሐና', 'ማርያም', 'ራሔል', 'ርብቃ',
    'ሣራ', 'ሶስና', 'መሰረት', 'አስቴር', 'የሺእመቤት', 'ሕይወት', 'ብርቱካን', 'ገነት', 'ጽጌረዳ', 'ፍቅርተ',
    'ሰብለ', 'ወይንሸት', 'አልማዝ', 'ሄለን', 'ቃልኪዳን', 'ምሕረት', 'ማዕዶት', 'ጽዮን', 'መቅደስ', 'ፌቨን'
];

$fatherNames = [
    'ተስፋዬ', 'ታደሰ', 'ኃይሌ', 'አለሙ', 'ወርቁ', 'መንግሥቱ', 'ኃይለሥላሴ', 'ገብረእግዚአብሔር', 'ካሳሁን', 'ግርማ',
    'በቀለ', 'ተክሌ', 'ደስታ', 'ዘውዴ', 'ከበደ', 'አበበ', 'መኮንን', 'ብርሃኑ', 'ደጀኔ', 'አየለ',
    'ታከለ', 'ተፈራ', 'ሥዩም', 'ገብሬ', 'ሀብቴ', 'መርሻ', 'ነጋሽ', 'ክፍሌ', 'ወንድሙ', 'ልዑልሰገድ'
];

$grandfatherNames = [
    'ገብረማርያም', 'ደስታ', 'ተክሌ', 'በቀለ', 'ገብረጻድቅ', 'ገብረመድኅን', 'ተክለማርያም', 'ወልደየስ', 'ዘውዴ', 'ሃይሉ',
    'አስፋው', 'ኃይለሚካኤል', 'ገብረክርስቶስ', 'ተፈሪ', 'ወልደማርያም', 'ዓለማየሁ', 'ተክለሃይማኖት', 'አባተ', 'ወልደፃዲቅ', 'ጎበዜ'
];

$maleChristianNames = ['ወልደ ገብርኤል', 'ገብረ መድኅን', 'ወልደ ጊዮርጊስ', 'ተክለ ሃይማኖት', 'ገብረ መስቀል', 'ኃይለ ሚካኤል', 'ወልደ ማርያም', 'ተስፋ ጽዮን'];
$femaleChristianNames = ['ወለተ ማርያም', 'ወለተ ጊዮርጊስ', 'ወለተ ኪዳን', 'ወለተ ሐና', 'ክርስቶስ ሠምራ', 'ወለተ ሰማዕት', 'ወለተ ተክለሃይማኖት', 'ወለተ ጽዮን'];

$departments = [
    'ትምህርት እና ስልጠና ክፍል',
    'መርሐ ግብር እና ጉባኤያት ክፍል',
    'መረጃ እና የውስጥ ግንኙነት ክፍል',
    'መዝሙር እና ሥነ ጥበባት ክፍል',
    'የሰው ሀብት አስተዳደር ክፍል',
    'ልማት እና በጎ አድራጎት ክፍል',
    'በጀት እና ንብረት አስተዳደር ክፍል'
];

$classes = [
    '1ኛ ክፍል', '2ኛ ክፍል', '3ኛ ክፍል', '4ኛ ክፍል', '5ኛ ክፍል', '6ኛ ክፍል',
    '7ኛ ክፍል', '8ኛ ክፍል', '9ኛ ክፍል', '10ኛ ክፍል', '11ኛ ክፍል', '12ኛ ክፍል',
    'አንደኛ ዓመት', 'ሁለተኛ ዓመት', 'ሦስተኛ ዓመት', 'አራተኛ ዓመት', 'ተመራቂ (Graduate)'
];

$subcities = ['የካ', 'ቦሌ', 'ቂርቆስ', 'አራዳ', 'ጉለሌ', 'ኮልፌ ቀራኒዮ', 'ልደታ', 'አቃቂ ቃሊቲ', 'ንፋስ ስልክ ላፍቶ'];

// Send CSV headers with UTF-8 BOM
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="sample_200_members.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
// Write UTF-8 BOM so Microsoft Excel opens Amharic perfectly
fwrite($out, "\xEF\xBB\xBF");

// Column Headers
fputcsv($out, [
    'Full Name',
    'Christian Name',
    'Gender',
    'Phone Number',
    'Current Class',
    'Department',
    'Date of Birth (Ethiopian)',
    'Marital Status',
    'Clergy Rank',
    'Fayda ID',
    'City',
    'Sub-city',
    'Woreda',
    'Emergency Contact Name',
    'Emergency Phone'
]);

$seenNames = [];

for ($i = 1; $i <= 200; $i++) {
    $isMale = ($i % 2 !== 0);
    $fList = $isMale ? $maleFirstNames : $femaleFirstNames;
    $cList = $isMale ? $maleChristianNames : $femaleChristianNames;

    $fullName = '';
    for ($attempt = 0; $attempt < 100; $attempt++) {
        $fIdx = ($i - 1 + $attempt * 7) % count($fList);
        $mIdx = ($i * 3 + $attempt * 11) % count($fatherNames);
        $gIdx = ($i * 7 + $attempt * 13) % count($grandfatherNames);
        $candidate = "{$fList[$fIdx]} {$fatherNames[$mIdx]} {$grandfatherNames[$gIdx]}";
        if (!isset($seenNames[$candidate])) {
            $fullName = $candidate;
            $seenNames[$candidate] = true;
            break;
        }
    }
    if (!$fullName) {
        $fullName = "{$fList[($i - 1) % count($fList)]} {$fatherNames[($i * 3) % count($fatherNames)]} {$grandfatherNames[($i * 7) % count($grandfatherNames)]}";
    }

    // Members 171 to 200 (30 members) intentionally have ONLY Full Name
    if ($i > 170) {
        fputcsv($out, [
            $fullName,
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            ''
        ]);
        continue;
    }

    $christianName = $cList[($i - 1) % count($cList)];
    $gender = $isMale ? 'Male' : 'Female';
    $phone = '+251 911 ' . substr((string)(100000 + $i * 37), -6);
    $currentClass = $classes[($i - 1) % count($classes)];
    $department = $departments[($i - 1) % count($departments)];
    $dobYear = 1990 + ($i % 15);
    $dobMonth = 1 + ($i % 12);
    $dobDay = 1 + ($i % 28);
    $dobEth = "ወርሃ {$dobMonth} {$dobDay} ቀን {$dobYear} ዓ.ም";
    $subcity = $subcities[($i - 1) % count($subcities)];
    $woreda = str_pad((string)(($i % 14) + 1), 2, '0', STR_PAD_LEFT);
    $clergy = $isMale && ($i % 7 === 0) ? 'ዲያቆን (Deacon)' : 'ምእመን (Laity)';
    $faydaId = '5' . substr((string)(10000000000 + $i * 98765), 0, 11);
    $emergName = $fatherNames[($i * 5) % count($fatherNames)] . ' ' . $grandfatherNames[($i * 2) % count($grandfatherNames)];
    $emergPhone = '+251 912 ' . substr((string)(200000 + $i * 43), -6);

    fputcsv($out, [
        $fullName,
        $christianName,
        $gender,
        $phone,
        $currentClass,
        $department,
        $dobEth,
        'ያላገባ/ች (Single)',
        $clergy,
        $faydaId,
        'አዲስ አበባ',
        $subcity,
        $woreda,
        $emergName,
        $emergPhone
    ]);
}

fclose($out);
exit;
