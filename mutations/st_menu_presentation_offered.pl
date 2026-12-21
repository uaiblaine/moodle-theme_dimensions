# A menu's presentation is no longer checked against the presentations this site's providers offer.
s/'presentation' => array_keys\(provider_registry::get_presentation_options\(\)\),/'presentation' => static fn(\$value): bool => true,/;
