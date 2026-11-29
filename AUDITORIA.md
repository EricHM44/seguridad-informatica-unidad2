# Auditoría y remediación de DVWA — Seguridad Informática, Unidad 2

**Universidad de Talca · 2026 · Rama `auditoria-unidad2`**  
**Repositorio:** https://github.com/EricHM44/seguridad-informatica-unidad2

> **Advertencia:** DVWA es una aplicación deliberadamente vulnerable. Este proyecto NO es una versión íntegramente segura. Instalar y ejecutar **únicamente en una VM propia**, con Apache ligado a `127.0.0.1` y sin exposición a Internet. La mayoría de los otros módulos originales siguen siendo vulnerables.

## 1. Entorno de laboratorio

- Kali Linux en VirtualBox, Apache 2.4, PHP 8.4 y MariaDB 11.8.
- DVWA: `/var/www/html/dvwa`, URL **solo en Kali**: `http://127.0.0.1/dvwa/`.
- Evaluación en nivel **Low**. Se utilizaron únicamente cuentas y datos ficticios.
- Rama Git `auditoria-unidad2`, estado vulnerable de partida `46fa58d`. Las cinco correcciones están en commits individuales.
- Las capturas antes/después y PCAP WiFi/MITM están en el **informe y paquete de evidencia de la entrega**, no se encuentran incorporados a este repositorio Git.

## 2. Preparar DVWA en una VM propia

Instalar dependencias y arrancar servicios:

```bash
sudo apt install -y apache2 libapache2-mod-php php php-mysqli php-gd mariadb-server mariadb-client
sudo systemctl start apache2 mariadb
```

Ajustar `/etc/apache2/ports.conf` para dejar `Listen 127.0.0.1:80`; ejecutar `sudo apache2ctl configtest`, reiniciar Apache y comprobar:

```bash
sudo ss -lntp | grep -E ':80 |:3306 '
```

El servidor web y la base de datos deben escuchar solo en localhost. No habilitar *port forwarding* en VirtualBox. Configurar el repositorio en `/var/www/html/dvwa` y, allí, ejecutar:

```bash
cp config/config.inc.php.dist config/config.inc.php
sudo mariadb -e "CREATE DATABASE IF NOT EXISTS dvwa; CREATE USER IF NOT EXISTS 'dvwa'@'localhost' IDENTIFIED BY 'p@ssw0rd'; GRANT ALL PRIVILEGES ON dvwa.* TO 'dvwa'@'localhost'; FLUSH PRIVILEGES;"
sudo install -d -o www-data -g www-data -m 0750 /var/lib/dvwa-uploads
```

La contraseña `p@ssw0rd` es el valor **público y de demostración** de DVWA: no usar en producción. Inicializar mediante `http://127.0.0.1/dvwa/setup.php` → **Create / Reset Database**. **Después** de crear o restablecer la BD, aplicar:

```bash
sudo mariadb dvwa < auditoria/migrations/001_brute_guard.sql
```

Esta migración debe repetirse tras cada reinicialización de la BD. Iniciar sesión con la cuenta de demostración de DVWA y seleccionar **DVWA Security → Low**.

## 3. Matriz de los cinco hallazgos

| # | Hallazgo | Clasificación | Commit | Comportamiento después del parche |
|---|---|---|---|---|
| 1 | SQL Injection | CWE-89, OWASP A03:2021 | [`dac1b2c`](https://github.com/EricHM44/seguridad-informatica-unidad2/commit/dac1b2c) | ID válido funciona; inyección rechazada |
| 2 | XSS reflejado | CWE-79, OWASP A03:2021 | [`5b5b6ce`](https://github.com/EricHM44/seguridad-informatica-unidad2/commit/5b5b6ce) | La entrada se muestra como texto |
| 3 | CSRF | CWE-352, OWASP A04:2021 (orientativo) | [`e85d002`](https://github.com/EricHM44/seguridad-informatica-unidad2/commit/e85d002) | GET externo sin cambio; POST legítimo funciona |
| 4 | Fuerza bruta | CWE-307, OWASP A07:2021 | [`4f17b29`](https://github.com/EricHM44/seguridad-informatica-unidad2/commit/4f17b29) | Bloqueo temporal tras tres fallos |
| 5 | Carga PHP ejecutable | CWE-434, OWASP A04:2021 (orientativo) | [`17c0042`](https://github.com/EricHM44/seguridad-informatica-unidad2/commit/17c0042) | PHP rechazado; PNG válido aceptado |

### 3.1 SQL Injection

**Ruta:** `/dvwa/vulnerabilities/sqli/`. Archivo `vulnerabilities/sqli/source/low.php`.

- **Antes:** `id=1` mostraba un registro; `1' OR '1'='1' #` producía cinco registros de usuarios ficticios, porque la entrada se concatenaba directamente en el SQL.
- **Corrección:** consultas preparadas de MySQL y SQLite, validación de ID entero y escape HTML de resultados.
- **Después:** el ID `1` sigue devolviendo `admin`; el payload muestra `ID invalido`.

### 3.2 XSS reflejado

**Ruta:** `/dvwa/vulnerabilities/xss_r/`. Archivo `vulnerabilities/xss_r/source/low.php`.

- **Antes:** `<script>alert('XSS Proyecto 2')</script>` producía una alerta en Firefox.
- **Corrección:** `htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` antes de generar HTML.
- **Después:** `Eric` aparece normalmente y el payload se presenta como texto sin ejecutar JavaScript.

### 3.3 CSRF

**Ruta:** `/dvwa/vulnerabilities/csrf/`. Archivos `vulnerabilities/csrf/source/low.php` e `index.php`.

- **Antes:** desde una página propia en `http://localhost:9001/csrf-poc.html`, un enlace GET hacia DVWA cambiaba la contraseña de prueba sin un token.
- **Corrección:** POST, token aleatorio de sesión con `random_bytes`, comprobación con `hash_equals`, rotación tras éxito y actualización SQL preparada.
- **Después:** la misma URL GET ya no modifica la contraseña. El formulario legítimo con token permitió cambiarla y restaurarla a `password`, lo que se corroboró en MariaDB.
- **Límite:** la corrección no convierte el almacenamiento histórico MD5 de DVWA en un mecanismo seguro de producción.

### 3.4 Fuerza bruta y autenticación

**Ruta:** `/dvwa/vulnerabilities/brute/`. Archivos `vulnerabilities/brute/source/low.php`, `vulnerabilities/brute/index.php` y `auditoria/migrations/001_brute_guard.sql`.

- **Antes:** después de tres fallos se aceptaba inmediatamente `admin/password`.
- **Corrección:** formulario POST, consultas parametrizadas, tabla persistente `dvwa_brute_guard` y bloqueo de 60 segundos al tercer fallo.
- **Después:** aparece `Cuenta bloqueada`; la base registra `failures=3` y `locked_until`; pasada la espera vuelve a funcionar el acceso autorizado.

Comprobar la BD:

```bash
sudo mariadb dvwa -e "SELECT username, failures, FROM_UNIXTIME(locked_until) AS bloqueado_hasta FROM dvwa_brute_guard;"
```

**Limitaciones:** el bloqueo por nombre puede causar denegación de cuenta; las operaciones de contador no son completamente atómicas, no hay límite complementario por IP y el sistema original usa MD5. Estas mejoras requieren trabajo adicional y pruebas de regresión.

### 3.5 Carga insegura de archivos

**Ruta:** `/dvwa/vulnerabilities/upload/`. Archivo `vulnerabilities/upload/source/low.php`.

- **Antes:** el archivo PHP de prueba con contenido `<?php echo "PRUEBA_PHP_EJECUTADA_LOCALMENTE"; ?>` podía cargarse y ejecutarse desde `hackable/uploads/`.
- **Corrección:** límite de 2 MiB; comprobación MIME, contenido y dimensiones; decodificación/reconstrucción como PNG, nombre aleatorio y almacenamiento en `/var/lib/dvwa-uploads/` fuera de `DocumentRoot`.
- **Después:** PHP rechazado; imagen PNG real aceptada. Se eliminó el antiguo archivo PHP de prueba del directorio publicado.

## 4. Validación rápida del código

```bash
cd /var/www/html/dvwa
php -l vulnerabilities/sqli/source/low.php
php -l vulnerabilities/xss_r/source/low.php
php -l vulnerabilities/csrf/source/low.php
php -l vulnerabilities/csrf/index.php
php -l vulnerabilities/brute/source/low.php
php -l vulnerabilities/brute/index.php
php -l vulnerabilities/upload/source/low.php
git log --oneline -7
git status
```

Para comparar las cinco modificaciones con el estado previo: `git diff 46fa58d..17c0042`. Para mostrar un parche específico: `git show <hash>`.

## 5. Limitaciones y próximos pasos

1. **DVWA restante sigue vulnerable por diseño.** No exponer el servidor web a otros equipos.
2. El sistema conserva MD5 en autenticación para mantener compatibilidad con DVWA. Un sistema real debe migrar a Argon2id o bcrypt con `password_hash` / `password_verify`, junto con una actualización gradual del esquema.
3. El limitador admite mejoras frente a ataques concurrentes, múltiples IP y bloqueo deliberado de cuentas.
4. Las migraciones, el directorio de subida y la configuración de Apache son **prerrequisitos locales**: no se crean automáticamente al clonar el repositorio.
5. El análisis WiFi y el MITM/TLS se hicieron en redes de laboratorio diferentes: la comparación y esa limitación están documentadas en el informe.
6. Las capturas y PCAP son respaldo externo al repositorio; esta documentación describe los procedimientos, no sustituye su evidencia gráfica.

**Autoría del trabajo práctico:** los cambios se registraron en cinco commits distintos. La defensa debe realizarse personalmente sin herramientas de IA, tal como establece la pauta del curso.
