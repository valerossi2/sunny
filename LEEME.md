# Práctica 9 – Plataforma educativa de cursos (Sunny)

Institución: Fundación Educativa El Buen Pastor. PHP + MySQL + HTML5/CSS3/JS, compatible con XAMPP.

## Instalación en XAMPP
1. Copia la carpeta `Practica 9` dentro de `C:\xampp\htdocs\`.
2. Abre el panel de XAMPP e inicia **Apache** y **MySQL**.
3. Entra a `http://localhost/phpmyadmin`, pestaña **Importar**, y selecciona `database/practica9.sql` (crea la base `practica9`, las 13 tablas y los datos de ejemplo).
4. Si tu MySQL tiene contraseña, cámbiala en `config/database.php`.
5. Abre `http://localhost/Practica%209/`.

## Usuarios
- Administrador: `admin@practica9.local` / `Admin123*` (cámbiala al entrar, en Perfil).
- Estudiantes: se registran en `registro.php`.

## Datos de ejemplo
12 cursos del volante (nombres sin modificar), 5 categorías, 2 módulos × 3 sesiones por curso, 2 evaluaciones de módulo y 1 final (10 preguntas por curso). Nota mínima: 70 %.
Las horas de cada curso son una estimación (12 sábados × horas por sábado; Enfermería 16 sábados). Puedes editarlas en Admin → Cursos.

## Certificados
Se emiten solos al completar todas las sesiones y aprobar todas las evaluaciones. Tienen código único, PDF, impresión y verificación pública (`verificar_certificado.php`).
En Admin → Configuración defines institución, firmante, cargo y puedes subir la imagen de firma institucional y el sello. No se inventan firmas personales.

## Integrar el login de la Práctica 7
Esta práctica trae un login propio y compatible (sesiones PHP, password_hash, roles). Para usar el de la Práctica 7, edita solo estas 3 funciones de `includes/auth.php`: `buscar_usuario_por_email`, `buscar_usuario_por_id`, `crear_usuario`, y ajusta la tabla `usuarios` para que coincida con la de la Práctica 7. No se incluyen la verificación por correo ni el restablecimiento con PHPMailer.

## Seguridad
PDO con consultas preparadas, password_hash, token CSRF en todos los POST, escape XSS, validación de subidas por tipo real y tamaño, nombres aleatorios, PHP bloqueado en `assets/uploads`, roles validados en el servidor.

## Pruebas realizadas (86 comprobaciones automáticas, 0 fallas)
Catálogo y filtros, registro/login, inscripción, sesiones y progreso guardado en MySQL, evaluaciones (intento fallido y aprobado), emisión de certificado, PDF, verificación, privacidad entre usuarios, 403 a no administradores, CSRF, y CRUD completo del panel admin.
