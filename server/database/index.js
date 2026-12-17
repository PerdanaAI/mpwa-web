import mysql from 'mysql2';
import { config } from '../config.js';

const db = mysql.createPool({
  host: config.db.host,
  port: config.db.port,
  user: config.db.user,
  password: config.db.password,
  database: config.db.database,
  waitForConnections: true,
  connectionLimit: config.db.connectionLimit,
  queueLimit: 0,
  charset: 'utf8mb4',
  enableKeepAlive: true,
});

const dbQuery = (sql, params = []) =>
  new Promise((resolve, reject) => {
    db.query(sql, params, (error, rows) => (error ? reject(error) : resolve(rows)));
  });

const setStatus = async (device, status) => {
  try {
    await dbQuery('UPDATE devices SET status = ? WHERE body = ?', [status, String(device)]);
    return true;
  } catch {
    return false;
  }
};

export { db, dbQuery, setStatus };
