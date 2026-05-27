# IA_FILTERING: Sistema de Recomendación Inteligente

Proyecto integrador que implementa dos buscadores semánticos (Productos y Documentos PDF) mediante **PostgreSQL Vector (`pgvector`)** y un motor de **Filtrado Colaborativo** para personalizar la experiencia de usuario.

---

## 🚀 Despliegue del Sistema (Copia y Pega)

Ejecuta estos comandos en orden desde la raíz del proyecto para levantar el sistema completo:

### 1. Configuración del Backend y FrontEnd (Docker y NextJS)
```bash
# Entrar al backend
cd v5_ai_backend

# 1. Levantar contenedores
./vendor/bin/sail up -d

# 2. Instalar dependencias (Laravel Passport + PDF Parser)
./vendor/bin/sail composer require laravel/passport smalot/pdfparser

# 3. Migrar tablas y configurar Passport
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan passport:install --force

# 4. Indexar datos iniciales
./vendor/bin/sail artisan db:vectorizar-productos


# En otra terminal, entrar al frontend
cd v5_ai_frontend

# Instalar y arrancar
npm install
npm run dev


# Apagar sistemas
# Desde v5_ai_backend
./vendor/bin/sail down


