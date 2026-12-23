FROM node:20-slim

RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    git \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --omit=dev

COPY . .

RUN mkdir -p /app/sessions

ENV NODE_ENV=production
ENV HOST=0.0.0.0
ENV PORT=3001
ENV SESSIONS_DIR=/app/sessions

EXPOSE 3001

CMD ["node", "server.js"]
