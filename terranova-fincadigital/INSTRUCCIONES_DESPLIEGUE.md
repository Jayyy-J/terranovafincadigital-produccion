# Guía de Despliegue: Terranova Finca Digital en Hostinger

## Introducción

Este documento proporciona una guía detallada para desplegar la aplicación "Terranova Finca Digital" en un entorno de hosting compartido de Hostinger. Sigue estos pasos cuidadosamente para asegurar una instalación correcta y segura.

**Prerrequisitos:** Necesitarás acceso a tu panel de control de Hostinger (hPanel).

---

### Paso 1: Preparación de la Base de Datos

Primero, configuraremos la base de datos MySQL donde la aplicación almacenará toda la información.

#### 1.1. Crear la Base de Datos y el Usuario

1.  En tu hPanel de Hostinger, navega a la sección **Bases de datos** y haz clic en **Bases de Datos MySQL**.
2.  En la sección "Crear una nueva base de datos MySQL", introduce un nombre para tu base de datos. Por ejemplo: `terranova_db`. Hostinger le añadirá un prefijo (ej. `u123456789_terranova_db`). **Apunta el nombre completo**.
3.  Crea un nuevo usuario de base de datos. Introduce un nombre de usuario (ej. `terranova_user`) y una contraseña segura. **Guarda estas credenciales**, las necesitarás más tarde.
4.  Haz clic en **Crear**. La base de datos y el usuario se crearán y se asignarán automáticamente.

#### 1.2. Importar la Estructura de Tablas

1.  Vuelve a la sección **Bases de datos** en hPanel y haz clic en **phpMyAdmin**.
2.  Busca tu base de datos recién creada en la lista y haz clic en **Entrar a phpMyAdmin**.
3.  Una vez dentro de phpMyAdmin, selecciona tu base de datos en la columna de la izquierda.
4.  Haz clic en la pestaña **Importar** en el menú superior.
5.  En la sección "Archivo a importar", haz clic en **Seleccionar archivo** y elige el archivo `init.sql` que se encuentra en la raíz de este proyecto.
6.  Deja las demás opciones con sus valores por defecto y haz clic en el botón **Importar** al final de la página.
7.  Si todo va bien, verás un mensaje de éxito y las tablas (`users`, `farms`, `animals`, `lots`) aparecerán en la columna de la izquierda.

---

### Paso 2: Subida de Archivos

Ahora subiremos los archivos del backend (API) y del frontend (la web pública) al servidor.

1.  En hPanel, ve a la sección **Archivos** y haz clic en **Administrador de Archivos**.
2.  **Sube el Frontend:**
    *   Navega dentro de la carpeta `public_html`. **Esta carpeta es la raíz de tu sitio web.**
    *   Sube **todo el contenido** de la carpeta `public_html` de este proyecto a la carpeta `public_html` de tu servidor. Deberías ver `index.html`, `login.html`, etc., directamente dentro de `public_html`.
3.  **Sube el Backend:**
    *   Vuelve al directorio raíz de tu hosting (donde está `public_html`, pero no dentro de ella).
    *   Crea una nueva carpeta llamada `api`.
    *   Abre la carpeta `api` que acabas de crear y sube **todo el contenido** de la carpeta `api` de este proyecto dentro de ella.

---

### Paso 3: Instalación de Dependencias (Composer)

La API necesita una librería externa para gestionar los JSON Web Tokens (JWT). Esta dependencia se gestiona con Composer.

**Importante:** Este paso se realiza en tu ordenador local **antes** de subir los archivos de la `api`, o después de subirlos si olvidas este paso.

1.  Asegúrate de tener [Composer](https://getcomposer.org/) instalado en tu ordenador.
2.  Abre una terminal o línea de comandos en tu ordenador.
3.  Navega hasta la carpeta `api` de este proyecto.
4.  Ejecuta el siguiente comando:
    ```bash
    composer install
    ```
5.  Esto creará una carpeta llamada `vendor` dentro de `api`.
6.  Asegúrate de subir esta carpeta `vendor` junto con los demás archivos a la carpeta `api` de tu servidor, como se indicó en el Paso 2.

---

### Paso 4: Configuración de Secretos (`.env`)

Debes configurar un archivo con las credenciales de la base de datos y una clave secreta para los JWT.

1.  En el **Administrador de Archivos** de Hostinger, navega a la carpeta `api`.
2.  Crea un nuevo archivo llamado `.env` (empieza con un punto).
3.  Edita el archivo `.env` y pega el siguiente contenido. **Reemplaza los valores de ejemplo con tus propias credenciales.**

```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=el_nombre_completo_de_tu_bd  # ej: u123456789_terranova_db
DB_USER=el_usuario_de_tu_bd        # ej: u123456789_terranova_user
DB_PASS=la_contraseña_que_creaste
JWT_SECRET_KEY=genera_una_clave_secreta_muy_larga_y_aleatoria_aqui
```

**Para `JWT_SECRET_KEY`:** Usa un generador de contraseñas online para crear una cadena de texto larga y aleatoria (más de 50 caracteres es una buena práctica).

---

### Paso 5: Confirmación Final

¡Todo está listo! En un entorno de hosting compartido, no necesitas "iniciar" un servidor. El servidor web (Apache/LiteSpeed) de Hostinger ya está funcionando.

1.  Abre tu navegador y visita tu dominio (ej. `https://tudominio.com`).
2.  Deberías ver la página de inicio de "Terranova Finca Digital".
3.  **Prueba el flujo completo:**
    *   Crea una nueva cuenta desde la página de registro.
    *   Inicia sesión con tus nuevas credenciales.
    *   Crea una finca.
    *   Entra a la finca y añade un animal y un lote.

Si puedes completar todos estos pasos, ¡el despliegue ha sido un éxito!
