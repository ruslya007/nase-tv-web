@echo off
rem FreeCZTV – doplnění modelů FLUX.1 schnell (GGUF, Apache-2.0) a SDXL Lightning 4 kroky (OpenRAIL++) do lokálního ComfyUI.
rem Stahuje asi 19 GB. Bez placeného API. Předpoklad: ComfyUI nainstalované skriptem Instalace-SDXL.cmd.
setlocal
chcp 65001 >nul
set "CIL=%~1"
if "%CIL%"=="" set "CIL=D:\ComfyUI"
set "C=%CIL%\ComfyUI_windows_portable"
if not exist "%C%\run_nvidia_gpu.bat" (echo ComfyUI nenalezeno v %C%. Zadejte slozku jako parametr. & goto chyba)
set "MD=%C%\ComfyUI\models"
set "HF=https://huggingface.co"
echo [1/6] Doplnek ComfyUI-GGUF (nacitani FLUX v GGUF)...
if not exist "%C%\ComfyUI\custom_nodes\ComfyUI-GGUF\nodes.py" (
  curl -L --fail -o "%TEMP%\ggufnode.zip" https://github.com/city96/ComfyUI-GGUF/archive/refs/heads/main.zip || goto chyba
  tar -xf "%TEMP%\ggufnode.zip" -C "%C%\ComfyUI\custom_nodes" || goto chyba
  move /y "%C%\ComfyUI\custom_nodes\ComfyUI-GGUF-main" "%C%\ComfyUI\custom_nodes\ComfyUI-GGUF" >nul
  del "%TEMP%\ggufnode.zip"
) else echo     uz je nainstalovany.
"%C%\python_embeded\python.exe" -m pip install -q "gguf>=0.13" || goto chyba
call :stahni unet flux1-schnell-Q4_K_S.gguf "%HF%/city96/FLUX.1-schnell-gguf/resolve/main/flux1-schnell-Q4_K_S.gguf" "[2/6] FLUX.1 schnell Q4_K_S, asi 6,8 GB" || goto chyba
call :stahni clip t5xxl_fp8_e4m3fn.safetensors "%HF%/comfyanonymous/flux_text_encoders/resolve/main/t5xxl_fp8_e4m3fn.safetensors" "[3/6] textovy koder T5 fp8, asi 4,9 GB" || goto chyba
call :stahni clip clip_l.safetensors "%HF%/comfyanonymous/flux_text_encoders/resolve/main/clip_l.safetensors" "[4/6] textovy koder CLIP-L, asi 0,25 GB" || goto chyba
call :stahni vae ae.safetensors "%HF%/black-forest-labs/FLUX.1-schnell/resolve/main/ae.safetensors" "[5/6] VAE FLUX, asi 0,33 GB" || (echo Pokud Hugging Face hlasi 401/403, prihlaste se na huggingface.co, u FLUX.1-schnell kliknete Agree a stahnete ae.safetensors rucne do %MD%\vae & goto chyba)
call :stahni checkpoints sdxl_lightning_4step.safetensors "%HF%/ByteDance/SDXL-Lightning/resolve/main/sdxl_lightning_4step.safetensors" "[6/6] SDXL Lightning 4 kroky, asi 6,9 GB" || goto chyba
curl -sL -o "%MD%\unet\FLUX-schnell-LICENSE.txt" "%HF%/black-forest-labs/FLUX.1-schnell/resolve/main/LICENSE.md"
curl -sL -o "%MD%\checkpoints\SDXL-Lightning-LICENSE.txt" "%HF%/ByteDance/SDXL-Lightning/resolve/main/LICENSE.md"
echo.
echo Hotovo. Zavrete stare okno ComfyUI (doplnek GGUF se nacte az po restartu), pak stisknete klavesu.
pause
start "ComfyUI" /D "%C%" "%C%\run_nvidia_gpu.bat"
echo Az ComfyUI nabehne (asi 30 s), spustte vyroba\Srovnani-modelu.cmd
pause
exit /b 0
:stahni
if exist "%MD%\%~1\%~2" (echo %~4 - uz stazeno. & exit /b 0)
echo %~4...
if not exist "%MD%\%~1" mkdir "%MD%\%~1"
curl -L --fail -C - -o "%MD%\%~1\%~2.part" "%~3" || exit /b 1
move /y "%MD%\%~1\%~2.part" "%MD%\%~1\%~2" >nul
exit /b 0
:chyba
echo Neco selhalo. Spustte znovu - stahovani pokracuje, kde skoncilo. Pripadne poslete vypis z okna.
pause
exit /b 1
