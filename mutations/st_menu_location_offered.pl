# A menu's locations are no longer checked against the locations this site's providers offer.
s/'location' => array_keys\(provider_registry::get_location_options\(\)\),/'location' => static fn(\$value): bool => true,/;
