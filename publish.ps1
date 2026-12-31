param(
    [string]$RemoteUrl,
    [string]$Version = (Get-Content -Raw -LiteralPath (Join-Path $PSScriptRoot 'VERSION')).Trim()
)
$ErrorActionPreference='Stop'
$projectRoot=(Resolve-Path $PSScriptRoot).Path
function Invoke-ProjectGit {
    & git -c "safe.directory=$($projectRoot.Replace('\','/'))" @args
    if ($LASTEXITCODE -ne 0) {throw "Git command failed ($LASTEXITCODE)"}
}
Push-Location -LiteralPath $projectRoot
try {
    if ($Version -notmatch '^\d+\.\d+\.\d+$' -or $Version -ne (Get-Content VERSION -Raw).Trim()) { throw 'Version mismatch' }
    & php scripts/validate.php
    if ($LASTEXITCODE -ne 0) { throw 'Validation failed' }
    & node --check assets/js/app.js
    if ($LASTEXITCODE -ne 0) { throw 'JavaScript check failed' }
    foreach ($p in Get-ChildItem index.php,api,includes,data,scripts -File -Filter '*.php') {
        & php -l $p.FullName
        if ($LASTEXITCODE -ne 0) { throw 'PHP check failed' }
    }
    if ((Invoke-ProjectGit branch --show-current) -ne 'main') {throw 'Expected main branch'}
    if (Invoke-ProjectGit status --porcelain) {throw 'Review and commit intended changes before publishing'}
    if ($RemoteUrl) {
        if ($RemoteUrl -notmatch '^https://github\.com/[a-zA-Z0-9_.-]+/[a-zA-Z0-9_.-]+$') {throw 'Expected a GitHub HTTPS repository URL'}
        $dest=$RemoteUrl
    } else {$dest='origin'}
    $tag="v$Version"
    if (Invoke-ProjectGit tag --list $tag) {
        if ((Invoke-ProjectGit rev-list -1 $tag) -ne (Invoke-ProjectGit rev-parse HEAD)) {throw 'Tag belongs to another commit'}
    } else {
        Invoke-ProjectGit tag -a $tag -m "Release $tag"
    }
    Invoke-ProjectGit push --atomic $dest HEAD:refs/heads/main "refs/tags/$tag"
    Invoke-ProjectGit ls-remote $dest refs/heads/main "refs/tags/$tag^{}"
} finally {
    Pop-Location
}
