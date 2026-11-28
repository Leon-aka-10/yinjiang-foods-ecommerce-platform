<?php

return [
    // Ship only once the order is fully paid. Set to false if the client ships on deposit
    // (for example "30% deposit, balance against the bill of lading").
    'require_full_payment_before_shipping' => (bool) env('REQUIRE_FULL_PAYMENT_BEFORE_SHIPPING', true),
];
