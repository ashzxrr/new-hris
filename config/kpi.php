<?php

return [
    'predikat' => [
        'A' => [
            ['min' => null, 'max' => 40, 'min_inclusive' => true, 'max_inclusive' => false, 'label' => 'Kurang Sekali'],
            ['min' => 40, 'max' => 60, 'min_inclusive' => true, 'max_inclusive' => false, 'label' => 'Kurang'],
            ['min' => 60, 'max' => 80, 'min_inclusive' => true, 'max_inclusive' => false, 'label' => 'Cukup'],
            ['min' => 80, 'max' => 90, 'min_inclusive' => true, 'max_inclusive' => true, 'label' => 'Baik'],
            ['min' => 90, 'max' => null, 'min_inclusive' => false, 'max_inclusive' => true, 'label' => 'Baik Sekali'],
        ],
        'B' => [
            ['min' => null, 'max' => 40, 'min_inclusive' => true, 'max_inclusive' => false, 'label' => 'Develop / Perlu Dikembangkan'],
            ['min' => 40, 'max' => 80, 'min_inclusive' => true, 'max_inclusive' => false, 'label' => 'Meets / Sesuai'],
            ['min' => 80, 'max' => null, 'min_inclusive' => true, 'max_inclusive' => true, 'label' => 'Exceeds / Melebihi'],
        ],
    ],
];
