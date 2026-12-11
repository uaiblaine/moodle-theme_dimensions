# An account's row on the fee or paypal instance no longer hides the payment from it.
s/if \(\$DB->record_exists\('user_enrolments', \['enrolid' => \$instance->id, 'userid' => \$USER->id\]\)\) \{/if (false) {/;
