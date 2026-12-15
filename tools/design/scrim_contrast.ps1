# Batch V2-01: contrast of white text over the photo scrims.
# Reads the PNG clips written by `node tools/design/cdp_public.mjs scrim <dir>` (text hidden)
# and reports, per clip, the lightest background pixel and the contrast of the text colour against it.
# The worst pixel is a strict measure: real glyphs cover only part of the box.
param([Parameter(Mandatory = $true)][string]$dir, [string]$text = '248,252,247')
Add-Type -AssemblyName System.Drawing
function Get-Lum([double]$r, [double]$g, [double]$b) {
  $f = { param($x) $x = $x / 255; if ($x -le 0.03928) { $x / 12.92 } else { [Math]::Pow(($x + 0.055) / 1.055, 2.4) } }
  0.2126 * (& $f $r) + 0.7152 * (& $f $g) + 0.0722 * (& $f $b)
}
$t = $text.Split(',') | ForEach-Object { [double]$_ }
$lt = Get-Lum $t[0] $t[1] $t[2]
foreach ($f in Get-ChildItem $dir -Filter 'scrim-*.png' | Sort-Object Name) {
  $bmp = [System.Drawing.Bitmap]::FromFile($f.FullName)
  $max = 0.0; $sum = 0.0; $n = 0
  for ($y = 0; $y -lt $bmp.Height; $y += 2) {
    for ($x = 0; $x -lt $bmp.Width; $x += 2) {
      $c = $bmp.GetPixel($x, $y)
      $l = Get-Lum $c.R $c.G $c.B
      if ($l -gt $max) { $max = $l }
      $sum += $l; $n++
    }
  }
  $bmp.Dispose()
  $worst = ($lt + 0.05) / ($max + 0.05)
  $avg = ($lt + 0.05) / ($sum / [Math]::Max($n, 1) + 0.05)
  '{0,-28} worst {1,5:N2}  average {2,5:N2}' -f $f.BaseName, $worst, $avg
}
