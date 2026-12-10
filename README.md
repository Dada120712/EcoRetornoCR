# EcoRetorno CR

### Proyecto Final – Ambiente Web

EcoRetorno CR es una aplicación web que busca incentivar el reciclaje en Costa Rica mediante un sistema de recompensas económicas. Está inspirada en los sistemas de depósito y retorno utilizados en países nórdicos como Suecia, adaptando esta idea a las necesidades de los ciudadanos y las municipalidades costarricenses.

## Funcionalidades del sistema

- Registro e inicio de sesión de usuarios.
- Generación de un código QR único para cada ciudadano.
- Consulta del saldo acumulado y las recompensas obtenidas.
- Consulta de la ubicación y el estado de las máquinas de reciclaje.
- Simulación de depósitos de materiales reciclables.
- Cálculo automático de recompensas.
- Registro de solicitudes de retiro de saldo.
- Historial de depósitos y solicitudes de retiro.
- Panel administrativo para la gestión de usuarios, máquinas, materiales y recompensas.

Las opciones de retiro mediante SINPE Móvil y transferencia bancaria se encuentran disponibles únicamente de forma simulada. No se ha implementado una conexión real con entidades financieras.

## Implementación final

Durante el avance final se integraron los diferentes módulos de la aplicación y se realizó la conexión con MySQL, reemplazando el almacenamiento mediante archivos de texto por una base de datos compartida.

También se implementó la generación gráfica del código QR y se realizaron mejoras en las interfaces, la navegación y las validaciones del sistema. Se efectuaron pruebas desde la aplicación web y MySQL Workbench para comprobar el almacenamiento de información, el cálculo de recompensas, la actualización de saldos y las solicitudes de retiro.

## Tecnologías utilizadas

- HTML5
- CSS3
- JavaScript
- PHP
- MySQL
- XAMPP

## Organización del proyecto

Cada integrante desarrolló su módulo dentro de una carpeta independiente, manteniendo una estructura organizada y facilitando el trabajo colaborativo mediante GitHub. Todos los módulos forman parte de una misma aplicación y comparten una base de datos.

## Integrantes

- Daniel Guzmán Valerín – Inicio, registro e inicio de sesión.
- Emily Leiva Vega – Panel ciudadano, recompensas e historiales.
- Sebastián Domian Zúñiga – Simulador de máquina y solicitudes de retiro.
- Claudio Gabriel Jiménez Monestel – Panel de administración municipal.

## Estado final

EcoRetorno CR se presenta como un prototipo académico funcional, desarrollado mediante la metodología Design Thinking. Su desarrollo demuestra cómo la tecnología puede contribuir al cuidado del medio ambiente, fomentar la participación ciudadana y servir como base para una futura implementación en las municipalidades de Costa Rica.

*Reciclaje, tecnología y sostenibilidad.*