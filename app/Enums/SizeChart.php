<?php
// app/Enums/SizeChart.php

namespace App\Enums;

class SizeChart
{
    const TOPS = [
        ['size' => 'XS',   'size_label' => 'Extra Small', 'sort_order' => 1],
        ['size' => 'S',    'size_label' => 'Small',        'sort_order' => 2],
        ['size' => 'M',    'size_label' => 'Medium',       'sort_order' => 3],
        ['size' => 'L',    'size_label' => 'Large',        'sort_order' => 4],
        ['size' => 'XL',   'size_label' => 'Extra Large',  'sort_order' => 5],
        ['size' => 'XXL',  'size_label' => '2X Large',     'sort_order' => 6],
        ['size' => 'XXXL', 'size_label' => '3X Large',     'sort_order' => 7],
    ];

    const BOTTOMS = [
        ['size' => '28', 'size_label' => 'W28', 'sort_order' => 1],
        ['size' => '30', 'size_label' => 'W30', 'sort_order' => 2],
        ['size' => '32', 'size_label' => 'W32', 'sort_order' => 3],
        ['size' => '34', 'size_label' => 'W34', 'sort_order' => 4],
        ['size' => '36', 'size_label' => 'W36', 'sort_order' => 5],
        ['size' => '38', 'size_label' => 'W38', 'sort_order' => 6],
        ['size' => '40', 'size_label' => 'W40', 'sort_order' => 7],
    ];

    const DRESSES = [
        ['size' => '34', 'size_label' => '34 (XS)', 'sort_order' => 1],
        ['size' => '36', 'size_label' => '36 (S)',  'sort_order' => 2],
        ['size' => '38', 'size_label' => '38 (M)',  'sort_order' => 3],
        ['size' => '40', 'size_label' => '40 (L)',  'sort_order' => 4],
        ['size' => '42', 'size_label' => '42 (XL)', 'sort_order' => 5],
        ['size' => '44', 'size_label' => '44 (XXL)', 'sort_order' => 6],
        ['size' => '46', 'size_label' => '46 (3XL)', 'sort_order' => 7],
    ];

    const SHOES = [
        ['size' => '36', 'size_label' => 'EU 36', 'sort_order' => 1],
        ['size' => '37', 'size_label' => 'EU 37', 'sort_order' => 2],
        ['size' => '38', 'size_label' => 'EU 38', 'sort_order' => 3],
        ['size' => '39', 'size_label' => 'EU 39', 'sort_order' => 4],
        ['size' => '40', 'size_label' => 'EU 40', 'sort_order' => 5],
        ['size' => '41', 'size_label' => 'EU 41', 'sort_order' => 6],
        ['size' => '42', 'size_label' => 'EU 42', 'sort_order' => 7],
        ['size' => '43', 'size_label' => 'EU 43', 'sort_order' => 8],
        ['size' => '44', 'size_label' => 'EU 44', 'sort_order' => 9],
        ['size' => '45', 'size_label' => 'EU 45', 'sort_order' => 10],
    ];
}
