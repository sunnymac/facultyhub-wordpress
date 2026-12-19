<?php

namespace FacultyHub;

// Pure calculation functions; no WordPress dependency.
function categories()
{
    return ['teaching','industry','research','administrative','institutional'];
}
function parse_date($s)
{
    if (!is_string($s) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $s)) {
        return null;
    }
    $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $s, new \DateTimeZone('UTC'));
    return $d && $d->format('Y-m-d') === $s ? $d : null;
}
function day_count($a, $b)
{
    return (int)$a->diff($b)->format('%r%a');
}
function union_periods($intervals)
{
    usort($intervals, fn ($a, $b) => $a[0] <=> $b[0]);
    $out = [];
    foreach ($intervals as [$s,$e]) {
        if ($e <= $s) {
            continue;
        }
        $i = count($out) - 1;
        if ($i >= 0 && $s <= $out[$i][1]) {
            if ($e > $out[$i][1]) {
                $out[$i][1] = $e;
            }
        } else {
            $out[] = [$s,$e];
        }
    }
    return $out;
}
function shift_months($d, $months)
{
    $day = (int)$d->format('j');
    $first = $d->modify('first day of this month')->modify(($months >= 0 ? '+' : '').$months.' months');
    return $first->setDate((int)$first->format('Y'), (int)$first->format('n'), min($day, (int)$first->format('t')));
}
function experience($periods, $balances, $asof, $cat = 'total', $stop = null)
{
    $asof = $stop && $stop < $asof ? $stop : $asof;
    $ints = [];
    $est = false;
    foreach ($periods as $p) {
        if ($cat !== 'total' && $p['category'] !== $cat) {
            continue;
        }
        $s = parse_date($p['start']);
        $e = parse_date($p['end'] ?? '') ?? $asof;
        if (!$s || $s > $asof) {
            continue;
        }
        $ints[] = [$s,min($e, $asof)];
    }
    $bal = [];
    foreach ($balances as $b) {
        if ($cat !== 'total' && $b['category'] !== $cat) {
            continue;
        }
        $a = parse_date($b['asof']);
        if (!$a || $a > $asof) {
            continue;
        }
        $n = shift_months($a, -(12 * (int)$b['years'] + (int)$b['months']))->modify('-'.(int)$b['days'].' days');
        $end = !empty($b['accrues']) ? $asof : $a;
        $ints[] = [$n,$end];
        $bal[] = [$n,$end];
        $est = true;
    }
    $merged = union_periods($ints);
    $days = 0;
    foreach ($merged as [$s,$e]) {
        $days += day_count($s, $e);
    }
    // For discontinuous histories, project accumulated days backward from as-of for calendar display.
    $anchor = count($merged) === 1 ? $merged[0][0] : $asof->modify("-$days days");
    $end = count($merged) === 1 ? $merged[0][1] : $asof;
    $d = $anchor->diff($end);
    if (count($ints) === 1 && $bal) {
        $entry = current(array_filter($balances, fn ($b) => ($cat === 'total' || $b['category'] === $cat) && parse_date($b['asof']) && parse_date($b['asof']) <= $asof));
        if ($entry && $end == parse_date($entry['asof'])) {
            return ['years' => (int)$entry['years'],'months' => (int)$entry['months'],'days' => (int)$entry['days'],'total_days' => $days,'estimated' => true,'recorded' => true];
        }
    }
    if (count($merged) === 1) {
        $months = ((int)$end->format('Y') - (int)$anchor->format('Y')) * 12 + (int)$end->format('n') - (int)$anchor->format('n');
        if (shift_months($anchor, $months) > $end) {
            $months--;
        }
        $d->y = intdiv($months, 12);
        $d->m = $months % 12;
        $d->d = day_count(shift_months($anchor, $months), $end);
    }
    return ['years' => $d->y,'months' => $d->m,'days' => $d->d,'total_days' => $days,'estimated' => $est,'recorded' => count($ints) > 0];
}
function format_exp($x, $format = 'ym')
{
    if (!$x['recorded']) {
        return '';
    } $y = $x['years'];
    $m = $x['months'];
    $d = $x['days'];
    switch ($format) {
        case 'years':
            return ($x['estimated'] ? '≈ ' : '')."$y years";
        case 'plus':
            return ($x['estimated'] ? '≈ ' : '')."$y+ years";
        case 'decimal':
            return ($x['estimated'] ? '≈ ' : '').number_format($x['total_days'] / 365.2425, 2).' years';
        case 'compact':
            return ($x['estimated'] ? '≈ ' : '')."{$y}Y {$m}M";
        case 'detail':
            return ($x['estimated'] ? '≈ ' : '')."$y years $m months $d days";
        default:
            return ($x['estimated'] ? '≈ ' : '')."$y years $m months";
    }
}
