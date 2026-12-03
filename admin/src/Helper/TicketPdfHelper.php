<?php
/**
 * @package     FlexExt.Tickets
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace FlexExt\Component\Eventtickets\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

class TicketPdfHelper
{
    public static function loadRequestedLang(string $extName, string $forceLang = ''): void
    {
        $app  = Factory::getApplication();
        $lang = $app->getLanguage();
        $req  = $forceLang !== '' ? $forceLang : strtolower(substr((string) $app->getInput()->getCmd('flx_lang', ''), 0, 2));
        $tag  = $lang->getTag();
        if ($req === 'pl') {
            $tag = 'pl-PL';
        } elseif ($req === 'en') {
            $tag = 'en-GB';
        }
        $lang->load($extName, JPATH_SITE . '/components/' . $extName, $tag, true);
        $lang->load($extName, JPATH_ADMINISTRATOR . '/components/' . $extName, $tag, true);
    }

    public static function readableTextColor(string $hexBg): string
    {
        $hex = preg_replace('/[^0-9A-Fa-f]/', '', $hexBg);
        if (strlen((string) $hex) !== 6) {
            return '#ffffff';
        }
        $r = hexdec(substr($hex, 0, 2)) / 255.0;
        $g = hexdec(substr($hex, 2, 2)) / 255.0;
        $b = hexdec(substr($hex, 4, 2)) / 255.0;
        $lin = static function (float $c): float {
            return $c <= 0.03928 ? ($c / 12.92) : pow(($c + 0.055) / 1.055, 2.4);
        };
        $lum = 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
        return $lum > 0.179 ? '#0f172a' : '#ffffff';
    }

    public static function pdfLabels(): array
    {
        return [
            'pdf_official_pass'    => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_OFFICIAL_PASS'),
            'pdf_date_time'        => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_DATE_TIME'),
            'pdf_doors_open'       => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_DOORS_OPEN'),
            'pdf_venue'            => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_VENUE'),
            'pdf_attendee'         => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_ATTENDEE'),
            'pdf_tier_seat'        => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_TIER_SEAT'),
            'pdf_seat'             => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_SEAT'),
            'pdf_status_confirmed' => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_STATUS_CONFIRMED'),
            'pdf_status_used'      => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_STATUS_USED'),
            'pdf_status_pending'   => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_STATUS_PENDING'),
            'pdf_order_ref'        => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_ORDER_REF'),
            'pdf_scan_gate'        => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_SCAN_GATE'),
            'pdf_cut_line'         => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_CUT_LINE'),
            'pdf_security_line'    => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_SECURITY_LINE'),
            'pdf_free_pass'        => Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_FREE_PASS'),
        ];
    }

    public static function encodeMatrix(string $text): array
    {
        $bytes = array_values(unpack('C*', $text));
        $len   = count($bytes);
        $specs = [
            1 => [16, 10, 1, []],
            2 => [28, 16, 1, [6, 18]],
            3 => [44, 26, 1, [6, 22]],
            4 => [32, 18, 2, [6, 26]],
            5 => [43, 24, 2, [6, 30]],
            6 => [27, 16, 4, [6, 34]],
        ];
        $ver = 0;
        foreach ($specs as $v => $sp) {
            if ($len <= ($sp[0] * $sp[2] - 2)) {
                $ver = $v;
                break;
            }
        }
        if ($ver === 0) {
            $bytes = array_slice($bytes, 0, 106);
            $len   = count($bytes);
            $ver   = 6;
        }
        [$dataPerBlock, $ecPerBlock, $numBlocks, $align] = $specs[$ver];
        $totalData = $dataPerBlock * $numBlocks;

        $bits = [0, 1, 0, 0];
        for ($i = 7; $i >= 0; $i--) {
            $bits[] = ($len >> $i) & 1;
        }
        foreach ($bytes as $b) {
            for ($i = 7; $i >= 0; $i--) {
                $bits[] = ($b >> $i) & 1;
            }
        }
        $maxBits = $totalData * 8;
        for ($i = 0; $i < 4 && count($bits) < $maxBits; $i++) {
            $bits[] = 0;
        }
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }
        $dataCw   = [];
        $bitCount = count($bits);
        for ($i = 0; $i < $bitCount; $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $dataCw[] = $val;
        }
        $pads = [236, 17];
        $pIdx = 0;
        while (count($dataCw) < $totalData) {
            $dataCw[] = $pads[$pIdx % 2];
            $pIdx++;
        }

        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x   = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i]       = $x;
            $exp[$i + 255] = $x;
            $log[$x]       = $i;
            $x           <<= 1;
            if ($x & 256) {
                $x ^= 285;
            }
        }
        $gen = [1];
        for ($i = 0; $i < $ecPerBlock; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $gCt  = count($gen);
            for ($j = 0; $j < $gCt; $j++) {
                $next[$j] ^= $gen[$j];
                if ($gen[$j] !== 0) {
                    $next[$j + 1] ^= $exp[$log[$gen[$j]] + $i];
                }
            }
            $gen = $next;
        }

        $dataBlocks = [];
        $ecBlocks   = [];
        for ($b = 0; $b < $numBlocks; $b++) {
            $block        = array_slice($dataCw, $b * $dataPerBlock, $dataPerBlock);
            $dataBlocks[] = $block;
            $rem          = array_fill(0, $ecPerBlock, 0);
            foreach ($block as $d) {
                $factor = $d ^ array_shift($rem);
                $rem[]  = 0;
                if ($factor !== 0) {
                    for ($j = 0; $j < $ecPerBlock; $j++) {
                        if ($gen[$j + 1] !== 0) {
                            $rem[$j] ^= $exp[$log[$gen[$j + 1]] + $log[$factor]];
                        }
                    }
                }
            }
            $ecBlocks[] = $rem;
        }

        $finalCw = [];
        for ($i = 0; $i < $dataPerBlock; $i++) {
            for ($b = 0; $b < $numBlocks; $b++) {
                $finalCw[] = $dataBlocks[$b][$i];
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            for ($b = 0; $b < $numBlocks; $b++) {
                $finalCw[] = $ecBlocks[$b][$i];
            }
        }

        $size = 17 + 4 * $ver;
        $mat  = array_fill(0, $size, array_fill(0, $size, 0));
        $resv = array_fill(0, $size, array_fill(0, $size, false));

        $placeFinder = static function (int $row, int $col) use (&$mat, &$resv, $size): void {
            for ($r = -1; $r <= 7; $r++) {
                for ($c = -1; $c <= 7; $c++) {
                    $rr = $row + $r;
                    $cc = $col + $c;
                    if ($rr < 0 || $rr >= $size || $cc < 0 || $cc >= $size) {
                        continue;
                    }
                    $inOuter       = ($r >= 0 && $r <= 6 && $c >= 0 && $c <= 6);
                    $inRing        = ($r === 0 || $r === 6 || $c === 0 || $c === 6);
                    $inCore        = ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);
                    $mat[$rr][$cc] = ($inOuter && ($inRing || $inCore)) ? 1 : 0;
                    $resv[$rr][$cc] = true;
                }
            }
        };
        $placeFinder(0, 0);
        $placeFinder(0, $size - 7);
        $placeFinder($size - 7, 0);

        $aCount = count($align);
        for ($i = 0; $i < $aCount; $i++) {
            for ($j = 0; $j < $aCount; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $aCount - 1) || ($i === $aCount - 1 && $j === 0)) {
                    continue;
                }
                $cr = $align[$i];
                $cc = $align[$j];
                for ($r = -2; $r <= 2; $r++) {
                    for ($c = -2; $c <= 2; $c++) {
                        $mat[$cr + $r][$cc + $c]  = ($r === -2 || $r === 2 || $c === -2 || $c === 2 || ($r === 0 && $c === 0)) ? 1 : 0;
                        $resv[$cr + $r][$cc + $c] = true;
                    }
                }
            }
        }

        for ($i = 8; $i < $size - 8; $i++) {
            if (!$resv[6][$i]) {
                $mat[6][$i]  = ($i % 2 === 0) ? 1 : 0;
                $resv[6][$i] = true;
            }
            if (!$resv[$i][6]) {
                $mat[$i][6]  = ($i % 2 === 0) ? 1 : 0;
                $resv[$i][6] = true;
            }
        }
        for ($i = 0; $i < 9; $i++) {
            if ($i < $size) {
                $resv[8][$i] = true;
                $resv[$i][8] = true;
            }
        }
        for ($i = 0; $i < 8; $i++) {
            $resv[8][$size - 1 - $i] = true;
            $resv[$size - 1 - $i][8] = true;
        }
        $mat[$size - 8][8]  = 1;
        $resv[$size - 8][8] = true;

        $streamBits = [];
        foreach ($finalCw as $cw) {
            for ($i = 7; $i >= 0; $i--) {
                $streamBits[] = ($cw >> $i) & 1;
            }
        }
        $bIdx   = 0;
        $bLen   = count($streamBits);
        $upward = true;
        for ($col = $size - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--;
            }
            for ($step = 0; $step < $size; $step++) {
                $row = $upward ? ($size - 1 - $step) : $step;
                for ($dx = 0; $dx < 2; $dx++) {
                    $c = $col - $dx;
                    if (!$resv[$row][$c]) {
                        $bit           = ($bIdx < $bLen) ? $streamBits[$bIdx++] : 0;
                        $mask          = (($row + $c) % 2 === 0) ? 1 : 0;
                        $mat[$row][$c] = $bit ^ $mask;
                    }
                }
            }
            $upward = !$upward;
        }

        $fmt = 21522;
        for ($i = 0; $i < 15; $i++) {
            $bit = ($fmt >> $i) & 1;
            if ($i < 6) {
                $mat[$i][8] = $bit;
            } elseif ($i === 6) {
                $mat[7][8] = $bit;
            } elseif ($i === 7) {
                $mat[8][8] = $bit;
            } elseif ($i === 8) {
                $mat[8][7] = $bit;
            } else {
                $mat[8][14 - $i] = $bit;
            }
            if ($i < 8) {
                $mat[8][$size - 1 - $i] = $bit;
            } else {
                $mat[$size - 15 + $i][8] = $bit;
            }
        }
        return $mat;
    }

    public static function renderSvg(string $text, int $pxSize = 200): string
    {
        $mat  = self::encodeMatrix($text);
        $n    = count($mat);
        $qz   = 4;
        $full = $n + $qz * 2;
        $path = '';
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($mat[$r][$c]) {
                    $x     = $c + $qz;
                    $y     = $r + $qz;
                    $path .= 'M' . $x . ',' . $y . 'h1v1h-1z';
                }
            }
        }
        $px = max(110, min(600, $pxSize));
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $full . ' ' . $full . '" width="' . $px . '" height="' . $px . '" shape-rendering="crispEdges" role="img" aria-label="Ticket QR Code">'
            . '<rect width="' . $full . '" height="' . $full . '" fill="#ffffff"/>'
            . '<path d="' . $path . '" fill="#0f172a"/></svg>';
    }

    public static function utf8ToCp1250(string $str): string
    {
        $str = html_entity_decode($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $str = str_replace(["\r", "\n", "\t"], ' ', $str);
        $str = (string) preg_replace('/\s+/u', ' ', trim($str));
        $map = [
            'ą' => chr(185), 'ć' => chr(230), 'ę' => chr(234), 'ł' => chr(179), 'ń' => chr(241),
            'ó' => chr(243), 'ś' => chr(156), 'ź' => chr(159), 'ż' => chr(191),
            'Ą' => chr(165), 'Ć' => chr(198), 'Ę' => chr(202), 'Ł' => chr(163), 'Ń' => chr(209),
            'Ó' => chr(211), 'Ś' => chr(140), 'Ź' => chr(143), 'Ż' => chr(175),
            'ä' => chr(228), 'ö' => chr(246), 'ü' => chr(252), 'ß' => chr(223),
            'Ä' => chr(196), 'Ö' => chr(214), 'Ü' => chr(220),
            'é' => chr(233), 'è' => chr(232), 'ê' => chr(234), 'á' => chr(225), 'à' => chr(224),
            'ú' => chr(250), 'ñ' => chr(241), 'ç' => chr(231),
            '€' => chr(128), '•' => chr(149), '–' => chr(150), '—' => chr(151),
            '„' => '"', '”' => '"', '“' => '"', '’' => "'", '‘' => "'",
            '→' => '->', '✂' => '*',
        ];
        $out   = strtr($str, $map);
        $clean = '';
        $len   = strlen($out);
        for ($i = 0; $i < $len; $i++) {
            $ord = ord($out[$i]);
            if ($ord >= 32 && $ord <= 255) {
                $clean .= $out[$i];
            }
        }
        return $clean;
    }

    public static function pdfEscapeCp(string $cp1250): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $cp1250);
    }

    public static function wrapTextCp(string $utf8, int $maxChars = 60, int $maxLines = 2): array
    {
        $cp = self::utf8ToCp1250($utf8);
        if ($cp === '') {
            return [''];
        }
        $wrapped = wordwrap($cp, max(12, $maxChars), "\n", true);
        $lines   = explode("\n", $wrapped);
        if (count($lines) > $maxLines) {
            $kept = array_slice($lines, 0, $maxLines);
            $rest = implode(' ', array_slice($lines, $maxLines - 1));
            if (strlen($rest) > $maxChars) {
                $rest = substr($rest, 0, max(4, $maxChars - 3)) . '...';
            }
            $kept[$maxLines - 1] = $rest;
            return $kept;
        }
        return $lines;
    }

    public static function prepareLogoRgb(string $logoPath, string $accentHex = '0F56B3'): ?array
    {
        if ($logoPath === '' || !is_file($logoPath) || !is_readable($logoPath) || !function_exists('imagecreatefromstring') || !function_exists('gzcompress')) {
            return null;
        }
        $fsize = filesize($logoPath);
        if (!$fsize || $fsize > 4194304) {
            return null;
        }
        $info = getimagesize($logoPath);
        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return null;
        }
        $raw = file_get_contents($logoPath);
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $src = imagecreatefromstring($raw);
        if (!$src) {
            return null;
        }
        $sw = imagesx($src);
        $sh = imagesy($src);
        if ($sw < 4 || $sh < 4) {
            imagedestroy($src);
            return null;
        }

        $maxW  = 208.0;
        $maxH  = 62.0;
        $scale = min($maxW / (float) $sw, $maxH / (float) $sh, 2.0);
        $dw    = max(8, (int) round($sw * $scale));
        $dh    = max(8, (int) round($sh * $scale));

        $hex = preg_replace('/[^0-9A-Fa-f]/', '', $accentHex);
        if (strlen((string) $hex) !== 6) {
            $hex = '0F56B3';
        }
        $bgR = hexdec(substr((string) $hex, 0, 2));
        $bgG = hexdec(substr((string) $hex, 2, 2));
        $bgB = hexdec(substr((string) $hex, 4, 2));

        $dst = imagecreatetruecolor($dw, $dh);
        imagealphablending($dst, true);
        $bg = imagecolorallocate($dst, $bgR, $bgG, $bgB);
        imagefilledrectangle($dst, 0, 0, $dw, $dh, $bg);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dw, $dh, $sw, $sh);
        imagedestroy($src);

        $rgbBytes = '';
        for ($y = 0; $y < $dh; $y++) {
            for ($x = 0; $x < $dw; $x++) {
                $c         = imagecolorat($dst, $x, $y);
                $rgbBytes .= chr(($c >> 16) & 255) . chr(($c >> 8) & 255) . chr($c & 255);
            }
        }
        imagedestroy($dst);

        return [
            'w'    => $dw,
            'h'    => $dh,
            'pt_w' => round($dw * 0.48, 2),
            'pt_h' => round($dh * 0.48, 2),
            'z'    => (string) gzcompress($rgbBytes, 6),
        ];
    }

    public static function renderSlotOps(array $ticket, int $slotIdx, array $labels, bool $cutLine = true, string $logoXobj = ''): string
    {
        $slotH   = 280.63;
        $slotTop = 841.89 - ($slotIdx * $slotH);
        $slotBot = $slotTop - $slotH;

        $cardX = 24.0;
        $cardW = 547.28;
        $cardH = 246.0;
        $cardY = round($slotBot + (($slotH - $cardH) / 2.0) + 2.0, 2);
        $hdrH  = 56.0;
        $hdrY  = round($cardY + $cardH - $hdrH, 2);
        $stubX = 424.0;

        $hex = preg_replace('/[^0-9A-Fa-f]/', '', (string) ($ticket['accent_color'] ?? '0F56B3'));
        if (strlen((string) $hex) !== 6) {
            $hex = '0F56B3';
        }
        $accentRgb = round(hexdec(substr((string) $hex, 0, 2)) / 255, 3) . ' '
            . round(hexdec(substr((string) $hex, 2, 2)) / 255, 3) . ' '
            . round(hexdec(substr((string) $hex, 4, 2)) / 255, 3);
        $hdrFgRgb = (self::readableTextColor((string) $hex) === '#0f172a') ? '0.059 0.090 0.165' : '1 1 1';

        $ops   = [];
        $ops[] = "0.980 0.986 0.994 rg {$cardX} {$cardY} {$cardW} {$cardH} re f";
        $ops[] = "1 1 1 rg {$stubX} {$cardY} " . round($cardX + $cardW - $stubX, 2) . " {$cardH} re f";
        $ops[] = "0.780 0.824 0.878 RG 0.9 w {$cardX} {$cardY} {$cardW} {$cardH} re S";
        $ops[] = "{$accentRgb} rg {$cardX} {$hdrY} {$cardW} {$hdrH} re f";

        $hasLogo = ($logoXobj !== '' && !empty($ticket['_logo_meta']['pt_w']) && !empty($ticket['_logo_meta']['pt_h']));
        if ($hasLogo) {
            $lw    = (float) $ticket['_logo_meta']['pt_w'];
            $lh    = (float) $ticket['_logo_meta']['pt_h'];
            $lx    = round($cardX + $cardW - $lw - 12.0, 2);
            $ly    = round($hdrY + ($hdrH - $lh) / 2.0, 2);
            $ops[] = "q {$lw} 0 0 {$lh} {$lx} {$ly} cm {$logoXobj} Do Q";
        }

        $org = trim((string) ($ticket['organizer'] ?? 'FlexExt Live'));
        $cat = trim((string) ($ticket['category'] ?? ''));
        $eye = strtoupper($org) . '  •  ' . ($labels['pdf_official_pass'] ?? 'OFFICIAL EVENT PASS');
        if ($cat !== '') {
            $eye .= '  •  ' . strtoupper($cat);
        }
        $eyeCp = substr(self::utf8ToCp1250($eye), 0, $hasLogo ? 68 : 96);
        $ops[] = "{$hdrFgRgb} rg";
        $ops[] = 'BT /F2 7.5 Tf ' . ($cardX + 14) . ' ' . round($hdrY + 42, 2) . ' Td (' . self::pdfEscapeCp($eyeCp) . ') Tj ET';

        $rawTitle = trim((string) ($ticket['event_title'] ?? 'Event Ticket'));
        $subTitle = trim((string) ($ticket['subtitle'] ?? ''));
        $subLimit = $hasLogo ? 44 : 58;
        if ($subTitle !== '' && strlen(self::utf8ToCp1250($rawTitle)) < $subLimit) {
            $rawTitle .= ' — ' . $subTitle;
        }
        $titleLen = strlen(self::utf8ToCp1250($rawTitle));
        $wShort   = $hasLogo ? 46 : 58;
        $wMed     = $hasLogo ? 55 : 70;
        $wWrap    = $hasLogo ? 61 : 76;
        if ($titleLen <= ($wShort - 2)) {
            $tFont  = $hasLogo ? 12.6 : 13.5;
            $tLines = self::wrapTextCp($rawTitle, $wShort, 1);
        } elseif ($titleLen <= ($wMed - 2)) {
            $tFont  = $hasLogo ? 11.0 : 11.6;
            $tLines = self::wrapTextCp($rawTitle, $wMed, 1);
        } else {
            $tFont  = $hasLogo ? 9.9 : 10.4;
            $tLines = self::wrapTextCp($rawTitle, $wWrap, 2);
        }
        if (count($tLines) === 1) {
            $ops[] = 'BT /F2 ' . $tFont . ' Tf ' . ($cardX + 14) . ' ' . round($hdrY + 16, 2) . ' Td (' . self::pdfEscapeCp($tLines[0]) . ') Tj ET';
        } else {
            $ops[] = 'BT /F2 ' . $tFont . ' Tf ' . ($cardX + 14) . ' ' . round($hdrY + 24, 2) . ' Td (' . self::pdfEscapeCp($tLines[0]) . ') Tj ET';
            $ops[] = 'BT /F2 ' . $tFont . ' Tf ' . ($cardX + 14) . ' ' . round($hdrY + 10, 2) . ' Td (' . self::pdfEscapeCp($tLines[1]) . ') Tj ET';
        }

        $col1X = $cardX + 14.0;
        $col2X = $cardX + 206.0;
        $r1Top = $hdrY - 16.0;

        $ops[] = '0.320 0.380 0.460 rg';
        $ops[] = 'BT /F2 7.2 Tf ' . $col1X . ' ' . $r1Top . ' Td (' . self::pdfEscapeCp(self::utf8ToCp1250($labels['pdf_date_time'] ?? 'DATE & TIME')) . ') Tj ET';
        $ops[] = 'BT /F2 7.2 Tf ' . $col2X . ' ' . $r1Top . ' Td (' . self::pdfEscapeCp(self::utf8ToCp1250($labels['pdf_venue'] ?? 'VENUE')) . ') Tj ET';

        $ops[]   = '0.059 0.090 0.165 rg';
        $dateStr = trim((string) ($ticket['event_date'] ?? ''));
        $doors   = trim((string) ($ticket['doors_open'] ?? ''));
        $ops[]   = 'BT /F2 9.8 Tf ' . $col1X . ' ' . ($r1Top - 13) . ' Td (' . self::pdfEscapeCp(self::wrapTextCp($dateStr, 34, 1)[0]) . ') Tj ET';
        if ($doors !== '') {
            $ops[] = '0.278 0.333 0.412 rg';
            $ops[] = 'BT /F1 8.0 Tf ' . $col1X . ' ' . ($r1Top - 24) . ' Td (' . self::pdfEscapeCp(self::wrapTextCp(($labels['pdf_doors_open'] ?? 'Doors:') . ' ' . $doors, 38, 1)[0]) . ') Tj ET';
        }

        $ops[]     = '0.059 0.090 0.165 rg';
        $venueName = trim((string) ($ticket['venue'] ?? ''));
        $venueAddr = trim((string) ($ticket['venue_address'] ?? ''));
        $ops[]     = 'BT /F2 9.2 Tf ' . $col2X . ' ' . ($r1Top - 13) . ' Td (' . self::pdfEscapeCp(self::wrapTextCp($venueName, 38, 1)[0]) . ') Tj ET';
        if ($venueAddr !== '') {
            $ops[] = '0.278 0.333 0.412 rg';
            $ops[] = 'BT /F1 7.5 Tf ' . $col2X . ' ' . ($r1Top - 24) . ' Td (' . self::pdfEscapeCp(self::wrapTextCp($venueAddr, 46, 1)[0]) . ') Tj ET';
        }

        $div1Y = $r1Top - 32.0;
        $ops[] = '0.870 0.900 0.935 RG 0.5 w ' . $col1X . ' ' . $div1Y . ' m ' . ($stubX - 14) . ' ' . $div1Y . ' l S';

        $r2Top = $div1Y - 11.0;
        $ops[] = '0.320 0.380 0.460 rg';
        $ops[] = 'BT /F2 7.0 Tf ' . $col1X . ' ' . $r2Top . ' Td (' . self::pdfEscapeCp(self::utf8ToCp1250($labels['pdf_attendee'] ?? 'ATTENDEE')) . ') Tj ET';
        $ops[] = 'BT /F2 7.0 Tf ' . $col2X . ' ' . $r2Top . ' Td (' . self::pdfEscapeCp(self::utf8ToCp1250($labels['pdf_tier_seat'] ?? 'TICKET TIER')) . ') Tj ET';

        $ops[]   = '0.059 0.090 0.165 rg';
        $attName = self::wrapTextCp((string) ($ticket['attendee_name'] ?? ''), 38, 1)[0];
        $ops[]   = 'BT /F2 9.5 Tf ' . $col1X . ' ' . ($r2Top - 12.5) . ' Td (' . self::pdfEscapeCp($attName) . ') Tj ET';

        $company = trim((string) ($ticket['company_name'] ?? ''));
        $vatNip  = trim((string) ($ticket['company_nip'] ?? ''));
        $attSub  = $company !== '' ? ($company . ($vatNip !== '' ? ' (' . $vatNip . ')' : '')) : (string) ($ticket['attendee_email'] ?? '');
        $ops[]   = '0.278 0.333 0.412 rg';
        $ops[]   = 'BT /F1 7.4 Tf ' . $col1X . ' ' . ($r2Top - 23.5) . ' Td (' . self::pdfEscapeCp(self::wrapTextCp($attSub, 46, 1)[0]) . ') Tj ET';

        $ops[]   = "{$accentRgb} rg";
        $tierStr = self::wrapTextCp((string) ($ticket['tier_name'] ?? 'Standard'), 42, 1)[0];
        $ops[]   = 'BT /F2 9.0 Tf ' . $col2X . ' ' . ($r2Top - 12.5) . ' Td (' . self::pdfEscapeCp($tierStr) . ') Tj ET';

        $sector    = trim((string) ($ticket['sector'] ?? ''));
        $seatId    = trim((string) ($ticket['seat_id'] ?? ''));
        $seatLabel = trim((string) ($ticket['seat_label'] ?? ''));
        $priceLbl  = trim((string) ($ticket['price_label'] ?? ''));
        if ($seatLabel !== '') {
            $tierSub = $seatLabel . '  •  ' . $priceLbl;
        } else {
            $tierSub = ($sector !== '' ? $sector . '  •  ' : '') . $priceLbl;
        }
        $ops[] = '0.059 0.090 0.165 rg';
        $ops[] = 'BT /F2 7.5 Tf ' . $col2X . ' ' . ($r2Top - 23.5) . ' Td (' . self::pdfEscapeCp(self::wrapTextCp($tierSub, 46, 1)[0]) . ') Tj ET';

        $r3Y       = $cardY + 44.0;
        $isChecked = !empty($ticket['checked_in_at']);
        if ($isChecked) {
            $badgeBg  = '0.996 0.886 0.886';
            $badgeFg  = '0.498 0.114 0.114';
            $badgeTxt = $labels['pdf_status_used'] ?? 'CHECKED IN';
        } else {
            $badgeBg  = '0.863 0.988 0.906';
            $badgeFg  = '0.078 0.325 0.176';
            $badgeTxt = $labels['pdf_status_confirmed'] ?? 'CONFIRMED PASS';
        }
        $ops[] = "{$badgeBg} rg {$col1X} {$r3Y} 132 17 re f";
        $ops[] = "{$badgeFg} rg";
        $ops[] = 'BT /F2 7.6 Tf ' . ($col1X + 7) . ' ' . ($r3Y + 5.0) . ' Td (' . self::pdfEscapeCp(self::utf8ToCp1250($badgeTxt)) . ') Tj ET';

        $ordX = $col1X + 142.0;
        if ($seatId !== '') {
            $seatBadgeTxt = ($labels['pdf_seat'] ?? 'SEAT:') . ' ' . $seatId;
            $ops[]        = '0.878 0.949 0.996 rg ' . ($col1X + 138) . " {$r3Y} 96 17 re f";
            $ops[]        = '0.047 0.290 0.431 rg';
            $ops[]        = 'BT /F2 7.8 Tf ' . ($col1X + 145) . ' ' . ($r3Y + 5.0) . ' Td (' . self::pdfEscapeCp(self::wrapTextCp($seatBadgeTxt, 18, 1)[0]) . ') Tj ET';
            $ordX         = $col1X + 242.0;
        }

        $orderRef = trim((string) ($ticket['order_ref'] ?? ''));
        if ($orderRef !== '') {
            $ops[] = '0.278 0.333 0.412 rg';
            $ops[] = 'BT /F1 7.6 Tf ' . $ordX . ' ' . ($r3Y + 5.0) . ' Td (' . self::pdfEscapeCp(self::utf8ToCp1250(($labels['pdf_order_ref'] ?? 'Order:') . ' ' . $orderRef)) . ') Tj ET';
        }

        $note = trim((string) ($ticket['ticket_note'] ?? ''));
        if ($note !== '') {
            $noteLines = self::wrapTextCp($note, 94, 2);
            $ops[]     = '0.200 0.255 0.333 rg';
            $ops[]     = 'BT /F1 7.1 Tf ' . $col1X . ' ' . ($cardY + 30) . ' Td (' . self::pdfEscapeCp($noteLines[0]) . ') Tj ET';
            if (isset($noteLines[1])) {
                $ops[] = 'BT /F1 7.1 Tf ' . $col1X . ' ' . ($cardY + 20.5) . ' Td (' . self::pdfEscapeCp($noteLines[1]) . ') Tj ET';
            }
        }

        $secLine = ($labels['pdf_security_line'] ?? 'HMAC-SHA256 Signed Pass • 1/3 A4') . '  •  ' . (string) ($ticket['site_host'] ?? '');
        $ops[]   = '0.420 0.475 0.545 rg';
        $ops[]   = 'BT /F1 6.8 Tf ' . $col1X . ' ' . ($cardY + 8.5) . ' Td (' . self::pdfEscapeCp(self::wrapTextCp($secLine, 96, 1)[0]) . ') Tj ET';

        $ops[] = '[3 3] 0 d 0.72 0.78 0.85 RG 0.9 w ' . $stubX . ' ' . ($cardY + 6) . ' m ' . $stubX . ' ' . ($hdrY - 4) . ' l S [] 0 d';

        $qrPayload = (string) ($ticket['qr_payload'] ?? 'FLXTKT1:DEMO:0000');
        $mat       = self::encodeMatrix($qrPayload);
        $n         = count($mat);
        $boxSz     = 114.0;
        $boxX      = round($stubX + (147.28 - $boxSz) / 2.0, 2);
        $boxY      = round($cardY + 62.0, 2);

        $ops[] = "1 1 1 rg {$boxX} {$boxY} {$boxSz} {$boxSz} re f";
        $ops[] = "0.82 0.86 0.91 RG 0.6 w {$boxX} {$boxY} {$boxSz} {$boxSz} re S";

        $qz    = 2;
        $full  = $n + $qz * 2;
        $cell  = $boxSz / $full;
        $ops[] = '0.059 0.090 0.165 rg';
        $rects = '';
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($mat[$r][$c]) {
                    $rx     = round($boxX + ($c + $qz) * $cell, 3);
                    $ry     = round($boxY + $boxSz - ($r + $qz + 1) * $cell, 3);
                    $rw     = round($cell + 0.08, 3);
                    $rh     = round($cell + 0.08, 3);
                    $rects .= "{$rx} {$ry} {$rw} {$rh} re ";
                }
            }
        }
        $ops[] = $rects . 'f';

        $codeStr = (string) ($ticket['ticket_code'] ?? '');
        $codeX   = max($stubX + 8, round($stubX + (147.28 - strlen($codeStr) * 5.6) / 2.0, 2));
        $ops[]   = '0.059 0.090 0.165 rg';
        $ops[]   = 'BT /F3 9.4 Tf ' . $codeX . ' ' . ($cardY + 44) . ' Td (' . self::pdfEscapeCp(self::utf8ToCp1250($codeStr)) . ') Tj ET';

        $scanHint = self::wrapTextCp($labels['pdf_scan_gate'] ?? 'Scan QR at gate', 28, 2);
        $ops[]    = '0.320 0.380 0.460 rg';
        $ops[]    = 'BT /F1 7.2 Tf ' . ($stubX + 14) . ' ' . ($cardY + 29) . ' Td (' . self::pdfEscapeCp($scanHint[0]) . ') Tj ET';
        if (isset($scanHint[1])) {
            $ops[] = 'BT /F1 7.2 Tf ' . ($stubX + 14) . ' ' . ($cardY + 19) . ' Td (' . self::pdfEscapeCp($scanHint[1]) . ') Tj ET';
        }

        if ($cutLine && $slotIdx < 2) {
            $cutY  = round($slotBot, 2);
            $ops[] = '[5 4] 0 d 0.74 0.79 0.85 RG 0.6 w 18 ' . $cutY . ' m 577 ' . $cutY . ' l S [] 0 d';
            $ops[] = '0.52 0.58 0.66 rg';
            $ops[] = 'BT /F1 6.8 Tf 26 ' . round($cutY + 3.0, 2) . ' Td (' . self::pdfEscapeCp(self::utf8ToCp1250('-- ' . ($labels['pdf_cut_line'] ?? 'Cut / fold line (1/3 A4 • 210x99 mm)'))) . ') Tj ET';
        }

        return implode("\n", $ops);
    }

    public static function assemblePdfDocument(array $pageStreams, array $logoXobjects = []): string
    {
        if (empty($pageStreams)) {
            $pageStreams = [''];
        }
        $objs    = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[6] = '<< /Type /Encoding /BaseEncoding /WinAnsiEncoding /Differences [ '
            . '128 /Euro 140 /Sacute 143 /Zacute 149 /bullet 150 /endash 151 /emdash '
            . '156 /sacute 159 /zacute 163 /Lslash 165 /Aogonek 175 /Zdotaccent '
            . '179 /lslash 185 /aogonek 191 /zdotaccent 198 /Cacute 202 /Eogonek '
            . '209 /Nacute 211 /Oacute 230 /cacute 234 /eogonek 241 /nacute 243 /oacute '
            . '] >>';

        $fontDir = JPATH_ROOT . '/media/com_flexext_event_tickets/fonts';
        $regTtf  = $fontDir . '/Montserrat-Regular.ttf';
        $boldTtf = $fontDir . '/Montserrat-Bold.ttf';

        $objs[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding 6 0 R >>';
        $nextId  = 7;

        if (is_readable($regTtf) && is_readable($boldTtf) && function_exists('gzcompress')) {
            $regRaw  = (string) file_get_contents($regTtf);
            $boldRaw = (string) file_get_contents($boldTtf);
            $regZ    = (string) gzcompress($regRaw, 6);
            $boldZ   = (string) gzcompress($boldRaw, 6);

            $wReg  = '262 260 373 696 615 829 669 202 329 329 386 575 212 382 212 335 662 361 568 564 661 566 609 589 638 609 212 212 575 575 575 567 1033 717 754 709 826 669 633 773 813 302 501 711 589 955 813 839 718 839 723 615 574 792 698 1111 656 635 651 318 335 318 576 500 600 590 678 563 678 604 339 685 676 269 274 598 269 1061 676 627 678 678 401 488 406 672 542 879 534 542 511 334 294 334 575 587 792 587 587 587 587 587 587 587 587 587 587 587 615 587 587 651 587 587 587 587 587 295 500 1000 587 587 587 587 488 587 587 511 262 260 563 594 700 717 294 490 600 809 401 477 575 587 809 651 419 575 430 279 600 678 632 252 600 590 414 477 1029 1029 1029 511 717 717 717 717 717 717 713 709 669 669 669 669 302 302 302 302 831 813 839 839 839 839 839 575 839 792 792 792 792 635 718 668 590 590 590 590 590 590 563 563 604 604 604 604 269 269 269 269 590 676 627 627 627 627 627 575 627 672 672 672 672 542 678 542';
            $wBold = '283 289 437 720 638 877 728 230 357 358 434 599 262 386 262 392 679 392 590 592 689 595 637 620 660 637 262 262 599 599 599 589 1035 766 765 724 826 671 639 771 808 328 541 740 604 955 808 844 732 844 735 638 618 788 746 1163 714 676 671 368 392 368 600 500 600 617 690 591 692 631 387 700 691 301 307 655 301 1049 691 655 690 690 431 531 435 687 598 937 595 598 543 391 309 391 599 587 811 587 587 587 587 587 587 587 587 587 587 587 638 587 587 671 587 587 587 587 587 358 500 1000 587 587 587 587 531 587 587 543 283 289 591 618 700 766 309 522 600 785 412 568 599 587 785 671 418 599 430 327 600 690 686 302 600 617 427 568 1044 1044 1044 543 766 766 766 766 766 766 724 724 671 671 671 671 328 328 328 328 839 808 844 844 844 844 844 599 844 788 788 788 788 676 732 693 617 617 617 617 617 617 591 591 631 631 631 631 301 301 301 301 614 691 655 655 655 655 655 599 655 687 687 687 687 598 690 598';

            $fdRegId  = $nextId++;
            $ffRegId  = $nextId++;
            $fdBoldId = $nextId++;
            $ffBoldId = $nextId++;

            $objs[3]        = "<< /Type /Font /Subtype /TrueType /BaseFont /Montserrat-Regular /FirstChar 32 /LastChar 255 /Widths [{$wReg}] /FontDescriptor {$fdRegId} 0 R /Encoding 6 0 R >>";
            $objs[$fdRegId] = "<< /Type /FontDescriptor /FontName /Montserrat-Regular /Flags 32 /FontBBox [-500 -300 1200 1000] /ItalicAngle 0 /Ascent 968 /Descent -251 /CapHeight 700 /StemV 80 /FontFile2 {$ffRegId} 0 R >>";
            $objs[$ffRegId] = '<< /Filter /FlateDecode /Length ' . strlen($regZ) . ' /Length1 ' . strlen($regRaw) . " >>\nstream\n" . $regZ . "\nendstream";

            $objs[4]         = "<< /Type /Font /Subtype /TrueType /BaseFont /Montserrat-Bold /FirstChar 32 /LastChar 255 /Widths [{$wBold}] /FontDescriptor {$fdBoldId} 0 R /Encoding 6 0 R >>";
            $objs[$fdBoldId] = "<< /Type /FontDescriptor /FontName /Montserrat-Bold /Flags 32 /FontBBox [-500 -300 1200 1000] /ItalicAngle 0 /Ascent 968 /Descent -251 /CapHeight 700 /StemV 120 /FontFile2 {$ffBoldId} 0 R >>";
            $objs[$ffBoldId] = '<< /Filter /FlateDecode /Length ' . strlen($boldZ) . ' /Length1 ' . strlen($boldRaw) . " >>\nstream\n" . $boldZ . "\nendstream";
        } else {
            $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding 6 0 R >>';
            $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding 6 0 R >>';
        }

        $xobjRefs = [];
        foreach ($logoXobjects as $xname => $meta) {
            if (empty($meta['z']) || empty($meta['w']) || empty($meta['h'])) {
                continue;
            }
            $imgId          = $nextId++;
            $wPx            = (int) $meta['w'];
            $hPx            = (int) $meta['h'];
            $zStr           = (string) $meta['z'];
            $objs[$imgId]   = "<< /Type /XObject /Subtype /Image /Width {$wPx} /Height {$hPx} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode /Length " . strlen($zStr) . " >>\nstream\n" . $zStr . "\nendstream";
            $xobjRefs[]     = '/' . preg_replace('/[^A-Za-z0-9_]/', '', (string) $xname) . ' ' . $imgId . ' 0 R';
        }
        $xobjDict = !empty($xobjRefs) ? (' /XObject << ' . implode(' ', $xobjRefs) . ' >>') : '';

        $pageKids = [];
        foreach ($pageStreams as $stream) {
            $pageId     = $nextId++;
            $contentId  = $nextId++;
            $pageKids[] = "{$pageId} 0 R";

            $objs[$pageId]    = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >>' . $xobjDict . ' >> /Contents ' . $contentId . ' 0 R >>';
            $objs[$contentId] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
        }

        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $pageKids) . '] /Count ' . count($pageKids) . ' >>';
        ksort($objs);

        $binHdr  = chr(226) . chr(227) . chr(207) . chr(211);
        $pdf     = "%PDF-1.4\n%" . $binHdr . "\n";
        $offsets = [];
        foreach ($objs as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf         .= "{$id} 0 obj\n{$body}\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $count   = count($objs) + 1;
        $pdf    .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";
        return $pdf;
    }

    public static function generatePdf(array $ticket, array $labels = []): string
    {
        if (empty($labels)) {
            $labels = self::pdfLabels();
        }
        $showCut = !isset($ticket['show_cut_line']) || !empty($ticket['show_cut_line']);
        $stream  = self::renderSlotOps($ticket, 0, $labels, $showCut, '');
        return self::assemblePdfDocument([$stream], []);
    }

    public static function generateIcs(array $event): string
    {
        $tsRaw = isset($event['event_date']) ? strtotime((string) $event['event_date']) : false;
        $start = $tsRaw ? gmdate('Ymd\THis\Z', $tsRaw) : gmdate('Ymd\THis\Z', time() + 86400 * 7);
        $end   = $tsRaw ? gmdate('Ymd\THis\Z', $tsRaw + 10800) : gmdate('Ymd\THis\Z', time() + 86400 * 7 + 10800);
        $now   = gmdate('Ymd\THis\Z');
        $uid   = md5((string) ($event['ticket_code'] ?? 'evt') . $start) . '@flexext-joomla-tickets';
        $esc   = static function (string $s): string {
            return str_replace(['\\', ';', ',', "\r", "\n"], ['\\\\', '\;', '\,', '', '\n'], $s);
        };
        $loc   = trim((string) ($event['venue'] ?? '') . (!empty($event['venue_address']) ? ', ' . $event['venue_address'] : ''));
        $seatDesc = !empty($event['seat_label']) ? (' | Seat: ' . (string) $event['seat_label']) : '';
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//FlexExt Event Tickets//EN',
            'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            'UID:' . $uid,
            'DTSTAMP:' . $now,
            'DTSTART:' . $start,
            'DTEND:' . $end,
            'SUMMARY:' . $esc((string) ($event['event_title'] ?? 'Event Pass')),
            'LOCATION:' . $esc($loc),
            'DESCRIPTION:' . $esc('Ticket Code: ' . (string) ($event['ticket_code'] ?? '') . ' | Tier: ' . (string) ($event['tier_name'] ?? '') . $seatDesc),
            'END:VEVENT',
            'END:VCALENDAR',
        ];
        return implode("\r\n", $lines) . "\r\n";
    }
}
