param(
    [switch]$SkipLint
)

$ErrorActionPreference = 'Stop'

$ThemeDir = 'd:\royal_schools\rowad-alomaraa'
$PhpLintExe = 'C:\xampp\php\php.exe'
$LivePhpExe = 'C:\Users\hamoe\AppData\Roaming\Local\lightning-services\php-8.2.29+0\bin\win64\php.exe'
$LivePhpIni = 'C:\Users\hamoe\AppData\Roaming\Local\run\iddqVFjnw\conf\php\php.ini'
$JsTestFile = 'd:\royal_schools\tests\js\api.test.mjs'
$PhpRunner  = 'd:\royal_schools\tests\php\run.php'

if (-not $SkipLint) {
    Write-Host '=== 1. PHP Syntax Lint ===' -ForegroundColor Cyan
    $phpFiles = Get-ChildItem -Path $ThemeDir -Filter '*.php' -Recurse
    foreach ($f in $phpFiles) {
        $out = & $PhpLintExe -l $f.FullName 2>&1
        if ($LASTEXITCODE -ne 0) {
            Write-Host "LINT FAIL: $($f.FullName)`n$out" -ForegroundColor Red
            exit 1
        }
    }
    Write-Host "Checked $($phpFiles.Count) PHP files: 0 syntax errors." -ForegroundColor Green

    Write-Host "`n=== 2. JavaScript Syntax Check ===" -ForegroundColor Cyan
    $jsFiles = Get-ChildItem -Path (Join-Path $ThemeDir 'assets\js') -Filter '*.js' -Recurse
    foreach ($f in $jsFiles) {
        & node --check $f.FullName
        if ($LASTEXITCODE -ne 0) {
            Write-Host "JS SYNTAX FAIL: $($f.FullName)" -ForegroundColor Red
            exit 1
        }
    }
    Write-Host "Checked $($jsFiles.Count) JS files: 0 syntax errors." -ForegroundColor Green
}

Write-Host "`n=== 3. JavaScript Unit Tests (node --test) ===" -ForegroundColor Cyan
& node --test $JsTestFile
if ($LASTEXITCODE -ne 0) {
    exit $LASTEXITCODE
}

Write-Host "`n=== 4. PHP Unit & REST Integration Tests (LocalWP) ===" -ForegroundColor Cyan
& $LivePhpExe -c $LivePhpIni $PhpRunner
exit $LASTEXITCODE
