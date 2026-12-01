<?php

const GUIDANCE_CONTROLLER = [
    'employeeID' => 'GCU-CONTROLLER',
    'username' => 'admin.controller',
    'email' => 'admin.controller@irc.pshs.edu.ph',
    'firstname' => 'Admin',
    'middlename' => '',
    'lastname' => 'Controller',
];
const GUIDANCE_CONTROLLER_PASSWORD_HASH = '$2y$12$owdaS9TH60wxeqUiqmsgpOdxnFCqcP6unwMfXjexxkdKrYsyagPu6';

function guidance_is_controller_identity($identity)
{
    $identity = strtolower($identity);
    return $identity === GUIDANCE_CONTROLLER['username'] || $identity === GUIDANCE_CONTROLLER['email'];
}
