param(
    [string]$FolderName = 'zhongyao'
)
$ErrorActionPreference = 'Stop'
if ($FolderName -notmatch '^[a-zA-Z0-9_-]+$') {throw 'Use a simple deployment folder name'}
$root = Split-Path $PSScriptRoot -Parent
$version = (Get-Content -LiteralPath (Join-Path $root 'VERSION') -Raw).Trim()
if ($version -notmatch '^\d+\.\d+\.\d+$') {throw 'Bad version'}
& php (Join-Path $PSScriptRoot 'validate.php')
if ($LASTEXITCODE -ne 0) {throw 'Data validation failed'}
Add-Type -AssemblyName System.IO.Compression.FileSystem
$folder = (New-Item -ItemType Directory -Force -Path (Join-Path $root 'dist')).FullName
$zipFile = Join-Path $folder "$FolderName-v$version.zip"
if (Test-Path -LiteralPath $zipFile) {throw "Package already exists. Move it before rebuilding: $zipFile"}
$zip = [System.IO.Compression.ZipFile]::Open($zipFile, [System.IO.Compression.ZipArchiveMode]::Create)
$seen = @{}
function Add-WebsiteFile([string]$Item) {
    if ($seen.ContainsKey($Item)) {return}
    if ($Item.Contains('..') -or $Item -notmatch '^[a-zA-Z0-9_./-]+$') {throw "Bad package path: $Item"}
    $file = Join-Path $root $Item
    $level = [System.IO.Compression.CompressionLevel]::Optimal
    if ($Item -match '\.(jpg|png|webp|woff2)$') {$level=[System.IO.Compression.CompressionLevel]::NoCompression}
    [void][System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip,$file,"$FolderName/$Item",$level)
    $seen[$Item]=$true
}
try {
    foreach ($item in @(
      'VERSION','index.php','index.html','api/herbs.php','api/formulas.php',
      'assets/brand.png','assets/mark.png','assets/js/app.js','assets/css/app.css',
      'assets/fonts/material-symbols.woff2','assets/fonts/material-symbols-local.css','assets/fonts/LICENSE.txt',
      'includes/api.php','includes/cards.php','includes/detail.php','includes/functions.php','includes/library.php',
      'data/catalog.json','data/verses.json','data/photos.json','data/herb_photos.php','data/herbs.php',
      'data/formulas.php','data/formula_records.php','data/herb_details.php'
    )) {Add-WebsiteFile $item}
    $albums = Get-Content -LiteralPath (Join-Path $root 'data/photos.json') -Raw -Encoding UTF8 | ConvertFrom-Json
    foreach ($record in $albums.PSObject.Properties) {
        Add-WebsiteFile ('assets/images/thumbs/'+$record.Value[0].file+'.webp')
        foreach ($photo in $record.Value) {Add-WebsiteFile ('assets/images/herbs/'+$photo.file)}
    }
} finally {$zip.Dispose()}
Write-Output ("Packaged {0} deployment files into {1}" -f $seen.Count,$zipFile)
