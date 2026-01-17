##
# Dockerfile for the HelsaCure Next.js frontend.  The build stage
# installs dependencies and compiles the application into a
# production build.  The runtime stage uses the built files and
# starts the Next.js server.  Port 3000 is exposed for internal
# communication; the top‑level nginx reverse proxy handles public
# routing.

FROM node:18-alpine AS base

WORKDIR /app

# Install dependencies
COPY package.json package-lock.json* yarn.lock* ./
RUN npm install --legacy-peer-deps --silent

# Copy source files
COPY . .

# Build the application
RUN npm run build

EXPOSE 3000

CMD ["npm", "run", "start"]