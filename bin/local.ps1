param([Parameter(ValueFromRemainingArguments = $true)][string[]]$ArtisanArguments = @('serve'))
$ErrorActionPreference = 'Stop'
$phpExecutable = (Get-Command php -ErrorAction Stop).Source
$opensslConfig = Join-Path (Split-Path $phpExecutable) 'extras/ssl/openssl.cnf'
$previousOpenSsl = $env:OPENSSL_CONF
Push-Location (Split-Path $PSScriptRoot)
try {
    # OpenSSL reads this when PHP starts, before the application is bootstrapped.
    if (-not $env:OPENSSL_CONF -and (Test-Path -LiteralPath $opensslConfig)) {
        $env:OPENSSL_CONF = $opensslConfig
    }
    & $phpExecutable artisan @ArtisanArguments
    $result = $LASTEXITCODE
} finally {
    $env:OPENSSL_CONF = $previousOpenSsl
    Pop-Location
}
exit $result
