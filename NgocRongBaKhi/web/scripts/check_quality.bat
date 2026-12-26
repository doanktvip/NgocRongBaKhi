@echo off
chcp 65001 >nul
setlocal enabledelayedexpansion
set ERR=0

echo [1/3] Kiem tra cu phap PHP (php -l)...
where php >nul 2>nul
if %errorlevel% neq 0 (
    echo   [SKIP] Khong tim thay php trong PATH.
) else (
    for /r "%~dp0..\app" %%f in (*.php) do (
        php -l "%%f" >nul 2>nul || (
            echo   [FAIL] %%f
            php -l "%%f"
            set ERR=1
        )
    )
    for /r "%~dp0..\views" %%f in (*.php) do (
        php -l "%%f" >nul 2>nul || (
            echo   [FAIL] %%f
            php -l "%%f"
            set ERR=1
        )
    )
)

echo [2/3] Kiem tra cu phap JS (node --check)...
where node >nul 2>nul
if %errorlevel% neq 0 (
    echo   [SKIP] Khong tim thay node trong PATH.
) else (
    for /r "%~dp0..\public\assets\js" %%f in (*.js) do (
        node --check "%%f" || (
            echo   [FAIL] %%f
            set ERR=1
        )
    )
)

echo [3/3] Quet nhanh hoi quy SELECT * trong app\...
findstr /S /I /R /C:"SELECT  *\*" /C:"SELECT  *[a-z][a-z0-9_]*\.\*" "%~dp0..\app\*.php" | findstr /V /I "COUNT(" >nul
if %errorlevel% equ 0 (
    echo   [WARN] Phat hien SELECT * trong app\:
    findstr /S /I /R /C:"SELECT  *\*" /C:"SELECT  *[a-z][a-z0-9_]*\.\*" "%~dp0..\app\*.php" | findstr /V /I "COUNT("
    set ERR=1
)

if %ERR% equ 0 (
    echo [OK] Tat ca kiem tra deu dat!
) else (
    echo [FAIL] Co loi can sua o tren.
)
exit /b %ERR%