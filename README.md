# Servicio Web Docker - Infraestructura de Servicios

## 1. Descripción del proyecto

Proyecto de infraestructura web desarrollado mediante contenedores Docker y desplegado en la nube mediante Render. Permite ejecutar una aplicación web PHP conectada a una base de datos MySQL.

## 2. Tecnologías utilizadas

- Ubuntu Linux.
- Docker y Docker Compose.
- Apache.
- PHP 8.2.
- MySQL 8.0.
- phpMyAdmin.
- Git y GitHub.
- Render.

## 3. Arquitectura

El proyecto utiliza tres contenedores:

| Contenedor | Función | Puerto |
|---|---|---|
| apache_php | Servidor web Apache y PHP | 8080 |
| mysql_web | Base de datos MySQL | 3306 interno |
| phpmyadmin_web | Administración de MySQL | 8081 |

La persistencia de información se realiza mediante el volumen Docker `mysql_data`.

## 4. Archivos principales

- Dockerfile: configura el servidor Apache y PHP.
- docker-compose.yml: define los tres servicios.
- .env: almacena las variables privadas.
- .env.example: muestra las variables necesarias.
- .gitignore: excluye archivos sensibles.
- src/index.php: contiene la aplicación web.

## 5. Instalación y despliegue

1. Instalar Docker y Docker Compose en Ubuntu.
2. Clonar el repositorio:

   `git clone https://github.com/mcerino255-hub/servicio-web-render.git`

3. Entrar al directorio del proyecto:

   `cd servicio-web-render`

4. Crear el archivo de configuración:

   `cp .env.example .env`

5. Editar las variables:

   `nano .env`

6. Construir e iniciar los servicios:

   `sudo docker compose up -d --build`

7. Verificar los contenedores:

   `sudo docker compose ps`

8. Acceder a la aplicación mediante el puerto 8080 y a phpMyAdmin mediante el puerto 8081.

## 6. Respaldo de la base de datos

Para generar un respaldo:

`sudo docker exec mysql_web sh -c 'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' > backups/respaldo_practica.sql`

El archivo se almacena localmente en la carpeta backups.

## 7. Restauración de la base de datos

Con los contenedores iniciados y el archivo de respaldo disponible:

`sudo docker exec -i mysql_web sh -c 'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < backups/respaldo_practica.sql`

## 8. Persistencia de datos

Docker Compose utiliza el volumen `mysql_data`, asociado a `/var/lib/mysql` dentro del contenedor MySQL. Esto permite conservar la información cuando se reinicia o recrea el contenedor.

Para consultar los volúmenes:

`sudo docker volume ls`

## 9. Administración de servicios

Iniciar:

`sudo docker compose up -d`

Detener:

`sudo docker compose down`

Consultar estado:

`sudo docker compose ps`

Consultar registros:

`sudo docker compose logs`

## 10. Seguridad

Las contraseñas se almacenan en el archivo `.env`, excluido del repositorio mediante `.gitignore`. El archivo `.env.example` permite identificar las variables necesarias sin publicar credenciales reales.

Los respaldos locales también están excluidos del control de versiones.

## 11. Repositorio

https://github.com/mcerino255-hub/servicio-web-render
