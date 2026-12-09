# CateringControl

Aplicación web para la gestión de servicios de catering, control de inventario, cálculo de porciones y reducción del desperdicio de alimentos.

Proyecto final del curso SC-502 Ambiente Web Cliente Servidor de la Universidad Fidélitas.

## Integrantes

- Steven Piedra Brenes
- Ignacio Araya Cambronero
- Sebastian Montiel Rojas
- Javier Araya Largo

## Tecnologías utilizadas

- HTML5
- CSS3
- JavaScript
- PHP
- MySQL
- XAMPP
- Git y GitHub

## Funcionalidades

- Inicio y cierre de sesión.
- Control de acceso mediante roles.
- Registro y gestión de eventos.
- Administración de menús y recetas.
- Cálculo automático de porciones e insumos.
- Generación de listas de compras.
- Control de inventario mediante FEFO.
- Registro de sobrantes.
- Reportes de costos y desperdicios.
- Administración de usuarios, categorías, unidades e insumos.

## Instalación

1. Instalar XAMPP.
2. Descargar el repositorio de GitHub.
3. Colocar el proyecto dentro de la carpeta htdocs.
4. Iniciar Apache y el servidor MySQL.
5. Ejecutar el archivo catering.sql en una base de datos nueva.
6. Revisar la configuración de php/conexion.php.
7. Abrir la aplicación desde el navegador.

## Base de datos

Nombre: catering_sc502

La base de datos contiene 15 tablas relacionadas mediante llaves primarias y foráneas.

## Roles del sistema

Administrador: tiene acceso a todos los módulos del sistema.

Operativo: tiene acceso a los módulos relacionados con la gestión de catering, excepto Administración.

## Almacenamiento

La información se consulta y almacena en MySQL mediante PHP. JavaScript permite actualizar la interfaz y realizar operaciones sin recargar toda la página.

## Repositorio

https://github.com/SebasMonti/catering-web-app

## Universidad

Universidad Fidélitas
Ambiente Web Cliente Servidor
2026