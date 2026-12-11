/**
 * Axios : requˆtes HTTP avec l'en-tˆte X-Requested-With, comme Laravel l'attend.
 * (Syntaxe import de Vite : l'ancien require() de Laravel Mix provoquait
 * "require is not defined" et bloquait tout app.js.)
 */
import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
