<?php

return [
    // Serialisasi request dengan ID sesi yang sama, termasuk saat logout.
    'block' => true,
    'block_lock_seconds' => 75,
    'block_wait_seconds' => 15,
];
