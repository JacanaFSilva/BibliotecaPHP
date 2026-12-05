$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location -LiteralPath $projectRoot

$bundledPhp = Join-Path $projectRoot '.tools\php\php.exe'
if (Test-Path -LiteralPath $bundledPhp -PathType Leaf) {
    $php = $bundledPhp
} else {
    $phpCommand = Get-Command php -ErrorAction SilentlyContinue
    if (-not $phpCommand) {
        Write-Error 'PHP nao foi encontrado. Instale o PHP 8.0 ou superior com PDO e pdo_sqlite, ou mantenha .tools\php\php.exe junto do projeto.'
        exit 1
    }
    $php = $phpCommand.Source
}

Write-Host 'Biblioteca Central: http://127.0.0.1:8000'
Start-Process 'http://127.0.0.1:8000/'
& $php -S 127.0.0.1:8000 -t $projectRoot
