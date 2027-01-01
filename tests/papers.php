<?php
/**
 * Invented papers for the tests of «Related articles» (1.119.0). Key => paper:
 *   en, ar: [title, abstract]; k: keywords; au: list of [given, family, e-mail, ORCID, affiliation, given ar, family ar]; st: status (3 = published); d: date.
 */
$soil = 'Soil salinity reduces the yield of wheat in irrigated fields. Salinity levels were measured by electrical conductivity and wheat grain yield was recorded.';
$heart = 'A deep neural network classifies heart disease from electrocardiogram signals. The classifier is trained on patient records and its accuracy is reported.';
$conc = 'Compressive strength of concrete mixed with recycled brick aggregate was tested after curing. Concrete cylinders with aggregate replacement were compared.';
$teach = 'يهدف البحث إلى معرفة أثر استراتيجية التعلم التعاوني في تحصيل طلبة المرحلة المتوسطة في مادة الرياضيات، واستعمل الباحث اختبارا تحصيليا على مجموعتين تجريبية وضابطة.';
$oil = 'يتناول البحث أثر تقلبات أسعار النفط في البطالة والتضخم في الاقتصاد الوطني، واستعمل نموذجا قياسيا لبيانات سنوية عن أسعار النفط ومعدلات البطالة.';
$p = fn ($g, $f, $m = '', $o = '', $a = '', $ga = '', $fa = '') => [$g, $f, $m, $o, $a, $ga, $fa];
$omar = $p('Omar Khalid', 'Al-Samarrai', 'omar@one.example', '0000-0002-1825-0097', 'University of Northgate');
return [
    'soil1' => ['en' => ['Effect of soil salinity on wheat yield in irrigated fields', $soil], 'k' => ['soil salinity', 'wheat'], 'au' => [$omar, $p('Sara', 'Nabil', 'sara@one.example', '', 'University of Northgate')], 'd' => '2020-03-01'],
    'soil2' => ['en' => ['Salinity tolerance of wheat varieties and grain yield', $soil . ' Tolerant varieties kept their grain weight.'], 'k' => ['soil salinity', 'grain yield'], 'au' => [$p('Omar K.', 'Alsamarrai', 'o.k@two.example', '0000-0002-1825-0097', 'Institute of Fields')], 'd' => '2021-03-01'], // the same person by ORCID
    'soil3' => ['en' => ['Leaching requirements of saline soil under wheat', $soil . ' Leaching water removed salts.'], 'k' => ['soil salinity', 'leaching'], 'au' => [$p('Omar Khalid', 'Al-Samarrai', 'other@three.example', '0000-0000-0000-0001', 'Coastal University')], 'd' => '2022-03-01'], // the same name, another ORCID
    'soil4' => ['en' => ['Retracted: study of soil salinity and wheat yield', $soil], 'k' => ['soil salinity', 'wheat'], 'au' => [$omar], 'd' => '2022-05-01'], // gets a retraction notice
    'soil5' => ['en' => ['Unpublished work on soil salinity and wheat yield', $soil], 'k' => ['soil salinity', 'wheat'], 'au' => [$omar], 'd' => null, 'st' => 1],
    'soil6' => ['en' => ['Effect of Soil Salinity on Wheat Yield in Irrigated Fields.', $soil], 'k' => ['soil salinity', 'wheat'], 'au' => [$omar], 'd' => '2020-03-02'], // soil1 typed in twice
    'heart1' => ['en' => ['Deep neural network for heart disease classification', $heart], 'k' => ['deep learning', 'heart disease'], 'au' => [$p('Ali', 'Hassan', 'ali@one.example', '', 'University of Northgate'), $p('Mona Adel', 'Saleh', 'mona@one.example')], 'd' => '2021-06-01'],
    'heart2' => ['en' => ['Electrocardiogram signals and a classifier of heart disease', $heart . ' Signals were filtered.'], 'k' => ['deep learning', 'electrocardiogram'], 'au' => [$p('Ali', 'Hassan', 'a.hassan@far.example', '', 'Coastal Polytechnic')], 'd' => '2022-06-01'], // two-word name, nothing else agrees
    'heart3' => ['en' => ['Patient records and heart disease risk with neural network models', $heart . ' Risk factors were ranked.'], 'k' => ['heart disease', 'risk'], 'au' => [$p('Ali', 'Hassan', 'ali@one.example', '', 'Northgate Hospital')], 'd' => '2023-06-01'], // the same e-mail
    'conc1' => ['en' => ['Recycled brick aggregate in concrete: compressive strength', $conc], 'k' => ['concrete', 'recycled aggregate'], 'au' => [$p('Huda Karim', 'Jasim', 'huda@one.example')], 'd' => '2019-01-01'],
    'conc2' => ['en' => ['Curing of concrete cylinders with recycled aggregate', $conc . ' Curing time was varied.'], 'k' => ['concrete', 'curing'], 'au' => [$p('Huda K.', 'Jasim', 'huda.k@one.example')], 'd' => '2020-01-01'],
    'teach1' => ['ar' => ['أثر استراتيجية التعلم التعاوني في تحصيل طلبة المرحلة المتوسطة في الرياضيات', $teach], 'k' => ['التعلم التعاوني', 'التحصيل'], 'au' => [$p('Ahmed Abdul Rahman', 'Salman', 'ahmed@one.example', '', '', 'أحمد عبد الرحمن', 'سلمان')], 'd' => '2020-09-01'],
    'teach2' => ['ar' => ['التعلم التعاوني وتنمية التفكير لدى طلبة المتوسطة', $teach . ' وقيس التفكير الرياضي.'], 'k' => ['التعلم التعاوني', 'التفكير'], 'au' => [$p('', '', 'x@one.example', '', '', 'احمد عبدالرحمن', 'سلمان')], 'd' => '2021-09-01'], // the name written otherwise
    'teach3' => ['ar' => ['استراتيجيات تدريس الرياضيات وأثرها في التحصيل', $teach], 'en' => ['Cooperative learning strategies in teaching mathematics', 'Cooperative learning raised the achievement of pupils in mathematics.'], 'k' => ['التعلم التعاوني', 'cooperative learning'], 'au' => [$p('Zainab Ali', 'Mahdi', 'z@one.example', '', '', 'زينب علي', 'مهدي')], 'd' => '2022-09-01'],
    'oil1' => ['ar' => ['أثر تقلبات أسعار النفط في البطالة', $oil], 'k' => ['أسعار النفط', 'البطالة'], 'au' => [$p('Kamal Farid', 'Nuri', 'k@one.example', '', '', 'كمال فريد', 'نوري')], 'd' => '2020-10-01'],
    'oil2' => ['ar' => ['النفط والتضخم في الاقتصاد الوطني: نموذج قياسي', $oil . ' وحُلل التضخم.'], 'k' => ['أسعار النفط', 'التضخم'], 'au' => [$p('Kamal Farid', 'Nuri', 'k@one.example', '', '', 'كمال فريد', 'نوري')], 'd' => '2021-10-01'],
    'lone' => ['en' => ['Medieval poetry manuscripts of a mountain monastery', 'The paper describes parchment, ink and scribes.'], 'k' => ['palaeography'], 'au' => [$p('Nadia Yusuf', 'Haddad', 'n@one.example')], 'd' => '2018-01-01'],
    'bare' => ['en' => ['Editorial <script>alert(1)</script> & a "word"', ''], 'k' => [], 'au' => [], 'd' => '2018-02-01'], // no authors, no abstract, hostile title
];
