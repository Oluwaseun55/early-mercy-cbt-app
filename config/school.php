<?php
/*
 | Early Mercy College report-card settings. Matches the school's printed report card booklet.
 | EDIT HERE to change maximum marks, labels, grades, traits or bill items - no code changes needed.
 */
return [
    // ---- Continuous assessment: 3 parts, 15 + 10 + 5 = 30 ; Exam = 70 ; Total = 100 ----
    // (Read from the handwritten booklet: second box always 10, third box always 5.
    //  Change the labels/maxima if the school's three CA columns are different.)
    'parts' => [
        ['key' => 'ca1', 'label' => '1st CA',     'max' => 15],
        ['key' => 'ca2', 'label' => '2nd CA',     'max' => 10],
        ['key' => 'ca3', 'label' => 'Assignment', 'max' => 5],
    ],
    'exam_max' => 70,

    // ---- Grade key (from the booklet): [minimum total, grade, remark] ----
    'bands' => [
        [75, 'A1', 'Excellent'],
        [70, 'B2', 'Very Good'],
        [65, 'B3', 'Good'],
        [60, 'C4', 'Credit'],
        [55, 'C5', 'Credit'],
        [50, 'C6', 'Credit'],
        [45, 'D7', 'Pass'],
        [40, 'E8', 'Pass'],
        [0,  'F9', 'Fail'],
    ],

    // ---- Suggested class teacher comments by student average: [minimum average, comment] ----
    'comments' => [
        [75, 'An excellent result. Keep up the good work.'],
        [65, 'A very good performance. Aim even higher next term.'],
        [55, 'A good effort. More focus will bring further improvement.'],
        [45, 'A fair result. You can do better with more effort.'],
        [40, 'A weak pass. Please work harder next term.'],
        [0,  'A poor result. Serious improvement and extra support are needed.'],
    ],

    // ---- Show class position on the card? (the printed booklet has no position line) ----
    'show_position' => true,

    // ---- Affective / psychomotor assessment (rating 5 to 1) ----
    'rating_scale' => [5 => 'Excellent', 4 => 'Very Good', 3 => 'Good', 2 => 'Fair', 1 => 'Poor'],
    'traits' => [
        'Affective Development' => [
            'obedience' => 'Obedience', 'honesty' => 'Honesty', 'self_control' => 'Self-control',
            'politeness' => 'Politeness', 'punctuality' => 'Punctuality', 'neatness' => 'Neatness',
            'perseverance' => 'Perseverance', 'attendance' => 'Attendance',
        ],
        'Social Development' => [
            'relationship' => 'Relationship with others', 'consideration' => 'Consideration for others',
            'leadership' => 'Leadership', 'school_property' => 'Respect for school property',
        ],
        'Psychomotor' => [
            'handwriting' => 'Handwriting', 'verbal_fluency' => 'Verbal fluency',
            'games' => 'Sports and games', 'handling_tools' => 'Handling of tools',
        ],
    ],

    // ---- School bills page (page 2 of the card): fee items, in booklet order ----
    'bill_items' => ['Tuition Fees', 'Books & Equipment', 'Examination Fees', 'Development', 'Maintenance / Medical',
                     'P.T.A Levy', 'Uniform', 'Damages', 'Lesson Fees', 'Computer Fees', 'Miscellaneous Charge'],

    // ---- Promotion choices shown in the remarks page ----
    'promotion' => ['Promoted', 'Promoted on trial', 'Advised to repeat', 'Graduated'],

    // ---- Student accounts are provisioned by staff unless self-registration is explicitly enabled. ----
    'self_registration' => env('STUDENT_SELF_REGISTRATION', false),
    'student_login_url' => env('STUDENT_LOGIN_URL'),

    // ---- Class levels. A class is matched by the START of its name (JSS 1 -> junior, SS 2 -> senior ...).
    //      Every level uses the booklet defaults above. To give a level its own rules, put them under
    //      'override', e.g. 'override' => ['exam_max' => 60, 'parts' => [['key'=>'ca1','label'=>'CA 1','max'=>20], ...]]
    //      ('ca1','ca2','ca3' are the only keys the database has; max 0 is NOT allowed - leave a part out by
    //      giving it max 5 and not entering it, or ask for a custom build).
    //      'default_subjects' = subjects ticked automatically for a class that has none yet (by `php artisan db:seed`). ----
    'levels' => [
        'junior' => [
            'label' => 'Junior Secondary (JSS)', 'match' => '/^\s*JSS/i', 'override' => [],
            // Standard Nigerian JSS (Basic Education) subjects. Edit this list to match the school's timetable.
            'default_subjects' => ['English Language', 'Mathematics', 'Basic Science', 'Basic Technology', 'Computer Studies', 'Social Studies',
                                   'Civic Education', 'Security Education', 'Business Studies', 'Agricultural Science', 'Home Economics',
                                   'Physical & Health Education', 'Cultural & Creative Art', 'CRS/IRS', 'Yoruba Language', 'French Language'],
        ],
        'senior' => [
            'label' => 'Senior Secondary (SS)', 'match' => '/^\s*SS/i', 'override' => [],
            // Common SS subjects so the class/subject lists are not empty. Departments differ, so on
            // "Subjects offered by each class" untick what an SS class does not offer (or tick extra ones).
            'default_subjects' => ['English Language', 'Mathematics', 'Civic Education', 'Economics', 'Biology', 'Chemistry', 'Physics',
                                   'Further Mathematics', 'Agricultural Science', 'Financial Accounting', 'Commerce', 'Government',
                                   'Literature in English', 'Geography', 'CRS/IRS', 'Yoruba Language', 'Computer Studies', 'Marketing'],
        ],
        'primary' => [
            'label' => 'Primary / Nursery', 'match' => '/^\s*(Primary|Pry|Nursery|Basic|Creche)/i', 'override' => [],
            'default_subjects' => ['English Language', 'Mathematics', 'Basic Science', 'Social Studies', 'Civic Education', 'Computer Studies',
                                   'Cultural & Creative Art', 'Physical & Health Education', 'CRS/IRS', 'Yoruba Language', 'Home Economics'],
        ],
    ],
];
