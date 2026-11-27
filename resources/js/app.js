import './bootstrap';
import * as tabler from '@tabler/core';

// Tabler 1.7.5 bundles and exports Bootstrap 5 cleanly without duplicate instances
window.bootstrap = tabler.bootstrap;
window.tabler = tabler;

import Swal from 'sweetalert2';
window.Swal = Swal;
