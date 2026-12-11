# The convenient fact: every gateway enabled on the site, whatever the account and the currency.
s/foreach \(\\core_payment\\helper::get_available_gateways\('enrol_fee', 'fee', \(int\) \$instance->id\) as \$gateway\) \{/foreach (array_keys(\\core\\plugininfo\\paygw::get_enabled_plugins()) as \$gateway) {/;
