#!/bin/bash
cd "$(dirname "$0")"

echo ""
echo "> Para funcionar, el XAMPP debe estar corriendo con el servidor web y base de datos activos."
echo "> Cuando inicie, tenés que abrir en el navegador: http://localhost:8000/vista/inicio/index.php"
echo "   - Para detenerlo, CTRL+C en esta ventana."
echo ""

sudo /opt/lampp/lampp startmysql
/opt/lampp/bin/php -S localhost:8000 -t "$PWD/src"
