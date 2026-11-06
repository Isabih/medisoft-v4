<?php
/* =============================================================================
   Eye-care module - the values that belong to this centre's seeded base
   -----------------------------------------------------------------------------
   One definition, read by config.php and by db/selftest.php, which checks that
   this centre's `services` table still agrees (id 3 = OPHTALMOLOGY, the host's
   own spelling). The module says "Eye-care" on every screen; the host table
   value is left alone.
   ============================================================================= */
const EYE_SERVICE_ID        = 3;
const EYE_HOST_SERVICE_NAME = 'OPHTALMOLOGY';
