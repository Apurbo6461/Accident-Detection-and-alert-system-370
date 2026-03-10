FROM node:18-alpine
WORKDIR /usr/src/app
COPY package.json package-lock.json* ./
RUN npm ci --only=production 2>/dev/null || npm install --only=production
COPY . .
EXPOSE 4000
ENV PORT=4000
CMD [ "node", "server.js" ]
