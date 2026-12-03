import './bootstrap';

import Alpine from 'alpinejs';
import kaskuDemo from './demo';
import { initOffline } from './offline';

window.Alpine = Alpine;

Alpine.data('kaskuDemo', kaskuDemo);

initOffline(Alpine);

Alpine.start();
