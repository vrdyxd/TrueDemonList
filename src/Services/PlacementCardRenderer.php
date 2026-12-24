<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Security;
use Throwable;

/**
 * Pure-PHP GD 3-Card Placement Screenshot Renderer (Site Card Design):
 * Renders 3 stacked level cards — [rank-1 above], [placed/moved level centered & highlighted], [rank+1 below] —
 * with real 16:9 level thumbnails, TTF typography (UTF-8 / Cyrillic), tags, and right-aligned scores
 * into a crisp PNG file in storage/cache/ for instant Telegram autoposting (no external services required).
 */
final class PlacementCardRenderer
{
    /**
     * @param list<array<string, mixed>> $cards Up to 3 level rows ordered top-to-bottom (placed/moved level highlighted)
     * @return string|null Absolute path to generated PNG file, or null if GD is unavailable
     */
    public static function renderThreeCardPng(array $cards, int $highlightPosition): ?string
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagepng') || $cards === []) {
            return null;
        }

        try {
            $W = 1040;
            $pad = 18;
            $cardH = 134;
            $gap = 14;
            $count = count($cards);
            $H = $pad * 2 + $count * $cardH + max(0, $count - 1) * $gap;

            $im = @imagecreatetruecolor($W, $H);
            if ($im === false) {
                return null;
            }
            imagealphablending($im, true);
            imagesavealpha($im, true);

            // Site palette from SITE_CONFIG / variables.css
            [$accR, $accG, $accB] = self::hexToRgb((string) Config::get('list.colors.accent', '#6366f1'), [99, 102, 241]);
            [$acc2R, $acc2G, $acc2B] = self::hexToRgb((string) Config::get('list.colors.accent_secondary', '#22d3ee'), [34, 211, 238]);
            [$accHR, $accHG, $accHB] = self::hexToRgb((string) Config::get('list.colors.accent_hover', '#818cf8'), [129, 140, 248]);

            // Canvas background (#0b0f1a)
            $bg = imagecolorallocate($im, 11, 15, 26);
            imagefilledrectangle($im, 0, 0, $W, $H, $bg);

            // Subtle top-left and bottom-right ambient accent glow matching site background
            self::drawSoftGlow($im, 160, 70, 280, $accR, $accG, $accB, 28);
            self::drawSoftGlow($im, $W - 140, $H - 60, 260, $acc2R, $acc2G, $acc2B, 22);

            // Card colors
            $cardFill = imagecolorallocate($im, 19, 27, 46);       // --card-bg (#131b2e)
            $cardHi = imagecolorallocate(
                $im,
                min(255, (int) round(19 * 0.86 + $accR * 0.14)),
                min(255, (int) round(27 * 0.86 + $accG * 0.14)),
                min(255, (int) round(46 * 0.86 + $accB * 0.14))
            );
            $borderDim = imagecolorallocatealpha($im, 148, 163, 184, 96);
            $borderHi = imagecolorallocate($im, $accR, $accG, $accB);
            $accentCol = imagecolorallocate($im, $accR, $accG, $accB);
            $accentHoverCol = imagecolorallocate($im, $accHR, $accHG, $accHB);
            $verifierCol = imagecolorallocate($im, 52, 211, 153);  // crisp emerald like reference + readable on dark
            $textWhite = imagecolorallocate($im, 241, 245, 249);   // --text (#f1f5f9)
            $textMuted = imagecolorallocate($im, 148, 163, 184);   // --text-muted (#94a3b8)
            $textSubtle = imagecolorallocate($im, 100, 116, 139);  // --text-subtle (#64748b)
            $pillBg = imagecolorallocatealpha($im, 15, 23, 42, 30);
            $pillBorder = imagecolorallocatealpha($im, 148, 163, 184, 92);
            $tagBg = imagecolorallocate($im, 28, 39, 64);
            $thumbBorder = imagecolorallocatealpha($im, 255, 255, 255, 96);

            $goldCol = imagecolorallocate($im, 251, 191, 36);
            $silverCol = imagecolorallocate($im, 226, 232, 240);
            $bronzeCol = imagecolorallocate($im, 251, 146, 60);

            [$fontBold, $fontReg] = self::resolveFonts();

            $y = $pad;
            foreach (array_values($cards) as $lv) {
                $pos = (int) ($lv['position'] ?? 0);
                $isHi = $pos === $highlightPosition;

                $x0 = $pad;
                $x1 = $W - $pad;
                $y0 = $y;
                $y1 = $y + $cardH;
                $cardW = $x1 - $x0;

                // Subtle accent halo behind the highlighted center card
                if ($isHi) {
                    $halo = imagecolorallocatealpha($im, $accR, $accG, $accB, 104);
                    self::fillRoundedRect($im, $x0 - 2, $y0 - 2, $cardW + 4, $cardH + 4, 20, $halo);
                }

                // Main rounded card body
                self::fillRoundedRect($im, $x0, $y0, $cardW, $cardH, 18, $isHi ? $cardHi : $cardFill);

                // Optional faint background banner on the right body area (matching site .dll-level-banner)
                $bannerUrl = trim((string) ($lv['banner_url'] ?? ''));
                if ($bannerUrl !== '') {
                    $bannerIm = self::fetchRemoteOrLocalImage($bannerUrl);
                    if ($bannerIm !== null) {
                        self::drawFaintBannerOverlay($im, $bannerIm, $x0 + 216, $y0 + 2, $cardW - 218, $cardH - 4, $isHi ? $cardHi : $cardFill);
                        imagedestroy($bannerIm);
                    }
                }

                // Left 16:9 level preview thumbnail (204x114 inside 10px card padding)
                $tPad = 10;
                $tX = $x0 + $tPad;
                $tY = $y0 + $tPad;
                $tW = 204;
                $tH = $cardH - $tPad * 2; // 114px (~16:9)

                $thumbIm = self::loadLevelThumbnail($lv);
                if ($thumbIm !== null) {
                    self::drawRoundedImageCover($im, $thumbIm, $tX, $tY, $tW, $tH, 12);
                    imagedestroy($thumbIm);
                } else {
                    self::drawFallbackThumbnail($im, $tX, $tY, $tW, $tH, 12, $pos, $isHi ? $accR : 30, $isHi ? $accG : 41, $isHi ? $accB : 69, $fontBold, $textWhite);
                }
                self::strokeRoundedRect($im, $tX, $tY, $tW, $tH, 12, $thumbBorder);

                // Right score block coordinates (reserved width 200px on right)
                $scoreRightX = $x1 - 24;
                $scoreColLeftX = $x1 - 218;

                // Center info block coordinates
                $tx = $tX + $tW + 22;
                $infoMaxW = max(180, $scoreColLeftX - $tx - 16);

                // Row 1: #Rank + Level Title + optional Level ID chip
                $rankText = '#' . $pos;
                $rankColor = match ($pos) {
                    1 => $goldCol,
                    2 => $silverCol,
                    3 => $bronzeCol,
                    default => $isHi ? $accentHoverCol : $accentCol,
                };

                $nameRaw = trim((string) ($lv['name'] ?? 'Level'));
                $lid = trim((string) ($lv['level_id'] ?? ''));

                if ($fontBold !== null) {
                    $rankSize = 18.5;
                    $titleSize = 18.5;
                    $row1Y = $y0 + 44;

                    $rankW = self::ttfWidth($rankText, $fontBold, $rankSize);
                    imagettftext($im, $rankSize, 0, $tx, $row1Y, $rankColor, $fontBold, $rankText);

                    $titleX = $tx + $rankW + 10;
                    $idChipW = 0;
                    if ($lid !== '') {
                        $idChipW = self::ttfWidth($lid, $fontReg ?? $fontBold, 10.5) + 28;
                    }
                    $availForTitle = max(100, $infoMaxW - ($rankW + 10) - ($idChipW > 0 ? $idChipW + 12 : 0));
                    $titleFit = self::truncateTtf($nameRaw, $fontBold, $titleSize, $availForTitle);
                    imagettftext($im, $titleSize, 0, $titleX, $row1Y, $textWhite, $fontBold, $titleFit);

                    if ($lid !== '') {
                        $titleActualW = self::ttfWidth($titleFit, $fontBold, $titleSize);
                        $chipX = $titleX + $titleActualW + 12;
                        $chipW = self::ttfWidth($lid, $fontReg ?? $fontBold, 10.5) + 20;
                        if ($chipX + $chipW < $scoreColLeftX - 10) {
                            self::fillRoundedRect($im, $chipX, $y0 + 23, $chipW, 24, 7, $pillBg);
                            self::strokeRoundedRect($im, $chipX, $y0 + 23, $chipW, 24, 7, $pillBorder);
                            imagettftext($im, 10.5, 0, $chipX + 10, $y0 + 39, $textMuted, $fontReg ?? $fontBold, $lid);
                        }
                    }

                    // Row 2: Creators / Publisher · Verifier (green highlight) · Victors
                    $row2Y = $y0 + 73;
                    $curX = $tx;
                    $subSize = 12.0;
                    $fontSub = $fontReg ?? $fontBold;
                    $creatorsStr = self::formatCreators($lv);
                    $verifierStr = trim((string) ($lv['verifier'] ?? ''));
                    $victors = isset($lv['victor_count']) ? (int) $lv['victor_count'] : null;

                    if ($creatorsStr !== '') {
                        $cFit = self::truncateTtf($creatorsStr, $fontSub, $subSize, (int) round($infoMaxW * 0.45));
                        imagettftext($im, $subSize, 0, $curX, $row2Y, $textMuted, $fontSub, $cFit);
                        $curX += self::ttfWidth($cFit, $fontSub, $subSize);
                    }
                    if ($verifierStr !== '') {
                        if ($curX > $tx) {
                            $sep = '  ·  ';
                            imagettftext($im, $subSize, 0, $curX, $row2Y, $textSubtle, $fontSub, $sep);
                            $curX += self::ttfWidth($sep, $fontSub, $subSize);
                        }
                        $rem = max(60, $tx + $infoMaxW - $curX - ($victors !== null ? 96 : 0));
                        $vFit = self::truncateTtf($verifierStr, $fontBold, $subSize, $rem);
                        imagettftext($im, $subSize, 0, $curX, $row2Y, $verifierCol, $fontBold, $vFit);
                        $curX += self::ttfWidth($vFit, $fontBold, $subSize);
                    }
                    if ($victors !== null && ($tx + $infoMaxW - $curX) > 78) {
                        $sep = $curX > $tx ? '  ·  ' : '';
                        $vTxt = $sep . 'Victors: ' . $victors;
                        imagettftext($im, $subSize, 0, $curX, $row2Y, $textMuted, $fontSub, $vTxt);
                    }

                    // Row 3: Compact Tag Pills (matching site .dll-level-tags)
                    $tags = array_slice((array) ($lv['tags'] ?? []), 0, 5);
                    $tagX = $tx;
                    $tagY = $y0 + 91;
                    $tagH = 26;
                    foreach ($tags as $tg) {
                        $tName = is_array($tg) ? trim((string) ($tg['name'] ?? '')) : trim((string) $tg);
                        $tHex = is_array($tg) ? (string) ($tg['color'] ?? '') : '';
                        if ($tName === '') continue;
                        $tw = self::ttfWidth($tName, $fontSub, 10.0) + ($tHex !== '' ? 28 : 20);
                        if ($tagX + $tw > $tx + $infoMaxW) break;
                        self::fillRoundedRect($im, $tagX, $tagY, $tw, $tagH, 13, $tagBg);
                        self::strokeRoundedRect($im, $tagX, $tagY, $tw, $tagH, 13, $pillBorder);
                        $labelX = $tagX + 10;
                        if ($tHex !== '') {
                            [$dr, $dg, $db] = self::hexToRgb($tHex, [$accR, $accG, $accB]);
                            $dotCol = imagecolorallocate($im, $dr, $dg, $db);
                            imagefilledellipse($im, $tagX + 12, $tagY + 13, 7, 7, $dotCol);
                            $labelX = $tagX + 20;
                        }
                        imagettftext($im, 10.0, 0, $labelX, $tagY + 17, $textMuted, $fontSub, $tName);
                        $tagX += $tw + 7;
                    }

                    // Right Score Block (right-aligned like .dll-level-aside)
                    $scoreFullVal = (float) ($lv['score_full'] ?? ScoringService::fullScore($pos));
                    $scoreFullStr = number_format($scoreFullVal, 2) . ' pts';
                    $sFullW = self::ttfWidth($scoreFullStr, $fontBold, 17.5);
                    imagettftext(
                        $im,
                        17.5,
                        0,
                        $scoreRightX - $sFullW,
                        $y0 + 58,
                        $isHi ? $accentHoverCol : $textWhite,
                        $fontBold,
                        $scoreFullStr
                    );

                    $req = (int) ($lv['requirement'] ?? 100);
                    $listPts = array_key_exists('score_list_percent', $lv)
                        ? ($lv['score_list_percent'] !== null ? (float) $lv['score_list_percent'] : null)
                        : ScoringService::listPercentScore($pos);
                    $subScore = $listPts !== null
                        ? sprintf('%d%%+: %.2f pts', $req, $listPts)
                        : '100% only';
                    $sSubW = self::ttfWidth($subScore, $fontSub, 11.5);
                    imagettftext($im, 11.5, 0, $scoreRightX - $sSubW, $y0 + 84, $textMuted, $fontSub, $subScore);
                } else {
                    // Graceful GD bitmap fallback if FreeType / TTF is missing
                    $safeName = self::asciiSafe($nameRaw);
                    imagestring($im, 5, $tx, $y0 + 24, $rankText . ' ' . substr($safeName, 0, 38), $textWhite);
                    $sub = self::asciiSafe(trim(self::formatCreators($lv) . (!empty($lv['verifier']) ? ' | ' . $lv['verifier'] : '')));
                    imagestring($im, 3, $tx, $y0 + 56, substr($sub, 0, 62), $textMuted);
                    $scoreFullStr = number_format((float) ($lv['score_full'] ?? ScoringService::fullScore($pos)), 2) . ' pts';
                    imagestring($im, 5, $scoreRightX - strlen($scoreFullStr) * 9, $y0 + 38, $scoreFullStr, $isHi ? $accentHoverCol : $textWhite);
                    $req = (int) ($lv['requirement'] ?? 100);
                    $listPts = ScoringService::listPercentScore($pos);
                    $subScore = $listPts !== null ? sprintf('%d%%+: %.2f pts', $req, $listPts) : '100% only';
                    imagestring($im, 3, $scoreRightX - strlen($subScore) * 7, $y0 + 66, $subScore, $textMuted);
                }

                // Crisp card border (2px brand accent on highlighted middle card, 1px subtle border on neighbors)
                self::strokeRoundedRect($im, $x0, $y0, $cardW, $cardH, 18, $isHi ? $borderHi : $borderDim);
                if ($isHi) {
                    self::strokeRoundedRect($im, $x0 + 1, $y0 + 1, $cardW - 2, $cardH - 2, 17, $borderHi);
                }

                $y += $cardH + $gap;
            }

            $dir = Config::rootPath('storage/cache');
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $file = $dir . '/announce_' . $highlightPosition . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.png';
            if (@imagepng($im, $file, 6)) {
                imagedestroy($im);
                return $file;
            }
            imagedestroy($im);
            return null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Load real level thumbnail (custom thumbnail_url -> YouTube mqdefault/hqdefault -> banner_url).
     *
     * @param array<string, mixed> $lv
     * @return \GdImage|null
     */
    private static function loadLevelThumbnail(array $lv): ?\GdImage
    {
        $candidates = [];
        $thumb = trim((string) ($lv['thumbnail_url'] ?? ''));
        if ($thumb !== '') {
            $candidates[] = $thumb;
        }
        $ytId = trim((string) ($lv['youtube_id'] ?? ''));
        if ($ytId === '' && !empty($lv['video_url'])) {
            $ytId = (string) (Security::extractYouTubeId((string) $lv['video_url']) ?? '');
        }
        if ($ytId !== '') {
            // mqdefault is native 16:9 (320x180, no black letterbox bars); hqdefault as backup
            $candidates[] = 'https://i.ytimg.com/vi/' . $ytId . '/mqdefault.jpg';
            $candidates[] = 'https://i.ytimg.com/vi/' . $ytId . '/hqdefault.jpg';
        }
        $banner = trim((string) ($lv['banner_url'] ?? ''));
        if ($banner !== '') {
            $candidates[] = $banner;
        }

        foreach (array_unique($candidates) as $url) {
            $img = self::fetchRemoteOrLocalImage($url);
            if ($img !== null) {
                return $img;
            }
        }
        return null;
    }

    private static function fetchRemoteOrLocalImage(string $src): ?\GdImage
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }
        $src = trim($src);
        if ($src === '' || str_starts_with($src, 'data:')) {
            return null;
        }

        $bytes = null;
        if (preg_match('#^https://#i', $src) === 1) {
            $parts = parse_url($src);
            $host = strtolower((string) ($parts['host'] ?? ''));
            if ($host === '' || isset($parts['user']) || isset($parts['pass'])) {
                return null;
            }
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => "Accept: image/jpeg,image/png,image/webp,*/*;q=0.5\r\nUser-Agent: TrueDemonList/3.0\r\n",
                    'timeout' => 3,
                    'ignore_errors' => true,
                ],
            ]);
            $raw = @file_get_contents($src, false, $ctx, 0, 2 * 1024 * 1024);
            if (is_string($raw) && $raw !== '') {
                $bytes = $raw;
            }
        } else {
            $cleanRel = ltrim(str_replace('\\', '/', $src), '/');
            if (!str_contains($cleanRel, '..')) {
                $path = Config::rootPath($cleanRel);
                if (is_file($path) && filesize($path) < 3 * 1024 * 1024) {
                    $raw = @file_get_contents($path);
                    if (is_string($raw) && $raw !== '') {
                        $bytes = $raw;
                    }
                }
            }
        }

        if ($bytes === null) {
            return null;
        }
        $im = @imagecreatefromstring($bytes);
        return $im instanceof \GdImage ? $im : null;
    }

    /**
     * Draw an image cropped cleanly with object-fit: cover and rounded corners.
     */
    private static function drawRoundedImageCover(\GdImage $dst, \GdImage $src, int $dx, int $dy, int $dw, int $dh, int $r): void
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        if ($sw <= 0 || $sh <= 0) {
            return;
        }

        $tmp = @imagecreatetruecolor($dw, $dh);
        if ($tmp === false) {
            return;
        }
        imagealphablending($tmp, false);
        imagesavealpha($tmp, true);
        $transparent = imagecolorallocatealpha($tmp, 0, 0, 0, 127);
        imagefilledrectangle($tmp, 0, 0, $dw, $dh, $transparent);

        // Cover crop math (also crops 4:3 hqdefault.jpg 45px top/bottom black bars cleanly in 16:9!)
        $scale = max($dw / $sw, $dh / $sh);
        $cropW = (int) round($dw / $scale);
        $cropH = (int) round($dh / $scale);
        $sx = (int) max(0, floor(($sw - $cropW) / 2));
        $sy = (int) max(0, floor(($sh - $cropH) / 2));

        imagecopyresampled($tmp, $src, 0, 0, $sx, $sy, $dw, $dh, max(1, $cropW), max(1, $cropH));

        // Mask corners outside rounded rectangle radius to transparent
        $r2 = $r * $r;
        for ($py = 0; $py < $dh; $py++) {
            $cy = null;
            if ($py < $r) {
                $cy = $r - 0.5 - $py;
            } elseif ($py >= $dh - $r) {
                $cy = $py - ($dh - $r) + 0.5;
            }
            if ($cy === null) {
                continue;
            }
            for ($px = 0; $px < $dw; $px++) {
                $cx = null;
                if ($px < $r) {
                    $cx = $r - 0.5 - $px;
                } elseif ($px >= $dw - $r) {
                    $cx = $px - ($dw - $r) + 0.5;
                }
                if ($cx === null) {
                    continue;
                }
                $dist2 = $cx * $cx + $cy * $cy;
                if ($dist2 > $r2) {
                    imagesetpixel($tmp, $px, $py, $transparent);
                } elseif ($dist2 > ($r - 1.2) * ($r - 1.2)) {
                    // Soft 1px corner antialiasing
                    $d = sqrt($dist2) - ($r - 1.2);
                    $alpha = min(127, max(0, (int) round(($d / 1.2) * 127)));
                    $rgb = imagecolorat($tmp, $px, $py);
                    $aaCol = imagecolorallocatealpha($tmp, ($rgb >> 16) & 255, ($rgb >> 8) & 255, $rgb & 255, $alpha);
                    imagesetpixel($tmp, $px, $py, $aaCol);
                }
            }
        }

        imagealphablending($dst, true);
        imagecopy($dst, $tmp, $dx, $dy, 0, 0, $dw, $dh);
        imagedestroy($tmp);
    }

    /**
     * Draw a faint banner behind the card's text area with smooth fade-in from the left.
     */
    private static function drawFaintBannerOverlay(\GdImage $dst, \GdImage $banner, int $x, int $y, int $w, int $h, int $cardBgColor): void
    {
        if ($w <= 0 || $h <= 0) {
            return;
        }
        $tmp = @imagecreatetruecolor($w, $h);
        if ($tmp === false) {
            return;
        }
        $sw = imagesx($banner);
        $sh = imagesy($banner);
        $scale = max($w / max(1, $sw), $h / max(1, $sh));
        $cropW = (int) round($w / $scale);
        $cropH = (int) round($h / $scale);
        $sx = (int) max(0, floor(($sw - $cropW) / 2));
        $sy = (int) max(0, floor(($sh - $cropH) / 2));
        imagecopyresampled($tmp, $banner, 0, 0, $sx, $sy, $w, $h, max(1, $cropW), max(1, $cropH));

        // Copy at low opacity (18%) and overlay gradient fade from left
        @imagecopymerge($dst, $tmp, $x, $y, 0, 0, $w, $h, 18);
        imagedestroy($tmp);

        $bgR = ($cardBgColor >> 16) & 255;
        $bgG = ($cardBgColor >> 8) & 255;
        $bgB = $cardBgColor & 255;
        $fadeW = (int) round($w * 0.48);
        for ($i = 0; $i < $fadeW; $i++) {
            $alpha = (int) round(127 * ($i / max(1, $fadeW)));
            $c = imagecolorallocatealpha($dst, $bgR, $bgG, $bgB, $alpha);
            imageline($dst, $x + $i, $y, $x + $i, $y + $h - 1, $c);
        }
    }

    private static function drawFallbackThumbnail(
        \GdImage $im,
        int $x,
        int $y,
        int $w,
        int $h,
        int $r,
        int $pos,
        int $cr,
        int $cg,
        int $cb,
        ?string $fontBold,
        int $textWhite
    ): void {
        $fill = imagecolorallocate($im, max(18, (int) round($cr * 0.55)), max(24, (int) round($cg * 0.55)), max(42, (int) round($cb * 0.55)));
        self::fillRoundedRect($im, $x, $y, $w, $h, $r, $fill);
        $label = '#' . $pos;
        if ($fontBold !== null) {
            $tw = self::ttfWidth($label, $fontBold, 24.0);
            imagettftext($im, 24.0, 0, $x + (int) round(($w - $tw) / 2), $y + (int) round($h / 2) + 9, $textWhite, $fontBold, $label);
        } else {
            imagestring($im, 5, $x + (int) round(($w - strlen($label) * 9) / 2), $y + (int) round($h / 2) - 8, $label, $textWhite);
        }
    }

    private static function drawSoftGlow(\GdImage $im, int $cx, int $cy, int $maxR, int $r, int $g, int $b, int $peakOpacity): void
    {
        $steps = 10;
        for ($i = $steps; $i >= 1; $i--) {
            $rad = (int) round($maxR * ($i / $steps));
            $strength = (1.0 - ($i - 1) / $steps) * ($peakOpacity / 100.0);
            $alpha = min(126, max(95, (int) round(127 - $strength * 127)));
            $col = imagecolorallocatealpha($im, $r, $g, $b, $alpha);
            imagefilledellipse($im, $cx, $cy, $rad * 2, $rad * 2, $col);
        }
    }

    private static function fillRoundedRect(\GdImage $im, int $x, int $y, int $w, int $h, int $r, int $color): void
    {
        $r = min($r, (int) floor($w / 2), (int) floor($h / 2));
        imagefilledrectangle($im, $x + $r, $y, $x + $w - $r - 1, $y + $h - 1, $color);
        imagefilledrectangle($im, $x, $y + $r, $x + $r - 1, $y + $h - $r - 1, $color);
        imagefilledrectangle($im, $x + $w - $r, $y + $r, $x + $w - 1, $y + $h - $r - 1, $color);
        imagefilledellipse($im, $x + $r, $y + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($im, $x + $w - $r - 1, $y + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($im, $x + $r, $y + $h - $r - 1, $r * 2, $r * 2, $color);
        imagefilledellipse($im, $x + $w - $r - 1, $y + $h - $r - 1, $r * 2, $r * 2, $color);
    }

    private static function strokeRoundedRect(\GdImage $im, int $x, int $y, int $w, int $h, int $r, int $color): void
    {
        $r = min($r, (int) floor($w / 2), (int) floor($h / 2));
        imageline($im, $x + $r, $y, $x + $w - $r - 1, $y, $color);
        imageline($im, $x + $r, $y + $h - 1, $x + $w - $r - 1, $y + $h - 1, $color);
        imageline($im, $x, $y + $r, $x, $y + $h - $r - 1, $color);
        imageline($im, $x + $w - 1, $y + $r, $x + $w - 1, $y + $h - $r - 1, $color);
        imagearc($im, $x + $r, $y + $r, $r * 2, $r * 2, 180, 270, $color);
        imagearc($im, $x + $w - $r - 1, $y + $r, $r * 2, $r * 2, 270, 360, $color);
        imagearc($im, $x + $r, $y + $h - $r - 1, $r * 2, $r * 2, 90, 180, $color);
        imagearc($im, $x + $w - $r - 1, $y + $h - $r - 1, $r * 2, $r * 2, 0, 90, $color);
    }

    /**
     * @return array{0: string|null, 1: string|null} [boldFontPath, regularFontPath]
     */
    private static function resolveFonts(): array
    {
        if (!function_exists('imagettftext') || !function_exists('imagettfbbox')) {
            return [null, null];
        }
        $boldCandidates = [
            Config::rootPath('assets/fonts/Inter-Bold.ttf'),
            Config::rootPath('assets/fonts/Montserrat-Bold.ttf'),
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
            '/usr/share/fonts/truetype/noto/NotoSans-Bold.ttf',
            '/usr/share/fonts/truetype/ubuntu/Ubuntu-B.ttf',
            '/usr/share/fonts/TTF/DejaVuSans-Bold.ttf',
            '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
            'C:/Windows/Fonts/arialbd.ttf',
        ];
        $regCandidates = [
            Config::rootPath('assets/fonts/Inter-Regular.ttf'),
            Config::rootPath('assets/fonts/Montserrat-Regular.ttf'),
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
            '/usr/share/fonts/truetype/noto/NotoSans-Regular.ttf',
            '/usr/share/fonts/truetype/ubuntu/Ubuntu-R.ttf',
            '/usr/share/fonts/TTF/DejaVuSans.ttf',
            '/System/Library/Fonts/Supplemental/Arial.ttf',
            'C:/Windows/Fonts/arial.ttf',
        ];
        $bold = null;
        foreach ($boldCandidates as $p) {
            if (is_file($p) && is_readable($p)) {
                $bold = $p;
                break;
            }
        }
        $reg = null;
        foreach ($regCandidates as $p) {
            if (is_file($p) && is_readable($p)) {
                $reg = $p;
                break;
            }
        }
        return [$bold ?? $reg, $reg ?? $bold];
    }

    private static function ttfWidth(string $text, string $font, float $size): int
    {
        $box = @imagettfbbox($size, 0, $font, $text);
        if (!is_array($box)) {
            return (int) round(mb_strlen($text, 'UTF-8') * $size * 0.65);
        }
        return (int) abs($box[2] - $box[0]);
    }

    private static function truncateTtf(string $text, string $font, float $size, int $maxW): string
    {
        if ($maxW <= 0 || self::ttfWidth($text, $font, $size) <= $maxW) {
            return $text;
        }
        $len = mb_strlen($text, 'UTF-8');
        $lo = 0;
        $hi = $len;
        while ($lo < $hi) {
            $mid = ($lo + $hi + 1) >> 1;
            $cand = rtrim(mb_substr($text, 0, $mid, 'UTF-8')) . '...';
            if (self::ttfWidth($cand, $font, $size) <= $maxW) {
                $lo = $mid;
            } else {
                $hi = $mid - 1;
            }
        }
        return $lo > 0 ? rtrim(mb_substr($text, 0, $lo, 'UTF-8')) . '...' : '...';
    }

    /**
     * @param array<string, mixed> $lv
     */
    private static function formatCreators(array $lv): string
    {
        $creators = [];
        if (!empty($lv['creators']) && is_array($lv['creators'])) {
            $creators = array_values(array_filter(array_map('strval', $lv['creators'])));
        } elseif (!empty($lv['creator'])) {
            $creators = LevelRepository::parseCreators($lv);
        }
        if ($creators !== []) {
            $label = implode(', ', array_slice($creators, 0, 2));
            return count($creators) > 2 ? $label . ' & more' : $label;
        }
        $pub = trim((string) ($lv['publisher'] ?? ''));
        return $pub !== '' ? $pub : '';
    }

    /**
     * @param array{0:int,1:int,2:int} $fallback
     * @return array{0:int,1:int,2:int}
     */
    private static function hexToRgb(string $hex, array $fallback): array
    {
        $clean = Security::sanitizeHexColor($hex);
        if ($clean === null) {
            return $fallback;
        }
        return [
            (int) hexdec(substr($clean, 1, 2)),
            (int) hexdec(substr($clean, 3, 2)),
            (int) hexdec(substr($clean, 5, 2)),
        ];
    }

    private static function asciiSafe(string $s): string
    {
        $clean = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
        return is_string($clean) && $clean !== '' ? $clean : (string) preg_replace('/[^\x20-\x7E]/', '', $s);
    }
}
