# docs/

## Explicación

Esta carpeta tiene la documentación de análisis y diseño de GRUM.

- `Especificación de requerimientos del sistema - GRUM.md`: los requerimientos funcionales (RF), agrupados por módulo, y los no funcionales (RNF). Es la referencia de lo que el sistema tiene que hacer, y el código cita sus códigos (RF-USR-02, RNF-05...) en los comentarios.
- `Diagrama de casos de uso/`: un diagrama por caso de uso, de CU-01 a CU-10, y las tablas que describen cada uno (actores, requisitos, precondición, flujos, excepciones y postcondición).
- `Diagrama de clases/`: el diagrama de clases del sistema.
- `Diagrama de paquetes/`: el diagrama de paquetes del sistema.
- `Diagrama de la base de datos/`: el modelo entidad-relación (`Diagrama MER/`) y el esquema relacional (`Diagrama ER/`) de la base.

Cada diagrama tiene su archivo fuente (`.puml` de PlantUML para los casos de uso, las clases y los paquetes; `.xml` de draw.io para la base de datos) y su exportación a imagen (`.png` o `.svg`), PDF o HTML, para verlo sin abrir el editor. Las fuentes y las tablas en `.md` de las carpetas de diagramas no se suben al repositorio (ver `.gitignore`), así que ahí solo están las exportaciones.
