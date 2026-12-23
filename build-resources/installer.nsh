; Hook extra del instalador NSIS de electron-builder (se copia a build/installer.nsh).
;
; Problema: al actualizar, electron-builder mueve la carpeta de la versión vieja a una carpeta temporal
; ("old-install") para poder revertir si algo falla. Windows rastrea los accesos directos por archivo,
; así que los .lnk existentes terminan apuntando a esa carpeta temporal, que después se borra.
; Como en una actualización electron-builder conserva los accesos directos y no los vuelve a crear,
; quedan rotos ("Problema con el acceso directo").
;
; Solución: después de instalar, reescribir los accesos directos que ya existan para que apunten
; a la instalación nueva. No se crean si el usuario los había borrado a propósito.
!macro customInstall
  ${if} ${FileExists} "$newDesktopLink"
    CreateShortCut "$newDesktopLink" "$appExe" "" "$appExe" 0 "" "" "${APP_DESCRIPTION}"
    ClearErrors
    WinShell::SetLnkAUMI "$newDesktopLink" "${APP_ID}"
  ${endIf}

  ${if} ${FileExists} "$newStartMenuLink"
    CreateShortCut "$newStartMenuLink" "$appExe" "" "$appExe" 0 "" "" "${APP_DESCRIPTION}"
    ClearErrors
    WinShell::SetLnkAUMI "$newStartMenuLink" "${APP_ID}"
  ${endIf}

  System::Call 'Shell32::SHChangeNotify(i 0x8000000, i 0, i 0, i 0)'
!macroend
