# Turns resources/art/svg/*.svg into PNG files in resources/art/png/ with headless Microsoft Edge.
# Run from the project folder:  powershell -ExecutionPolicy Bypass -File resources/art/render.ps1
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$svgDir = Join-Path $root 'svg'
$pngDir = Join-Path $root 'png'
$tmp = Join-Path $env:TEMP 'keo-art-render'
New-Item -ItemType Directory -Force $pngDir, $tmp | Out-Null

$edge = @("${env:ProgramFiles(x86)}\Microsoft\Edge\Application\msedge.exe", "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe") |
    Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $edge) { throw 'Microsoft Edge was not found.' }

Get-ChildItem $svgDir -Filter *.svg | ForEach-Object {
    $svg = Get-Content $_.FullName -Raw -Encoding UTF8
    if ($svg -notmatch 'width="(\d+)" height="(\d+)"') { throw "No size in $($_.Name)" }
    $w = $Matches[1]; $h = $Matches[2]

    # A page exactly the size of the picture, with a see-through background.
    $html = Join-Path $tmp ($_.BaseName + '.html')
    "<!DOCTYPE html><html><head><meta charset=`"utf-8`"><style>html,body{margin:0;padding:0;background:transparent;overflow:hidden}svg{display:block}</style></head><body>$svg</body></html>" |
        Set-Content -Path $html -Encoding UTF8

    $png = Join-Path $pngDir ($_.BaseName + '.png')
    if (Test-Path $png) { Remove-Item $png }
    $args = @('--headless=new', '--disable-gpu', '--hide-scrollbars', '--force-device-scale-factor=1',
        '--default-background-color=00000000', "--user-data-dir=$tmp\profile",
        "--window-size=$w,$h", "--screenshot=$png", ([Uri]$html).AbsoluteUri)
    $p = Start-Process -FilePath $edge -ArgumentList $args -Wait -PassThru -WindowStyle Hidden
    if (-not (Test-Path $png)) { throw "Edge did not write $png (exit $($p.ExitCode))" }
    Write-Output "$($_.BaseName).png  ${w}x${h}"
}
