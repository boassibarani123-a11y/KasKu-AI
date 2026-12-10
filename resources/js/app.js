import './bootstrap';

import Alpine from 'alpinejs';
import kaskuDemo from './demo';
import kaskuPush from './push';
import { initOffline } from './offline';
import { initInstall } from './install';

window.Alpine = Alpine;

Alpine.data('kaskuDemo', kaskuDemo);
Alpine.data('kaskuPush', kaskuPush);

initOffline(Alpine);
initInstall(Alpine);

Alpine.start();
