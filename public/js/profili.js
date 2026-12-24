import { $, api, onSubmit, toast } from './app.js';

onSubmit($('#form'), async (data) => {
  toast((await api('PUT', 'password', data)).message);
  $('#form').reset();
});
