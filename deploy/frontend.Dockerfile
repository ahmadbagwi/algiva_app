FROM node:24-bookworm-slim AS build
WORKDIR /app
ENV NUXT_TELEMETRY_DISABLED=1
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM node:24-bookworm-slim
WORKDIR /app
COPY --from=build /app/.output .output
ENV NODE_ENV=production HOST=0.0.0.0 PORT=3000
USER node
CMD ["node", ".output/server/index.mjs"]
