param(
    [Parameter(Mandatory = $true)]
    [string]$RemoteUrl,
    [string]$Version = (Get-Content -Raw -LiteralPath (Join-Path $PSScriptRoot 'VERSION')).Trim()
)

# Run this from the copied project folder after creating an empty GitHub repository.
# No local absolute path is stored in the repository or remote configuration.
$projectRoot = (Resolve-Path $PSScriptRoot).Path
Push-Location $projectRoot
try {
    git -c safe.directory=$projectRoot init
    git -c safe.directory=$projectRoot add .
    git -c safe.directory=$projectRoot commit -m "release: v$Version"
    if (-not (git -c safe.directory=$projectRoot remote)) {
        git -c safe.directory=$projectRoot remote add origin $RemoteUrl
    }
    git -c safe.directory=$projectRoot branch -M main
    git -c safe.directory=$projectRoot tag -a "v$Version" -m "Release v$Version" -f
    git -c safe.directory=$projectRoot push -u origin main --tags
} finally {
    Pop-Location
}
