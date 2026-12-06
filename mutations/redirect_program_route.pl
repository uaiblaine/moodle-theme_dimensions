# A route in no longer keeps core's enrolment page.
s/return access::get_next_action\(\$courseid\)\[.type.\] !== access::NEXT_OPEN;/return true;/;
