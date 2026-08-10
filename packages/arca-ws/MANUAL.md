# Manual de uso — ARCA Web Services (`arca_ws`)

Módulo para **tu proyecto Drupal**: integración con **ARCA (ex AFIP)** — autenticación **WSAA** y, en etapas posteriores, **web services de negocio** (padrón, **WSFEv1**, etc.). Este documento describe lo que está disponible **hoy** y cómo operarlo desde la administración del sitio (también con **DDEV** si lo usás en desarrollo).

---

## 1. Alcance actual

| Área | Estado |
|------|--------|
| Configuración global (ambiente, URLs **WSAA** únicamente) | Disponible |
| **Emisores fiscales** (un perfil por CUIT emisor + certificados homo/prod + passphrase en State) | Disponible |
| **Servicios ARCA** (listado configurable por servicio de negocio) | Disponible |
| Asistente shell `arca-cert-wizard.sh` (OpenSSL + opcional sincronización con Drush) | Disponible |
| Núcleo WSAA (TRA, firma, `loginCms`, caché de TA reutilizable en código) | Disponible |
| **Probar** un servicio (WSAA + llamadas según tipo: padrón `dummy`/`getPersona`; **WSFEv1** `FEDummy`/`FECompUltimoAutorizado`) | Disponible desde el listado de Servicios |
| Cliente técnico **WSFEv1** en PHP (`WsfeClient`: `FECAESolicitar`, etc.) | Disponible para uso desde código |
| **Facturas manuales** (formulario admin + persistencia de CAE) | Implementado en submódulo `arca_ws_comprobante` |

Para emitir comprobantes reales hace falta **dejar listo ARCA en cada ambiente** (certificado, autorización `wsfe`, punto de venta y tipos en el aplicativo fiscal), **verificar** con «Probar» y luego un **primer `FECAESolicitar`** de prueba.

### 1.1 Glosario rápido (siglas)

Estas siglas aparecen en todo el manual. Se explican acá una sola vez:

| Sigla | Qué significa | Para qué se usa |
|------|----------------|-----------------|
| **ARCA** | Agencia de Recaudación y Control Aduanero (ex AFIP) | Organismo y plataforma de servicios fiscales. |
| **WS** | Web Service | Servicio remoto (SOAP) consumido por el módulo. |
| **WSAA** | Web Service de Autenticación y Autorización | Emite credenciales (`token`/`sign`) mediante `loginCms`. |
| **TRA** | Ticket de Requerimiento de Acceso | XML que se firma y se envía a WSAA para pedir acceso. |
| **TA** | Ticket de Acceso | Respuesta de WSAA con `token` y `sign`, con vencimiento. |
| **WSFEv1 / WSFE** | Web Service de Facturación Electrónica (v1) | Permite consultar último comprobante y solicitar CAE (`FECAESolicitar`). |
| **CAE** | Código de Autorización Electrónico | Autorización fiscal devuelta por ARCA para un comprobante emitido. |
| **WSDL** | Web Services Description Language | Contrato técnico del servicio SOAP (métodos, tipos, estructura). |
| **CUIT** | Clave Única de Identificación Tributaria | Identificador fiscal (11 dígitos) de emisor/contribuyente. |
| **PtoVta** | Punto de venta | Sucursal o numerador habilitado en ARCA para emitir. |
| **CbteTipo** | Tipo de comprobante | Código fiscal del comprobante (p. ej. factura B, C, etc.). |

## 2. Requisitos

- **Drupal** 11.x (el sitio está alineado con 11.3.x).
- **PHP** acorde al core (en DDEV: típicamente 8.3+), con extensiones **openssl** y **soap** (necesarias para «Probar servicio» y futuras llamadas WSAA/SOAP).
- Permiso de administración del sitio o, como mínimo, el permiso del módulo (ver **sección 4**).
- Para el asistente de certificados: **OpenSSL** en el entorno donde ejecutes el script; opcionalmente **DDEV** y proyecto con `.ddev/config.yaml` para que el script pueda llamar a `ddev drush`.

---

## 3. Instalación

Desde la raíz del proyecto (con DDEV levantado):

```bash
ddev drush en arca_ws -y
ddev drush cr
```

El módulo instala la configuración por defecto `arca_ws.settings` (ver `config/install/arca_ws.settings.yml`).

### 3.1 Submódulo de comprobantes (`arca_ws_comprobante`)

Para trabajar con entidades de comprobantes (fiscales y no fiscales), habilitá también el submódulo:

```bash
ddev drush en arca_ws_comprobante -y
ddev drush updb -y
ddev drush cr
```

Si tu proyecto maneja configuración versionada:

```bash
ddev drush cim -y
ddev drush cr
```

El `updb` es importante porque crea/ajusta bundle(s), displays y otras piezas operativas del submódulo.

---

## 4. Permisos

- **Administrar integración ARCA Web Services** (`administer arca ws`)  
  Configurar ajustes globales y CRUD de servicios ARCA. Trátalo como permiso sensible: define quién puede ver rutas a certificados y CUIT en pantalla.

---

## 5. Navegación en la administración

- **Menú:** Configuración → Servicios web → **ARCA Web Services**.
- **Ruta:** `/admin/config/services/arca-ws`
- **Pestañas:**
  - **General:** ambiente (homologación / producción) y URLs **WSAA** (`LoginCms`).
  - **Emisores:** un perfil por **razón social / CUIT emisor** (certificados y clave por ambiente, CUIT de 11 dígitos, notas). La passphrase es **por emisor** (State: `arca_ws.emitter.{id}.passphrase`).
  - **Servicios:** listado de servicios de negocio (alta, edición, **Probar** y baja).

### 5.2 Dónde operar comprobantes (`arca_ws_comprobante`)

Con el submódulo activo, la gestión de comprobantes vive en:

- **Listado de comprobantes:** `/admin/content/comprobante`
- **Alta por tipo:** `/admin/content/comprobante/add`
- **Tipos (bundles):** `/admin/structure/comprobante-types`

El tipo (`bundle`) define comportamiento funcional y permisos por bundle (ver `create/edit/view/delete {bundle} comprobante`).

### 5.1 Matriz operativa (varios emisores / AFIP)

Para cada CUIT que **emite** comprobantes o consultas como titular en los WS, conviene tener una fila clara (hoja interna o checklist):

| CUIT emisor (razón social) | Certificado usado en ARCA (mismo DN para varias filas o uno por sociedad) | Autorización `wsfe` / padrón / etc. en administrador WS | Punto de venta / notas |
|----------------------------|----------------------------------------------------------------------------|----------------------------------------------------------|-------------------------|
| … | … | … | … |

En **Drupal**, cada fila operativa suele corresponder a un registro en **Emisores**. Un mismo par PEM/key puede repetirse en varios emisores si AFIP autorizó el mismo certificado para **varios CUIT representados**; el **TA en disco** se distingue por CUIT + cert para no mezclar tokens.

---

## 6. Configuración general (pestaña «General»)

| Campo | Descripción |
|--------|-------------|
| **Ambiente** | `Homologación` o `Producción`. Selecciona qué URL WSAA y qué endpoints de negocio (por servicio) aplican. |
| **WSAA homologación / producción** | URL del servicio `LoginCms` en cada entorno. Valores por defecto: oficiales AFIP/ARCA. |

**CUIT emisor y certificados** ya no se configuran aquí: usá la pestaña **Emisores**.

Si después de actualizar el módulo el sitio te pide **actualizar la base de datos**, ejecutá **`ddev drush updb`**: la actualización **10003** puede crear un emisor `default` a partir del antiguo «CUIT representada» y rutas de certificado en `arca_ws.settings`, y limpiar esas claves del config global.

Si **desinstalás** el módulo, las passphrases en State (por emisor y la legado global) se eliminan en `hook_uninstall`.

---

## 6.1 Emisores fiscales (pestaña «Emisores»)

| Campo | Descripción |
|--------|-------------|
| **Nombre visible** | Texto para reconocer la sociedad en listados y en el selector de **Probar**. |
| **ID de máquina** | Identificador del registro (p. ej. `default`, `sociedad_a`). |
| **CUIT emisor** | 11 dígitos; en WSFE es el `Auth.Cuit` y debe coincidir con la autorización ARCA para el certificado usado. |
| **Certificados homologación / producción** | Rutas PEM y clave por ambiente (misma convención `private://arca_ws/certs/...` que antes en General). |
| **Passphrase** | Opcional, por emisor; no se exporta en `drush cex`. |
| **Notas** | Uso interno (delegación, contacto, etc.). |

Al guardar se valida legibilidad de archivos y pareja PEM/clave (OpenSSL), igual que antes en General.

---

## 7. Servicios ARCA (pestaña «Servicios»)

Cada fila del listado describe **un web service de negocio** que tu aplicación puede usar (tras el login en **WSAA**): un nombre amigable en pantalla, el **nombre técnico del servicio** que exige ARCA al pedir el ticket de acceso, y las **direcciones (URLs)** del servicio en homologación y/o producción.

Las URLs globales de **WSAA** (`LoginCms`) se configuran en **General**; los **certificados y CUIT emisor** en **Emisores**. En **Servicios** cargás los datos **propios de cada web service de negocio** (padrón, facturación, etc.).

### 7.1 Qué tenés que hacer primero en el sitio de ARCA / AFIP

Antes de registrar el servicio en Drupal, ARCA debe **reconocer** que tu certificado y tu CUIT pueden usar ese web service. El trámite se hace en los portales oficiales de AFIP/ARCA (homologación o producción, según el entorno). En líneas generales:

1. **Contar con certificado y clave** del entorno correcto (homologación o producción), referenciados en el **emisor fiscal** correspondiente en Drupal.
2. **Entrar al autoservicio o administración de web services** que use tu organización en ARCA/AFIP (en homologación suele ser el entorno de testing; en producción, con Clave Fiscal según corresponda).
3. **Crear la autorización de acceso** al servicio deseado: elegís el nombre distintivo (DN) asociado a tu certificado, el **CUIT del computador**, el **CUIT representado**, el **CUIT que autoriza** (cuando el formulario lo pida) y el **servicio** de la lista (por ejemplo *Consulta de la Constancia de Inscripción* / `ws_sr_constancia_inscripcion`).
4. **Comprobá el resultado:** si el portal muestra que la autorización fue **creada correctamente**, ya podés volcar en Drupal el mismo nombre de servicio y las URLs de negocio. Si falla, resolvé el mensaje en ARCA antes de continuar.

Los textos exactos de los menús pueden variar; seguí la guía oficial o la capacitación de tu equipo. Lo importante es que **en ARCA** el servicio quede **autorizado** para el mismo CUIT y certificado que usará **tu proyecto Drupal**.

### 7.2 Qué hacer en tu proyecto Drupal

Cuando la autorización en ARCA esté lista:

1. Entrá a **Configuración → Servicios web → ARCA Web Services → pestaña Servicios** (o la ruta `/admin/config/services/arca-ws/services`).
2. Pulsá **Agregar servicio**.
3. Completá los campos:
   - **Nombre visible:** texto para reconocerlo en el listado (por ejemplo «Constancia de inscripción»).
   - **ID de máquina:** identificador corto del registro en Drupal (solo letras minúsculas, números y guiones bajos); no tiene que coincidir con el nombre ARCA.
   - **Nombre del servicio en WSAA:** el identificador **exacto** que figura en la documentación ARCA y en el trámite de autorización (por ejemplo `ws_sr_constancia_inscripcion`). Sin espacios ni mayúsculas incorrectas: debe coincidir con lo que ARCA espera al emitir el ticket de acceso.
   - **Endpoint negocio — homologación** y **Endpoint negocio — producción:** en el manual de ARCA suele haber dos filas: **«Conexión al servicio»** y **«WSDL del servicio»**. Acá cargá la URL de **conexión** (en general **sin** `?WSDL` al final). La URL con `?WSDL` es el descriptor del contrato; no la uses como endpoint de negocio salvo que tu cliente SOAP lo pida explícitamente. Si solo usás un entorno, podés completar solo el que corresponda y dejar el otro vacío hasta que lo necesites.
   - **Servicio habilitado:** dejalo marcado si querés que el sitio lo considere activo cuando exista código que lo consuma.
4. **Guardar.**

### 7.2.1 Probar un servicio (WSAA + consulta)

En el listado de **Servicios**, cada fila incluye la operación **Probar**. Debés elegir un **emisor fiscal** (certificado + CUIT emisor). El formulario **siempre** pide un **CUIT del contribuyente a consultar** (11 dígitos, sin guiones); por defecto se precarga con el CUIT del emisor elegido (podés cambiarlo, p. ej. para padrón o para el comprador en pruebas WSFE).

La acción:

1. Usa el **ambiente** de **General** (homologación o producción) y el **emisor fiscal** elegido (certificados + **CUIT emisor** de ese perfil). No confundas el CUIT emisor con el **CUIT del formulario** (contribuyente consultado / comprador de prueba).
2. Obtiene un ticket en **WSAA** (`loginCms`) para el **nombre del servicio en WSAA** de esa fila **solo si hace falta**. El TA se persiste de forma **doble**:
   - **State** de Drupal (rápido; clave que incluye ambiente, servicio, CUIT emisor y rutas de cert/clave).
   - Archivo XML en **`private://arca_ws/ta/`** con nombre `TA-{md5}.xml` (hash de servicio + rutas absolutas de certificado y clave; el módulo también reconoce un segundo nombre que incluye el **ambiente** en el hash para no mezclar homologación y producción). Tras un `loginCms` correcto se guarda ahí el XML completo del ticket y se **relee** hasta que la fecha de expiración del XML lo permita. Si ARCA responde *«El CEE ya posee un TA valido…»*, se intenta **recuperar** credenciales desde State o desde esos archivos (incluso si la fecha del XML parece vencida, por posible desfase), y recién si no hay nada persistido hay que esperar al vencimiento del TA en ARCA o copiar un `TA-*.xml` válido desde otra herramienta que use el mismo certificado y servicio.
3. Si el servicio es **WSFEv1** (nombre WSAA `wsfe` o id de configuración `wsfe`): **`FEDummy`** y **`FECompUltimoAutorizado`** con `Auth` (token/sign/Cuit = **CUIT del emisor fiscal** elegido). Punto de venta y tipo por defecto **1** y **6** (`PtoVta` / `CbteTipo` en parámetros adicionales). En **homologación** solamente, si agregás **`FECAE_prueba=1`**, se ejecuta además **`FECAESolicitar`** con una plantilla mínima (Factura B tipo **6** o C tipo **11**). El comprador (DocTipo 80, DocNro) debe ser **distinto del emisor** (AFIP error 10069 si coinciden): usá otro CUIT en el formulario o **`DocNro=…`** / **`CuitReceptor=…`** en parámetros adicionales. En **producción** esa bandera está **deshabilitada** para evitar emisiones accidentales desde «Probar».
4. En caso contrario, llama al método **`dummy`** del web service en el **endpoint de conexión** configurado.
5. Si el servicio es de **padrón / constancia de inscripción** (por ejemplo `ws_sr_constancia_inscripcion` o `ws_sr_padron_a4`, `a10`, `a13`, `a100`, `a5`), además ejecuta **`getPersona`** o **`getPersona_v2`** usando el **CUIT del formulario** como persona a consultar. En otros servicios, por ahora solo se ejecuta `dummy`; el CUIT del formulario sigue siendo obligatorio para mantener el mismo flujo en pantalla.

**Parámetros adicionales:** podés cargar líneas `clave=valor` (comentarios con `#`) para enviar campos extra que pida el manual en `dummy` o `getPersona` (p. ej. datos opcionales en una versión del método). **No podés reemplazar** `token`, `sign`, `cuitRepresentada` ni `idPersona`: los asigna siempre la prueba.

**Firma desde WSDL:** el botón **Cargar firma desde WSDL** usa el endpoint de conexión del servicio + `?WSDL` y lista lo que expone `SoapClient` (métodos y un recorte de tipos). Sirve de guía junto al manual ARCA; el contrato completo puede incluir imports y estructuras anidadas que solo el manual detalla bien.

Si la prueba es **correcta**, verás el resultado de `dummy` y, si aplica, un resumen de la consulta. Si falla, el sitio muestra un mensaje y un **detalle técnico** (útil para soporte). Los datos devueltos pueden incluir información fiscal: tratá el **detalle** como sensible.

**Requisitos del servidor:** extensiones PHP **openssl** y **soap** (habitual en entornos Drupal).

### 7.3 Dónde buscar ID del servicio y endpoints

El **catálogo oficial** de web services de negocio y enlaces a los manuales está en:  
[https://www.arca.gob.ar/ws/documentacion/catalogo.asp](https://www.arca.gob.ar/ws/documentacion/catalogo.asp)

En cada manual, la sección de URLs suele distinguir **conexión al servicio** y **WSDL**. Para los campos **Endpoint negocio** en Drupal usá la URL de **conexión** (sin `?WSDL`), salvo indicación contraria de tu cliente.

### 7.4 Servicio precargado: WSFEv1 (`wsfe`)

El módulo incluye un **config entity** listo para importar / instalar:

| Archivo | Rol |
|---------|-----|
| `config/install/arca_ws.arca_service.wsfe.yml` | Se importa al **habilitar** el módulo en un sitio nuevo. |

| Campo en Drupal | Valor por defecto |
|-----------------|-------------------|
| ID de máquina | `wsfe` |
| Nombre visible | Facturación electrónica (WSFEv1) |
| Nombre del servicio en WSAA | `wsfe` |
| Endpoint homologación | `https://wswhomo.afip.gob.ar/wsfev1/service.asmx` |
| Endpoint producción | `https://servicios1.afip.gov.ar/wsfev1/service.asmx` |

**Sitio que ya tenía `arca_ws` instalado:** ejecutá actualizaciones de base de datos (`drush updb` o **Actualizar base de datos** en admin). El hook `arca_ws_update_10002()` crea el mismo servicio si no existe el id `wsfe`.

**Import manual (p. ej. `drush cim`):** podés copiar el YAML anterior al directorio de sync del sitio y exportar/importar con el prefijo `arca_ws.arca_service.wsfe` — o ejecutar solo el update anterior.

**Documentación normativa y detalle de métodos:** [manual desarrollador COMPG / wsfev1](https://www.arca.gob.ar/fe/documentos/manual_desarrollador_COMPG_v2_10.pdf) y la sección de [factura electrónica / webservice](https://www.arca.gob.ar/fe/ayuda/webservice.asp) en ARCA. Las URLs oficiales pueden cambiar: contrastá con el catálogo antes de producción.

En ARCA debés **autorizar el servicio `wsfe`** para tu certificado (distinto trámite que padrón/constancia). La acción **Probar** ejecuta **FEDummy** + **FECompUltimoAutorizado** (SOAP 1.1, como en el WSDL). Para obtener **CAE** el módulo expone **`FECAESolicitar`** en el cliente PHP (`WsfeClient`); el armado del cuerpo `FeCAEReq` y la persistencia del comprobante siguen el [manual COMPG](https://www.arca.gob.ar/fe/documentos/manual_desarrollador_COMPG_v2_10.pdf) y el roadmap del proyecto.

### 7.4.1 Checklist: dejar ARCA listo para WSFE (homologación **y** producción)

Objetivo: poder **probar en homologación** y, cuando corresponda, **operar en producción** sin sorpresas de configuración. Repetí el checklist **por ambiente** (son certificados y trámites distintos).

| Paso | Homologación | Producción |
|------|----------------|------------|
| 1. Certificado | Par **homologación** (WSASS / flujo de testing AFIP) en `private://…/homologacion/` | Par **producción** (Clave Fiscal / procedimiento vigente) en `private://…/certs/prod/` |
| 2. Autorización WS | En la administración de WS del entorno de prueba: acceso al servicio **`wsfe`** para el DN / CUIT que usás | Igual en **producción**: autorización **`wsfe`** para el certificado y CUIT que usará el sitio |
| 3. CUIT representado | Debe coincidir con el **CUIT emisor** del perfil en Drupal (**Emisores**) cuando probás en ese ambiente | Igual en producción: CUIT del emisor en Drupal = CUIT autorizado en ARCA para ese certificado |
| 4. Facturación en ARCA | Punto(s) de venta y tipos de comprobante habilitados **en el aplicativo fiscal** para ese CUIT (según tu situación impositiva) | Misma lógica en producción; validá con tu asesor los tipos y alícuotas |
| 5. Drupal | **Ambiente** = Homologación; **emisor** con cert homo; servicio `wsfe` con endpoint de homo | **Ambiente** = Producción; **emisor** con cert prod; endpoint prod del `wsfe` |

**Verificación técnica inmediata (sin emitir aún):** en **Servicios** → **Probar** sobre `wsfe`: si **WSAA**, **FEDummy** y **FECompUltimoAutorizado** terminan bien (o el último con errores de negocio solo por datos de prueba), el canal Drupal ↔ ARCA para ese ambiente está sano.

**Siguiente verificación (emisión real de prueba):** un **`FECAESolicitar`** con un `FeCAEReq` válido para ese punto de venta y tipo (datos según COMPG y tablas de códigos). Eso hoy se hace desde **código** o un comando Drush si el proyecto lo agrega; cuando exista, el formulario de **factura manual** reutilizará el mismo cliente.

**Hacia facturas manuales en Drupal:** formulario/admin + reglas de numeración + armado de `FECAEDetRequest` + guardado de CAE, número de comprobante y trazas — encima del cliente `WsfeClient` ya disponible.

### 7.5 Ejemplo: «Constancia de inscripción» (`ws_sr_constancia_inscripcion`)

Si autorizaste en **homologación** el servicio de consulta de constancia de inscripción, un alta típica en Drupal puede ser (valores según manual ARCA; verificá la versión vigente en el PDF del servicio):

| Campo | Valor orientativo |
|--------|-------------------|
| Nombre visible | Constancia de inscripción (padrón) |
| Nombre del servicio en WSAA | `ws_sr_constancia_inscripcion` (ID del servicio para el TA en WSAA) |
| Endpoint — homologación | `https://awshomo.arca.gob.ar/sr-padron/webservices/personaServiceA5` |
| Endpoint — producción | `https://aws.arca.gob.ar/sr-padron/webservices/personaServiceA5` (dominio **.gob.ar**, no `.gov.ar`) |

La URL con `?WSDL` es solo el WSDL; **no** es la que va en «Endpoint negocio» en la configuración habitual.

ARCA puede actualizar dominios o paths: si algo no responde, **contrastá siempre con el manual oficial** del servicio en el catálogo y actualizá solo las URLs en la ficha del servicio en Drupal.

### 7.6 Coherencia entre ARCA y Drupal

Para que todo funcione cuando el módulo ejecute llamadas reales:

- El **ambiente** en **General** debe coincidir con el par de certificados del **emisor** que elijas.
- El **CUIT emisor** del perfil debe ser el mismo **CUIT representado** autorizado en ARCA para ese certificado y servicio (salvo asesoramiento distinto).
- Las rutas **PEM/key** del emisor deben corresponder al DN con el que diste de alta la autorización.

Registrar el servicio en Drupal **deja cargados los endpoints**; la validez operativa la confirmás con **Probar** y, para emitir, con la checklist **7.4.1** y el manual COMPG.

---

## 8. Asistente de certificados (`scripts/arca-cert-wizard.sh`)

Sirve para:

1. Generar en local la **clave privada RSA** y el **CSR (PKCS#10)** con el *subject* alineado a la documentación de AFIP (CUIT en `serialNumber`, etc.).
2. Mostrar **pasos orientativos** para **WSASS** (homologación) o enlaces para **producción**.
3. Opcionalmente: sincronizar con **`drush cset`** el par de rutas del entorno elegido (`_homologacion` o `_production`).

### 8.1 Ejecución típica (desde el repo, con DDEV)

```bash
cd /ruta/a/tu/proyecto/drupal
bash web/modules/custom/arca_ws/scripts/arca-cert-wizard.sh
```

Dentro del contenedor:

```bash
ddev exec bash web/modules/custom/arca_ws/scripts/arca-cert-wizard.sh
```

### 8.2 Opciones por variables de entorno

| Variable | Efecto |
|----------|--------|
| `SKIP_DRUPAL_SYNC=1` | Solo OpenSSL + texto de ayuda; **no** llama a Drush. |
| `OUT_DIR=/ruta` | Por defecto: **`private/arca_ws/certs/homologacion`** o **`.../certs/prod`** según el entorno elegido. |
| `DRUSH_CMD` | Prefijo personalizado para invocar Drush (por defecto el script usa `ddev drush` si existe `.ddev/config.yaml` en la raíz del proyecto). Ejemplo conceptual: `DRUSH_CMD="ddev drush"`. |
| `DRUSH_CWD` | Directorio desde el cual ejecutar `DRUSH_CMD` (si necesitás apuntar a otra raíz). |

### 8.3 Ubicación de archivos (convención del módulo)

Por entorno, bajo **`private/arca_ws/certs/`** en el repo:

| Entorno | Carpeta en disco | `private://` (Drupal) |
|---------|------------------|------------------------|
| Homologación | `private/arca_ws/certs/homologacion/` | `arca_ws/certs/homologacion/private.key`, `.../certificate.pem` |
| Producción | `private/arca_ws/certs/prod/` | `arca_ws/certs/prod/private.key`, `.../certificate.pem` |

En DDEV: `/var/www/html/private/arca_ws/certs/homologacion/` o `.../certs/prod/`.

### 8.4 CUIT del CSR y emisor en Drupal

El asistente usa **un** CUIT para armar el CSR (persona física que opera en WSASS en homologación). El wizard **ya no** escribe CUIT ni certificados en `arca_ws.settings`: tras generar archivos, completá (o editá) un **emisor fiscal** en la pestaña **Emisores** con ese CUIT y las rutas `private://…` indicadas en pantalla.

### 8.5 Referencias oficiales (lectura humana)

- Generación CSR: <https://www.afip.gob.ar/ws/WSASS/html/generarcsr.html>
- Nuevo certificado (WSASS): <https://www.afip.gob.ar/ws/WSASS/html/crearcertificado.html>
- Certificados / documentación WS: <https://www.afip.gob.ar/ws/documentacion/certificados.asp>

---

## 8.1 Submódulo `arca_ws_comprobante` (uso funcional)

Este submódulo implementa el ciclo de vida de comprobantes dentro de Drupal y reutiliza `arca_ws` para la parte WSAA/WSFE cuando el comprobante es fiscal.

### 8.1.1 Bundles disponibles

| Bundle | Objetivo | Comunicación ARCA | Numeración |
|--------|----------|-------------------|------------|
| `comprobante` | Comprobante fiscal (facturas ARCA/WSFE) | Sí (emisión en presave) | Según WSFE (número fiscal) |
| `comprobante_no_fiscal` | Comprobante interno / tipo X (sin validez fiscal) | No | Secuencia propia interna |

### 8.1.2 Flujo fiscal (`comprobante`)

Al guardar:

1. El submódulo valida datos de emisión.
2. Invoca WSFE (`FECAESolicitar`) usando credenciales vigentes.
3. Persiste respuesta fiscal en campos de salida (CAE, vto CAE, resultado, observaciones, número).

Si ARCA rechaza, se guarda estado/observación técnica para diagnóstico.

### 8.1.3 Flujo no fiscal (`comprobante_no_fiscal`)

Al guardar:

1. **No** se llama a WSFE/ARCA.
2. Se asigna `field_arca_cbte_nro` con secuencia propia vía `State` + `Lock` (atómico).
3. El documento queda listo para visualización/impresión como comprobante interno (letra/etiqueta no fiscal).

### 8.1.4 Duplicar comprobantes (VBO)

La vista de comprobantes incluye la acción masiva:

- **Duplicar comprobante (sin CAE ni respuesta ARCA)**  
  (`arca_ws_comprobante_duplicate_without_arca_response`)

Comportamiento:

- Copia campos del comprobante origen.
- Limpia campos de respuesta ARCA/WSFE para evitar arrastrar CAE/resultado previo.
- Requiere permisos de creación del bundle destino (o permisos administrativos).

### 8.1.5 PDF de comprobantes

El submódulo incluye template y estilos de PDF para `entity_print`:

- Template: `web/modules/custom/arca_ws/modules/arca_ws_comprobante/templates/comprobante-pdf.html.twig`
- CSS: `web/modules/custom/arca_ws/modules/arca_ws_comprobante/css/comprobante-pdf.css`

Notas de funcionamiento:

- Layout optimizado para Dompdf (estructuras HTML conservadoras).
- Para comprobantes no fiscales, CAE/QR/resultado fiscal se muestran como no aplicables.
- En factura clase C, el IVA puede mostrarse como no discriminado según reglas implementadas.

### 8.1.6 Campos y displays del no fiscal

El bundle `comprobante_no_fiscal` usa displays propios (form/view/pdf).  
Si un campo aparece “desactivado” en UI tras cambios de config:

```bash
ddev drush cim -y
ddev drush updb -y
ddev drush cr
```

Además, hacé recarga dura del navegador (`Ctrl+F5`) en la pantalla de “Gestionar presentación”.

### 8.1.7 Operación recomendada (check rápido)

1. Crear comprobante no fiscal desde `/admin/content/comprobante/add`.
2. Verificar que se asigne número no fiscal automáticamente.
3. Probar impresión PDF.
4. Crear comprobante fiscal de prueba en homologación.
5. Verificar CAE/resultado y trazabilidad en campos técnicos.

---

## 9. `settings.local.php`, `private/` y `config/sync`

En muchos equipos, el proyecto incluye **`web/sites/default/settings.local.php`** (archivo cargado al final de `settings.php` cuando existe). Sirve para apuntar la carpeta de configuración y el espacio **private** sin tocar el core:

| Ajuste | Valor | Nota |
|--------|--------|------|
| `config_sync_directory` | `../config/sync` | Relativo al docroot `web/` → carpeta **`config/sync`** en la raíz del proyecto; ideal para `ddev drush cex` / `cim`. |
| `file_private_path` | `../private` | Fuera del webroot; `private://` apunta a **`private/`** en la raíz del repo. |

- Carpeta **`config/sync`**: aquí se exporta la configuración para control de versiones.
- Carpeta **`private/`**: material sensible en **`private/arca_ws/certs/homologacion/`** y **`private/arca_ws/certs/prod/`** (ver `.gitignore` en la raíz del repo).

Si en algún entorno **no** usás `settings.local.php`, definí `config_sync_directory` (y `file_private_path`) donde corresponda.

### Export / import típico (DDEV)

```bash
ddev drush cex -y
ddev drush cim -y
```

## 10. Configuración exportable y entornos

- `arca_ws.settings` **sí** forma parte de la configuración de Drupal (export/import con `drush cex` / `cim`).
- La **passphrase** y cualquier secreto en State **no** viajan con `cex`: planificá secretos por entorno (DDEV, CI, producción) según tu política.

Recomendación: no versionar claves ni PEM (ver `.gitignore` en la raíz). Documentá en equipamiento interno cómo obtener certificados en cada entorno.

---

## 11. Resolución de problemas

| Síntoma | Qué revisar |
|---------|-------------|
| Error de servicio al abrir el formulario General | Probá vaciar caché (`ddev drush cr` o desde Rendimiento). Si el mensaje persiste tras actualizar Drupal o el módulo, consultá con quien mantenga el sitio. |
| «No se puede leer el archivo» en rutas | Ruta absoluta correcta **dentro del contenedor** DDEV; o relativa a `private://` con archivos en `<repo>/private/…`. Permisos `600`/`640` razonables en clave y certificado. |
| `cset` / `ddev drush` falla desde el script | `ddev start`, módulo `arca_ws` habilitado, y ejecución desde la raíz donde está `.ddev`. |
| **Probar** falla en WSAA, `dummy` o `getPersona` | En ARCA: servicio autorizado para tu certificado y CUIT. En Drupal: **General** (ambiente) + **emisor** correcto (CUIT + certificados del ambiente); en **Probar**, CUIT de contribuyente válido. Endpoint de **conexión** según manual ARCA. Extensiones PHP **openssl** y **soap**. |
| `SOAP-ERROR: Parsing WSDL: Couldn't load from 'https://aws.arca.gov.ar/…'` o *failed to load external entity* | El host **`aws.arca.gov.ar`** no resuelve en DNS (dominio incorrecto). Usá **`https://aws.arca.gob.ar`** (**.gob.ar**), igual que en homologación (`awshomo.arca.gob.ar`). Corregí el **endpoint producción** del servicio en `/admin/config/services/arca-ws` → Servicios. |
| Mismo error de WSDL contra **`servicios1.afip.gov.ar`** (WSFEv1) con **OpenSSL 3** / PHP reciente | El servidor AFIP puede usar parámetros TLS legacy; OpenSSL 3 los rechaza por defecto y PHP no puede bajar el WSDL. El módulo aplica **`DEFAULT@SECLEVEL=1`** en el `stream_context` del `SoapClient` (WSFE, padrón, WSAA). Actualizá `arca_ws` y vaciá caché. Si persiste: comprobar firewall/DNS del servidor hacia ese host. |
| WSAA OK pero `dummy` con fault **vacío** o extraño | Los WS de **padrón / constancia** en el WSDL usan binding **SOAP 1.1**; con SOAP 1.2 el servidor puede responder mal. El módulo usa **SOAP 1.1** para el WS de negocio. En padrón, `dummy` va **sin** credenciales en el cuerpo (tipo vacío en el esquema). |
| *«Este token no le permite actuar en representacion de la CUIT …»* / `SRValidationException` | **Configuración ARCA / Drupal**, no fallo de código. El **CUIT emisor** del perfil elegido en **Probar** debe coincidir con el **CUIT representado** autorizado para ese **certificado** y servicio. El CUIT del campo *contribuyente a consultar* en padrón es solo `idPersona`. Revisá delegaciones en ARCA si representás a un tercero. |
| Mensaje *«ya posee un TA valido»* sin TA en State ni en `private://arca_ws/ta/` | ARCA tiene un TA vigente que **otro programa** obtuvo con el mismo certificado; WSAA **no devuelve** ese token por API. Esperá ~12 h o copiá un archivo **`TA-*.xml`** válido a `private://arca_ws/ta/` con el hash que corresponda al servicio y a las rutas absolutas de tu `.pem` y `.key`. Tras el primer `loginCms` exitoso desde Drupal, el sitio mantiene solo el TA en State y en disco. |
| Un no fiscal guarda pero no numera | Verificá que el bundle sea `comprobante_no_fiscal`, que `arca_ws_comprobante` esté habilitado y corré `ddev drush updb -y && ddev drush cr`. La secuencia se guarda en `state`. |
| Un no fiscal intenta emitir contra ARCA | Revisá customizaciones: en el comportamiento estándar del submódulo, `comprobante_no_fiscal` sale temprano y no invoca WSFE. Confirmá que no haya alter hooks sobrescribiendo presave. |
| Acción VBO de duplicar no aparece o falla | Confirmá permisos del usuario para crear el bundle destino y que la vista use la acción `arca_ws_comprobante_duplicate_without_arca_response`. Limpiá caché de plugins (`drush cr`). |

---

## 12. Próximas ampliaciones del manual

Cuando existan en código:

- Reutilizar el TA de WSAA en flujo de negocio con **caché** y límites de tiempo (no solo en «Probar»).
- Formularios u operaciones que llamen métodos distintos de `dummy` (p. ej. `getPersona`, **WSFEv1**).
- Nuevos casos operativos de `arca_ws_comprobante` (ejemplos por rubro, validaciones de negocio y mejores prácticas de numeración/duplicado).

Este archivo se irá actualizando en el mismo directorio del módulo: `web/modules/custom/arca_ws/MANUAL.md`.
