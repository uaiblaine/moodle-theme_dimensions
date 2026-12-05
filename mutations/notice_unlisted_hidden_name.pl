# Name an unlisted category that is also hidden to whoever discovers it (diff read of the fourth review, a sibling of B2).
s/\$unlisted->is_uservisible\(\)\n\s*&& (\\local_unlistedcourses\\category_access::is_category_discoverable)/$1/;
