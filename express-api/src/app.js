const express = require('express');
const productRoutes = require('./routes/productRoutes');
const categoryRoutes = require('./routes/categoryRoutes');
const errorHandler = require('./middlewares/errorHandler');
const swaggerUi = require('swagger-ui-express');
const yaml = require('js-yaml');
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const spec = yaml.load(fs.readFileSync(path.join(__dirname, '../docs/express-openapi.yaml'), 'utf8'));

const app = express();
app.use(express.json());
app.get('/', (req, res) => res.json({ message: 'API produits MySQL' }));
app.use('/api-docs', swaggerUi.serve, swaggerUi.setup(spec));
app.get('/openapi.yaml', (req, res) => res.sendFile(path.join(__dirname, '../docs/express-openapi.yaml')));
app.use('/api', (req, res, next) => {
  const key = process.env.API_KEY;
  if (!key || !key.trim()) return res.status(503).json({ error: 'API_KEY non configuree' });
  const expected = Buffer.from(`Bearer ${key}`);
  const actual = Buffer.from(req.get('Authorization') || '');
  if (actual.length !== expected.length || !crypto.timingSafeEqual(actual, expected)) {
    return res.status(401).json({ error: 'Cle API invalide ou absente' });
  }
  next();
});
app.use('/api/products', productRoutes);
app.use('/api/categories', categoryRoutes);
app.use((req, res) => res.status(404).json({ error: 'Route introuvable' }));
app.use(errorHandler);
module.exports = app;
