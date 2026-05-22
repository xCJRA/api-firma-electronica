# 📄 API de Firma Electrónica con DocuSign

API REST construida con **Laravel 11** que integra **DocuSign eSignature API** para gestionar el flujo completo de firma electrónica de documentos PDF.

> Proyecto 4 del portafolio de backend — basado en experiencia real con flujos de firma digital en entornos de producción.

---

## 🚀 ¿Qué hace esta API?

1. Recibe un archivo PDF y los datos de los firmantes (gerente y cliente)
2. Crea un **Envelope** en DocuSign con el documento y los firmantes
3. DocuSign envía emails a cada firmante con su link de firma
4. Cada firmante firma directamente en la plataforma de DocuSign
5. DocuSign notifica a nuestra API vía Webhook cuando hay cambios de estado
6. Puedes consultar el estado en tiempo real y descargar el PDF firmado

---

## 🧱 Stack tecnológico

| Tecnología | Uso |
|---|---|
| Laravel 11 | Framework principal |
| MySQL | Base de datos |
| Laravel Sanctum | Autenticación por tokens |
| DocuSign eSignature SDK | Integración con DocuSign |
| L5-Swagger | Documentación OpenAPI |
| PHP 8.2+ | Lenguaje |

---

## 🏗️ Arquitectura — Patrón Interface (SOLID)

El proyecto implementa el **Principio de Inversión de Dependencias**. Existe un contrato `ESignatureInterface` que define los métodos que cualquier proveedor de firma debe implementar. `DocuSignService` es la implementación actual, pero agregar SignNow, Tratto u otro proveedor solo requiere crear una nueva clase que implemente la misma interface, sin tocar los controllers.

```
ESignatureInterface  ←  contrato
       ↑
DocuSignService      ←  implementación actual (DocuSign)
SignNowService       ←  futura implementación
TrattoService        ←  futura implementación
```

---

## 📋 Endpoints

| Método | Ruta | Descripción | Auth |
|---|---|---|---|
| POST | `/api/register` | Registrar nuevo usuario | ❌ |
| POST | `/api/login` | Iniciar sesión y obtener token | ❌ |
| POST | `/api/logout` | Cerrar sesión | ✅ Token |
| POST | `/api/documentos` | Sube PDF y crea envelope en DocuSign | ✅ Token |
| GET | `/api/documentos` | Lista todos los documentos | ✅ Token |
| GET | `/api/documentos/{id}` | Detalle y estado de firmantes | ✅ Token |
| GET | `/api/documentos/{id}/descargar` | Descarga el PDF firmado | ✅ Token |
| POST | `/api/webhooks/docusign` | Webhook de DocuSign (sin auth) | ❌ Público |

---

## 🗂️ Estructura del proyecto

```
app/
├── Contracts/
│   └── ESignatureInterface.php      ← Contrato para cualquier proveedor
├── Services/
│   └── DocuSign/
│       ├── DocuSignService.php      ← Implementación DocuSign
│       └── DocuSignAuthService.php  ← Manejo del token JWT
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DocumentoController.php
│   │   └── WebhookController.php
│   └── Requests/
│       ├── LoginRequest.php
│       └── CrearDocumentoRequest.php
└── Models/
    ├── User.php
    ├── Documento.php
    └── Firmante.php
database/migrations/
├── create_users_table.php
├── create_documentos_table.php
└── create_firmantes_table.php
storage/app/
├── documentos/                      ← PDFs subidos (no va a Git)
└── docusign/llaves/
    └── private.key                  ← Llave privada RSA (no va a Git)
```

---

## ⚙️ Instalación

### Requisitos previos

- PHP 8.2+
- Composer
- MySQL
- Cuenta en [DocuSign Developer](https://developers.docusign.com/) (sandbox gratuito)

### 1. Clonar el repositorio

```bash
git clone https://github.com/xCJRA/api-firma-electronica.git
cd api-firma-electronica
```

### 2. Instalar dependencias

```bash
composer install
```

### 3. Configurar el entorno

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Configurar variables de entorno

Edita el archivo `.env` con tus datos:

```env
DB_DATABASE=api_firma_electronica
DB_USERNAME=root
DB_PASSWORD=

# DocuSign — obtén estas credenciales en developers.docusign.com
DOCUSIGN_INTEGRATION_KEY=tu-integration-key
DOCUSIGN_ACCOUNT_ID=tu-account-id
DOCUSIGN_USER_ID=tu-user-id
DOCUSIGN_BASE_URI=https://demo.docusign.net/restapi
DOCUSIGN_AUTH_SERVER=https://account-d.docusign.com
DOCUSIGN_PRIVATE_KEY_PATH=docusign/llaves/private.key
DOCUSIGN_TOKEN_EXPIRATION=3600
```

> Coloca tu llave privada RSA en `storage/app/docusign/llaves/private.key`

### 5. Crear la base de datos

```bash
mysql -u root -e "CREATE DATABASE api_firma_electronica CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 6. Ejecutar migraciones

```bash
php artisan migrate
```

### 7. Configurar storage

```bash
php artisan storage:link
```

### 8. Generar documentación Swagger

```bash
php artisan l5-swagger:generate
```

### 9. Levantar el servidor

```bash
php artisan serve
```

La API estará disponible en `http://localhost:8000`

---

## 📖 Documentación Swagger

```
http://localhost:8000/api/docs
```

---

## 🔑 Autenticación

### Dar consent a DocuSign (solo la primera vez)

Abre esto en el navegador con tu Integration Key:

```
https://account-d.docusign.com/oauth/auth?response_type=code&scope=signature%20impersonation&client_id=TU_INTEGRATION_KEY&redirect_uri=http://localhost:8000
```

### Registrar usuario

```bash
POST /api/register
Content-Type: application/json

{
  "name": "César Reyes",
  "email": "cesar@ejemplo.com",
  "password": "password123"
}
```

### Obtener token

```bash
POST /api/login
Content-Type: application/json

{
  "email": "cesar@ejemplo.com",
  "password": "password123"
}
```

Usa el token en los headers:
```
Authorization: Bearer {token}
```

---

## 📬 Ejemplos de uso

### Crear un documento y enviarlo a firmar

```bash
POST /api/documentos
Authorization: Bearer {token}
Content-Type: multipart/form-data

titulo: "Contrato de servicios mayo 2026"
archivo: [archivo.pdf]
firmantes[0][nombre]: "Juan Gerente"
firmantes[0][email]: "gerente@empresa.com"
firmantes[0][rol]: "gerente"
firmantes[0][orden]: 1
firmantes[1][nombre]: "Pedro Cliente"
firmantes[1][email]: "cliente@ejemplo.com"
firmantes[1][rol]: "cliente"
firmantes[1][orden]: 2
```

Respuesta:
```json
{
  "message": "Documento enviado a DocuSign correctamente",
  "data": {
    "id": 1,
    "titulo": "Contrato de servicios mayo 2026",
    "envelope_id": "abc123-...",
    "proveedor": "docusign",
    "estado": "enviado",
    "firmantes": [
      { "nombre": "Juan Gerente", "rol": "gerente", "orden": 1, "estado": "pendiente" },
      { "nombre": "Pedro Cliente", "rol": "cliente", "orden": 2, "estado": "pendiente" }
    ]
  }
}
```

### Consultar estado de un documento

```bash
GET /api/documentos/1
Authorization: Bearer {token}
```

### Descargar PDF firmado

```bash
GET /api/documentos/1/descargar
Authorization: Bearer {token}
```

---

## 🔄 Flujo de estados

```
[pendiente] → (se sube PDF y se crea envelope) → [enviado]
                                                      |
                              (firmantes van firmando) ↓
                                                  [en_proceso]
                                                      |
                    (todos firmaron) → [completado]   |
                    (alguno rechazó) → [rechazado] ←──┘
```

---

## 🔔 Webhook de DocuSign

DocuSign notifica cambios de estado automáticamente al endpoint:

```
POST /api/webhooks/docusign
```

Configura esta URL en tu DocuSign Developer Console → Connect → Add Configuration.

---

## 🧪 Tests

```bash
php artisan test
```
---

## 👤 Autor

**César José Reyes Alonso**  
Backend Developer · Laravel · APIs REST · Integración de Sistemas  
[LinkedIn](https://linkedin.com) · [GitHub](https://github.com/xCJRA)

---

*Proyecto construido como parte del portafolio backend, basado en experiencia real con flujos de firma digital en entornos de producción.*
