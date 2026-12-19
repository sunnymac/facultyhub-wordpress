<?php

require __DIR__.'/../modules/Experience.php';
use function FacultyHub\{parse_date,experience,format_exp};

function check($label, $condition)
{
    if (!$condition) {
        fwrite(STDERR, "FAIL $label\n");
        exit(1);
    }
    echo "PASS $label\n";
}
$b = [['category' => 'teaching','asof' => '2026-12-17','years' => 6,'months' => 0,'days' => 0,'accrues' => true]];
$x = experience([], $b, parse_date('2026-12-18'), 'teaching');
check('baseline 6 years + 1 day', $x['years'] === 6 && $x['months'] === 0 && $x['days'] === 1);
$p = [['category' => 'teaching','start' => '2020-01-01','end' => '2022-01-01'],['category' => 'research','start' => '2021-01-01','end' => '2023-01-01']];
check('teaching leap-year days', experience($p, [], parse_date('2026-01-01'), 'teaching')['total_days'] === 731);
check('research days', experience($p, [], parse_date('2026-01-01'), 'research')['total_days'] === 730);
check('overlap union', experience($p, [], parse_date('2026-01-01'))['total_days'] === 1096);
check('invalid date rejected', parse_date('2026-02-30') === null);
check('future period ignored', experience([['category' => 'teaching','start' => '2027-01-01','end' => '']], [], parse_date('2026-01-01'))['total_days'] === 0);
check('completed period fixed', experience($p, [], parse_date('2027-01-01'), 'teaching')['total_days'] === 731);
check('relieving date stops accrual', experience([], $b, parse_date('2027-01-01'), 'teaching', parse_date('2026-12-18'))['days'] === 1);
check('empty category not recorded', !experience([], [], parse_date('2026-12-18'), 'teaching')['recorded']);
check('zero balance recorded', experience([], [['category' => 'industry','asof' => '2026-12-17','years' => 0,'months' => 0,'days' => 0,'accrues' => false]], parse_date('2026-12-18'), 'industry')['recorded']);
check('fixed balance no growth', experience([], [array_replace($b[0], ['accrues' => false])], parse_date('2027-12-17'), 'teaching')['years'] === 6);
check('compact formatting', format_exp($x, 'compact') === '≈ 6Y 0M');

$jan = experience([['category' => 'teaching','start' => '2026-01-31','end' => '2026-02-28']], [], parse_date('2026-03-01'));
check('month end clamp', $jan['months'] === 1 && $jan['days'] === 0);
$march = experience([], [['category' => 'teaching','asof' => '2026-03-31','years' => 0,'months' => 1,'days' => 0,'accrues' => false]], parse_date('2026-06-01'));
check('completed month-end balance', $march['months'] === 1 && $march['days'] === 0);
