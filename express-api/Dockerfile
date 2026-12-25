FROM node:20-alpine
WORKDIR /app
ENV NODE_ENV=production
COPY package*.json ./
RUN npm ci --omit=dev --ignore-scripts
COPY --chown=node:node index.js ./
COPY --chown=node:node src ./src
COPY --chown=node:node docs ./docs
USER node
EXPOSE 3000
CMD ["node", "index.js"]
