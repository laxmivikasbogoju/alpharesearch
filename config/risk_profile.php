<?php

/*
|--------------------------------------------------------------------------
| Risk-profiling questionnaire — REVIEW WITH COMPLIANCE
|--------------------------------------------------------------------------
|
| Each option carries a score (1 = lowest risk capacity, 4 = highest).
| Total score → category using the bands below, then the caps are applied.
| Bump `version` whenever questions/scores change; it is stored with every
| completed profile.
|
*/

return [

    'version' => 'v1',

    'questions' => [
        'age' => [
            'label' => 'Which age band do you belong to?',
            'options' => ['18-25' => ['18–25 years', 4], '26-35' => ['26–35 years', 4], '36-45' => ['36–45 years', 3], '46-55' => ['46–55 years', 2], '56+' => ['56 years or above', 1]],
        ],
        'income' => [
            'label' => 'What is your gross annual income?',
            'options' => ['lt5' => ['Below ₹5 lakh', 1], '5-10' => ['₹5–10 lakh', 2], '10-25' => ['₹10–25 lakh', 3], 'gt25' => ['Above ₹25 lakh', 4]],
        ],
        'experience' => [
            'label' => 'How long have you been investing in equities?',
            'options' => ['none' => ['No experience', 1], 'lt2' => ['Less than 2 years', 2], '2-5' => ['2–5 years', 3], 'gt5' => ['More than 5 years', 4]],
        ],
        'horizon' => [
            'label' => 'What is your typical investment horizon?',
            'options' => ['lt1' => ['Less than 1 year', 1], '1-3' => ['1–3 years', 2], '3-5' => ['3–5 years', 3], 'gt5' => ['More than 5 years', 4]],
        ],
        'loss_tolerance' => [
            'label' => 'If your portfolio fell 20% in a month, what would you most likely do?',
            'options' => ['sell_all' => ['Sell everything to avoid further loss', 1], 'sell_some' => ['Sell some of my holdings', 2], 'hold' => ['Hold and wait for recovery', 3], 'buy_more' => ['Invest more at lower prices', 4]],
        ],
        'objective' => [
            'label' => 'What is your primary investment objective?',
            'options' => ['preserve' => ['Preserve my capital', 1], 'income' => ['Generate regular income', 2], 'balanced' => ['Balanced growth', 3], 'growth' => ['Maximise long-term growth', 4]],
        ],
        'obligations' => [
            'label' => 'How would you describe your financial obligations (dependants, EMIs)?',
            'options' => ['high' => ['High: many dependants or large EMIs', 1], 'moderate' => ['Moderate', 2], 'low' => ['Low', 3], 'none' => ['None', 4]],
        ],
        'derivatives' => [
            'label' => 'How well do you understand derivatives (futures & options)?',
            'options' => ['none' => ['Not at all', 1], 'basic' => ['Basic understanding', 2], 'good' => ['Good understanding', 3], 'active' => ['I actively trade derivatives', 4]],
        ],
    ],

    // Inclusive upper bounds of total score (8–32).
    'bands' => [
        'conservative' => 16,
        'moderate' => 24,
        'aggressive' => 32,
    ],

    // Answer-based caps: [question => [answer => maximum category]].
    'caps' => [
        'loss_tolerance' => ['sell_all' => 'conservative'],
        'experience' => ['none' => 'moderate'],
    ],
];
