<?php

use App\Support\Rbac;

return [
    /*
     * Shown on the pending-access page for admins who have not yet been
     * approved for a staff role. Change this to a monitored mailbox.
     */
    'staff_pending_contact' => env('RBAC_STAFF_PENDING_CONTACT', 'support@example.com'),

    /*
     * Legacy Spatie role names that the dedicated merge command should
     * move onto the canonical roles. The seeder never moves users.
     */
    'legacy_roles' => [
        'Catalog & Inventory Manager' => Rbac::CATALOG_MANAGER,
        'Order & Fulfillment Specialist' => Rbac::ORDER_MANAGER,
    ],
];
