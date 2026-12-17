import * as wa from '../whatsapp.js';
import { formatReceipt } from './helper.js';

const checkDestination = async (req, res, next) => {
  const { token, number } = req.body;
  if (!token || !number) return res.send({ status: false, message: 'Check your parameter' });
  if (!wa.isValidToken(token)) return res.send({ status: false, message: 'Check your parameter' });

  const exists = await wa.isExist(token, formatReceipt(number));
  if (!exists) {
    return res.send({
      status: false,
      message: 'The destination Number not registered in WhatsApp or your sender not connected',
    });
  }
  return next();
};

const checkConnectionBeforeBlast = (req, res, next) => {
  try {
    const { sender } = JSON.parse(req.body.data);
    if (sender && wa.sock[sender]?.user) return next();
  } catch {}
  return res.send({ status: false, message: 'Unauthorized' });
};

export { checkDestination, checkConnectionBeforeBlast };
