# Éléments graphiques des guides au format Word : bande de pellicule perforée et barre de clap.
# (Le PDF les dessine en vectoriel ; Word les reçoit sous forme d'images.)
# Usage : powershell -ExecutionPolicy Bypass -File bin/guide-art.ps1
param([string]$Root = (Split-Path -Parent $PSScriptRoot))

Add-Type -AssemblyName System.Drawing
$out = Join-Path $Root 'public\assets\img\guide\art'
New-Item -ItemType Directory -Force $out | Out-Null

function Hex([string]$h) { [System.Drawing.ColorTranslator]::FromHtml($h) }
function Save($bmp, $g, [string]$name) {
    $codec = [System.Drawing.Imaging.ImageCodecInfo]::GetImageEncoders() | Where-Object { $_.MimeType -eq 'image/jpeg' }
    $ep = New-Object System.Drawing.Imaging.EncoderParameters 1
    $ep.Param[0] = New-Object System.Drawing.Imaging.EncoderParameter ([System.Drawing.Imaging.Encoder]::Quality), ([long]92)
    $bmp.Save((Join-Path $out $name), $codec, $ep)
    $g.Dispose(); $bmp.Dispose()
    Write-Output "  $name"
}

# Bande de pellicule : 595 x 27 pt à 4 px/pt
$s = 4
$bmp = New-Object System.Drawing.Bitmap ([int](595.28 * $s)), ([int](27 * $s))
$g = [System.Drawing.Graphics]::FromImage($bmp)
$g.Clear((Hex '#0A0E1A'))
$hole = New-Object System.Drawing.SolidBrush (Hex '#252D48')
for ($x = 9.0; $x -lt 595; $x += 20) {
    $g.FillRectangle($hole, [single]($x * $s), [single](9 * $s), [single](11 * $s), [single](9 * $s))
}
Save $bmp $g 'perf.jpg'

# Barre de clap : 482 x 20 pt à 4 px/pt
$bmp = New-Object System.Drawing.Bitmap ([int](482 * $s)), ([int](20 * $s))
$g = [System.Drawing.Graphics]::FromImage($bmp)
$g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
$g.Clear([System.Drawing.Color]::White)
$dark = New-Object System.Drawing.SolidBrush (Hex '#0F1424')
for ($x = -20.0; $x -lt 500; $x += 34) {
    $pts = [System.Drawing.PointF[]]@(
        (New-Object System.Drawing.PointF ([single]($x * $s)), ([single](20 * $s))),
        (New-Object System.Drawing.PointF ([single](($x + 17) * $s)), ([single](20 * $s))),
        (New-Object System.Drawing.PointF ([single](($x + 31) * $s)), ([single]0)),
        (New-Object System.Drawing.PointF ([single](($x + 14) * $s)), ([single]0)))
    $g.FillPolygon($dark, $pts)
}
Save $bmp $g 'slate-bar.jpg'

# Fonds bleu nuit (page de garde, carton titre, carton de fin) — 3 px/pt
function Night([double]$wPt, [double]$hPt, [string]$name, $halos, [bool]$top, [bool]$bottom) {
    $k = 3
    $bmp = New-Object System.Drawing.Bitmap ([int]($wPt * $k)), ([int]($hPt * $k))
    $g = [System.Drawing.Graphics]::FromImage($bmp)
    $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $g.Clear((Hex '#0F1424'))
    foreach ($h in $halos) {
        $c = Hex $h[3]
        $br = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb([int]($h[4] * 255), $c.R, $c.G, $c.B))
        $g.FillEllipse($br, [single](($h[0] - $h[2]) * $k), [single](($h[1] - $h[2]) * $k), [single](2 * $h[2] * $k), [single](2 * $h[2] * $k))
        $br.Dispose()
    }
    $strip = New-Object System.Drawing.SolidBrush (Hex '#0A0E1A')
    $hole = New-Object System.Drawing.SolidBrush (Hex '#252D48')
    foreach ($y in @($(if ($top) { 0 }), $(if ($bottom) { $hPt - 27 }))) {
        if ($null -eq $y) { continue }
        $g.FillRectangle($strip, 0, [single]($y * $k), [single]($wPt * $k), [single](27 * $k))
        for ($x = 9.0; $x -lt $wPt; $x += 20) { $g.FillRectangle($hole, [single]($x * $k), [single](($y + 9) * $k), [single](11 * $k), [single](9 * $k)) }
    }
    Save $bmp $g $name
}
$W = 595.28; $H = 841.89
Night $W $H 'cover-bg.jpg' @(@(($W + 30), 130, 250, '#E5484D', 0.14), @(($W - 60), 70, 110, '#E5484D', 0.10), @(-80, ($H - 210), 290, '#3461E8', 0.26), @(110, ($H - 90), 150, '#3461E8', 0.14)) $true $true
Night $W 233 'card-bg.jpg' @(@(($W + 10), 40, 170, '#E5484D', 0.13), @(-40, 210, 150, '#3461E8', 0.22)) $false $true
Night $W $H 'closing-bg.jpg' @(@(-60, ($H - 160), 260, '#3461E8', 0.20), @(($W - 40), 120, 160, '#E5484D', 0.12)) $true $true
