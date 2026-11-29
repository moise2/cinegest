# Compose les affiches des productions (800 x 1200) à partir du manifeste produit par bin/posters.php :
# photo libre étalonnée selon le genre, dégradés, noms des acteurs, accroche, titre, date et bloc de générique.
param([string]$Manifest, [string]$Root = (Split-Path -Parent $PSScriptRoot))

Add-Type -AssemblyName System.Drawing
$items = Get-Content -Raw -Encoding UTF8 $Manifest | ConvertFrom-Json

$fonts = New-Object System.Drawing.Text.PrivateFontCollection
$fonts.AddFontFile((Join-Path $Root 'resources\fonts\Poppins-SemiBold.ttf'))
$fonts.AddFontFile((Join-Path $Root 'resources\fonts\Poppins-Regular.ttf'))
$famSemi = $fonts.Families | Where-Object { $_.Name -eq 'Poppins SemiBold' } | Select-Object -First 1
if (-not $famSemi) { $famSemi = $fonts.Families[0] }
$famReg = $fonts.Families | Where-Object { $_.Name -eq 'Poppins' } | Select-Object -First 1
if (-not $famReg) { $famReg = $fonts.Families[-1] }

function Hex([string]$h) { [System.Drawing.ColorTranslator]::FromHtml($h) }
function Font($fam, [double]$px, $style = [System.Drawing.FontStyle]::Regular) { New-Object System.Drawing.Font ($fam, [single]$px, $style, [System.Drawing.GraphicsUnit]::Pixel) }

# Découpe un texte en lignes tenant dans une largeur donnée
function Wrap($g, [string]$text, $font, [double]$maxW) {
    $lines = New-Object System.Collections.ArrayList
    $cur = ''
    foreach ($w in ($text -split ' ')) {
        $try = if ($cur) { "$cur $w" } else { $w }
        if ($cur -and $g.MeasureString($try, $font).Width -gt $maxW) { [void]$lines.Add($cur); $cur = $w } else { $cur = $try }
    }
    if ($cur) { [void]$lines.Add($cur) }
    return ,$lines
}

$W = 800; $H = 1200
$codec = [System.Drawing.Imaging.ImageCodecInfo]::GetImageEncoders() | Where-Object { $_.MimeType -eq 'image/jpeg' }
$ep = New-Object System.Drawing.Imaging.EncoderParameters 1
$ep.Param[0] = New-Object System.Drawing.Imaging.EncoderParameter ([System.Drawing.Imaging.Encoder]::Quality), ([long]86)
$center = New-Object System.Drawing.StringFormat
$center.Alignment = [System.Drawing.StringAlignment]::Center

foreach ($it in $items) {
    $bmp = New-Object System.Drawing.Bitmap $W, $H
    $g = [System.Drawing.Graphics]::FromImage($bmp)
    $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::AntiAliasGridFit
    $g.Clear((Hex '#0b0e18'))
    $tint = Hex $it.tint

    # 1. Photo recadrée (couverture) et étalonnée : désaturation partielle + teinte du genre
    if ($it.photo -and (Test-Path $it.photo)) {
        $src = [System.Drawing.Image]::FromFile($it.photo)
        $scale = [math]::Max($W / $src.Width, $H / $src.Height)
        $sw = $W / $scale; $sh = $H / $scale
        $sx = ($src.Width - $sw) * [double]$it.focusX; $sy = ($src.Height - $sh) * 0.5
        $s = 0.32; $k = 1.05
        $tr = $tint.R / 255.0 * $k; $tg = $tint.G / 255.0 * $k; $tb = $tint.B / 255.0 * $k
        $m = New-Object System.Drawing.Imaging.ColorMatrix
        $m.Matrix00 = [single]($s + (1 - $s) * 0.3 * $tr);  $m.Matrix10 = [single]((1 - $s) * 0.59 * $tr); $m.Matrix20 = [single]((1 - $s) * 0.11 * $tr)
        $m.Matrix01 = [single]((1 - $s) * 0.3 * $tg);       $m.Matrix11 = [single]($s + (1 - $s) * 0.59 * $tg); $m.Matrix21 = [single]((1 - $s) * 0.11 * $tg)
        $m.Matrix02 = [single]((1 - $s) * 0.3 * $tb);       $m.Matrix12 = [single]((1 - $s) * 0.59 * $tb); $m.Matrix22 = [single]($s + (1 - $s) * 0.11 * $tb)
        $m.Matrix33 = 1; $m.Matrix44 = 1
        $attr = New-Object System.Drawing.Imaging.ImageAttributes
        $attr.SetColorMatrix($m)
        $g.DrawImage($src, (New-Object System.Drawing.Rectangle 0, 0, $W, $H), [single]$sx, [single]$sy, [single]$sw, [single]$sh, [System.Drawing.GraphicsUnit]::Pixel, $attr)
        $src.Dispose()
    } else {
        $lg = New-Object System.Drawing.Drawing2D.LinearGradientBrush (New-Object System.Drawing.Point 0, 0), (New-Object System.Drawing.Point $W, $H), $tint, (Hex '#0b0e18')
        $g.FillRectangle($lg, 0, 0, $W, $H)
    }

    # 2. Dégradés de lisibilité (haut et bas) et vignettage
    $top = New-Object System.Drawing.Drawing2D.LinearGradientBrush (New-Object System.Drawing.Point 0, 0), (New-Object System.Drawing.Point 0, 360), ([System.Drawing.Color]::FromArgb(200, 8, 10, 18)), ([System.Drawing.Color]::FromArgb(0, 8, 10, 18))
    $top.WrapMode = [System.Drawing.Drawing2D.WrapMode]::TileFlipXY
    $g.FillRectangle($top, 0, 0, $W, 360)
    $bot = New-Object System.Drawing.Drawing2D.LinearGradientBrush (New-Object System.Drawing.Point 0, 560), (New-Object System.Drawing.Point 0, $H), ([System.Drawing.Color]::FromArgb(0, 8, 10, 18)), ([System.Drawing.Color]::FromArgb(250, 8, 10, 18))
    $bot.WrapMode = [System.Drawing.Drawing2D.WrapMode]::TileFlipXY
    $g.FillRectangle($bot, 0, 560, $W, $H - 560)
    $vg = New-Object System.Drawing.Drawing2D.GraphicsPath
    $vg.AddEllipse(-260, -160, $W + 520, $H + 320)
    $pb = New-Object System.Drawing.Drawing2D.PathGradientBrush $vg
    $pb.CenterColor = [System.Drawing.Color]::FromArgb(0, 0, 0, 0)
    $pb.SurroundColors = @([System.Drawing.Color]::FromArgb(150, 0, 0, 0))
    $g.FillRectangle($pb, 0, 0, $W, $H)

    $white = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
    $soft = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(215, 255, 255, 255))
    $dim = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(150, 255, 255, 255))
    $accent = New-Object System.Drawing.SolidBrush $tint

    # 3. Noms des acteurs en tête
    $f = Font $famSemi 21
    $names = ($it.cast -join '      ').ToUpper()
    while ($g.MeasureString($names, $f).Width -gt 720 -and $f.Size -gt 12) { $f = Font $famSemi ($f.Size - 1) }
    $g.DrawString($names, $f, $soft, (New-Object System.Drawing.RectangleF 40, 52, 720, 40), $center)

    # 4. Titre (adapté à la largeur, 1 à 3 lignes), accroche au-dessus
    $size = 104
    do {
        $tf = Font $famSemi $size
        $lines = Wrap $g $it.titre $tf 700
        $size -= 4
    } while (($lines.Count -gt 3 -or ($lines | ForEach-Object { $g.MeasureString($_, $tf).Width } | Measure-Object -Maximum).Maximum -gt 720) -and $size -gt 40)
    $lineH = $tf.Size * 1.02
    $blockH = $lines.Count * $lineH
    $titleTop = 960 - $blockH

    $qf = Font $famReg 27 ([System.Drawing.FontStyle]::Italic)
    $q = Wrap $g $it.tagline $qf 620
    $qy = $titleTop - 40 - $q.Count * 38
    foreach ($ln in $q) { $g.DrawString($ln, $qf, $soft, (New-Object System.Drawing.RectangleF 60, $qy, 680, 40), $center); $qy += 38 }

    $y = $titleTop
    foreach ($ln in $lines) { $g.DrawString($ln, $tf, $white, (New-Object System.Drawing.RectangleF 20, $y, 760, ($lineH + 20)), $center); $y += $lineH }

    # Filet de couleur et date
    $g.FillRectangle($accent, ($W / 2 - 30), 982, 60, 4)
    $df = Font $famSemi 22
    $g.DrawString($it.when.ToUpper(), $df, $white, (New-Object System.Drawing.RectangleF 20, 1000, 760, 34), $center)

    # 5. Bloc de générique
    $bf = Font $famReg 12.5
    $by = 1062
    foreach ($ln in (Wrap $g $it.billing.ToUpper() $bf 700)) { $g.DrawString($ln, $bf, $dim, (New-Object System.Drawing.RectangleF 40, $by, 720, 20), $center); $by += 18 }
    $lf = Font $famSemi 20
    $g.DrawString('CINÉGEST', $lf, $white, (New-Object System.Drawing.RectangleF 20, ($by + 14), 760, 30), $center)

    $out = Join-Path $Root ('public\uploads\films\affiches\' + $it.slug + '.jpg')
    New-Item -ItemType Directory -Force (Split-Path $out) | Out-Null
    $bmp.Save($out, $codec, $ep)
    $g.Dispose(); $bmp.Dispose()
    Write-Output "  $($it.slug)"
}
