# STAGE 1: Build aplikasi Vue 3 dengan Node.js 20 Alpine (versi terkunci)
FROM node:20.18-alpine AS build-stage

WORKDIR /app

# Copy package.json & package-lock.json untuk optimasi cache
COPY package*.json ./

# Install dependensi
RUN npm ci

# Copy seluruh source code frontend
COPY . .

# Kompilasi aplikasi untuk produksi
RUN npm run build


# STAGE 2: Nginx Unprivileged (varian kecil Alpine + non-root user nginx)
FROM nginxinc/nginx-unprivileged:1.27.3-alpine AS production-stage

# Salin konfigurasi Nginx custom (port 8080 non-privileged)
COPY --chown=nginx:nginx default.conf /etc/nginx/conf.d/default.conf

# Copy hasil kompilasi dari Stage 1 dengan kepemilikan non-root
COPY --chown=nginx:nginx --from=build-stage /app/dist /usr/share/nginx/html

USER nginx

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]
