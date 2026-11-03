# Configuracion local y hosting

El archivo `.env` se situa junto a `index.php`. Las credenciales locales y las
del hosting son independientes: configurar la copia de produccion no cambia el
archivo del proyecto local. `.env.example` es solo una plantilla.

El codigo de la aplicacion utiliza `appEnv('DB_HOST')`, `appEnv('ADMIN_USER')`,
etc. Esta funcion consulta primero las variables del proceso y despues los
valores leidos de `.env` en memoria PHP. Una variable de proceso vacia tambien
tiene prioridad. No se debe usar `getenv()` para leer valores cargados de `.env`.

El cargador no llama a `putenv()`. Si el proveedor deshabilita `getenv()`, se
utilizan los valores en memoria, por lo que siguen funcionando la conexion,
el acceso administrativo y la clave del formulario de contacto. Acepta archivos
con BOM UTF-8 o saltos Windows, valores vacios y valores entre comillas con `=`.

`APP_ENV_FILE` permite seleccionar un archivo de configuracion aislado desde
el entorno del proceso. Una cadena vacia desactiva la lectura de archivos. Esta
opcion no procede de parametros HTTP. No modificar las credenciales del negocio
para ejecutar pruebas.

Si la conexion falla, la respuesta publica conserva el aviso generico y el
registro PHP contiene una entrada `[BD]` con causa controlada y codigo MySQL.
No se registran el mensaje original de PDO, DSN, contrasenas ni usuarios.
En la copia de produccion se escribe en `logs/php-error.log`; el directorio
debe admitir escritura de PHP y permanecer bloqueado al acceso web.

Comprobaciones aisladas, sin conectarse a la base del negocio:

```text
php tests/configuration_v7.php
php tests/configuration_hosting.php
php tests/startup.php
```

El constructor de `Database` y `connectionOptions()` conservan los parametros
de conexion, el juego de caracteres, la cache y las restricciones de pruebas.
Este cambio no requiere importar SQL, migrar tablas ni cambiar el archivo `.env`.
