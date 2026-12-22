<?php

// Laravel's own defaults apply to every setting that is not in config/.

return [

    'name' => 'Guestbook',

    // The SmallRun user id of the person who can delete any message. Optional.
    'admin_user_id' => (string) env('ADMIN_USER_ID', ''),

];
