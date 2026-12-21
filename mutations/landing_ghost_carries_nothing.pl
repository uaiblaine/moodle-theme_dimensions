# A ghost is read like a full card, from a course the reader may not see.
s/('isghost' => true,\n\s*\];)\n\s*continue;/$1/;
