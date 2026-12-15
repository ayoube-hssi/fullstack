# syntax=docker/dockerfile:1

# --- build: compile the Vite SPA ---
FROM node:22-alpine AS build
WORKDIR /app

COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci

COPY frontend/ ./
# VITE_* variables are baked in at build time.
ARG VITE_API_BASE_URL=/api/v1
ARG VITE_APP_NAME="Gestion des événements"
ENV VITE_API_BASE_URL=${VITE_API_BASE_URL}
ENV VITE_APP_NAME=${VITE_APP_NAME}
RUN npm run build

# --- runtime: serve static files with Nginx ---
FROM nginx:1.27-alpine AS runtime
COPY docker/frontend/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist /usr/share/nginx/html
EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]
