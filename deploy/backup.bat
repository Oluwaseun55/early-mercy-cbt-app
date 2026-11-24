@echo off
REM Double-click to back up the exam database to a dated file (run after every exam day).
setlocal
for %%I in ("%~dp0..") do set "PROJECT_ROOT=%%~fI"
for %%I in ("%~dp0..\..\..") do set "XAMPP_ROOT=%%~fI"
set "MYSQLDUMP=%XAMPP_ROOT%\mysql\bin\mysqldump.exe"
set "BACKUP_DIR=%PROJECT_ROOT%\storage\backups"

if not exist "%MYSQLDUMP%" (
    echo ERROR: mysqldump was not found at "%MYSQLDUMP%".
    goto failed
)

if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"
if errorlevel 1 (
    echo ERROR: Could not create "%BACKUP_DIR%".
    goto failed
)

for /f "delims=" %%I in ('powershell -NoProfile -Command "Get-Date -Format yyyy-MM-dd_HHmmss"') do set "STAMP=%%I"
set "BACKUP_FILE=%BACKUP_DIR%\early_mercy_cbt_%STAMP%.sql"

REM mysqldump prompts for the root password; do not put it in this script.
"%MYSQLDUMP%" --host=127.0.0.1 --port=3306 --user=root --password --single-transaction --databases early_mercy_cbt > "%BACKUP_FILE%"
if errorlevel 1 (
    if exist "%BACKUP_FILE%" del "%BACKUP_FILE%"
    echo ERROR: Database backup failed.
    goto failed
)

echo Backup saved: "%BACKUP_FILE%"
pause
exit /b 0

:failed
pause
exit /b 1
