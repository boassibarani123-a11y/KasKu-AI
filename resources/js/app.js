import './bootstrap';

import Alpine from 'alpinejs';
import kaskuDemo from './demo';
import kaskuPush from './push';
import { initOffline } from './offline';

window.Alpine = Alpine;

Alpine.data('kaskuDemo', kaskuDemo);
Alpine.data('kaskuPush', kaskuPush);

initOffline(Alpine);

Alpine.start();
