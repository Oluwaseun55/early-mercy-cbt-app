@echo off
REM Double-click to back up the exam database to a dated file (run after every exam day).
REM Change early_mercy_cbt if your database has another name.
set STAMP=%date:~-4%-%date:~4,2%-%date:~7,2%
"C:\xampp\mysql\bin\mysqldump.exe" -u root early_mercy_cbt > "C:\xampp\htdocs\early-mercy-cbt\backup_%STAMP%.sql"
echo Backup saved: backup_%STAMP%.sql
pause
