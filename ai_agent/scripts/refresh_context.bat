@echo off
chcp 65001 >nul
cd /d "%~dp0"
python refresh_context.py
if errorlevel 1 (
    echo [ERROR] Can cai dat Python 3 trong PATH de chay refresh_context.py
    pause
    exit /b 1
)
echo [DONE] Da cap nhat xong ai_agent\generated\
pause
