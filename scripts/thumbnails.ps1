param([ValidateRange(320,900)][int]$Width=480)
$ErrorActionPreference='Stop'
$root=Split-Path -Parent $PSScriptRoot
$source=Join-Path $root 'assets/images/herbs'
$dest=Join-Path $root 'assets/images/thumbs'
$ffmpeg=(Get-Command ffmpeg.exe -CommandType Application).Source
New-Item -ItemType Directory -Force -Path $dest | Out-Null
$albums=Get-Content -LiteralPath (Join-Path $root 'data/photos.json') -Raw -Encoding UTF8 | ConvertFrom-Json
$covers=$albums.PSObject.Properties | ForEach-Object { $_.Value[0].file } | Sort-Object -Unique
foreach ($file in $covers) {
    if ($file -notmatch '^[a-z0-9_-]+\.(jpg|webp)$') { throw 'Invalid cover name' }
    $path=Join-Path $source $file
    $out=Join-Path $dest ($file+'.webp')
    if ((Test-Path -LiteralPath $out) -and (Get-Item -LiteralPath $out).LastWriteTimeUtc -ge (Get-Item -LiteralPath $path).LastWriteTimeUtc) {continue}
    $filter="scale={0}:{0}:force_original_aspect_ratio=decrease:force_divisible_by=2" -f $Width
    & $ffmpeg -hide_banner -loglevel error -nostdin -y -i $path -map_metadata -1 -vf $filter -frames:v 1 -c:v libwebp -quality 80 -compression_level 4 $out
    if ($LASTEXITCODE -ne 0) {throw "Could not generate $file"}
}
$size=(Get-ChildItem -LiteralPath $dest -File | Measure-Object Length -Sum).Sum
Write-Output ("Built {0} thumbnails ({1:N1} MB)" -f $covers.Count,($size/1MB))
