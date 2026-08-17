import './bootstrap';
import '../css/app.css';

import { createApp } from 'vue';
import ReportsApp from './components/reports/ReportsApp.vue';

const root = document.getElementById('reports-app');

if (root) {
    createApp(ReportsApp).mount(root);
}
