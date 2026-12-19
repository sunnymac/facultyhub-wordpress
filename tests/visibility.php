<?php

namespace {define('ABSPATH', __DIR__);}

namespace FacultyHub {
    function categories()
    {
        return ['teaching','industry','research','administrative','institutional'];
    }
    function config()
    {
        return $GLOBALS['cfg'];
    }function meta($id, $key)
    {
        return $GLOBALS['hidden'];
    }function term_ids($id, $tax)
    {
        return [1,2];
    }
    require __DIR__.'/../modules/Visibility.php';
    function test($name, $ok)
    {
        if (!$ok) {
            echo "FAIL $name\n";
            exit(1);
        }
        echo "PASS $name\n";
    }
    $GLOBALS['cfg'] = ['hidden' => [],'scopes' => [],'custom' => ['secret' => ['label' => 'Private','public' => false],'zero' => ['label' => 'Zero','public' => true]]];
    $GLOBALS['hidden'] = [];
    test('default experience allowed', field_permitted(1, 'teaching'));
    test('private custom denied', !field_permitted(1, 'custom_secret'));
    test('unknown field denied', !field_permitted(1, 'employee'));
    test('public custom permitted', field_permitted(1, 'custom_zero'));
    $GLOBALS['cfg']['hidden'] = ['teaching'];
    test('global deny', !field_permitted(1, 'teaching'));
    test('derived total denied', !field_permitted(1, 'total'));
    test('CV suppressed under experience deny', !field_permitted(1, 'cv'));
    $GLOBALS['cfg']['hidden'] = [];
    $GLOBALS['cfg']['scopes']['department:2'] = ['industry'];
    test('second department deny', !field_permitted(1, 'industry'));
    test('department deny affects total', !field_permitted(1, 'total'));
    $GLOBALS['hidden'] = ['email'];
    test('individual deny', !field_permitted(1, 'email'));}
