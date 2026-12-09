# MatiGuarã — Aplicación educativa gamificada con módulo bilingüe (español–guaraní)

**Pesallaccia Cardozo, María Luz — FACAT-UNAE Encarnación, 2026**
*Proyecto de Grado — Licenciatura en Análisis de Sistemas Informáticos*

Aplicación web para el aprendizaje de la matemática básica en el primer ciclo de la Educación
Escolar Básica (6 a 9 años). Incluye cuatro juegos con retroalimentación bilingüe simultánea
(español y guaraní, con texto y audio), ajuste adaptativo de nivel, logros y rachas, paneles para
docentes, familias y administración, y un diagnóstico pedagógico con IA que se genera solo a pedido
de la docente. «Mati y los números» es una actividad aparte, de apoyo a la docente, que no suma
puntos ni entra en el progreso.

- **Versión actual:** 1.0.1 (etiquetas `v1.0.0` y `v1.0.1`).
- **Aplicación en producción:** https://matiguara.tech
- **Gestión del proyecto:** tablero Scrum en Trello (Product Backlog, Sprint Backlog, Dev, Code Review,
  Testing y Done por Sprint).

---

## Juegos y módulos

| Módulo | Descripción |
|---|---|
| Suma de Frutas | Sumas con frutas, por niveles y grados |
| Flash Matemático | Cálculo rápido con tiempo, 10 niveles y los tres grados |
| Encuentra el par | Memoria: unir cada operación con su resultado |
| El camino a la escuela | Laberinto con obstáculos: se resuelve una operación para avanzar |
| Mati y los números | Actividad de apoyo a la docente (panel «Atención»); no suma puntos ni entra en el progreso. No sustituye una evaluación profesional |

Otros componentes: música de fondo y efectos, mascota Mati con mensajes en ambos idiomas, medallas,
panel de docentes (cuentas, niveles, diagnóstico), panel de familias y panel de administración.

**Audio en guaraní.** Las frases están grabadas y se reproducen desde `public/audio/`; el archivo
`public/audio/gn_indice.json` relaciona cada frase con su audio. Si un audio no existe, la interfaz
sigue funcionando con el texto.

---

## Stack tecnológico

| Componente | Versión / detalle |
|---|---|
| Backend | Laravel **13** (PHP **8.5.12**; `composer.json` exige `^8.3`) |
| Base de datos | MariaDB / MySQL. Base de desarrollo: `matiguara_db` |
| Frontend | Blade + Bootstrap 5.3 y Bootstrap Icons por CDN (no se compilan assets) |
| Audio | Archivos `.mp3`, Web Speech API y Tone.js |
| Desarrollo | XAMPP en Windows (Apache + MariaDB) |
| Producción | VPS con CloudPanel |
| Pruebas | PHPUnit 12 sobre una base separada `matiguara_test` |
| IA | API de Claude (Anthropic), solo a pedido explícito de la docente (RN-05) |
| Cola de tareas | `QUEUE_CONNECTION=sync` por defecto |

> El código se escribe para **Laravel 13 y PHP 8.5.12**; se evitan las funciones obsoletas de PHP 8.4/8.5.

---

## Arquitectura en capas

```
Rutas (routes/web.php) + Middleware (es.docente, es.padre, es.admin, EstudianteActivo)
        ↓
Controllers por dominio (app/Http/Controllers/Auth, Dashboard)
        ↓
Services (app/Services)         ← lógica de negocio (13 servicios)
        ↓
Repositories (app/Repositories) ← TODO el acceso a datos (14 repositorios)
        ↓
Models Eloquent (app/Models)    ← mapeo de tablas y relaciones
        ↓
MariaDB
```

Regla: los controladores, servicios, helpers (`app/Support`) y jobs **no consultan los modelos
directamente**; piden los datos a un repositorio, que se recibe por inyección en el constructor
(autowiring del contenedor de Laravel). Los modelos conservan sus relaciones y *scopes*.

| Repositorio | Responsabilidad |
|---|---|
| `SesionRepository` | Sesiones de juego, movimientos, resúmenes de rendimiento |
| `EjercicioRepository` | Ejercicios y niveles (siguiente, anterior, adyacente) |
| `EstudianteRepository` | Cuentas, progreso, rachas, búsquedas por código y correo |
| `MemoriaRepository` | Tarjetas y movimientos de «Encuentra el par» |
| `LaberintoRepository` | Tableros, obstáculos y recorridos de «El camino a la escuela» |
| `NumerosRepository` | Datos de «Mati y los números» |
| `LogroRepository` | Catálogo y logros obtenidos |
| `JuegoRepository` | Juegos activos, niveles por grado, configuración |
| `MensajeRetroRepository` | Mensajes de retroalimentación bilingües |
| `DiagnosticoRepository` | Diagnósticos pedagógicos generados |
| `DocenteRepository` | Clase del docente: matrículas, alumnos propios, juegos habilitados, altas y bajas |
| `UsuarioRepository` | Cuentas de usuario (correo de personal, cuentas de familia) |
| `PadreRepository` | Vínculos familia–estudiante |
| `InstitucionRepository` | Instituciones y su configuración operativa |

Única excepción deliberada: `app/Providers/EstudianteProvider.php` (proveedor de autenticación de
estudiantes de Laravel), el adaptador del framework hacia la base de datos para el login.

---

## Instalación en XAMPP (Windows)

1. Instalar XAMPP con PHP 8.5 (mínimo 8.3) y MariaDB/MySQL, y Composer 2.
2. Copiar el proyecto en `C:\xampp\htdocs\app-educativa` y, dentro de esa carpeta:
   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
3. Iniciar **Apache y MySQL** desde el panel de XAMPP (si MySQL está apagado, el login falla con
   `SQLSTATE[HY000] [2002]`).
4. Crear la base vacía en phpMyAdmin (cotejamiento `utf8mb4_unicode_ci`):
   ```sql
   CREATE DATABASE matiguara_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
5. Editar `.env`:
   ```env
   APP_NAME="MatiGuarã"
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://localhost/app-educativa/public

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=matiguara_db
   DB_USERNAME=root
   DB_PASSWORD=

   QUEUE_CONNECTION=sync
   SESSION_DRIVER=file
   SESSION_LIFETIME=30   # minutos de inactividad antes de cerrar la sesión (tablets compartidas)

   # Diagnóstico con IA (RF-10). Sin clave, el diagnóstico se genera con datos locales.
   CLAUDE_API_KEY=
   CLAUDE_MODEL=claude-sonnet-4-6
   CLAUDE_MAX_TOKENS=1000
   ```
   El archivo `.env` no se sube a GitHub y la clave de la API nunca debe publicarse.
6. Crear las tablas y cargar los datos iniciales:
   ```bash
   php artisan migrate --seed
   php artisan db:seed --class=MemoriaJuegoSeeder          # «Encuentra el par»
   php artisan db:seed --class=ContenidoGrados23Seeder     # contenido de 2.° y 3.er grado (ejecutar al final)
   ```
7. Abrir `http://localhost/app-educativa/public` (o `php artisan serve` → `http://localhost:8000`).

### Limitación conocida del contenido de los juegos en instalaciones nuevas
Varias migraciones ajustan el **contenido** de juegos ya cargados (ampliación de «Suma de Frutas»,
«Flash Matemático» a 10 niveles, tiempos, «Encuentra el par» v2). Se ejecutan *antes* de los
sembradores y, si el juego todavía no existe, no hacen nada. Por eso una instalación nueva queda con
el contenido inicial de los sembradores y no con el de la base usada en la prueba piloto. Para
reproducir exactamente ese contenido hay que restaurar un respaldo (`mysqldump`). Consolidar el
contenido en los sembradores queda como trabajo futuro.

---

## Pruebas automatizadas

La suite cubre repositorios, servicios (puntaje, regla adaptativa 3/2, logros, retroalimentación,
memoria, laberinto, números), desbloqueo de niveles, baja automática de egresados, el comportamiento
HTTP de los paneles y el acceso de familias. Último resultado registrado (8 de diciembre de 2026):
**534 pruebas aprobadas, 25 814 aserciones**.

**SEGURIDAD:** `RefreshDatabase` borra y recrea todas las tablas de la base configurada. Por eso las
pruebas usan una base **aparte** (`phpunit.xml` fija `DB_DATABASE=matiguara_test`) y se niegan a
correr si el nombre de la base no termina en `_test`.

```sql
CREATE DATABASE matiguara_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
```bash
php artisan test
```

---

## Cuentas de prueba (solo entorno local)

Los sembradores `UsuariosSeeder` y `EstudiantesSeeder` crean cuentas de demostración (una
administradora, dos docentes, una familia y cinco estudiantes) **solo para desarrollo en
localhost**. Sus datos de acceso están en esos archivos. Las cuentas de la aplicación en producción
son otras y no se publican.

Las familias también pueden entrar por «Acceso para familias» (`/familias`) con el **correo del
tutor** (cargado por la docente en *Cuentas*) y el **código del niño o niña**.

---

## Estructura principal

```
app-educativa/
├── app/
│   ├── Console/Kernel.php            ← tarea diaria de baja de egresados (RF-18)
│   ├── Http/Controllers/
│   │   ├── Auth/                     ← login de adultos, estudiantes y familias
│   │   └── Dashboard/                ← Docente, Estudiante, Memoria, Laberinto, Numeros, Tamizaje,
│   │                                    Descanso, Padre, Admin, DocenteNiveles
│   ├── Http/Middleware/              ← EsDocente, EsPadre, EsAdmin, EstudianteActivo
│   ├── Jobs/EgresadoCleanupJob.php   ← desactivación de cuentas de egresados
│   ├── Models/                       ← modelos Eloquent
│   ├── Providers/EstudianteProvider.php
│   ├── Repositories/                 ← acceso a datos (14 repositorios)
│   ├── Services/                     ← lógica de negocio (13 servicios)
│   └── Support/                      ← DesbloqueoNiveles, ayudas y utilidades
├── database/migrations/              ← esquema y ajustes de contenido
├── database/seeders/                 ← datos iniciales
├── public/audio/                     ← audios en guaraní, música y efectos; gn_indice.json
├── resources/views/                  ← admin, docente, estudiante, padre, auth, layouts
├── routes/web.php
└── tests/                            ← pruebas automatizadas (PHPUnit)
```

---

## Cierre del año lectivo (RF-18, RN-10) y grados anteriores (RF-17)

- En **Cuentas**, el docente elige un alumno y pulsa *Cerrar año*: 1.° y 2.° pasan al grado siguiente
  (misma institución y docente; solo si ya hay niveles de juego cargados para ese grado) y 3.° egresa.
- Al egresar se calcula `estudiantes.fecha_baja_programada` = fecha de cierre + *meses de
  conservación* de la institución (4 por defecto, configurable por la administradora). La tarea diaria
  (`egresados-cleanup`, 02:00 America/Asuncion) desactiva la cuenta cuando esa fecha llega; el
  historial se conserva. Para que la tarea corra hay que programar `php artisan schedule:run` cada
  minuto (Programador de tareas de Windows o cron).
- El egresado no puede jugar, pero ve su progreso hasta la baja.
- El estudiante ve el progreso de su grado activo; los grados anteriores solo si la institución activó
  *permitir acceso a grados anteriores*. El docente ve todo el historial del alumno.
- Contenido por grado: `DatabaseSeeder` y `MemoriaJuegoSeeder` cargan solo 1.° grado.
  `ContenidoGrados23Seeder` (o la migración `2026_10_21_000001`, en una base ya existente) agrega 2.° y
  3.er grado a «Suma de Frutas» y a «Encuentra el par»; «Flash Matemático» ya trae los tres grados
  mediante una migración de datos. Mientras un grado no tenga niveles, el pase a ese grado se rechaza.

---

## Estado del proyecto

Versión 1.0.1, en producción desde diciembre de 2026. Tuvo una prueba piloto exploratoria de diez
días con una institución, cuatro docentes y 15 estudiantes (311 partidas); los resultados se
describen en la tesis y **no tienen significancia estadística**.

Limitaciones conocidas:
- La multiplicación y la división no están implementadas.
- No hay monitoreo continuo de disponibilidad ni una matriz de dispositivos y navegadores.
- El contenido de los juegos todavía no está consolidado en los sembradores (ver arriba).

---

*TFG — Pesallaccia Cardozo, M. L. | FACAT-UNAE Encarnación | 2026*
