# arca/ws-client Specification

## Purpose
Cliente de servicios ARCA/AFIP del paquete first-party `ideasorange/arca-ws`: autenticación WSAA, servicios de negocio configurables y consulta de padrón.

## Requirements

### Requirement: Homologation and production environments
El sistema SHALL operar contra un ambiente ARCA a la vez: homologación o producción. Los endpoints WSAA y de cada servicio de negocio SHALL resolverse según ese ambiente.

#### Scenario: Ambiente producción
- **WHEN** el sitio está configurado en producción
- **THEN** las llamadas WSAA y de negocio MUST usar los endpoints de producción

#### Scenario: Ambiente homologación
- **WHEN** el sitio está configurado en homologación
- **THEN** las llamadas WSAA y de negocio MUST usar los endpoints de homologación

### Requirement: Configurable business services
El sistema SHALL permitir definir servicios de negocio ARCA (al menos facturación electrónica WSFEv1 y constancia de inscripción / padrón), cada uno con identificador WSAA y endpoints por ambiente.

#### Scenario: Servicio de facturación electrónica
- **WHEN** un operador habilita el servicio de facturación electrónica
- **THEN** el sistema MUST asociarlo al servicio WSAA `wsfe`
- **AND** MUST conservar endpoints distintos de homologación y producción

#### Scenario: Servicio de padrón
- **WHEN** un operador habilita la consulta de constancia de inscripción
- **THEN** el sistema MUST poder autenticarse para ese servicio y consultar datos de persona

### Requirement: WSAA ticket for a service
Antes de llamar a un servicio de negocio, el sistema SHALL obtener un ticket de acceso WSAA válido para ese servicio, emisor y ambiente, y SHALL reutilizar un ticket aún vigente.

#### Scenario: Primera llamada sin ticket vigente
- **WHEN** no hay ticket vigente para el servicio, emisor y ambiente
- **THEN** el sistema MUST autenticarse con WSAA usando el certificado y clave del emisor
- **AND** MUST obtener un ticket usable para la llamada de negocio

#### Scenario: Ticket aún vigente
- **WHEN** ya existe un ticket vigente para la misma combinación servicio-emisor-ambiente
- **THEN** el sistema MUST reutilizarlo
- **AND** MUST NOT solicitar un ticket nuevo a WSAA

### Requirement: Persona lookup from padron
El sistema SHALL permitir consultar datos de una persona o contribuyente en el padrón ARCA a partir del documento, usando el emisor configurado.

#### Scenario: Consulta exitosa
- **WHEN** un operador solicita datos de un CUIT/documento existente en el padrón
- **THEN** el sistema MUST devolver los datos de persona disponibles en ese servicio

#### Scenario: Consulta fallida
- **WHEN** el padrón no responde o el documento no se encuentra
- **THEN** el sistema MUST informar el error
- **AND** MUST NOT inventar datos de receptor
