# Fallos de despliegue: reloj y triggers de MySQL

## Coolify: System time is out of sync with GitHub API time

Este fallo ocurre antes de construir la aplicación. El desfase de 85 segundos no se corrige cambiando `APP_TIMEZONE`, `TZ` ni la zona horaria de PHP. El mensaje `No such container` durante la limpieza no es la causa del despliegue fallido.

En el host Linux donde se ejecuta **Coolify** (también si es distinto del destino de la aplicación), comprueba:

```sh
date -u
timedatectl status
timedatectl timesync-status
```

Si el host usa systemd-timesyncd:

```sh
sudo timedatectl set-ntp true
sudo systemctl restart systemd-timesyncd
timedatectl status
```

Si ya usa chrony, usa ese servicio en lugar de activar un segundo sincronizador. Comprueba `chronyc tracking` y sus fuentes. Espera a que el reloj figure sincronizado y reintenta el despliegue. Si el reloj ya está correcto y persiste el error, revisa la versión de Coolify y la respuesta Date de GitHub; no desactives validaciones de autenticación.

## GitHub Actions / MySQL: migración extend_marketing_identity

La migración crea cuatro triggers que impiden editar o borrar el historial de marketing. Con binlog activo y `log_bin_trust_function_creators=OFF`, un usuario limitado a la base recibe el error MySQL **1419** al crearlos, aunque tenga permiso `TRIGGER`.

Como administrador del recurso **MySQL**, no en la consola de la aplicación, comprueba:

```sql
SELECT @@GLOBAL.log_bin, @@GLOBAL.log_bin_trust_function_creators;
SHOW GRANTS FOR CURRENT_USER;
```

En una instancia administrada para esta aplicación, tras evaluar las implicaciones para replicación y los demás usuarios con permisos de crear rutinas/triggers, configura:

```sql
SET PERSIST log_bin_trust_function_creators = ON;
```

Alternativa persistente: añade `--log-bin-trust-function-creators=1` al arranque del recurso MySQL en Coolify y reinicia ese recurso en una ventana de mantenimiento. Esto no es una variable `DB_*` de Laravel. No concedas `SUPER` a la aplicación, no elimines los triggers ni desactives el binlog como solución rápida. La cuenta de migración sigue necesitando permiso `TRIGGER` sobre su base.

CI configura esta opción únicamente en sus instancias desechables: mediante el administrador del servicio y mediante la opción de arranque del contenedor de prueba de la imagen. La aplicación mantiene credenciales limitadas a su base.

**Si la migración ya falló contra una base persistente**, no la repitas a ciegas: MySQL puede haber conservado columnas y tablas aunque la migración no figure aplicada. Haz respaldo, consulta `php artisan migrate:status` e inspecciona el esquema con un administrador para preparar una recuperación que conserve los datos. No uses `migrate:fresh`, `db:wipe` ni marques manualmente la migración como completada. El runner `tests/production-prepare.php` exige una base de prueba nueva y vacía; no debe apuntarse a producción.

Referencias: [restricciones de MySQL para binlog y triggers](https://dev.mysql.com/doc/refman/8.0/en/stored-programs-logging.html), [comprobación del reloj en Coolify](https://github.com/coollabsio/coolify/blob/main/bootstrap/helpers/github.php).
