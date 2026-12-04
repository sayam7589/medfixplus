<?php

namespace App\Support\Import;

use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * อ่านไฟล์ .xlsx / .csv แบบไม่ต้องลงแพ็กเกจเพิ่ม (ใช้ ZipArchive + XMLReader ที่มากับ PHP)
 * คืนค่าเป็น [เลขแถวใน Excel (เริ่ม 1) => array ของข้อความ (index 0 = คอลัมน์ A)]
 * ตัวเลขวันที่ของ Excel คืนเป็นตัวเลข serial ตามที่เก็บในไฟล์ — ให้ตัวแปลงข้อมูลแปลงเอง
 */
class SpreadsheetReader
{
    public const MAX_ROWS = 20000;
    private const MAX_XML_BYTES = 60 * 1024 * 1024; // กัน zip bomb

    /** @return array<int, array<int, string|null>> */
    public static function read(string $path, string $extension, ?string $preferSheet = null): array
    {
        return strtolower($extension) === 'csv'
            ? self::readCsv($path)
            : self::readXlsx($path, $preferSheet);
    }

    /** @return array<int, array<int, string|null>> */
    public static function readCsv(string $path): array
    {
        $fh = fopen($path, 'rb');
        if (!$fh) {
            throw new RuntimeException('เปิดไฟล์ CSV ไม่ได้');
        }
        $rows = [];
        $first = true;
        while (($row = fgetcsv($fh, 0, ',', '"', '')) !== false) {
            if ($first) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]); // ตัด BOM ของ "CSV UTF-8"
                $first = false;
            }
            $rows[count($rows) + 1] = array_map(fn ($v) => $v === '' ? null : $v, $row);
            if (count($rows) > self::MAX_ROWS) {
                throw new RuntimeException('ไฟล์มีมากกว่า ' . self::MAX_ROWS . ' แถว');
            }
        }
        fclose($fh);

        return $rows;
    }

    /** @return array<int, array<int, string|null>> */
    public static function readXlsx(string $path, ?string $preferSheet = null): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('เซิร์ฟเวอร์ยังไม่มี PHP zip (php-zip) — บันทึกไฟล์เป็น CSV UTF-8 แล้วอัปโหลดแทนได้');
        }
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('ไฟล์นี้ไม่ใช่ .xlsx ที่ถูกต้อง');
        }

        try {
            $sheetPath = self::sheetPath($zip, $preferSheet);
            $shared = self::sharedStrings($zip);
            $xml = self::entry($zip, $sheetPath);

            return self::sheetRows($xml, $shared);
        } finally {
            $zip->close();
        }
    }

    private static function entry(ZipArchive $zip, string $name): string
    {
        $stat = $zip->statName($name);
        if ($stat === false) {
            throw new RuntimeException("ไม่พบ {$name} ในไฟล์");
        }
        if ($stat['size'] > self::MAX_XML_BYTES) {
            throw new RuntimeException('ไฟล์ใหญ่เกินกว่าที่ระบบรับได้');
        }

        return (string) $zip->getFromName($name);
    }

    /** หาแผ่นงานชื่อ $prefer (เช่น COMPUTER) ถ้าไม่มีใช้แผ่นแรก */
    private static function sheetPath(ZipArchive $zip, ?string $prefer): string
    {
        $wb = simplexml_load_string(self::entry($zip, 'xl/workbook.xml'), 'SimpleXMLElement', LIBXML_NONET);
        $rels = simplexml_load_string(self::entry($zip, 'xl/_rels/workbook.xml.rels'), 'SimpleXMLElement', LIBXML_NONET);
        if (!$wb || !$rels) {
            throw new RuntimeException('อ่านโครงสร้างไฟล์ .xlsx ไม่ได้');
        }

        $targets = [];
        foreach ($rels->Relationship as $rel) {
            $targets[(string) $rel['Id']] = (string) $rel['Target'];
        }

        $chosen = null;
        foreach ($wb->sheets->sheet as $sheet) {
            $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $chosen ??= $rid; // แผ่นแรก
            if ($prefer !== null && mb_strtolower(trim((string) $sheet['name'])) === mb_strtolower($prefer)) {
                $chosen = $rid;
                break;
            }
        }
        $target = $targets[$chosen] ?? null;
        if ($target === null) {
            throw new RuntimeException('ไม่พบแผ่นงานในไฟล์');
        }

        return str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . $target;
    }

    /** @return string[] */
    private static function sharedStrings(ZipArchive $zip): array
    {
        if ($zip->statName('xl/sharedStrings.xml') === false) {
            return [];
        }
        $reader = new XMLReader();
        $reader->XML(self::entry($zip, 'xl/sharedStrings.xml'), null, LIBXML_NONET);
        $strings = [];
        $ok = $reader->read();
        while ($ok) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                $node = $reader->expand();
                $text = '';
                foreach ($node->getElementsByTagName('t') as $t) {
                    // ข้าม phonetic run (rPh) ที่ Excel ใส่มากับข้อความ
                    if ($t->parentNode && $t->parentNode->localName === 'rPh') {
                        continue;
                    }
                    $text .= $t->textContent;
                }
                $strings[] = $text;
                $ok = $reader->next(); // ไปพี่น้องถัดไปเลย ไม่ read() ซ้ำ (ไม่งั้นจะข้ามไป 1 รายการ)
                continue;
            }
            $ok = $reader->read();
        }
        $reader->close();

        return $strings;
    }

    /** @return array<int, array<int, string|null>> */
    private static function sheetRows(string $xml, array $shared): array
    {
        $reader = new XMLReader();
        $reader->XML($xml, null, LIBXML_NONET);
        $rows = [];
        $current = null;
        $rowIndex = -1;

        $ok = $reader->read();
        while ($ok) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'row') {
                $rowIndex = ((int) $reader->getAttribute('r') ?: $rowIndex + 2) - 1;
                $rows[$rowIndex] = [];
                $current = &$rows[$rowIndex];
                if (count($rows) > self::MAX_ROWS) {
                    throw new RuntimeException('ไฟล์มีมากกว่า ' . self::MAX_ROWS . ' แถว');
                }
            } elseif ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'c' && $current !== null) {
                $ref = (string) $reader->getAttribute('r');
                $type = (string) $reader->getAttribute('t');
                $node = $reader->expand();
                $value = null;
                if ($type === 'inlineStr') {
                    $value = $node->getElementsByTagName('t')->item(0)?->textContent;
                } else {
                    $v = $node->getElementsByTagName('v')->item(0)?->textContent;
                    if ($v !== null) {
                        $value = $type === 's' ? ($shared[(int) $v] ?? null) : $v;
                    }
                }
                $col = self::columnIndex($ref, count($current));
                $current[$col] = ($value === null || $value === '') ? null : $value;
                $ok = $reader->next();
                continue;
            }
            $ok = $reader->read();
        }
        unset($current);
        $reader->close();

        // เติมคอลัมน์ที่ว่างให้ต่อเนื่อง และเรียงแถวตามเลขแถวจริง
        ksort($rows);
        $out = [];
        foreach ($rows as $k => $r) {
            $max = $r ? max(array_keys($r)) : -1;
            $line = [];
            for ($i = 0; $i <= $max; $i++) {
                $line[] = $r[$i] ?? null;
            }
            $out[$k + 1] = $line;
        }

        return $out;
    }

    private static function columnIndex(string $ref, int $fallback): int
    {
        if (!preg_match('/^([A-Z]+)/', $ref, $m)) {
            return $fallback;
        }
        $n = 0;
        foreach (str_split($m[1]) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }
}
