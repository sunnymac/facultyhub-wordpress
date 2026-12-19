<?php

namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}
function workbook_available()
{
    return class_exists('ZipArchive') && function_exists('simplexml_load_string');
}
function workbook_write($path, $rows)
{
    if (!workbook_available()) {
        return false;
    }
    $z = new \ZipArchive();
    if ($z->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
        return false;
    }
    $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $rels = 'http://schemas.openxmlformats.org/package/2006/relationships';
    $z->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
    $z->addFromString('_rels/.rels', '<Relationships xmlns="'.$rels.'"><Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $z->addFromString('xl/workbook.xml', '<workbook xmlns="'.$ns.'" xmlns:r="'.$rel.'"><sheets><sheet name="FacultyHub" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $z->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="'.$rels.'"><Relationship Id="rId1" Type="'.$rel.'/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
    $xml = '<worksheet xmlns="'.$ns.'"><sheetData>';
    foreach ($rows as $i => $row) {
        $xml .= '<row r="'.($i + 1).'">';
        foreach (array_values($row) as $j => $value) {
            $ref = chr(65 + $j).($i + 1);
            $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string)$value);
            $xml .= '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars($value, ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8').'</t></is></c>';
        }
        $xml .= '</row>';
    }
    $z->addFromString('xl/worksheets/sheet1.xml', $xml.'</sheetData></worksheet>');
    return $z->close();
}
function sheet_xml($z, $name)
{
    $stat = $z->statName($name);
    if (!$stat || $stat['size'] > 3000000) {
        throw new \RuntimeException('Invalid sheet size');
    }
    $xml = $z->getFromName($name, 3000001);
    if (!$xml || str_contains($xml, "\0") || stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
        throw new \RuntimeException('Unsafe XML');
    }
    $node = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    if ($node === false) {
        throw new \RuntimeException('Invalid XML');
    }
    return $node;
}
function sheet_text($node)
{
    $text = (string)$node->t;
    foreach ($node->r as $run) {
        $text .= (string)$run->t;
    }
    if (strlen($text) > 2048) {
        throw new \RuntimeException('Long cell');
    }
    return $text;
}
function workbook_csv($path)
{
    if (!workbook_available()) {
        return false;
    }
    $z = new \ZipArchive();
    if ($z->open($path, \ZipArchive::RDONLY) !== true) {
        return false;
    }
    $out = fopen('php://temp', 'w+');
    try {
        if ($z->numFiles > 150) {
            throw new \RuntimeException();
        }
        $strings = [];
        if ($z->locateName('xl/sharedStrings.xml') !== false) {
            foreach (sheet_xml($z, 'xl/sharedStrings.xml')->si as $v) {
                if (count($strings) > 4000) {
                    throw new \RuntimeException();
                }
                $strings[] = sheet_text($v);
            }
        }
        $sheet = sheet_xml($z, 'xl/worksheets/sheet1.xml');
        if (!isset($sheet->sheetData) || count($sheet->sheetData->row) > 501) {
            throw new \RuntimeException();
        }
        foreach ($sheet->sheetData->row as $row) {
            $values = array_fill(0, 6, '');
            $used = [];
            foreach ($row->c as $cell) {
                if (isset($cell->f) || !preg_match('/^([A-F])[1-9][0-9]*$/D', (string)$cell['r'], $matches)) {
                    throw new \RuntimeException();
                }
                $col = ord($matches[1]) - 65;
                if (isset($used[$col])) {
                    throw new \RuntimeException();
                }
                $used[$col] = true;
                $raw = (string)$cell->v;
                switch ((string)$cell['t']) {
                    case 'inlineStr':
                        $values[$col] = sheet_text($cell->is);
                        break;
                    case 's':
                        if (!(ctype_digit($raw) && isset($strings[(int)$raw]))) { throw new \RuntimeException(); }
                        $values[$col] = $strings[(int)$raw];
                        break;
                    case 'n':
                    case '':
                        $values[$col] = $raw;
                        break;
                    default:
                        throw new \RuntimeException();
                }
            }
            fputcsv($out, $values, ',', '"', '');
        }
        rewind($out);
        return $out;
    } catch (\Throwable $e) {
        fclose($out);
        return false;
    } finally {
        $z->close();
    }
}
function export_workbook()
{
    guard();
    $rows = report_rows(absint(input('department')), report_date(input('asof')));
    if (!$rows) {
        wp_die('No matching records');
    }
    $file = wp_tempnam('facultyhub.xlsx');
    if (!$file) {
        wp_die('Cannot create temporary file');
    }
    try {
        if (!workbook_write($file, array_merge([array_keys($rows[0])], $rows))) {
            throw new \RuntimeException();
        }
        nocache_headers();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="facultyhub-report.xlsx"');
        readfile($file);
    } catch (\Throwable $e) {
        wp_delete_file($file);
        wp_die('Excel export unavailable. Check ZIP, SimpleXML and temp storage.');
    } finally {
        wp_delete_file($file);
    }
}
