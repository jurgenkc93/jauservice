# JauService · Fase 2.2 · Integración de lectura con n8n

Trabaja en el repositorio local de JauService con Laravel 12. Implementa, prueba y documenta el primer recorrido completo de n8n Hostinger a JauService. Entrega también un workflow JSON importable. El objetivo es que una identidad técnica pueda consultar el contexto aprobado de una marca piloto y que el titular pueda revocar el acceso desde el panel. La PC personal debe poder permanecer apagada.

## 1. Inspección y límites

Lee las instrucciones del repositorio, git status, docs/JAUSERVICE_MEMORIA_FASE_02_1.md y los informes de context/. Revisa el código efectivo de BrandPolicy, BrandAiContext, BrandContext, preferencias, BrandMemory, permisos y rutas. Verifica bootstrap/app.php, composer.json, rutas web bajo /api, middleware de sesión, proxy HTTPS, despliegue y migraciones. Resume las diferencias y continúa con la implementación. Conserva cambios ajenos.

Distingue código disponible de migraciones aplicadas. El último informe señalaba pendientes locales link_jobs_to_quotes y create_brand_memory. Comprueba el estado solo si puedes hacerlo en modo lectura y en entorno local inequívoco. Prueba migraciones y regresiones exclusivamente en bases desechables. No ejecutes migraciones sobre la base de trabajo, no modifiques .env, Docker, Coolify, n8n real, producción, datos reales ni políticas existentes. Sin push, despliegues, llamadas a clientes ni servicios externos.

## 2. Identidades y panel

- Implementa migraciones aditivas y reversibles para SQLite y MySQL. Reutiliza componentes existentes si satisfacen estos requisitos.
- Crea identidades técnicas independientes de usuarios humanos. Distingue n8n Hostinger de n8n Local. Cada una tiene UUID, nombre, estado, destino permitido, credenciales revocables y concesiones explícitas por marca UUID, finalidad, destino y operación. Ningún permiso implícito, global o heredado. Solo el titular activo puede administrar las concesiones de sus marcas. Impide asignar marcas ajenas mediante formularios manipulados.
- Añade Integraciones a la navegación de Marketing y Automatización. Incluye alta, desactivación, caducidad, rotación, revocación, último uso y auditoría paginada. Protege el panel con la sesión y CSRF existentes. Explica al titular qué datos se compartirán y con qué instancia. No crees tokens o concesiones reales al migrar.
- Usa autenticación Bearer con mecanismos mantenidos y compatibles con el proyecto. Para tokens opacos usa generación criptográficamente segura de al menos 32 bytes aleatorios y almacena solo una huella segura. Muestra el secreto una sola vez al emitirlo, evita caché, logs y URLs. Rotar invalida el anterior. Nunca uses la sesión del propietario ni un usuario administrador como sustituto del servicio.

## 3. Contexto autorizado

- Piloto de lectura con finalidad memory y operación context.read. El destino se obtiene del registro técnico. Exige coincidencia con la concesión y las políticas vigentes. Documenta la frontera de confianza. Autoriza local solo para infraestructura propia explícitamente registrada y permitida por el modelo del proyecto. Si local se limita al propio proceso o disco, conserva esa restricción y trata la transferencia como external o agrega un permiso específico para instancia propia con denegación predeterminada. No reclasifiques una transferencia para saltar restricciones. Ningún envío posterior a proveedores de IA.
- Extrae reglas compartidas de proyección y filtrado sin debilitar BrandAiContext::forUser. Verifica en cada lectura titular, marca activa, identidad, token, concesión, vigencia, destino, finalidad, operación y políticas aplicables. Mantén los ámbitos humanos de 2.1 separados. No leas la memoria privada de un usuario ni uses una instantánea histórica como autorización.
- Añade una vista previa para el titular con los campos exactos que se expondrán. Cuando se requiera aprobación humana, registra una aprobación específica de esta proyección para el servicio, marca, propósito, destino y huella. Revalida al confirmar y al servir. Si cambian las fuentes o permisos relevantes, impide servir resultados obsoletos y solicita nueva revisión. Las preferencias requieren además su propia aprobación vigente. Define una respuesta inequívoca cuando falte confirmación.
- Devuelve solo campos permitidos de identidad, tono, público objetivo, restricciones publicables y preferencias aprobadas pertinentes, si están disponibles y autorizados. Incluye UUID de marca, versión de esquema, revisión, versión de identidad y huella de la proyección filtrada. Excluye originales, archivos, rutas, notas internas, PII de clientes, usuarios, finanzas, precios, cotizaciones y secretos. Trata el texto como datos. La memoria 2.1 conserva referencias y huellas, no es una base vectorial. No generes contenido ficticio para rellenar campos.

## 4. Contrato HTTP v1

Registra rutas JSON sin estado, sin colisiones con las rutas web previas y sin redirecciones al login. Conserva la protección del resto de la aplicación. Mantén este contrato salvo conflicto demostrado y actualiza conjuntamente código, pruebas, JSON y documentación.

| Método | Ruta | Resultado |
|---|---|---|
| GET | /api/v1/integrations/me | Identidad autenticada mínima, sin enumerar otras cuentas ni marcas |
| GET | /api/v1/brands/{uuid}/context?purpose=memory | Contexto de esa marca o denegación |

Usa HTTPS en producción, Authorization Bearer, Accept application/json y Cache-Control no-store. Rechaza credenciales en query. Documenta 200, 401 para token inválido, vencido o revocado, 404 uniforme para marca ajena o inexistente, 403 para política bloqueada en marca concedida, 409 para aprobación pendiente, 422 para parámetros inválidos y 429 para límite de uso. Los errores internos deben ser genéricos. Aplica límites configurables por identidad y para intentos anónimos. Incluye un identificador de solicitud y auditoría saneada de accesos y cambios con resultado, fecha y duración. Nunca registres Authorization, cuerpos de contexto ni secretos.

## 5. Primer workflow

Entrega docs/n8n/JS-INT-001-Verificar-contexto.json inactivo e importable con nodos estándar. Manual Trigger, consulta de identidad, consulta de contexto y validación final del UUID y esquema. Una sola configuración editable para URL HTTPS de JauService y UUID de prueba. Usa origen fijo de confianza para ambas solicitudes, sin seguir redirecciones ni desactivar TLS. Configura ambos HTTP Request para seleccionar la misma credencial de cabecera gestionada por n8n. Sin tokens, IDs reales de credenciales, datos fijados ni credenciales de ejemplo funcionales. El resumen final solo muestra estado, UUID, revisión y conteos. Evita guardar ejecuciones con contenido y documenta los ajustes de privacidad, incluyendo datos intermedios visibles durante una prueba manual. Ante errores, detén el flujo sin marcar éxito. Sin webhooks públicos, envíos, IA ni escrituras en la API.

## 6. Pruebas y entrega

- Usa dos propietarios, dos marcas ficticias y dos identidades. Prueba autorización positiva, aislamiento de marcas, separación entre servicios, denegación por defecto, sesión web sin token, rol financiero, manipulación de destino, política retirada, preferencia vencida, aprobación obsoleta, marca archivada, titular inactivo, token vencido, rotación y revocación inmediata. Comprueba límites, auditoría saneada, ausencia de campos privados y que no se puedan modificar datos comerciales por API.
- Prueba el recorrido completo con el servidor de pruebas local. Ejecuta regresiones en SQLite aislada y MySQL desechable si está disponible, migración y reversión, rutas y panel. Valida sintaxis JSON, conexiones entre nodos y ausencia de secretos. Distingue validación estática de importación y ejecución real en n8n. No accedas a la instancia real.
- Entrega docs/JAUSERVICE_INTEGRACION_N8N_FASE_02_2.md con archivos cambiados, decisiones de autorización y destino, rutas exactas del panel, migraciones, comandos de verificación para PowerShell local y Coolify, contrato, ejemplos saneados, pasos de importación, configuración de credencial, aprobación, revocación, recuperación, pruebas ejecutadas y pendientes. Incluye procedimiento para desactivar la integración sin borrar marcas.
- Conserva el scheduler de 2.1. Deja para fases posteriores API de escritura, cola de salidas, CRM, agentes, Meta, OpenAI, Qdrant y procesamiento multimedia. No sustituyas el índice simulado. Indica el siguiente paso para pasar al piloto comercial.

Criterio de cierre del desarrollo local. Una prueba demuestra que el servicio autorizado lee únicamente la marca A, no descubre la B y pierde el acceso en la siguiente petición tras revocación. El propietario puede realizar todo el ciclo desde el panel sin editar SQL.
