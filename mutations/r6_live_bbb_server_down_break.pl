# Go on to the next meeting after a server_not_available_exception instead of stopping the read: the break after the
# backoff's stamp becomes a continue.
s/(\$cache->set\(self::UNAVAILABLE_KEY, [^\n]*\n\s*)break;/${1}continue;/;
