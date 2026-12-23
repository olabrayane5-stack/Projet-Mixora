@echo off
chcp 65001 >nul
set "SRC=C:\xampp\htdocs\mixora"
set "DST=%~dp0"
echo ==================================================
echo  Projet MIXORA - recuperation du contenu existant
echo ==================================================
if not exist "%SRC%\docs" (
  echo [ERREUR] Dossier source introuvable : %SRC%
  echo Ouvre ce fichier avec le Bloc-notes et adapte la ligne SRC.
  pause
  exit /b 1
)
echo Copie de docs...
robocopy "%SRC%\docs" "%DST%docs" /E /NFL /NDL /NJH /NJS /NP >nul
echo Copie de maquettes...
robocopy "%SRC%\maquettes" "%DST%maquettes" /E /NFL /NDL /NJH /NJS /NP >nul
echo Copie de reference\mixora-php...
robocopy "%SRC%\mixora-php" "%DST%reference\mixora-php" /E /NFL /NDL /NJH /NJS /NP >nul
echo.
echo Termine. Contenu du dossier Projet_Mixora :
dir /b "%DST%"
echo.
echo Le dossier Projet_Mixora est pret. Tu peux maintenant ouvrir opencode ici.
pause
