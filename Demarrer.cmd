@echo off
cd /d "%~dp0"
docker info >nul 2>&1
if errorlevel 1 (
 echo Installez et ouvrez Docker Desktop, puis attendez le demarrage du moteur Linux.
 goto erreur
)
if not exist .env powershell.exe -NoProfile -Command "('SYS_SECRET=Sy9'+[guid]::NewGuid().ToString('N').Substring(0,24)),('APP_SECRET=Ap9'+[guid]::NewGuid().ToString('N').Substring(0,24)) | Set-Content -Encoding ASCII .env"
docker compose up -d --build --wait || goto erreur
docker compose exec -T web php docker/installer.php || goto erreur
docker compose exec -T web php scripts/initialiser.php || goto erreur
curl.exe -fsS http://127.0.0.1:8080/api.php?classe=1 >nul || goto erreur
echo Conservez les mots de passe affiches ci-dessus. Site disponible sur http://127.0.0.1:8080/
start "" "http://127.0.0.1:8080/"
pause
exit /b 0
:erreur
echo Demarrage interrompu. Consultez le message ci-dessus.
pause
exit /b 1
